package com.annapoorna.signage.player.ui.diagnostics

import android.content.Context
import android.webkit.CookieManager
import android.webkit.WebStorage
import android.webkit.WebView
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.annapoorna.signage.player.core.database.AppDatabase
import com.annapoorna.signage.player.core.network.WebPlayerUrl
import com.annapoorna.signage.player.data.repository.DeviceRepository
import com.annapoorna.signage.player.data.repository.MediaCacheRepository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import kotlinx.coroutines.suspendCancellableCoroutine
import kotlinx.coroutines.withContext
import kotlin.coroutines.resume

data class DiagnosticsInfo(
    val screenCode: String,
    val screenName: String,
    val serverUrl: String,
    val playerUrl: String,
    val cacheSizeBytes: Long,
    val cachedFilesCount: Int
)

class DiagnosticsViewModel(
    private val deviceRepository: DeviceRepository,
    private val mediaCacheRepository: MediaCacheRepository,
    private val database: AppDatabase
) : ViewModel() {

    private val _info = MutableStateFlow<DiagnosticsInfo?>(null)
    val info: StateFlow<DiagnosticsInfo?> = _info.asStateFlow()
    private val _isBusy = MutableStateFlow(false)
    val isBusy: StateFlow<Boolean> = _isBusy.asStateFlow()
    private val _actionMessage = MutableStateFlow<String?>(null)
    val actionMessage: StateFlow<String?> = _actionMessage.asStateFlow()

    fun loadDiagnostics() {
        viewModelScope.launch {
            val pairedCode = deviceRepository.getStoredScreenCode()?.takeIf { it.isNotBlank() }
            val code = pairedCode ?: "Not Paired"
            val name = deviceRepository.getStoredScreenName() ?: "—"
            val url = deviceRepository.getStoredServerUrl()

            val mediaDao = database.cachedMediaDao()
            val totalSize = mediaDao.getTotalCacheSize() ?: 0L
            val allMedia = mediaDao.getAllCachedMedia()

            _info.value = DiagnosticsInfo(
                screenCode = code,
                screenName = name,
                serverUrl = url,
                playerUrl = pairedCode?.let { WebPlayerUrl.forScreen(url, it) } ?: "Not Paired",
                cacheSizeBytes = totalSize,
                cachedFilesCount = allMedia.size
            )
        }
    }

    fun clearCache(context: Context) {
        if (_isBusy.value) return
        _isBusy.value = true
        viewModelScope.launch {
            try {
                clearBrowserData(context.applicationContext, clearCookies = false)
                mediaCacheRepository.clearCache()
                loadDiagnostics()
                _actionMessage.value = "Player cache cleared. Return to playback to reload the display."
            } catch (error: CancellationException) {
                throw error
            } catch (error: Exception) {
                _actionMessage.value = "Unable to clear player cache. Please try again."
            } finally {
                _isBusy.value = false
            }
        }
    }

    fun unpair(context: Context, onUnpaired: () -> Unit) {
        if (_isBusy.value) return
        _isBusy.value = true
        viewModelScope.launch {
            try {
                deviceRepository.sendOfflineSignal()
                clearBrowserData(context.applicationContext, clearCookies = true)
                deviceRepository.unpair()
                onUnpaired()
            } catch (error: CancellationException) {
                throw error
            } catch (error: Exception) {
                // Native pairing must also be removed if this TV's WebView is unavailable.
                deviceRepository.unpair()
                onUnpaired()
            } finally {
                _isBusy.value = false
            }
        }
    }

    private suspend fun clearBrowserData(context: Context, clearCookies: Boolean) =
        withContext(Dispatchers.Main.immediate) {
            // Diagnostics replaces the player route, so a short-lived WebView can clear
            // its shared HTTP cache without interacting with an active player instance.
            val webView = WebView(context)
            try {
                webView.clearCache(true)
                WebStorage.getInstance().deleteAllData()
                if (clearCookies) {
                    val cookieManager = CookieManager.getInstance()
                    suspendCancellableCoroutine<Unit> { continuation ->
                        cookieManager.removeAllCookies {
                            if (continuation.isActive) continuation.resume(Unit)
                        }
                    }
                    cookieManager.flush()
                }
            } finally {
                webView.destroy()
            }
        }
}
