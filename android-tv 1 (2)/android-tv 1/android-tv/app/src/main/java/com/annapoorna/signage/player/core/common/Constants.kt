package com.annapoorna.signage.player.core.common

object Constants {
    const val PREFS_FILE = "annapoorna_secure_prefs"
    const val KEY_AUTH_TOKEN = "key_auth_token"
    const val KEY_SCREEN_CODE = "key_screen_code"
    const val KEY_SCREEN_NAME = "key_screen_name"
    const val KEY_SERVER_URL = "key_server_url"
    const val KEY_ORIENTATION = "key_orientation"

    // Default intervals in seconds as defined in signage.php
    const val DEFAULT_POLL_INTERVAL_SECONDS = 5
    const val DEFAULT_HEARTBEAT_INTERVAL_SECONDS = 45
    const val DEFAULT_IMAGE_DURATION_SECONDS = 10
    const val DEFAULT_MAX_CACHE_BYTES = 2L * 1024 * 1024 * 1024 // 2 GB local storage limit

    const val TIMEZONE_DEFAULT = "Asia/Kolkata"

    // Playback rule constants matching ScreenAssignment model
    const val RULE_INTERLEAVE = "interleave"
    const val RULE_OVERRIDE = "override"
    const val RULE_PLAY_ONCE = "play_once"

    // Media types
    const val TYPE_IMAGE = "image"
    const val TYPE_VIDEO = "video"

    // Playback state strings from backend
    const val PLAYBACK_PLAYING = "playing"
    const val PLAYBACK_LAYOUT = "layout"
    const val PLAYBACK_EMPTY = "empty"
    const val PLAYBACK_DISABLED = "disabled"
    const val PLAYBACK_STANDBY = "standby"
}
