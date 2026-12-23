package com.annapoorna.signage.player

import android.content.SharedPreferences
import com.annapoorna.signage.player.core.common.Constants
import com.annapoorna.signage.player.core.security.SecureStorage
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertThrows
import org.junit.Assert.assertTrue
import org.junit.Test

class SecureStorageTest {
    @Test
    fun `old deployment is replaced and its pairing credentials are removed`() {
        val prefs = MemoryPreferences(mutableMapOf(
            Constants.KEY_SERVER_URL to "https://previous-deployment.example/",
            Constants.KEY_AUTH_TOKEN to "old-server-token",
            Constants.KEY_SCREEN_CODE to "OLD-SCREEN",
            Constants.KEY_SCREEN_NAME to "Old screen"
        ))

        val storage = SecureStorage(prefs)

        assertEquals(BuildConfig.DEFAULT_SERVER_URL, storage.getServerUrl())
        assertEquals(BuildConfig.DEFAULT_SERVER_URL, prefs.getString(Constants.KEY_SERVER_URL, null))
        assertNull(storage.getAuthToken())
        assertNull(storage.getScreenCode())
        assertNull(storage.getScreenName())
        assertFalse(storage.isPaired())
    }

    @Test
    fun `same server without trailing slash preserves pairing credentials`() {
        val prefs = MemoryPreferences(mutableMapOf(
            Constants.KEY_SERVER_URL to BuildConfig.DEFAULT_SERVER_URL.trimEnd('/'),
            Constants.KEY_AUTH_TOKEN to "same-server-token",
            Constants.KEY_SCREEN_CODE to "CURRENT-SCREEN",
            Constants.KEY_SCREEN_NAME to "Current screen"
        ))

        val storage = SecureStorage(prefs)

        assertEquals(BuildConfig.DEFAULT_SERVER_URL, storage.getServerUrl())
        assertEquals("same-server-token", storage.getAuthToken())
        assertEquals("CURRENT-SCREEN", storage.getScreenCode())
        assertEquals("Current screen", storage.getScreenName())
        assertTrue(storage.isPaired())
    }

    @Test
    fun `fresh install uses configured server and remains unpaired`() {
        val prefs = MemoryPreferences()

        val storage = SecureStorage(prefs)

        assertEquals(BuildConfig.DEFAULT_SERVER_URL, storage.getServerUrl())
        assertEquals(BuildConfig.DEFAULT_SERVER_URL, prefs.getString(Constants.KEY_SERVER_URL, null))
        assertFalse(storage.isPaired())
    }

    @Test
    fun `saved stale URL cannot redirect app away from configured server`() {
        val prefs = MemoryPreferences()
        val storage = SecureStorage(prefs)

        assertThrows(IllegalArgumentException::class.java) {
            storage.saveServerUrl("https://previous-deployment.example/")
        }

        assertEquals(BuildConfig.DEFAULT_SERVER_URL, storage.getServerUrl())
        assertEquals(BuildConfig.DEFAULT_SERVER_URL, prefs.getString(Constants.KEY_SERVER_URL, null))
    }

    @Test
    fun `saving normalized configured server preserves active pairing`() {
        val storage = SecureStorage(MemoryPreferences())
        storage.saveAuthToken("current-token")
        storage.saveScreenCode("CURRENT-SCREEN")

        storage.saveServerUrl("  ${BuildConfig.DEFAULT_SERVER_URL.trimEnd('/')}  ")

        assertEquals(BuildConfig.DEFAULT_SERVER_URL, storage.getServerUrl())
        assertEquals("current-token", storage.getAuthToken())
        assertTrue(storage.isPaired())
    }

    private class MemoryPreferences(
        private val values: MutableMap<String, Any?> = mutableMapOf()
    ) : SharedPreferences {
        override fun getAll(): MutableMap<String, *> = values.toMutableMap()
        override fun getString(key: String, defValue: String?): String? = values[key] as? String ?: defValue
        override fun getStringSet(key: String, defValues: MutableSet<String>?): MutableSet<String>? =
            (values[key] as? Set<*>)?.filterIsInstance<String>()?.toMutableSet() ?: defValues
        override fun getInt(key: String, defValue: Int): Int = values[key] as? Int ?: defValue
        override fun getLong(key: String, defValue: Long): Long = values[key] as? Long ?: defValue
        override fun getFloat(key: String, defValue: Float): Float = values[key] as? Float ?: defValue
        override fun getBoolean(key: String, defValue: Boolean): Boolean = values[key] as? Boolean ?: defValue
        override fun contains(key: String): Boolean = values.containsKey(key)
        override fun registerOnSharedPreferenceChangeListener(listener: SharedPreferences.OnSharedPreferenceChangeListener) = Unit
        override fun unregisterOnSharedPreferenceChangeListener(listener: SharedPreferences.OnSharedPreferenceChangeListener) = Unit

        override fun edit(): SharedPreferences.Editor = object : SharedPreferences.Editor {
            private val updates = mutableMapOf<String, Any?>()
            private var clearRequested = false

            override fun putString(key: String, value: String?): SharedPreferences.Editor = apply { updates[key] = value }
            override fun putStringSet(key: String, values: MutableSet<String>?): SharedPreferences.Editor = apply {
                updates[key] = values?.toSet()
            }
            override fun putInt(key: String, value: Int): SharedPreferences.Editor = apply { updates[key] = value }
            override fun putLong(key: String, value: Long): SharedPreferences.Editor = apply { updates[key] = value }
            override fun putFloat(key: String, value: Float): SharedPreferences.Editor = apply { updates[key] = value }
            override fun putBoolean(key: String, value: Boolean): SharedPreferences.Editor = apply { updates[key] = value }
            override fun remove(key: String): SharedPreferences.Editor = apply { updates[key] = null }
            override fun clear(): SharedPreferences.Editor = apply { clearRequested = true }
            override fun commit(): Boolean {
                apply()
                return true
            }
            override fun apply() {
                if (clearRequested) values.clear()
                updates.forEach { (key, value) ->
                    if (value == null) values.remove(key) else values[key] = value
                }
            }
        }
    }
}
