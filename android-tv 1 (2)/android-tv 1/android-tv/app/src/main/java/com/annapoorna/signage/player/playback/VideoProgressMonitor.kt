package com.annapoorna.signage.player.playback

/** Use frame output for moving video and the media clock when frame cadence is unknown. */
internal class VideoProgressMonitor {
    private var previous: Long? = null
    private var lastProgressMs = 0L
    private var lastDiscarded = 0
    private var lastPosition = 0L
    private var lastClockProgressMs = 0L

    fun framesStalled(nowMs: Long, frames: Long, discarded: Int, positionMs: Long, frameRate: Float): Boolean {
        if (frames != previous) lastDiscarded = discarded
        if (previous == null || positionMs != lastPosition) lastClockProgressMs = nowMs
        lastPosition = positionMs
        // A variable-frame-rate menu may legitimately hold a still while audio continues.
        val outputLost = discarded > lastDiscarded || nowMs - lastClockProgressMs >= 6000L
        return stalled(nowMs, frames, if (frameRate >= 5f && outputLost) 6000L else 20000L)
    }

    fun stalled(nowMs: Long, progress: Long?, timeoutMs: Long): Boolean {
        if (progress == null || progress != previous) lastProgressMs = nowMs
        previous = progress
        return progress != null && nowMs - lastProgressMs >= timeoutMs
    }
}
