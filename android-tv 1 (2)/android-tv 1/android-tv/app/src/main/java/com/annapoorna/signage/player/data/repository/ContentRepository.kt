package com.annapoorna.signage.player.data.repository

import android.util.Log
import com.annapoorna.signage.player.core.common.Constants
import com.annapoorna.signage.player.core.common.Resource
import com.annapoorna.signage.player.core.database.AppDatabase
import com.annapoorna.signage.player.core.database.entities.PlaybackStateEntity
import com.annapoorna.signage.player.core.network.NetworkClient
import com.annapoorna.signage.player.core.network.models.AcknowledgeRequest
import com.annapoorna.signage.player.core.network.models.ContentPlaylistItemDto
import com.annapoorna.signage.player.core.network.models.ContentResponse
import com.annapoorna.signage.player.core.network.models.HeartbeatRequest
import com.annapoorna.signage.player.core.security.SecureStorage
import com.annapoorna.signage.player.domain.model.PlaylistItemModel
import com.annapoorna.signage.player.domain.model.StudioLayerModel
import com.annapoorna.signage.player.domain.model.PlaylistModel
import com.annapoorna.signage.player.domain.model.ScreenConfig
import com.google.gson.Gson
import java.io.IOException
import kotlinx.coroutines.*
import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock

sealed class ContentFetchResult {
    data class ContentUpdated(val playlist: PlaylistModel?, val config: ScreenConfig, val playbackType: String, val reason: String?) : ContentFetchResult()
    data class Unchanged(val version: String, val config: ScreenConfig) : ContentFetchResult()
    data class TokenRevoked(val message: String) : ContentFetchResult()
    data class OfflineCached(val playlist: PlaylistModel?, val config: ScreenConfig, val playbackType: String) : ContentFetchResult()
}

