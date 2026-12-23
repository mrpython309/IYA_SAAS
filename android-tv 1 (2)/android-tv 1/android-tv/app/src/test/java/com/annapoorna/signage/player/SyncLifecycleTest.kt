package com.annapoorna.signage.player

import android.util.Log
import com.annapoorna.signage.player.core.common.Resource
import com.annapoorna.signage.player.data.repository.ContentRepository
import com.annapoorna.signage.player.data.repository.ContentFetchResult
import com.annapoorna.signage.player.domain.model.ScreenConfig
import com.annapoorna.signage.player.sync.ContentSyncManager
import io.mockk.*
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.test.*
import org.junit.Assert.*
import org.junit.Test

@OptIn(ExperimentalCoroutinesApi::class)
class SyncLifecycleTest {
    @Test fun `returning to player does not start a second sync or reset its version`() = runTest {
        val repo = mockk<ContentRepository>(relaxed = true)
        coEvery { repo.syncContent(any(), any()) } returns Resource.Success(ContentFetchResult.Unchanged("a", ScreenConfig(code = "screen", name = "Test")))
        val manager = ContentSyncManager(repo, backgroundScope, { _, _, _, _ -> }, {}, StandardTestDispatcher(testScheduler))
        manager.startSync("screen")
        runCurrent()
        manager.startSync("screen")
        runCurrent()
        coVerify(exactly = 1) { repo.syncContent(any(), any()) }
        manager.stopSync()
    }

    @Test fun `one failed heartbeat cannot mark a reachable server offline`() = runTest {
        val repo = mockk<ContentRepository>(relaxed = true)
        coEvery { repo.syncContent(any(), any()) } returns Resource.Success(ContentFetchResult.Unchanged("a", ScreenConfig(code = "screen", name = "Test")))
        coEvery { repo.sendHeartbeat(any(), any(), any(), any()) } returns false
        val manager = ContentSyncManager(repo, backgroundScope, { _, _, _, _ -> }, {}, StandardTestDispatcher(testScheduler))
        manager.startSync("screen"); runCurrent()
        manager.performHeartbeat("playing", 1, 2); runCurrent()
        assertTrue(manager.syncStatus.value.isOnline)
        manager.stopSync()
    }

    @Test fun `network loss enters offline playback and a reachable server leaves offline mode`() = runTest {
        val repo = mockk<ContentRepository>(relaxed = true)
        val config = ScreenConfig(code = "screen", name = "Test")
        coEvery { repo.syncContent(any(), any()) } returns Resource.Success(ContentFetchResult.Unchanged("a", config))
        coEvery { repo.offlineContent(any()) } returns Resource.Success(ContentFetchResult.OfflineCached(null, config, "playing"))
        val manager = ContentSyncManager(repo, backgroundScope, { _, _, _, _ -> }, {}, StandardTestDispatcher(testScheduler))
        manager.startSync("screen"); runCurrent()
        manager.onNetworkLost(); runCurrent()
        assertFalse(manager.syncStatus.value.isOnline)
        manager.requestSync(); runCurrent()
        assertTrue(manager.syncStatus.value.isOnline)
        manager.stopSync()
    }

    @Test fun `deleted display stops polling and requests the pairing page`() = runTest {
        mockkStatic(Log::class)
        try {
            every { Log.w(any(), any<String>()) } returns 0
            val repo = mockk<ContentRepository>(relaxed = true)
            coEvery { repo.syncContent(any(), any()) } returns Resource.Success(ContentFetchResult.TokenRevoked("Deleted"))
            var revoked = false
            val manager = ContentSyncManager(repo, backgroundScope, { _, _, _, _ -> }, { revoked = true }, StandardTestDispatcher(testScheduler))
            manager.startSync("screen"); runCurrent()
            assertTrue(revoked)
            advanceTimeBy(60000); runCurrent()
            coVerify(exactly = 1) { repo.syncContent(any(), any()) }
        } finally { unmockkStatic(Log::class) }
    }
}