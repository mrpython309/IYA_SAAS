package com.annapoorna.signage.player

import android.util.Log
import com.annapoorna.signage.player.core.common.Resource
import com.annapoorna.signage.player.core.database.AppDatabase
import com.annapoorna.signage.player.core.database.entities.PlaybackStateEntity
import com.annapoorna.signage.player.core.network.ApiService
import com.annapoorna.signage.player.core.network.NetworkClient
import com.annapoorna.signage.player.core.network.models.ContentResponse
import com.annapoorna.signage.player.core.security.SecureStorage
import com.annapoorna.signage.player.data.repository.*
import com.annapoorna.signage.player.domain.model.PlaylistItemModel
import com.google.gson.Gson
import io.mockk.*
import kotlinx.coroutines.*
import kotlinx.coroutines.test.runTest
import okhttp3.ResponseBody.Companion.toResponseBody
import org.junit.Assert.*
import org.junit.Before
import org.junit.After
import org.junit.Test
import retrofit2.Response

class PlaylistCacheSyncTest {
    private val network = mockk<NetworkClient>()
    private val api = mockk<ApiService>()
    private val storage = mockk<SecureStorage>(relaxed = true)
    private val db = mockk<AppDatabase>(relaxed = true)
    private val cache = mockk<MediaCacheRepository>(relaxed = true)
    private var saved: PlaybackStateEntity? = null
    private val localPaths = mutableMapOf<Long, String>()
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.Unconfined)
    private val repository = ContentRepository(network, storage, db, cache, downloadScope = scope)

    @Before fun setup() {
        mockkStatic(Log::class)
        every { Log.e(any(), any(), any()) } returns 0
        every { Log.w(any(), any(), any<Throwable>()) } returns 0
        every { network.getApiService() } returns api
        coEvery { db.playbackStateDao().saveState(any()) } answers { saved = firstArg() }
        coEvery { db.playbackStateDao().getStateForScreen(any()) } answers { saved }
        coEvery { cache.getCachedLocalUri(any()) } answers { localPaths[firstArg()] }
        coEvery { cache.getOrDownloadMedia(any(), any()) } answers {
            val item = firstArg<PlaylistItemModel>()
            localPaths[item.mediaId] = "/cache/${item.mediaId}"
            item.copy(localUri = localPaths[item.mediaId])
        }
        coEvery { cache.pruneInactiveMedia(any()) } answers {
            localPaths.keys.retainAll(firstArg<Set<Long>>())
            0
        }
    }
    @After fun tearDown() { scope.cancel(); unmockkStatic(Log::class) }

    private fun response(ids: List<Long>, version: String, changed: Boolean = true): ContentResponse {
        val items = ids.joinToString(",") { """{"id":$it,"media_id":$it,"url":"/media/$it","type":"video"}""" }
        return Gson().fromJson("""{"changed":$changed,"version":"$version","playback":"playing","playlist":{"id":1,"items":[$items]}}""", ContentResponse::class.java)
    }

    @Test fun `playlist and library removal prune the exact active cache set`() = runTest {
        coEvery { api.getContent(any(), any()) } returnsMany listOf(
            Response.success(response(listOf(1, 2), "a")), Response.success(response(listOf(2), "b")),
            Response.success(response(listOf(2, 3), "c")), Response.success(response(emptyList(), "d"))
        )
        repository.syncContent("screen", null)
        assertEquals(setOf(1L, 2L), localPaths.keys)
        val removed = (repository.syncContent("screen", "a") as Resource.Success).data as ContentFetchResult.ContentUpdated
        assertEquals(listOf(2L), removed.playlist!!.items.map { it.mediaId })
        assertFalse(localPaths.containsKey(1))
        repository.syncContent("screen", "b")
        assertEquals(setOf(2L, 3L), localPaths.keys)
        repository.syncContent("screen", "c")
        assertTrue(localPaths.isEmpty())
    }

    @Test fun `unchanged polls retry missing downloads and publish completed local files`() = runTest {
        coEvery { api.getContent(any(), any()) } returnsMany listOf(
            Response.success(response(listOf(1, 2), "a")), Response.success(response(emptyList(), "a", false)),
            Response.success(response(emptyList(), "a", false))
        )
        repository.syncContent("screen", null)
        localPaths.remove(2)
        repository.syncContent("screen", "a")
        val result = (repository.syncContent("screen", "a") as Resource.Success).data as ContentFetchResult.ContentUpdated
        assertEquals("/cache/2", result.playlist!!.items.last().localUri)
        coVerify(exactly = 2) { cache.getOrDownloadMedia(match { it.mediaId == 2L }, setOf(1L, 2L)) }
    }

    @Test fun `deleted or revoked display clears its offline manifest and returns to pairing`() = runTest {
        for (status in listOf(401, 403, 404, 410)) {
            coEvery { api.getContent(any(), any()) } returns Response.error(status, "removed".toResponseBody())
            val result = (repository.syncContent("screen", "a") as Resource.Success).data
            assertTrue(result is ContentFetchResult.TokenRevoked)
        }
        coVerify(exactly = 4) { db.playbackStateDao().clearState("screen") }
        coVerify(exactly = 4) { cache.pruneInactiveMedia(emptySet()) }
    }

    @Test fun `unreachable server plays only downloaded files and preserves their sequence`() = runTest {
        coEvery { api.getContent(any(), any()) } returns Response.success(response(listOf(1, 2, 3), "a"))
        repository.syncContent("screen", null)
        localPaths.remove(2)
        coEvery { api.getContent(any(), any()) } throws java.io.IOException("Wi-Fi lost")
        val result = (repository.syncContent("screen", "a") as Resource.Success).data as ContentFetchResult.OfflineCached
        assertEquals(listOf(1L, 3L), result.playlist!!.items.map { it.mediaId })
        assertTrue(result.playlist.items.all { it.localUri != null })
    }

    @Test fun `server errors are online errors rather than offline playback or revocation`() = runTest {
        coEvery { api.getContent(any(), any()) } returns Response.error(500, "error".toResponseBody())
        val result = repository.syncContent("screen", "a") as Resource.Error
        assertEquals(500, result.code)
        coVerify(exactly = 0) { cache.pruneInactiveMedia(any()) }
    }

    @Test fun `cancelled sync does not restore stale offline content`() = runTest {
        coEvery { api.getContent(any(), any()) } throws CancellationException("Stopped")
        try { repository.syncContent("screen", "a"); fail("Cancellation swallowed") }
        catch (_: CancellationException) { }
        coVerify(exactly = 0) { db.playbackStateDao().getStateForScreen(any()) }
    }

    @Test fun `downloads never block later content polls`() = runTest {
        val releaseDownload = CompletableDeferred<Unit>()
        coEvery { cache.getOrDownloadMedia(any(), any()) } coAnswers { releaseDownload.await(); firstArg() }
        coEvery { api.getContent(any(), any()) } returnsMany listOf(
            Response.success(response(listOf(1), "a")), Response.success(response(emptyList(), "a", false)),
            Response.success(response(emptyList(), "b"))
        )
        withContext(Dispatchers.Default) { withTimeout(5000) {
            repository.syncContent("screen", null)
            repository.syncContent("screen", "a")
            repository.syncContent("screen", "a")
        } }
        assertEquals(emptySet<Long>(), localPaths.keys)
    }
}