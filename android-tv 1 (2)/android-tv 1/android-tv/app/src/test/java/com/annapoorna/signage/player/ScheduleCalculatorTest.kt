package com.annapoorna.signage.player

import com.annapoorna.signage.player.core.common.DateTimeUtils
import com.annapoorna.signage.player.scheduling.ScheduleCalculator
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test
import java.util.Date

class ScheduleCalculatorTest {

    @Test
    fun `null or blank activeUntil is considered indefinitely active`() {
        assertTrue(ScheduleCalculator.isScheduleActive(null))
        assertTrue(ScheduleCalculator.isScheduleActive(""))
        assertTrue(ScheduleCalculator.isScheduleActive("   "))
        assertEquals(Long.MAX_VALUE, ScheduleCalculator.millisUntilExpiry(null))
    }

    @Test
    fun `future activeUntil is active and returns positive delay`() {
        val futureTime = Date(System.currentTimeMillis() + 60_000) // 1 minute in future
        val isoStr = DateTimeUtils.formatIso8601(futureTime)

        assertTrue(ScheduleCalculator.isScheduleActive(isoStr))
        val millis = ScheduleCalculator.millisUntilExpiry(isoStr)
        assertTrue("Remaining millis must be positive and near 60000", millis in 55_000..65_000)
    }

    @Test
    fun `past activeUntil is inactive and returns 0 delay`() {
        val pastTime = Date(System.currentTimeMillis() - 60_000) // 1 minute in past
        val isoStr = DateTimeUtils.formatIso8601(pastTime)

        assertFalse(ScheduleCalculator.isScheduleActive(isoStr))
        assertEquals(0L, ScheduleCalculator.millisUntilExpiry(isoStr))
    }
}
