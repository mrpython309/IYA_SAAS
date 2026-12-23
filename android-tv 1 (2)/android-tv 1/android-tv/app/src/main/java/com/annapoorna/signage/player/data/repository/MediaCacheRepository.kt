package com.annapoorna.signage.player.data.repository

import android.content.Context
import android.util.Log
import com.annapoorna.signage.player.core.common.Constants
import com.annapoorna.signage.player.core.database.AppDatabase
import com.annapoorna.signage.player.core.database.entities.CachedMediaEntity
import com.annapoorna.signage.player.core.network.NetworkClient
import com.annapoorna.signage.player.domain.model.PlaylistItemModel
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import kotlinx.coroutines.launch
import kotlinx.coroutines.ensureActive
import okhttp3.Request
import java.io.File
import java.io.FileOutputStream

class MediaCacheRepository(
    private val context: Context,
    private val networkClient: NetworkClient,
    private val database: AppDatabase
) {
    private val tag = "MediaCacheRepository"
    private val mediaCacheDir = File(context.filesDir, "media_cache").apply {
        if (!exists()) mkdirs()
    }

    suspend fun getOrDownloadMedia(
        item: PlaylistItemModel,
        activeMediaIds: Set<Long> = setOf(item.mediaId)
    ): PlaylistItemModel = withContext(Dispatchers.IO) {
        val mediaDao = database.cachedMediaDao()
        val absoluteUrl = networkClient.resolveMediaUrl(item.remoteUrl)
        val cached = mediaDao.getMediaById(item.mediaId)
        if (cached != null && cached.remoteUrl == absoluteUrl) {
            val file = File(cached.localFilePath)
            if (file.exists() && file.length() > 0 && file.length() == cached.fileSize) {
                mediaDao.updateLastAccessed(item.mediaId)
                return@withContext item.copy(localUri = file.absolutePath)
            }
        }
        val extension = if (item.isVideo) "mp4" else "jpg"
        val targetFile = File(mediaCacheDir, "media_${item.mediaId}.$extension")
        val tempFile = File(mediaCacheDir, "media_${item.mediaId}_temp.tmp")
        for (attempt in 1..3) {
            try {
                kotlinx.coroutines.coroutineScope {
                    val call = networkClient.okHttpClient.newCall(Request.Builder().url(absoluteUrl).build())
                    val cancellation = launch(start = kotlinx.coroutines.CoroutineStart.UNDISPATCHED) {
                        try { kotlinx.coroutines.awaitCancellation() } finally { call.cancel() }
                    }
                    try {
                        kotlinx.coroutines.runInterruptible {
                            call.execute().use { response ->
                                val body = response.body
                                if (!response.isSuccessful || body == null) throw java.io.IOException("Media HTTP ${response.code}")
                                val expected = body.contentLength()
                                body.byteStream().use { input -> FileOutputStream(tempFile).use { output -> input.copyTo(output) } }
                                if (tempFile.length() <= 0 || (expected >= 0 && tempFile.length() != expected))
                                    throw java.io.IOException("Incomplete media download")
                            }
                        }
                    } finally { cancellation.cancel() }
                }
                kotlinx.coroutines.currentCoroutineContext().ensureActive()
                if (!tempFile.renameTo(targetFile)) throw java.io.IOException("Unable to finalize cached media")
                mediaDao.insertOrUpdate(CachedMediaEntity(
                    mediaId = item.mediaId, name = item.name, type = item.type,
                    remoteUrl = absoluteUrl, localFilePath = targetFile.absolutePath,
                    fileSize = targetFile.length(), durationSeconds = item.durationSeconds
                ))
                checkAndTrimCache(activeMediaIds)
                return@withContext item.copy(localUri = targetFile.absolutePath)
            } catch (cancelled: kotlinx.coroutines.CancellationException) {
                tempFile.delete()
                throw cancelled
            } catch (error: Exception) {
                tempFile.delete()
                Log.w(tag, "Media ${item.mediaId} download failed on attempt $attempt", error)
                if (attempt < 3) kotlinx.coroutines.delay(500L * attempt)
            }
        }
        item
    }
    suspend fun getCachedLocalUri(mediaId: Long): String? = withContext(Dispatchers.IO) {
        val cached = database.cachedMediaDao().getMediaById(mediaId) ?: return@withContext null
        val file = File(cached.localFilePath)
        if (file.exists() && file.length() > 0 && file.length() == cached.fileSize) {
            file.absolutePath
        } else {
            null
        }
    }

    /**
     * Immediately deletes any media from disk and DB that is not part of the active media set,
     * and guarantees that each active media item has EXACTLY ONE canonical file on disk (no duplicates).
     */
    suspend fun pruneInactiveMedia(activeMediaIds: Set<Long>) = withContext(Dispatchers.IO) {
        val mediaDao = database.cachedMediaDao()
        val allCached = mediaDao.getAllCachedMedia()
        var removedFiles = 0

        // 1. Remove DB entries and files for inactive media
        for (media in allCached) {
            if (!activeMediaIds.contains(media.mediaId)) {
                val file = File(media.localFilePath)
                if (deleteCachedFile(file)) removedFiles++
                mediaCacheDir.listFiles()?.filter { f ->
                    mediaIdFromCacheFile(f) == media.mediaId
                }?.forEach { f ->
                    if (deleteCachedFile(f)) removedFiles++
                }
                mediaDao.deleteById(media.mediaId)
                Log.d(tag, "Pruned unassigned media file from cache: ${media.name} (id=${media.mediaId})")
            }
        }

        // 2. Scan mediaCacheDir and reconcile all disk files
        try {
            val diskFiles = mediaCacheDir.listFiles()
            if (diskFiles != null) {
                // Group disk files by mediaId
                val filesByMediaId = mutableMapOf<Long, MutableList<File>>()
                for (file in diskFiles) {
                    if (file.name.endsWith("_temp.tmp", ignoreCase = true) || file.name.endsWith(".tmp", ignoreCase = true)) {
                        if (deleteCachedFile(file)) removedFiles++
                        continue
                    }

                    val fileMediaId = mediaIdFromCacheFile(file)
                    if (fileMediaId == null || fileMediaId !in activeMediaIds) {
                        // Orphan or unassigned media -> delete immediately
                        if (deleteCachedFile(file)) {
                            removedFiles++
                            Log.d(tag, "Deleted unreferenced/inactive media file: ${file.name}")
                        }
                    } else {
                        filesByMediaId.getOrPut(fileMediaId) { mutableListOf() }.add(file)
                    }
                }

                // 3. For each active mediaId, ensure EXACTLY ONE canonical file on disk (no duplicates)!
                for ((mediaId, files) in filesByMediaId) {
                    val canonicalMp4 = File(mediaCacheDir, "media_${mediaId}.mp4")
                    val canonicalJpg = File(mediaCacheDir, "media_${mediaId}.jpg")

                    // Select the best file to retain:
                    // Prefer existing canonical file if valid, else the newest/largest valid file
                    val primaryFile = if (canonicalMp4.exists() && canonicalMp4.length() > 0) {
                        canonicalMp4
                    } else if (canonicalJpg.exists() && canonicalJpg.length() > 0) {
                        canonicalJpg
                    } else {
                        files.filter { it.length() > 0 }.maxByOrNull { it.lastModified() } ?: files.first()
                    }

                    // Delete any duplicate files for this same mediaId
                    for (file in files) {
                        if (file.absolutePath != primaryFile.absolutePath) {
                            if (deleteCachedFile(file)) {
                                removedFiles++
                                Log.d(tag, "Deleted duplicate cached file for mediaId $mediaId: ${file.name}")
                            }
                        }
                    }

                    // Normalize to canonical naming (media_${mediaId}.ext)
                    var finalFile = primaryFile
                    if (primaryFile.name != canonicalMp4.name && primaryFile.name != canonicalJpg.name) {
                        val ext = primaryFile.extension.ifEmpty { "mp4" }
                        val canonicalTarget = File(mediaCacheDir, "media_${mediaId}.$ext")
                        if (primaryFile.renameTo(canonicalTarget)) {
                            finalFile = canonicalTarget
                            Log.d(tag, "Normalized cached file ${primaryFile.name} to ${canonicalTarget.name}")
                        }
                    }

                    // Update DB record with the single canonical file path
                    val existingEntity = mediaDao.getMediaById(mediaId)
                    if (existingEntity != null && existingEntity.localFilePath != finalFile.absolutePath) {
                        mediaDao.insertOrUpdate(existingEntity.copy(localFilePath = finalFile.absolutePath, fileSize = finalFile.length()))
                    }
                }
            }
        } catch (e: Exception) {
            Log.w(tag, "Error pruning orphan disk files", e)
        }

        Log.i(tag, "Media cache reconciled: ${activeMediaIds.size} active media, $removedFiles files removed")
    }

    private fun mediaIdFromCacheFile(file: File): Long? {
        if (!file.name.startsWith("media_", ignoreCase = true)) return null
        return file.name.removePrefix("media_").takeWhile(Char::isDigit).toLongOrNull()
    }

    private fun deleteCachedFile(file: File): Boolean {
        if (!file.exists()) return false
        var deleted = file.delete()
        if (!deleted && file.exists()) {
            try {
                java.io.RandomAccessFile(file, "rw").use { it.setLength(0) }
            } catch (ignored: Exception) {}
            deleted = file.delete()
        }
        if (!deleted && file.exists()) {
            file.deleteOnExit()
            Log.w(tag, "Could not delete cached media file immediately: ${file.absolutePath}")
        }
        return deleted
    }

    private suspend fun checkAndTrimCache(activeMediaIds: Set<Long>) = withContext(Dispatchers.IO) {
        val mediaDao = database.cachedMediaDao()
        val totalSize = mediaDao.getTotalCacheSize() ?: 0L

        if (totalSize > Constants.DEFAULT_MAX_CACHE_BYTES) {
            Log.i(tag, "Cache size ($totalSize bytes) exceeds limit. Pruning oldest inactive media.")
            val oldest = mediaDao.getOldestMedia()
            for (media in oldest) {
                // Do not delete items currently assigned to active playlist
                if (!activeMediaIds.contains(media.mediaId)) {
                    val file = File(media.localFilePath)
                    if (file.exists()) {
                        file.delete()
                    }
                    mediaDao.deleteById(media.mediaId)
                    Log.d(tag, "Deleted old cached media: ${media.name} (${media.mediaId})")
                }
            }
        }
    }

    suspend fun clearCache() = withContext(Dispatchers.IO) {
        val mediaDao = database.cachedMediaDao()
        val all = mediaDao.getAllCachedMedia()
        for (media in all) {
            val file = File(media.localFilePath)
            if (file.exists()) file.delete()
        }
        for (media in all) {
            mediaDao.deleteById(media.mediaId)
        }
    }
}