class ContentRepository(
    private val networkClient: NetworkClient,
    private val secureStorage: SecureStorage,
    private val database: AppDatabase,
    private val mediaCacheRepository: MediaCacheRepository,
    private val gson: Gson = Gson(),
    private val downloadScope: CoroutineScope = CoroutineScope(SupervisorJob() + Dispatchers.IO)
) {
    private val tag = "ContentRepository"
    private val cacheMutex = Mutex()
    private var downloadJob: Job? = null
    private var publishedPaths: Map<Long, String?> = emptyMap()

    fun getStoredAudioEnabled(): Boolean = secureStorage.isAudioEnabled()
    fun getStoredVolume(): Int = secureStorage.getVolume()

    private suspend fun localSnapshot(playlist: PlaylistModel?): PlaylistModel? = playlist?.copy(
        items = playlist.items.map { it.copy(localUri = mediaCacheRepository.getCachedLocalUri(it.mediaId)) }
    )

    private fun paths(playlist: PlaylistModel?) = playlist?.items?.associate { it.id to it.localUri }.orEmpty()

    private fun downloadMissing(playlist: PlaylistModel?) {
        if (downloadJob?.isActive == true || playlist == null || playlist.items.none { it.localUri == null }) return
        val activeIds = playlist.items.map { it.mediaId }.toSet()
        downloadJob = downloadScope.launch {
            try {
                for (item in playlist.items) {
                    ensureActive()
                    if (item.localUri == null) mediaCacheRepository.getOrDownloadMedia(item, activeIds)
                }
                ensureActive()
                mediaCacheRepository.pruneInactiveMedia(activeIds)
            } catch (cancelled: CancellationException) {
                throw cancelled
            } catch (error: Exception) {
                Log.w(tag, "Media cache download will retry on the next poll", error)
            }
        }
    }

    suspend fun syncContent(screenCode: String, currentVersion: String?): Resource<ContentFetchResult> = cacheMutex.withLock {
        withContext(Dispatchers.IO) {
            try {
                val response = networkClient.getApiService().getContent(screenCode, currentVersion)
                if (response.code() in listOf(401, 403, 404, 410)) {
                    downloadJob?.cancelAndJoin()
                    database.playbackStateDao().clearState(screenCode)
                    mediaCacheRepository.pruneInactiveMedia(emptySet())
                    publishedPaths = emptyMap()
                    return@withContext Resource.Success(ContentFetchResult.TokenRevoked("Display was removed or unpaired. Please pair again."))
                }
                if (!response.isSuccessful || response.body() == null) {
                    return@withContext Resource.Error("Server returned HTTP ${response.code()}. Retrying.", code = response.code())
                }
                val body = response.body()!!
                val config = configFor(body, screenCode)
                body.screen?.let {
                    secureStorage.saveAudioEnabled(config.audioEnabled)
                    secureStorage.saveVolume(config.volume)
                    secureStorage.saveOrientation(config.orientation)
                }
                if (!body.changed) {
                    val saved = database.playbackStateDao().getStateForScreen(screenCode)
                        ?: return@withContext Resource.Error("No saved playlist. Request a full refresh.")
                    val stored = gson.fromJson(saved.rawJson, ContentResponse::class.java)
                    val playlist = localSnapshot(mapDtoToPlaylist(stored))
                    val repaired = paths(playlist) != publishedPaths
                    if (downloadJob?.isActive != true) mediaCacheRepository.pruneInactiveMedia(playlist?.items?.map { it.mediaId }?.toSet().orEmpty())
                    downloadMissing(playlist)
                    if (repaired) {
                        publishedPaths = paths(playlist)
                        return@withContext Resource.Success(ContentFetchResult.ContentUpdated(playlist, config, body.playback ?: stored.playback ?: Constants.PLAYBACK_PLAYING, body.reason))
                    }
                    return@withContext Resource.Success(ContentFetchResult.Unchanged(body.version ?: currentVersion.orEmpty(), config))
                }

                // A newer authoritative playlist replaces both the saved manifest and its downloads.
                downloadJob?.cancelAndJoin()
                database.playbackStateDao().saveState(PlaybackStateEntity(
                    screenCode = screenCode, version = body.version.orEmpty(),
                    playback = body.playback ?: Constants.PLAYBACK_PLAYING,
                    activeUntil = body.activeUntil, rawJson = gson.toJson(body)
                ))
                val playlist = localSnapshot(mapDtoToPlaylist(body))
                mediaCacheRepository.pruneInactiveMedia(playlist?.items?.map { it.mediaId }?.toSet().orEmpty())
                publishedPaths = paths(playlist)
                downloadMissing(playlist)
                Resource.Success(ContentFetchResult.ContentUpdated(playlist, config, body.playback ?: Constants.PLAYBACK_PLAYING, body.reason))
            } catch (cancelled: CancellationException) {
                throw cancelled
            } catch (unreachable: IOException) {
                restoreFromOfflineCache(screenCode)
            } catch (error: Exception) {
                Log.e(tag, "Content synchronization failed; retaining current playback", error)
                Resource.Error("Unable to update the playlist. Retrying.", throwable = error)
            }
        }
    }

    private fun configFor(body: ContentResponse, code: String) = ScreenConfig(
        code = body.screen?.code ?: code,
        name = body.screen?.name ?: secureStorage.getScreenName() ?: code,
        orientation = body.screen?.orientation ?: secureStorage.getOrientation(),
        audioEnabled = body.screen?.audioEnabled ?: secureStorage.isAudioEnabled(),
        volume = (body.screen?.volume ?: secureStorage.getVolume()).coerceIn(0, 100),
        isOperating = body.screen?.isOperating ?: true,
        pollIntervalSeconds = body.pollIntervalSeconds ?: Constants.DEFAULT_POLL_INTERVAL_SECONDS,
        heartbeatIntervalSeconds = body.heartbeatIntervalSeconds ?: Constants.DEFAULT_HEARTBEAT_INTERVAL_SECONDS,
        activeUntil = body.activeUntil
    )

    private suspend fun restoreFromOfflineCache(screenCode: String): Resource<ContentFetchResult> {
        val saved = database.playbackStateDao().getStateForScreen(screenCode)
            ?: return Resource.Error("Network disconnected and no cached content available.", throwable = IOException("Offline"))
        val body = gson.fromJson(saved.rawJson, ContentResponse::class.java)
        val playlist = localSnapshot(mapDtoToPlaylist(body))
        // Offline playback must never wait for a missing remote file.
        val offline = playlist?.copy(items = playlist.items.filter { it.localUri != null })
        return Resource.Success(ContentFetchResult.OfflineCached(offline, configFor(body, screenCode), saved.playback))
    }

    suspend fun offlineContent(screenCode: String): Resource<ContentFetchResult> = withContext(Dispatchers.IO) {
        restoreFromOfflineCache(screenCode)
    }

    suspend fun reconcileCache(screenCode: String? = null) = cacheMutex.withLock {
        withContext(Dispatchers.IO) {
            if (downloadJob?.isActive != true) {
                val code = screenCode ?: secureStorage.getScreenCode() ?: return@withContext
                val state = database.playbackStateDao().getStateForScreen(code) ?: return@withContext
                val body = gson.fromJson(state.rawJson, ContentResponse::class.java)
                mediaCacheRepository.pruneInactiveMedia(body.playlist?.items?.map { it.mediaId }?.toSet().orEmpty())
            }
        }
    }

    suspend fun reportLiveState(screenCode: String, version: String, status: String, index: Int?, position: Double, paused: Boolean) = withContext(Dispatchers.IO) {
        try {
            networkClient.getApiService().reportLiveState(screenCode, mapOf(
                "source" to "device", "version" to version, "status" to status,
                "tracks" to if (index == null) emptyList() else listOf(mapOf(
                    "index" to index, "position" to position.coerceAtLeast(0.0), "paused" to paused
                ))
            ))
        } catch (_: Exception) { }
        Unit
    }

    suspend fun sendHeartbeat(
        screenCode: String,
        status: String,
        currentPlaylist: Long?,
        currentMedia: Long?
    ): Boolean = withContext(Dispatchers.IO) {
        try {
            val response = networkClient.getApiService().sendHeartbeat(
                HeartbeatRequest(
                    screenCode = screenCode,
                    status = status,
                    currentPlaylist = currentPlaylist,
                    currentMedia = currentMedia,
                    timestamp = null
                )
            )
            response.isSuccessful
        } catch (e: Exception) {
            Log.w(tag, "Heartbeat ping failed: ${e.message}")
            false
        }
    }

    suspend fun acknowledgeItem(
        screenCode: String,
        playlistId: Long?,
        mediaId: Long?,
        assignmentId: Long?
    ): Boolean = withContext(Dispatchers.IO) {
        try {
            val response = networkClient.getApiService().acknowledge(
                screenCode = screenCode,
                request = AcknowledgeRequest(
                    playlistId = playlistId,
                    mediaId = mediaId,
                    assignmentId = assignmentId,
                    status = "completed"
                )
            )
            response.isSuccessful
        } catch (e: Exception) {
            false
        }
    }

    private fun mapDtoToPlaylist(body: ContentResponse): PlaylistModel? {
        val dto = body.playlist ?: return null
        val items = dto.items.map { mapItem(it) }

        return PlaylistModel(
            id = dto.id ?: 0L,
            name = dto.name ?: "Assigned Playlist",
            version = body.version ?: "",
            items = items,
            playbackRule = dto.playbackRule,
            isComposite = dto.isComposite
        )
    }

    private fun mapItem(dto: ContentPlaylistItemDto): PlaylistItemModel {
        val duration = dto.durationSeconds ?: Constants.DEFAULT_IMAGE_DURATION_SECONDS.toFloat()
        val studioLayers = dto.studio?.layers?.mapNotNull { layer ->
            if (layer.visible == false) null
            else StudioLayerModel(
                id = layer.id,
                type = layer.type ?: "image",
                url = layer.url,
                text = layer.text,
                calories = layer.calories,
                subtitle = layer.subtitle,
                protein = layer.protein,
                carbs = layer.carbs,
                fat = layer.fat,
                showFlame = layer.showFlame ?: true,
                theme = layer.theme,
                fontSize = layer.fontSize,
                color = layer.color,
                bgColor = layer.bgColor,
                fontFamily = layer.fontFamily,
                fontWeight = layer.fontWeight,
                fontStyle = layer.fontStyle,
                textDecoration = layer.textDecoration,
                textTransform = layer.textTransform,
                letterSpacing = layer.letterSpacing,
                textAlign = layer.textAlign,
                padding = layer.padding,
                borderRadius = layer.borderRadius,
                border = layer.border,
                stroke = layer.stroke ?: false,
                x = layer.x ?: 50f,
                y = layer.y ?: 50f,
                scale = layer.scale ?: 100f,
                widthPx = layer.widthPx,
                opacity = layer.opacity ?: 100f,
                zIndex = layer.zIndex ?: 1,
                visible = layer.visible ?: true
            )
        } ?: emptyList()

        return PlaylistItemModel(
            id = dto.id,
            mediaId = dto.mediaId,
            name = dto.name ?: "Media ${dto.mediaId}",
            type = dto.type ?: Constants.TYPE_IMAGE,
            remoteUrl = dto.url,
            durationSeconds = duration,
            trimStart = dto.studio?.trimStart,
            trimEnd = dto.studio?.trimEnd,
            fitMode = dto.studio?.fitMode ?: "contain",
            playOnce = dto.playOnce,
            assignmentId = dto.assignmentId,
            isAssignedVideo = dto.isAssignedVideo,
            layers = studioLayers
        )
    }
}
