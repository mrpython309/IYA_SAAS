package com.annapoorna.signage.player.core.security

import android.content.Context
import android.content.SharedPreferences
import android.util.Log
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import com.annapoorna.signage.player.BuildConfig
import com.annapoorna.signage.player.core.common.Constants
import okhttp3.HttpUrl.Companion.toHttpUrl
import okhttp3.HttpUrl.Companion.toHttpUrlOrNull

class SecureStorage internal constructor(private val prefs: SharedPreferences) {
    constructor(context: Context) : this(createPreferences(context))

    private val configuredServerUrl = BuildConfig.DEFAULT_SERVER_URL.toHttpUrl().toString()

    init {
        val previousServerUrl = prefs.getString(Constants.KEY_SERVER_URL, null)
            ?.trim()?.toHttpUrlOrNull()?.toString()
        prefs.edit().apply {
            if (previousServerUrl != configuredServerUrl) {
                // Credentials belong to their original server and must not cross deployments.
                remove(Constants.KEY_AUTH_TOKEN)
                remove(Constants.KEY_SCREEN_CODE)
                remove(Constants.KEY_SCREEN_NAME)
            }
            putString(Constants.KEY_SERVER_URL, configuredServerUrl)
        }.apply()
    }

    fun saveAuthToken(token: String) {
        prefs.edit().putString(Constants.KEY_AUTH_TOKEN, token).apply()
    }

    fun getAuthToken(): String? {
        return prefs.getString(Constants.KEY_AUTH_TOKEN, null)
    }

    fun saveScreenCode(code: String) {
        prefs.edit().putString(Constants.KEY_SCREEN_CODE, code).apply()
    }

    fun getScreenCode(): String? {
        return prefs.getString(Constants.KEY_SCREEN_CODE, null)
    }

    fun saveScreenName(name: String?) {
        prefs.edit().putString(Constants.KEY_SCREEN_NAME, name).apply()
    }

    fun getScreenName(): String? {
        return prefs.getString(Constants.KEY_SCREEN_NAME, null)
    }

    fun saveServerUrl(url: String) {
        require(url.trim().toHttpUrlOrNull()?.toString() == configuredServerUrl) {
            "This app is configured for $configuredServerUrl. Rebuild the app to change its server."
        }
        prefs.edit().putString(Constants.KEY_SERVER_URL, configuredServerUrl).apply()
    }

    fun getServerUrl(): String {
        // Debug and release builds use the same deployment, regardless of saved emulator settings.
        return configuredServerUrl
    }

    fun saveOrientation(orientation: String?) {
        prefs.edit().putString(Constants.KEY_ORIENTATION, orientation ?: "landscape").apply()
    }

    fun getOrientation(): String {
        return prefs.getString(Constants.KEY_ORIENTATION, "landscape") ?: "landscape"
    }

    fun saveAudioEnabled(enabled: Boolean) {
        prefs.edit().putBoolean("key_audio_enabled", enabled).apply()
    }

    fun isAudioEnabled(): Boolean {
        return prefs.getBoolean("key_audio_enabled", true)
    }

    fun saveVolume(volume: Int) {
        prefs.edit().putInt("key_volume", volume).apply()
    }

    fun getVolume(): Int {
        return prefs.getInt("key_volume", 100)
    }

    fun isPaired(): Boolean {
        return !getAuthToken().isNullOrBlank() && !getScreenCode().isNullOrBlank()
    }

    fun clearAll() {
        val currentServer = getServerUrl()
        prefs.edit().clear().apply()
        // Retain server URL upon unpairing so re-pairing is quick
        saveServerUrl(currentServer)
    }

    private companion object {
        fun createPreferences(context: Context): SharedPreferences = try {
            val masterKey = MasterKey.Builder(context)
                .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
                .build()

            EncryptedSharedPreferences.create(
                context,
                Constants.PREFS_FILE,
                masterKey,
                EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
                EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
            )
        } catch (e: Exception) {
            Log.w("SecureStorage", "EncryptedSharedPreferences unavailable on this hardware. Falling back to MODE_PRIVATE.", e)
            context.getSharedPreferences(Constants.PREFS_FILE + "_fallback", Context.MODE_PRIVATE)
        }
    }
}
