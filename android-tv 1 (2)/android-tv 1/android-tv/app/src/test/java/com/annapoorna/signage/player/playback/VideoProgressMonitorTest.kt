package com.annapoorna.signage.player.playback

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class VideoProgressMonitorTest {
    @Test fun discardedVideoFramesTriggerEarlyRecovery() {
        val monitor = VideoProgressMonitor()
        assertFalse(monitor.framesStalled(1000, 12, 0, 100, 24f))
        assertFalse(monitor.framesStalled(6999, 12, 2, 6099, 24f))
        assertTrue(monitor.framesStalled(7000, 12, 3, 6100, 24f))
    }

    @Test fun shortIntentionalHoldWithMovingClockDoesNotTriggerEarlyRecovery() {
        val monitor = VideoProgressMonitor()
        for (second in 0..12) {
            assertFalse(monitor.framesStalled(second * 1000L, 15, 0, second * 1000L, 24f))
        }
        assertFalse(monitor.framesStalled(13000, 16, 0, 13000, 24f))
    }
    @Test fun advancingOrLoopingFramesStayHealthy() {
        val monitor = VideoProgressMonitor()
        for (second in 0..1800) {
            assertFalse(monitor.stalled(second * 1000L, (second % 10).toLong(), 20000))
        }
    }

    @Test fun frameFreezeTriggersAtDeadline() {
        val monitor = VideoProgressMonitor()
        assertFalse(monitor.stalled(1000, 42, 20000))
        assertFalse(monitor.stalled(20999, 42, 20000))
        assertTrue(monitor.stalled(21000, 42, 20000))
    }

    @Test fun suspendedPlaybackResetsBufferingDeadline() {
        val monitor = VideoProgressMonitor()
        assertFalse(monitor.stalled(0, -1, 30000))
        assertFalse(monitor.stalled(20000, null, 30000))
        assertFalse(monitor.stalled(90000, -1, 30000))
        assertTrue(monitor.stalled(120000, -1, 30000))
        assertFalse(monitor.stalled(121000, 1, 20000))
    }
}
