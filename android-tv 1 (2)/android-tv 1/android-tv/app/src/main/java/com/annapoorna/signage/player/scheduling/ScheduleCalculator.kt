package com.annapoorna.signage.player.scheduling

import com.annapoorna.signage.player.core.common.DateTimeUtils
import java.util.Date

object ScheduleCalculator {

    /**
     * Checks if current schedule window has expired.
     */
    fun isScheduleActive(activeUntil: String?): Boolean {
        if (activeUntil.isNullOrBlank()) return true // Always active if no boundary specified
        val end = DateTimeUtils.parseIso8601(activeUntil) ?: return true
        return Date().before(end)
    }

    /**
     * Calculates the milliseconds until the current schedule boundary expires.
     * Returns 0 if already expired, or Long.MAX_VALUE if indefinite.
     */
    fun millisUntilExpiry(activeUntil: String?): Long {
        if (activeUntil.isNullOrBlank()) return Long.MAX_VALUE
        val end = DateTimeUtils.parseIso8601(activeUntil) ?: return Long.MAX_VALUE
        val diff = end.time - System.currentTimeMillis()
        return if (diff > 0) diff else 0L
    }
}
