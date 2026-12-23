package com.annapoorna.signage.player.ui.navigation

sealed class ScreenRoute {
    object Pairing : ScreenRoute()
    object Player : ScreenRoute()
    object Diagnostics : ScreenRoute()
}
