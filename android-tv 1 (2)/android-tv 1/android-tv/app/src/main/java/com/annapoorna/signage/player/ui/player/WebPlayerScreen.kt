package com.annapoorna.signage.player.ui.player

import android.annotation.SuppressLint
import android.graphics.Bitmap
import android.util.Log
import android.view.ViewGroup
import android.view.KeyEvent
import android.webkit.WebChromeClient
import android.webkit.RenderProcessGoneDetail
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebResourceResponse
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.widthIn
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.key
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.LifecycleEventObserver
import androidx.lifecycle.compose.LocalLifecycleOwner
import androidx.tv.material3.Text
import com.annapoorna.signage.player.core.network.WebPlayerUrl
import com.annapoorna.signage.player.ui.components.TVFocusableButton
import com.annapoorna.signage.player.ui.theme.AnnapoornaSaffron
import kotlinx.coroutines.delay

@SuppressLint("SetJavaScriptEnabled") // The trusted TV player requires JavaScript and HTML5 media.
@Composable
fun WebPlayerScreen(
    serverUrl: String,
    screenCode: String,
    authToken: String,
    onPairingRequired: () -> Unit,
    onOpenDiagnostics: () -> Unit,
    modifier: Modifier = Modifier
) {
    val playerUrl = remember(serverUrl, screenCode) {
        runCatching { WebPlayerUrl.forScreen(serverUrl, screenCode) }.getOrNull()
    }
    var reloadAttempt by remember(playerUrl) { mutableIntStateOf(0) }
    var loading by remember(playerUrl) { mutableStateOf(true) }
    var pageError by remember(playerUrl) { mutableStateOf<String?>(null) }
    var rendererFailed by remember(playerUrl, reloadAttempt) { mutableStateOf(false) }
    var currentWebView by remember { mutableStateOf<WebView?>(null) }
    val hasWebView = remember(reloadAttempt) {
        runCatching { WebView.getCurrentWebViewPackage() != null }.getOrDefault(false)
    }
    val lifecycleOwner = LocalLifecycleOwner.current

    DisposableEffect(lifecycleOwner, currentWebView) {
        val view = currentWebView
        val observer = LifecycleEventObserver { _, event ->
            when (event) {
                Lifecycle.Event.ON_RESUME -> view?.onResume()
                Lifecycle.Event.ON_PAUSE -> view?.onPause()
                else -> Unit
            }
        }
        lifecycleOwner.lifecycle.addObserver(observer)
        onDispose { lifecycleOwner.lifecycle.removeObserver(observer) }
    }

    // Recover unattended TVs after an initial network or page-load failure.
    LaunchedEffect(pageError, reloadAttempt) {
        if (pageError != null && hasWebView && playerUrl != null) {
            delay(5000)
            reloadAttempt++
        }
    }

    Box(modifier.fillMaxSize().background(Color.Black), contentAlignment = Alignment.Center) {
        if (playerUrl != null && hasWebView && !rendererFailed) {
            key(playerUrl, reloadAttempt) {
                AndroidView(
                    factory = { context ->
                        WebView(context).apply {
                            currentWebView = this
                            layoutParams = ViewGroup.LayoutParams(
                                ViewGroup.LayoutParams.MATCH_PARENT,
                                ViewGroup.LayoutParams.MATCH_PARENT
                            )
                            setBackgroundColor(android.graphics.Color.BLACK)
                            isHorizontalScrollBarEnabled = false
                            isVerticalScrollBarEnabled = false
                            keepScreenOn = true
                            isFocusableInTouchMode = true
                            setOnKeyListener { _, keyCode, event ->
                                if (keyCode == KeyEvent.KEYCODE_MENU || keyCode == KeyEvent.KEYCODE_BACK) {
                                    if (event.action == KeyEvent.ACTION_DOWN && event.repeatCount == 0) onOpenDiagnostics()
                                    true
                                } else false
                            }
                            settings.apply {
                                javaScriptEnabled = true
                                domStorageEnabled = true
                                databaseEnabled = true
                                mediaPlaybackRequiresUserGesture = false
                                cacheMode = WebSettings.LOAD_DEFAULT
                                allowFileAccess = false
                                allowContentAccess = false
                                mixedContentMode = WebSettings.MIXED_CONTENT_NEVER_ALLOW
                                setSupportMultipleWindows(false)
                            }
                            webChromeClient = object : WebChromeClient() {
                                // Some Android WebView providers draw a large play icon as the
                                // default video poster while a video loads or transitions.
                                override fun getDefaultVideoPoster(): Bitmap =
                                    Bitmap.createBitmap(1, 1, Bitmap.Config.ARGB_8888)
                            }
                            webViewClient = object : WebViewClient() {
                                private var startedAt = 0L

                                override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
                                    val blocked = request.isForMainFrame && !WebPlayerUrl.canNavigate(playerUrl, request.url.toString())
                                    if (blocked) {
                                        loading = false
                                        pageError = "The server redirected away from this display. Check its address in player settings."
                                    }
                                    return blocked
                                }

                                override fun onPageStarted(view: WebView, url: String, favicon: Bitmap?) {
                                    startedAt = System.currentTimeMillis()
                                    loading = true
                                    pageError = null
                                }

                                override fun onPageCommitVisible(view: WebView, url: String) {
                                    loading = false
                                }

                                override fun onPageFinished(view: WebView, url: String) {
                                    loading = false
                                    if (pageError == null) view.requestFocus()
                                    Log.i("WebTvPlayer", "Display page loaded in ${System.currentTimeMillis() - startedAt} ms")
                                }

                                override fun onReceivedError(view: WebView, request: WebResourceRequest, error: WebResourceError) {
                                    if (request.isForMainFrame) {
                                        loading = false
                                        pageError = "Unable to load this display. Check the TV's internet connection."
                                    }
                                }

                                override fun onReceivedHttpError(view: WebView, request: WebResourceRequest, response: WebResourceResponse) {
                                    if (request.isForMainFrame && response.statusCode == 401) {
                                        onPairingRequired()
                                    } else if (request.isForMainFrame) {
                                        loading = false
                                        pageError = "The display server is unavailable (${response.statusCode}). Retrying shortly."
                                    }
                                }

                                override fun onRenderProcessGone(view: WebView, detail: RenderProcessGoneDetail): Boolean {
                                    // Removing the AndroidView disposes the failed renderer before retrying.
                                    rendererFailed = true
                                    loading = false
                                    pageError = "The display player stopped. Restarting shortly."
                                    return true
                                }
                            }
                            // Stream directly from the exact URL used in a TV browser.
                            loadUrl(playerUrl, mapOf("Authorization" to "Bearer $authToken"))
                        }
                    },
                    modifier = Modifier.fillMaxSize(),
                    onRelease = { view ->
                        if (currentWebView === view) currentWebView = null
                        view.stopLoading()
                        view.onPause()
                        view.webChromeClient = null
                        view.removeAllViews()
                        view.destroy()
                    }
                )
            }
        }

        val error = when {
            playerUrl == null -> "This TV needs to be paired with a display. Open settings to pair it again."
            !hasWebView -> "Enable or update Android System WebView on this TV to open the display."
            else -> pageError
        }
        if (error != null) {
            Column(
                Modifier.fillMaxSize().background(Color.Black).padding(40.dp),
                verticalArrangement = Arrangement.Center,
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                Text(error, color = Color.White, fontSize = 20.sp, textAlign = TextAlign.Center, modifier = Modifier.widthIn(max = 640.dp))
                Spacer(Modifier.height(24.dp))
                TVFocusableButton(text = "Retry now", onClick = { reloadAttempt++ }, isPrimary = true)
                Spacer(Modifier.height(12.dp))
                TVFocusableButton(text = "Player settings", onClick = onOpenDiagnostics)
            }
        } else if (loading) {
            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                CircularProgressIndicator(color = AnnapoornaSaffron)
                Spacer(Modifier.height(16.dp))
                Text("Connecting to display…", color = Color.White, fontSize = 16.sp)
            }
        }
    }
}
