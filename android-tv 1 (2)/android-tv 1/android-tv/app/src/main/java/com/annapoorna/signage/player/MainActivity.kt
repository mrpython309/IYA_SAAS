package com.annapoorna.signage.player

import android.os.Bundle
import android.view.KeyEvent
import android.view.WindowManager
import android.webkit.WebView
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.core.view.WindowCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.WindowInsetsControllerCompat
import com.annapoorna.signage.player.ui.diagnostics.DiagnosticsScreen
import com.annapoorna.signage.player.ui.diagnostics.DiagnosticsViewModel
import com.annapoorna.signage.player.ui.navigation.ScreenRoute
import com.annapoorna.signage.player.ui.pairing.PairingScreen
import com.annapoorna.signage.player.ui.pairing.PairingViewModel
import com.annapoorna.signage.player.ui.player.PlayerScreen
import com.annapoorna.signage.player.ui.player.PlayerViewModel
import com.annapoorna.signage.player.ui.player.WebPlayerScreen
import com.annapoorna.signage.player.ui.theme.AnnapoornaSignageTheme

class MainActivity : ComponentActivity() {

    private var currentRoute by mutableStateOf<ScreenRoute>(ScreenRoute.Pairing)
    private val playerViewModel: PlayerViewModel by lazy {
        val app = application as AnnapoornaSignageApp
        androidx.lifecycle.ViewModelProvider(this, object : androidx.lifecycle.ViewModelProvider.Factory {
            @Suppress("UNCHECKED_CAST")
            override fun <T : androidx.lifecycle.ViewModel> create(modelClass: Class<T>): T =
                PlayerViewModel(applicationContext, app.deviceRepository, app.contentRepository) as T
        })[PlayerViewModel::class.java]
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        runCatching { WebView.setWebContentsDebuggingEnabled(BuildConfig.DEBUG) }

        // Route physical TV remote volume keys directly to media stream
        volumeControlStream = android.media.AudioManager.STREAM_MUSIC

        // Turn screen on and show over keyguard when TV wakes up from standby / turns on
        if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.O_MR1) {
            setShowWhenLocked(true)
            setTurnScreenOn(true)
        }
        @Suppress("DEPRECATION")
        window.addFlags(
            WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON or
            WindowManager.LayoutParams.FLAG_SHOW_WHEN_LOCKED or
            WindowManager.LayoutParams.FLAG_TURN_SCREEN_ON or
            WindowManager.LayoutParams.FLAG_DISMISS_KEYGUARD
        )

        // Hide system status bars and navigation bars for true edge-to-edge full screen
        WindowCompat.setDecorFitsSystemWindows(window, false)
        val controller = WindowInsetsControllerCompat(window, window.decorView)
        controller.hide(WindowInsetsCompat.Type.systemBars())
        controller.systemBarsBehavior = WindowInsetsControllerCompat.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE

        val app = application as AnnapoornaSignageApp
        currentRoute = if (app.secureStorage.isPaired()) {
            ScreenRoute.Player
        } else {
            ScreenRoute.Pairing
        }

        setContent {
            AnnapoornaSignageTheme {
                MainNavigationHost(
                    currentRoute = currentRoute,
                    onNavigate = { currentRoute = it }
                )
            }
        }
    }

    @Composable
    private fun MainNavigationHost(
        currentRoute: ScreenRoute,
        onNavigate: (ScreenRoute) -> Unit
    ) {
        val app = application as AnnapoornaSignageApp

        val revoked by playerViewModel.navigateToPairing.collectAsState()
        LaunchedEffect(revoked) {
            if (revoked) {
                playerViewModel.onClearedNavigation()
                onNavigate(ScreenRoute.Pairing)
            }
        }
        when (currentRoute) {
            is ScreenRoute.Pairing -> {
                val pairingViewModel = remember {
                    PairingViewModel(app.deviceRepository)
                }
                PairingScreen(
                    viewModel = pairingViewModel,
                    onPairedSuccess = {
                        onNavigate(ScreenRoute.Player)
                    },
                    modifier = Modifier.fillMaxSize()
                )
            }
            is ScreenRoute.Player -> {
                PlayerScreen(
                    viewModel = playerViewModel,
                    onNavigateToPairing = {
                        app.secureStorage.clearAll()
                        onNavigate(ScreenRoute.Pairing)
                    },
                    onOpenDiagnostics = {
                        onNavigate(ScreenRoute.Diagnostics)
                    },
                    modifier = Modifier.fillMaxSize()
                )
            }
            is ScreenRoute.Diagnostics -> {
                val diagnosticsViewModel = remember {
                    DiagnosticsViewModel(
                        deviceRepository = app.deviceRepository,
                        mediaCacheRepository = app.mediaCacheRepository,
                        database = app.database
                    )
                }
                DiagnosticsScreen(
                    viewModel = diagnosticsViewModel,
                    lastVideoRecovery = playerViewModel.exoPlayerManager.lastVideoRecovery,
                    onBackToPlayer = {
                        onNavigate(if (app.secureStorage.isPaired()) ScreenRoute.Player else ScreenRoute.Pairing)
                    },
                    onUnpaired = {
                        playerViewModel.resetForPairing()
                        onNavigate(ScreenRoute.Pairing)
                    },
                    onExitApp = {
                        finishAffinity()
                    },
                    modifier = Modifier.fillMaxSize()
                )
            }
        }
    }

    override fun onKeyDown(keyCode: Int, event: KeyEvent?): Boolean {
        if ((keyCode == KeyEvent.KEYCODE_MENU || keyCode == KeyEvent.KEYCODE_BACK) && (event?.repeatCount ?: 0) > 0) {
            return true
        }
        // TV Remote Menu button or Long Press Center opens Diagnostics
        if (keyCode == KeyEvent.KEYCODE_MENU) {
            currentRoute = if (currentRoute == ScreenRoute.Diagnostics) {
                playbackOrPairingRoute()
            } else {
                ScreenRoute.Diagnostics
            }
            return true
        }

        // Back button behavior for digital signage
        if (keyCode == KeyEvent.KEYCODE_BACK) {
            if (currentRoute == ScreenRoute.Diagnostics) {
                currentRoute = playbackOrPairingRoute()
                return true
            }
            // Prevent accidental exit during active kiosk playback
            if (currentRoute == ScreenRoute.Player) {
                currentRoute = ScreenRoute.Diagnostics
                return true
            }
            if (currentRoute == ScreenRoute.Pairing) {
                finishAffinity()
                return true
            }
        }

        return super.onKeyDown(keyCode, event)
    }

    private fun playbackOrPairingRoute(): ScreenRoute {
        val app = application as AnnapoornaSignageApp
        return if (app.secureStorage.isPaired()) ScreenRoute.Player else ScreenRoute.Pairing
    }
}
