package com.annapoorna.signage.player

import android.content.Context
import android.util.Log
import com.annapoorna.signage.player.core.database.AppDatabase
import com.annapoorna.signage.player.core.database.entities.CachedMediaEntity
import com.annapoorna.signage.player.core.network.NetworkClient
import com.annapoorna.signage.player.data.repository.MediaCacheRepository
import io.mockk.*
import kotlinx.coroutines.test.runTest
import org.junit.Assert.*
import org.junit.Rule
import org.junit.Test
import org.junit.rules.TemporaryFolder
import java.io.File

class CacheFileDeletionTest {
    @get:Rule val folder = TemporaryFolder()

    @Test fun `removed media files and database entries disappear while assigned files remain`() = runTest {
        mockkStatic(Log::class)
        try {
            every { Log.d(any(), any<String>()) } returns 0
            every { Log.i(any(), any<String>()) } returns 0
            every { Log.w(any(), any<String>()) } returns 0
            every { Log.w(any(), any(), any<Throwable>()) } returns 0
            val context = mockk<Context>()
            every { context.filesDir } returns folder.root
            val db = mockk<AppDatabase>(relaxed = true)
            val mediaDir = File(folder.root, "media_cache").apply { mkdirs() }
            val removed = File(mediaDir, "media_1.mp4").apply { writeBytes(byteArrayOf(1,2,3)) }
            val retained = File(mediaDir, "media_2.mp4").apply { writeBytes(byteArrayOf(4,5,6)) }
            val rows = mutableMapOf(
                1L to CachedMediaEntity(1, "Removed", "video", "/media/1", removed.path, 3, 10f),
                2L to CachedMediaEntity(2, "Assigned", "video", "/media/2", retained.path, 3, 10f)
            )
            coEvery { db.cachedMediaDao().getAllCachedMedia() } answers { rows.values.toList() }
            coEvery { db.cachedMediaDao().getMediaById(any()) } answers { rows[firstArg()] }
            coEvery { db.cachedMediaDao().deleteById(any()) } answers { rows.remove(firstArg()); Unit }
            val cache = MediaCacheRepository(context, mockk<NetworkClient>(), db)
            cache.pruneInactiveMedia(setOf(2))
            assertFalse(removed.exists())
            assertTrue(retained.exists())
            assertEquals(setOf(2L), rows.keys)
            cache.pruneInactiveMedia(emptySet())
            assertFalse(retained.exists())
            assertTrue(rows.isEmpty())
        } finally { unmockkStatic(Log::class) }
    }
}