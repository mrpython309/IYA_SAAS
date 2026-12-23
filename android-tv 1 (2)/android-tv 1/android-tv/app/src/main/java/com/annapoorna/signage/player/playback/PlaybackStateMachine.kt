package com.annapoorna.signage.player.playback

import com.annapoorna.signage.player.domain.model.PlaylistItemModel
import com.annapoorna.signage.player.domain.model.PlaylistModel

sealed class PlaybackState {
    object Idle : PlaybackState()
    object Initializing : PlaybackState()
    object EmptyPlaylist : PlaybackState()
    data class Disabled(val reason: String) : PlaybackState()
    data class Standby(val reason: String = "Display sleeping according to schedule") : PlaybackState()
    data class PlayingImage(
        val item: PlaylistItemModel,
        val durationMillis: Long,
        val itemIndex: Int,
        val totalItems: Int
    ) : PlaybackState()
    data class PlayingVideo(
        val item: PlaylistItemModel,
        val isMuted: Boolean,
        val volume: Int = 100,
        val loopSingle: Boolean,
        val itemIndex: Int,
        val totalItems: Int
    ) : PlaybackState()
    data class Error(val message: String, val willRetry: Boolean = true) : PlaybackState()
}

class PlaybackStateMachine(
    private val onStateChanged: (PlaybackState) -> Unit,
    private val onItemCompleted: (item: PlaylistItemModel) -> Unit,
    initialAudioEnabled: Boolean = true,
    initialVolumePercent: Int = 100
) {
    private var playlist: PlaylistModel? = null
    private var currentIndex: Int = 0
    private var consecutiveErrors: Int = 0
    private var audioEnabled: Boolean = initialAudioEnabled
    private var volumePercent: Int = initialVolumePercent.coerceIn(0, 100)

    var currentState: PlaybackState = PlaybackState.Idle
        private set(value) {
            field = value
            onStateChanged(value)
        }

    fun setAudio(enabled: Boolean, volume: Int) {
        val newMuted = !enabled
        val newVol = volume.coerceIn(0, 100)
        if (audioEnabled == enabled && volumePercent == newVol) {
            return
        }
        audioEnabled = enabled
        volumePercent = newVol
        val state = currentState
        if (state is PlaybackState.PlayingVideo) {
            currentState = state.copy(isMuted = newMuted, volume = newVol)
        }
    }

    fun setAudioEnabled(enabled: Boolean) {
        setAudio(enabled, volumePercent)
    }

    fun setStandby(reason: String) {
        currentState = PlaybackState.Standby(reason)
    }

    fun setPlaylist(newPlaylist: PlaylistModel?) {
        val previous = playlist
        val currentId = getCurrentItem()?.id
        currentIndex = if (previous?.id == newPlaylist?.id && previous?.version == newPlaylist?.version)
            newPlaylist?.items?.indexOfFirst { it.id == currentId }?.coerceAtLeast(0) ?: 0
        else 0
        playlist = newPlaylist
        consecutiveErrors = 0
        if (newPlaylist == null || newPlaylist.items.isEmpty()) {
            currentIndex = 0
            currentState = PlaybackState.EmptyPlaylist
            return
        }

        // If current index is out of bounds, reset to 0
        if (currentIndex >= newPlaylist.items.size) {
            currentIndex = 0
        }
        playCurrentItem()
    }

    fun playCurrentItem() {
        val currentPlaylist = playlist ?: run {
            currentState = PlaybackState.EmptyPlaylist
            return
        }

        if (currentPlaylist.items.isEmpty()) {
            currentState = PlaybackState.EmptyPlaylist
            return
        }

        val item = currentPlaylist.items[currentIndex]
        val loopSingle = currentPlaylist.items.size == 1

        if (item.isVideo) {
            currentState = PlaybackState.PlayingVideo(
                item = item,
                isMuted = !audioEnabled,
                volume = volumePercent,
                loopSingle = loopSingle,
                itemIndex = currentIndex,
                totalItems = currentPlaylist.items.size
            )
        } else {
            val durationMs = (item.durationSeconds * 1000).toLong()
            currentState = PlaybackState.PlayingImage(
                item = item,
                durationMillis = durationMs,
                itemIndex = currentIndex,
                totalItems = currentPlaylist.items.size
            )
        }
    }

    fun onMediaEnded() {
        val items = playlist?.items ?: return
        if (items.isEmpty()) return

        val completedItem = items[currentIndex]
        onItemCompleted(completedItem)

        consecutiveErrors = 0
        advanceToNext()
    }

    fun advanceToNext() {
        val items = playlist?.items ?: return
        if (items.isEmpty()) {
            currentState = PlaybackState.EmptyPlaylist
            return
        }

        currentIndex = (currentIndex + 1) % items.size
        playCurrentItem()
    }

    fun previous() {
        val items = playlist?.items ?: return
        if (items.isEmpty()) return

        currentIndex = if (currentIndex - 1 < 0) items.size - 1 else currentIndex - 1
        playCurrentItem()
    }

    fun onMediaError(errorMessage: String) {
        consecutiveErrors++
        val items = playlist?.items ?: emptyList()

        if (consecutiveErrors >= items.size && items.isNotEmpty()) {
            currentState = PlaybackState.Error("All items in playlist failed to play: $errorMessage", willRetry = true)
        } else {
            // Skip the failed item to prevent stalling playback
            advanceToNext()
        }
    }

    fun setDisabled(reason: String) {
        currentState = PlaybackState.Disabled(reason)
    }

    fun getCurrentItem(): PlaylistItemModel? {
        val items = playlist?.items ?: return null
        return items.getOrNull(currentIndex)
    }

    fun reset() {
        playlist = null
        currentIndex = 0
        consecutiveErrors = 0
        currentState = PlaybackState.Idle
    }
}
