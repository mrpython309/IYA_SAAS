package com.annapoorna.signage.player.ui.player

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.annapoorna.signage.player.data.repository.ContentRepository
import com.annapoorna.signage.player.data.repository.DeviceRepository
import com.annapoorna.signage.player.domain.model.PlaylistItemModel
import com.annapoorna.signage.player.domain.model.ScreenConfig
import com.annapoorna.signage.player.playback.ExoPlayerManager
import com.annapoorna.signage.player.playback.PlaybackState
import com.annapoorna.signage.player.playback.PlaybackStateMachine
import com.annapoorna.signage.player.sync.ContentSyncManager
import com.annapoorna.signage.player.sync.SyncStatus
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

class PlayerViewModel(
    context: Context,
    private val deviceRepository: DeviceRepository,
    private val contentRepository: ContentRepository
) : ViewModel() {

    private val _playbackState = MutableStateFlow<PlaybackState>(PlaybackState.Initializing)
    val playbackState: StateFlow<PlaybackState> = _playbackState.asStateFlow()

    private val _screenConfig = MutableStateFlow<ScreenConfig?>(null)
    val screenConfig: StateFlow<ScreenConfig?> = _screenConfig.asStateFlow()

    private val _navigateToPairing = MutableStateFlow(false)
    val navigateToPairing: StateFlow<Boolean> = _navigateToPairing.asStateFlow()

    private var liveReportJob: Job? = null
    private var itemStartedAt = 0L
    private var imageTimerJob: Job? = null
    private var currentPlaylistId: Long? = null
    private var currentPlaylist: com.annapoorna.signage.player.domain.model.PlaylistModel? = null
    private var playingVideo: PlaylistItemModel? = null
    private var initializedScreenCode: String? = null
    private val connectivity = context.applicationContext.getSystemService(Context.CONNECTIVITY_SERVICE) as android.net.ConnectivityManager
    private var watchingNetwork = false
    private val networkCallback = object : android.net.ConnectivityManager.NetworkCallback() {
        override fun onAvailable(network: android.net.Network) {
            syncManager.requestSync()
        }
        override fun onLost(network: android.net.Network) {
            if (connectivity.activeNetwork == null) syncManager.onNetworkLost()
        }
    }

    val exoPlayerManager: ExoPlayerManager
    val stateMachine: PlaybackStateMachine
    val syncManager: ContentSyncManager
    val syncStatus: StateFlow<SyncStatus>

    init {
        val initialAudioEnabled = contentRepository.getStoredAudioEnabled()
        val initialVolume = contentRepository.getStoredVolume()

        stateMachine = PlaybackStateMachine(
            onStateChanged = { newState ->
                _playbackState.value = newState
                handleStateTransition(newState)
            },
            onItemCompleted = { item ->
                syncManager.acknowledgeMediaCompleted(item, currentPlaylistId)
            },
            initialAudioEnabled = initialAudioEnabled,
            initialVolumePercent = initialVolume
        )

        exoPlayerManager = ExoPlayerManager(
            context = context,
            onPlaybackEnded = {
                playingVideo = null
                stateMachine.onMediaEnded()
            },
            onPlaybackError = { errorMsg ->
                playingVideo = null
                stateMachine.onMediaError(errorMsg)
            },
            serverUrlProvider = { deviceRepository.getStoredServerUrl() }
        ).apply {
            setVolume(!initialAudioEnabled, initialVolume)
        }

        syncManager = ContentSyncManager(
            contentRepository = contentRepository,
            coroutineScope = viewModelScope,
            onContentUpdated = { playlist, config, playbackType, reason ->
                viewModelScope.launch(Dispatchers.Main) {
                    val prevConfig = _screenConfig.value
                    _screenConfig.value = config

                    // Only update volume & state machine when audio settings actually changed,
                    // preventing repeated buffer re-initialization and audio dropouts during polling
                    if (prevConfig == null || prevConfig.audioEnabled != config.audioEnabled || prevConfig.volume != config.volume) {
                        stateMachine.setAudio(config.audioEnabled, config.volume)
                        exoPlayerManager.setVolume(!config.audioEnabled, config.volume)
                    }

                    if (!config.isOperating || playbackType == "standby") {
                        stateMachine.setStandby(reason ?: "Display sleeping according to schedule")
                    } else if (playbackType == "unchanged") {
                        if (stateMachine.currentState is PlaybackState.Standby) {
                            stateMachine.playCurrentItem()
                        }
                    } else {
                        when (playbackType) {
                            "disabled" -> {
                                currentPlaylist = null
                                currentPlaylistId = null
                                playingVideo = null
                                stateMachine.setDisabled(reason ?: "screen_inactive")
                            }
                            "empty" -> {
                                currentPlaylist = null
                                currentPlaylistId = null
                                playingVideo = null
                                stateMachine.setPlaylist(null)
                            }
                            else -> {
                                val isNewPlaylist = !arePlaylistsEqual(currentPlaylist, playlist)
                                if (isNewPlaylist || stateMachine.currentState is PlaybackState.Standby || stateMachine.currentState is PlaybackState.EmptyPlaylist) {
                                    currentPlaylistId = playlist?.id
                                    currentPlaylist = playlist
                                    stateMachine.setPlaylist(playlist)

                                    viewModelScope.launch(Dispatchers.IO) {
                                        kotlinx.coroutines.delay(1500)
                                        contentRepository.reconcileCache()
                                    }
                                }
                            }
                        }
                    }
                }
            },
            onTokenRevoked = {
                viewModelScope.launch(Dispatchers.Main) {
                    resetForPairing()
                    deviceRepository.unpair()
                    _navigateToPairing.value = true
                }
            }
        )

        syncStatus = syncManager.syncStatus
    }

    private fun arePlaylistsEqual(
        p1: com.annapoorna.signage.player.domain.model.PlaylistModel?,
        p2: com.annapoorna.signage.player.domain.model.PlaylistModel?
    ): Boolean {
        if (p1 === p2) return true
        if (p1 == null || p2 == null) return false
        if (p1.id != p2.id || p1.version != p2.version) return false
        if (p1.items.size != p2.items.size) return false
        for (i in p1.items.indices) {
            val i1 = p1.items[i]
            val i2 = p2.items[i]
            if (i1.id != i2.id || i1.mediaId != i2.mediaId || i1.remoteUrl != i2.remoteUrl || i1.localUri != i2.localUri) {
                return false
            }
        }
        return true
    }

    val serverUrl: String get() = deviceRepository.getStoredServerUrl()

    fun initializePlayer() {
        val screenCode = deviceRepository.getStoredScreenCode()
        if (screenCode.isNullOrBlank()) {
            _navigateToPairing.value = true
            return
        }
        if (initializedScreenCode == screenCode) return
        initializedScreenCode = screenCode

        // INSTANT OFFLINE LAUNCH: Immediately load local cached playlist from Room DB and disk
        // Content starts playing in < 1 second on cold start without waiting for Wi-Fi connection
        viewModelScope.launch(Dispatchers.IO) {
            try {
                val offlineResult = contentRepository.offlineContent(screenCode)
                if (offlineResult is com.annapoorna.signage.player.core.common.Resource.Success) {
                    val data = offlineResult.data
                    if (data is com.annapoorna.signage.player.data.repository.ContentFetchResult.OfflineCached) {
                        val cachedPlaylist = data.playlist
                        if (cachedPlaylist != null && cachedPlaylist.items.isNotEmpty()) {
                            kotlinx.coroutines.withContext(Dispatchers.Main) {
                                if (currentPlaylist == null && (stateMachine.currentState is PlaybackState.Initializing || stateMachine.currentState is PlaybackState.Idle)) {
                                    android.util.Log.i("PlayerViewModel", "Instant startup: loaded offline cached playlist with ${cachedPlaylist.items.size} items")
                                    val config = data.config
                                    _screenConfig.value = config
                                    stateMachine.setAudio(config.audioEnabled, config.volume)
                                    exoPlayerManager.setVolume(!config.audioEnabled, config.volume)
                                    currentPlaylistId = cachedPlaylist.id
                                    currentPlaylist = cachedPlaylist
                                    stateMachine.setPlaylist(cachedPlaylist)
                                }
                            }
                        }
                    }
                }
            } catch (e: Exception) {
                android.util.Log.w("PlayerViewModel", "Instant offline startup fallback notice", e)
            }
        }

        syncManager.startSync(screenCode)
        if (!watchingNetwork) {
            connectivity.registerDefaultNetworkCallback(networkCallback)
            watchingNetwork = true
        }
        liveReportJob?.cancel()
        liveReportJob = viewModelScope.launch(Dispatchers.Main) {
            while (true) {
                val state = stateMachine.currentState
                val index = when (state) {
                    is PlaybackState.PlayingVideo -> state.itemIndex
                    is PlaybackState.PlayingImage -> state.itemIndex
                    else -> null
                }
                val isVideo = state is PlaybackState.PlayingVideo
                val item = stateMachine.getCurrentItem()
                val position = if (isVideo) (exoPlayerManager.player?.currentPosition ?: 0L) / 1000.0 + (item?.trimStart ?: 0f)
                    else (android.os.SystemClock.elapsedRealtime() - itemStartedAt).coerceAtLeast(0L) / 1000.0
                val version = currentPlaylist?.version
                if (!version.isNullOrBlank()) contentRepository.reportLiveState(
                    screenCode, version, if (index != null) "playing" else if (state is PlaybackState.Standby) "standby" else "idle",
                    index, position, isVideo && exoPlayerManager.player?.isPlaying != true
                )
                delay(5000)
            }
        }
    }

    private fun handleStateTransition(state: PlaybackState) {
        imageTimerJob?.cancel()
        itemStartedAt = android.os.SystemClock.elapsedRealtime()

        when (state) {
            is PlaybackState.PlayingImage -> {
                playingVideo = null
                exoPlayerManager.stop()
                imageTimerJob = viewModelScope.launch(Dispatchers.Main) {
                    delay(state.durationMillis)
                    stateMachine.onMediaEnded()
                }
                syncManager.performHeartbeat("playing", currentPlaylistId, state.item.mediaId)
            }
            is PlaybackState.PlayingVideo -> {
                val previous = playingVideo
                val item = state.item
                playingVideo = item
                val cacheAdded = previous?.localUri == null && item.localUri != null
                if (previous != null && previous.id == item.id && previous.mediaId == item.mediaId &&
                    previous.remoteUrl == item.remoteUrl && previous.trimStart == item.trimStart &&
                    previous.trimEnd == item.trimEnd && previous.durationSeconds == item.durationSeconds &&
                    (previous.localUri == item.localUri || cacheAdded)
                ) {
                    exoPlayerManager.setVolume(state.isMuted, state.volume)
                    exoPlayerManager.player?.repeatMode = if (state.loopSingle) androidx.media3.common.Player.REPEAT_MODE_ONE
                        else androidx.media3.common.Player.REPEAT_MODE_OFF
                    if (cacheAdded) exoPlayerManager.offerSavedCopy(item.localUri)
                } else {
                    val resumePosition = if (previous?.id == item.id && previous.mediaId == item.mediaId &&
                        previous.remoteUrl == item.remoteUrl && previous.trimStart == item.trimStart)
                        exoPlayerManager.player?.currentPosition ?: 0L else 0L
                    exoPlayerManager.playVideo(
                        item = state.item,
                        isMuted = state.isMuted,
                        volumePercent = state.volume,
                        loopSingle = state.loopSingle,
                        startPositionMs = resumePosition
                    )
                }
                syncManager.performHeartbeat("playing", currentPlaylistId, state.item.mediaId)
            }
            is PlaybackState.Standby -> {
                playingVideo = null
                exoPlayerManager.stop()
                syncManager.performHeartbeat("standby", null, null)
            }
            is PlaybackState.EmptyPlaylist, is PlaybackState.Disabled -> {
                playingVideo = null
                exoPlayerManager.stop()
                syncManager.performHeartbeat("idle", null, null)
            }
            is PlaybackState.Error -> {
                playingVideo = null
                exoPlayerManager.stop()
                if (state.willRetry) {
                    imageTimerJob = viewModelScope.launch(Dispatchers.Main) {
                        delay(5000)
                        stateMachine.advanceToNext()
                    }
                }
            }
            else -> {}
        }
    }

    fun onClearedNavigation() {
        _navigateToPairing.value = false
    }

    fun resetForPairing() {
        initializedScreenCode = null
        syncManager.stopSync()
        if (watchingNetwork) {
            connectivity.unregisterNetworkCallback(networkCallback)
            watchingNetwork = false
        }
        liveReportJob?.cancel()
        imageTimerJob?.cancel()
        playingVideo = null
        currentPlaylist = null
        currentPlaylistId = null
        exoPlayerManager.stop()
        stateMachine.reset()
    }

    fun cleanup() {
        imageTimerJob?.cancel()
        itemStartedAt = android.os.SystemClock.elapsedRealtime()
        liveReportJob?.cancel()
        syncManager.stopSync()
        if (watchingNetwork) {
            connectivity.unregisterNetworkCallback(networkCallback)
            watchingNetwork = false
        }
        exoPlayerManager.release()
    }

    override fun onCleared() {
        super.onCleared()
        cleanup()
    }
}
