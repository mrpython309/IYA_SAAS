package com.annapoorna.signage.player.sync

import android.util.Log
import com.annapoorna.signage.player.core.common.Constants
import com.annapoorna.signage.player.core.common.Resource
import com.annapoorna.signage.player.data.repository.ContentFetchResult
import com.annapoorna.signage.player.data.repository.ContentRepository
import com.annapoorna.signage.player.domain.model.PlaylistItemModel
import com.annapoorna.signage.player.domain.model.PlaylistModel
import com.annapoorna.signage.player.domain.model.ScreenConfig
import com.annapoorna.signage.player.scheduling.ScheduleCalculator
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock

data class SyncStatus(
    val isOnline: Boolean = true,
    val isSyncing: Boolean = false,
    val lastSyncTime: Long = 0L,
    val errorMessage: String? = null
)

class ContentSyncManager(
    private val contentRepository: ContentRepository,
    private val coroutineScope: CoroutineScope,
    private val onContentUpdated: (PlaylistModel?, ScreenConfig, String, String?) -> Unit,
    private val onTokenRevoked: (String) -> Unit,
    private val dispatcher: kotlinx.coroutines.CoroutineDispatcher = Dispatchers.IO
) {
    private val tag = "ContentSyncManager"

    private val syncMutex = Mutex()
    private var pollJob: Job? = null
    private var heartbeatJob: Job? = null
    private var scheduleWindowJob: Job? = null

    private var currentScreenCode: String = ""
    private var currentVersion: String = ""
    private var pollIntervalSeconds: Int = Constants.DEFAULT_POLL_INTERVAL_SECONDS
    private var heartbeatIntervalSeconds: Int = Constants.DEFAULT_HEARTBEAT_INTERVAL_SECONDS

    private val _syncStatus = MutableStateFlow(SyncStatus())
    val syncStatus: StateFlow<SyncStatus> = _syncStatus.asStateFlow()

    fun startSync(screenCode: String) {
        if (pollJob?.isActive == true && currentScreenCode == screenCode) return
        currentVersion = ""
        currentScreenCode = screenCode
        stopSync()

        // 1. Initial content fetch & start poll loop
        pollJob = coroutineScope.launch(dispatcher) {
            while (isActive) {
                _syncStatus.value = _syncStatus.value.copy(isSyncing = true)
                performContentSync()
                _syncStatus.value = _syncStatus.value.copy(
                    isSyncing = false,
                    lastSyncTime = System.currentTimeMillis()
                )
                delay(pollIntervalSeconds * 1000L)
            }
        }

        // 2. Start heartbeat loop
        heartbeatJob = coroutineScope.launch(dispatcher) {
            while (isActive) {
                delay(heartbeatIntervalSeconds * 1000L)
                performHeartbeat("playing", null, null)
            }
        }
    }

    suspend fun performContentSync() = syncMutex.withLock {
        if (currentScreenCode.isBlank()) return@withLock

        val wasOffline = !_syncStatus.value.isOnline
        when (val result = contentRepository.syncContent(currentScreenCode, currentVersion)) {
            is Resource.Success -> {
                _syncStatus.value = _syncStatus.value.copy(isOnline = true, errorMessage = null)
                when (val data = result.data) {
                    is ContentFetchResult.ContentUpdated -> {
                        currentVersion = data.playlist?.version ?: ""
                        pollIntervalSeconds = data.config.pollIntervalSeconds
                        heartbeatIntervalSeconds = data.config.heartbeatIntervalSeconds
                        armScheduleWindowAlarm(data.config.activeUntil)
                        onContentUpdated(data.playlist, data.config, data.playbackType, data.reason)
                    }
                    is ContentFetchResult.Unchanged -> {
                        if (wasOffline) currentVersion = ""
                        pollIntervalSeconds = data.config.pollIntervalSeconds
                        heartbeatIntervalSeconds = data.config.heartbeatIntervalSeconds
                        armScheduleWindowAlarm(data.config.activeUntil)
                        onContentUpdated(null, data.config, if (!data.config.isOperating) Constants.PLAYBACK_STANDBY else "unchanged", null)
                    }
                    is ContentFetchResult.TokenRevoked -> {
                        Log.w(tag, "Screen credentials revoked by server")
                        stopSync()
                        onTokenRevoked(data.message)
                    }
                    is ContentFetchResult.OfflineCached -> {
                        _syncStatus.value = _syncStatus.value.copy(isOnline = false)
                        onContentUpdated(data.playlist, data.config, data.playbackType, null)
                    }
                }
            }
            is Resource.Error -> {
                Log.w(tag, "Sync error: ${result.message}")
                _syncStatus.value = _syncStatus.value.copy(
                    isOnline = if (result.code != null) true else if (result.throwable is java.io.IOException) false else _syncStatus.value.isOnline,
                    errorMessage = result.message
                )
            }
            is Resource.Loading -> {}
        }
    }

    fun requestSync() {
        if (currentScreenCode.isNotBlank()) coroutineScope.launch(dispatcher) { performContentSync() }
    }

    fun onNetworkLost() {
        _syncStatus.value = _syncStatus.value.copy(isOnline = false)
        val code = currentScreenCode
        if (code.isBlank()) return
        coroutineScope.launch(dispatcher) {
            val result = contentRepository.offlineContent(code)
            if (result is Resource.Success && !_syncStatus.value.isOnline && code == currentScreenCode) {
                val data = result.data as? ContentFetchResult.OfflineCached ?: return@launch
                onContentUpdated(data.playlist, data.config, data.playbackType, null)
            }
        }
    }

    fun performHeartbeat(status: String, currentPlaylist: Long?, currentMedia: Long?) {
        if (currentScreenCode.isBlank()) return
        coroutineScope.launch(dispatcher) {
            val success = contentRepository.sendHeartbeat(currentScreenCode, status, currentPlaylist, currentMedia)
            if (success) _syncStatus.value = _syncStatus.value.copy(isOnline = true, errorMessage = null)
        }
    }

    fun acknowledgeMediaCompleted(item: PlaylistItemModel, playlistId: Long?) {
        if (currentScreenCode.isBlank()) return
        coroutineScope.launch(dispatcher) {
            contentRepository.acknowledgeItem(
                screenCode = currentScreenCode,
                playlistId = playlistId,
                mediaId = item.mediaId,
                assignmentId = item.assignmentId
            )
        }
    }

    private fun armScheduleWindowAlarm(activeUntil: String?) {
        scheduleWindowJob?.cancel()
        val delayMs = ScheduleCalculator.millisUntilExpiry(activeUntil)
        if (delayMs != Long.MAX_VALUE && delayMs > 0) {
            scheduleWindowJob = coroutineScope.launch(dispatcher) {
                delay(delayMs + 500) // 500ms safety buffer
                Log.d(tag, "Schedule window expired. Triggering immediate content re-poll.")
                currentVersion = "" // Force refresh
                performContentSync()
            }
        }
    }

    fun stopSync() {
        pollJob?.cancel()
        pollJob = null
        heartbeatJob?.cancel()
        heartbeatJob = null
        scheduleWindowJob?.cancel()
        scheduleWindowJob = null
    }
}
