package com.annapoorna.signage.player.playback

import android.content.Context
import android.media.AudioManager
import android.net.Uri
import android.os.Build
import android.os.Handler
import android.os.Looper
import android.os.SystemClock
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import kotlinx.coroutines.delay
import android.util.Log
import androidx.annotation.OptIn
import androidx.media3.common.AudioAttributes
import androidx.media3.common.C
import androidx.media3.common.MediaItem
import androidx.media3.common.PlaybackException
import androidx.media3.common.Player
import androidx.media3.common.util.UnstableApi
import androidx.media3.exoplayer.DefaultLoadControl
import androidx.media3.exoplayer.DefaultRenderersFactory
import androidx.media3.exoplayer.ExoPlayer
import androidx.media3.exoplayer.audio.AudioSink
import androidx.media3.exoplayer.audio.DefaultAudioSink
import androidx.media3.exoplayer.audio.DefaultAudioTrackBufferSizeProvider
import com.annapoorna.signage.player.domain.model.PlaylistItemModel
import java.io.File
import kotlin.math.abs

class ExoPlayerManager(
    private val context: Context,
    private val onPlaybackEnded: () -> Unit,
    private val onPlaybackError: (String) -> Unit,
    private val serverUrlProvider: () -> String = { "" }
) {
    private val tag = "ExoPlayerManager"
    private val mainHandler = Handler(Looper.getMainLooper())
    private val audioManager = context.getSystemService(Context.AUDIO_SERVICE) as? AudioManager
    var player: ExoPlayer? by mutableStateOf(null)
        private set
    var useTextureSurface by mutableStateOf(false)
        private set
    private var retriedStall = false
    private var pendingLocalFile: File? = null
    private val diagnostics = context.getSharedPreferences("video_recovery", Context.MODE_PRIVATE)
    val lastVideoRecovery: String?
        get() = diagnostics.getString("last_event", null)

    private var currentIsMuted: Boolean = false
    private var currentVolumePercent: Int = 100

    init {
        ensureSystemStreamUnmuted()
        initializePlayer()
    }

    /**
     * One-time check at initialization to make sure the Android OS hardware/system volume
     * (STREAM_MUSIC) is not muted or set to zero. This avoids continuous AudioFlinger resets during playback.
     */
    private fun ensureSystemStreamUnmuted() {
        audioManager?.let { am ->
            try {
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                    am.adjustStreamVolume(AudioManager.STREAM_MUSIC, AudioManager.ADJUST_UNMUTE, 0)
                }
                val curVol = am.getStreamVolume(AudioManager.STREAM_MUSIC)
                val maxVol = am.getStreamMaxVolume(AudioManager.STREAM_MUSIC)
                if (maxVol > 0 && curVol < (maxVol * 0.7f).toInt()) {
                    am.setStreamVolume(AudioManager.STREAM_MUSIC, (maxVol * 0.9).toInt().coerceAtLeast(1), 0)
                }
            } catch (e: Exception) {
                Log.w(tag, "Could not initialize system stream volume", e)
            }
        }
    }

    @OptIn(markerClass = [UnstableApi::class])
    private fun initializePlayer() {
        val renderersFactory = DefaultRenderersFactory(context).apply {
            setEnableDecoderFallback(true) // Software decoder fallback if hardware MediaCodec fails
        }

        val audioAttributes = AudioAttributes.Builder()
            .setUsage(C.USAGE_MEDIA)
            .setContentType(C.AUDIO_CONTENT_TYPE_MOVIE)
            .build()

        // High-performance, low-latency buffer tuning for digital signage:
        // Starts playback in 500ms and reduces memory allocations on budget TV hardware
        val loadControl = DefaultLoadControl.Builder()
            .setBufferDurationsMs(
                /* minBufferMs = */ 1500,
                /* maxBufferMs = */ 5000,
                /* bufferForPlaybackMs = */ 500,
                /* bufferForPlaybackAfterRebufferMs = */ 1000
            )
            .setPrioritizeTimeOverSizeThresholds(true)
            .build()

        player = ExoPlayer.Builder(context, renderersFactory)
            .setAudioAttributes(audioAttributes, true) // Request OS audio focus so Android TV routes sound to output speakers
            .setLoadControl(loadControl)
            .setWakeMode(C.WAKE_MODE_LOCAL)
            .build()
            .apply {
                playWhenReady = true
                volume = if (currentIsMuted) 0f else (currentVolumePercent.coerceIn(0, 100) / 100f)
                addListener(object : Player.Listener {
                    override fun onMediaItemTransition(mediaItem: MediaItem?, reason: Int) {
                        if (reason == Player.MEDIA_ITEM_TRANSITION_REASON_REPEAT && pendingLocalFile != null) {
                            val current = this@apply
                            mainHandler.post {
                                if (player === current && current.currentMediaItem === mediaItem) {
                                    switchToSavedCopy(current)
                                }
                            }
                        }
                    }

                    override fun onPlaybackStateChanged(playbackState: Int) {
                        when (playbackState) {
                            Player.STATE_ENDED -> {
                                Log.d(tag, "ExoPlayer completed video item")
                                onPlaybackEnded()
                            }
                            Player.STATE_READY -> {
                                val targetVol = if (currentIsMuted) 0f else (currentVolumePercent.coerceIn(0, 100) / 100f)
                                if (abs(volume - targetVol) > 0.01f) {
                                    volume = targetVol
                                }
                                Log.d(tag, "ExoPlayer ready to play (volume=$volume, isMuted=$currentIsMuted)")
                            }
                            Player.STATE_BUFFERING -> {
                                Log.d(tag, "ExoPlayer buffering...")
                            }
                            Player.STATE_IDLE -> {}
                        }
                    }

                    override fun onPlayerError(error: PlaybackException) {
                        Log.e(tag, "ExoPlayer playback error: ${error.errorCodeName} - ${error.message}", error)
                        if (error.errorCode in 2000..2999 && switchToSavedCopy(this@apply)) return
                        if (error.errorCode == PlaybackException.ERROR_CODE_DECODING_FAILED ||
                            error.errorCode == PlaybackException.ERROR_CODE_DECODER_INIT_FAILED ||
                            error.errorCode == PlaybackException.ERROR_CODE_AUDIO_TRACK_INIT_FAILED ||
                            error.errorCode == PlaybackException.ERROR_CODE_AUDIO_TRACK_WRITE_FAILED
                        ) {
                            Log.w(tag, "MediaCodec decoder or audio track failed; resetting player instance")
                            try {
                                stop()
                                release()
                                initializePlayer()
                            } catch (e: Exception) {
                                Log.e(tag, "Error resetting player after decoder error", e)
                            }
                        }
                        onPlaybackError(error.localizedMessage ?: "Video decode error")
                    }
                })
            }
    }

    fun playVideo(item: PlaylistItemModel, isMuted: Boolean, volumePercent: Int = 100, loopSingle: Boolean, startPositionMs: Long = 0L) {
        if (Looper.myLooper() != Looper.getMainLooper()) {
            mainHandler.post {
                playVideo(item, isMuted, volumePercent, loopSingle, startPositionMs)
            }
            return
        }

        retriedStall = false
        pendingLocalFile = null
        setVolume(isMuted, volumePercent)

        val p = player ?: return
        p.repeatMode = if (loopSingle) Player.REPEAT_MODE_ONE else Player.REPEAT_MODE_OFF

        val localFile = item.localUri?.let { File(it) }
        val uri = if (localFile != null && localFile.exists() && localFile.length() > 0) {
            Uri.fromFile(localFile)
        } else {
            val serverUrl = com.annapoorna.signage.player.core.network.NetworkClient.sanitizeServerUrl(serverUrlProvider())
            val raw = item.remoteUrl
            val fullUrl = if (raw.startsWith("http://", ignoreCase = true) || raw.startsWith("https://", ignoreCase = true)) {
                raw
            } else {
                val base = serverUrl.trimEnd('/')
                val path = if (raw.startsWith("/")) raw else "/$raw"
                "$base$path"
            }
            val sanitized = if (com.annapoorna.signage.player.core.network.NetworkClient.isEmulator()) {
                fullUrl.replace("://127.0.0.1", "://10.0.2.2").replace("://localhost", "://10.0.2.2")
            } else {
                fullUrl
            }
            Uri.parse(sanitized)
        }

        val mediaItemBuilder = MediaItem.Builder().setUri(uri)

        // Handle video trim start / end configuration
        if (item.durationSeconds > 0 || item.trimStart != null || item.trimEnd != null) {
            val clippingConfig = MediaItem.ClippingConfiguration.Builder().apply {
                item.trimStart?.let { setStartPositionMs((it * 1000).toLong()) }
                val start = item.trimStart ?: 0f
                val durationEnd = if (item.durationSeconds > 0) start + item.durationSeconds else null
                val end = listOfNotNull(item.trimEnd, durationEnd).minOrNull()
                end?.let { setEndPositionMs((it * 1000).toLong()) }
            }.build()
            mediaItemBuilder.setClippingConfiguration(clippingConfig)
        }

        val mediaItem = mediaItemBuilder.build()
        p.setMediaItem(mediaItem, startPositionMs.coerceAtLeast(0L))
        p.prepare()
        p.play()
    }

    /** A finished download can take over at a loop boundary or when the stream is buffering. */
    @OptIn(markerClass = [UnstableApi::class])
    fun offerSavedCopy(path: String?) {
        val current = player ?: return
        val activeUri = current.currentMediaItem?.localConfiguration?.uri
        if (activeUri?.scheme != "https" && activeUri?.scheme != "http") return
        pendingLocalFile = path?.let(::File)
        if (current.playbackState == Player.STATE_BUFFERING) switchToSavedCopy(current)
    }

    private fun switchToSavedCopy(current: ExoPlayer): Boolean {
        val file = pendingLocalFile ?: return false
        pendingLocalFile = null
        val item = current.currentMediaItem ?: return false
        if (!file.isFile || file.length() == 0L) return false
        val position = current.currentPosition.coerceAtLeast(0L)
        current.setMediaItem(item.buildUpon().setUri(Uri.fromFile(file)).build(), position)
        current.prepare()
        return true
    }

    /**
     * Updates playback volume smoothly in software via ExoPlayer without touching
     * hardware stream volume mid-playback, preventing audio dropouts, clicks, or resets.
     */
    fun setVolume(isMuted: Boolean, volumePercent: Int) {
        if (Looper.myLooper() != Looper.getMainLooper()) {
            mainHandler.post { setVolume(isMuted, volumePercent) }
            return
        }
        val safeVol = volumePercent.coerceIn(0, 100)
        currentIsMuted = isMuted
        currentVolumePercent = safeVol

        val targetVolume = if (isMuted) 0f else (safeVol / 100f)

        val p = player ?: return
        p.volume = targetVolume

        // Ensure system stream is unmuted if media sound is enabled
        if (!isMuted && targetVolume > 0f) {
            audioManager?.let { am ->
                try {
                    val cur = am.getStreamVolume(AudioManager.STREAM_MUSIC)
                    if (cur == 0) {
                        val max = am.getStreamMaxVolume(AudioManager.STREAM_MUSIC)
                        am.setStreamVolume(AudioManager.STREAM_MUSIC, (max * 0.9).toInt().coerceAtLeast(1), 0)
                    }
                } catch (_: Exception) {}
            }
        }

        Log.d(tag, "ExoPlayer volume updated: isMuted=$isMuted, volumePercent=$currentVolumePercent -> player.volume=$targetVolume")
    }

    /** Called only while the video screen is resumed and this player is attached. */
    @OptIn(markerClass = [UnstableApi::class])
    suspend fun monitorVideo(expected: ExoPlayer) {
        var monitor = VideoProgressMonitor()
        var observedMedia = expected.currentMediaItem
        var wasBuffering = false
        var bufferingSince = 0L
        while (player === expected) {
            delay(1000)
            if (player !== expected) return
            val state = expected.playbackState
            val buffering = state == Player.STATE_BUFFERING
            val active = expected.playWhenReady && expected.playbackSuppressionReason == Player.PLAYBACK_SUPPRESSION_REASON_NONE
            val now = SystemClock.elapsedRealtime()
            if (observedMedia !== expected.currentMediaItem || wasBuffering != buffering || !active) {
                observedMedia = expected.currentMediaItem
                monitor = VideoProgressMonitor()
                bufferingSince = now
            }
            wasBuffering = buffering
            if (!active) continue
            if (buffering && switchToSavedCopy(expected)) continue
            val counters = expected.videoDecoderCounters
            counters?.ensureUpdated()
            val frameRate = expected.videoFormat?.frameRate ?: 0f
            val stalled = when {
                buffering -> monitor.stalled(now, expected.bufferedPosition, 10000L) || now - bufferingSince >= 30000L
                state != Player.STATE_READY -> monitor.stalled(now, null, 20000L)
                counters != null && frameRate >= 1f -> monitor.framesStalled(
                    now, counters.renderedOutputBufferCount.toLong(),
                    counters.skippedOutputBufferCount + counters.droppedBufferCount, expected.currentPosition, frameRate
                )
                else -> monitor.stalled(now, expected.currentPosition, 10000L)
            }
            if (!stalled) continue
            val media = expected.currentMediaItem ?: return
            val position = expected.currentPosition.coerceAtLeast(0L)
            val reason = if (buffering) "buffering timeout" else "video progress timeout"
            val action = if (retriedStall) "playlist error recovery" else "restarting video"
            val time = java.text.DateFormat.getDateTimeInstance().format(java.util.Date())
            diagnostics.edit().putString("last_event", "$time · $reason · $action").apply()
            Log.w(tag, "Video stalled: state=$state position=$position frames=${counters?.renderedOutputBufferCount} texture=$useTextureSurface retried=$retriedStall")
            if (retriedStall) {
                onPlaybackError("Video stopped progressing after recovery")
            } else {
                retriedStall = true
                val repeat = expected.repeatMode
                release()
                if (!buffering) useTextureSurface = !useTextureSurface
                initializePlayer()
                player?.apply {
                    repeatMode = repeat
                    setMediaItem(media, position)
                    prepare()
                    play()
                }
            }
            return
        }
    }

    fun isPlayerActive(): Boolean {
        val p = player ?: return false
        val state = p.playbackState
        return (state == Player.STATE_READY || state == Player.STATE_BUFFERING) && p.playWhenReady
    }

    fun pause() {
        if (Looper.myLooper() != Looper.getMainLooper()) {
            mainHandler.post { pause() }
            return
        }
        player?.pause()
    }

    fun resume() {
        if (Looper.myLooper() != Looper.getMainLooper()) {
            mainHandler.post { resume() }
            return
        }
        player?.play()
    }

    fun stop() {
        if (Looper.myLooper() != Looper.getMainLooper()) {
            mainHandler.post { stop() }
            return
        }
        pendingLocalFile = null
        player?.stop()
        player?.clearMediaItems()
    }

    fun release() {
        if (Looper.myLooper() != Looper.getMainLooper()) {
            mainHandler.post { release() }
            return
        }
        try {
            player?.stop()
            player?.release()
        } catch (e: Exception) {
            Log.e(tag, "Error releasing ExoPlayer", e)
        } finally {
            player = null
        }
    }
}
