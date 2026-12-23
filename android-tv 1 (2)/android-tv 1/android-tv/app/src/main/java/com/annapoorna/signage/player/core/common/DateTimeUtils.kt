package com.annapoorna.signage.player.core.common

import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.TimeZone

object DateTimeUtils {
    private val iso8601Format = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ssXXX", Locale.US).apply {
        timeZone = TimeZone.getTimeZone(Constants.TIMEZONE_DEFAULT)
    }

    private val fallbackFormat = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss.SSSSSS'Z'", Locale.US).apply {
        timeZone = TimeZone.getTimeZone("UTC")
    }

    fun parseIso8601(timestamp: String?): Date? {
        if (timestamp.isNullOrBlank()) return null
        return try {
            iso8601Format.parse(timestamp)
        } catch (e: Exception) {
            try {
                fallbackFormat.parse(timestamp)
            } catch (e2: Exception) {
                null
            }
        }
    }

    fun formatIso8601(date: Date = Date()): String {
        return iso8601Format.format(date)
    }

    fun isDatePast(dateStr: String?): Boolean {
        val date = parseIso8601(dateStr) ?: return false
        return date.before(Date())
    }
}
