package com.annapoorna.signage.player.core.network

import okhttp3.HttpUrl.Companion.toHttpUrlOrNull

object WebPlayerUrl {
    fun forScreen(serverUrl: String, screenCode: String): String {
        val server = requireNotNull(serverUrl.trim().toHttpUrlOrNull()) {
            "The server must be a valid HTTP or HTTPS URL."
        }
        require(server.username.isEmpty() && server.password.isEmpty()) {
            "The server URL must not contain credentials."
        }
        val code = screenCode.trim()
        require(code.isNotEmpty() && code != "." && code != ".." && code.none(Char::isISOControl)) {
            "A valid paired screen code is required."
        }

        return server.newBuilder()
            .query(null)
            .fragment(null)
            .addPathSegment("tv")
            .addPathSegment(code)
            .build()
            .toString()
    }

    fun canNavigate(playerUrl: String, targetUrl: String): Boolean {
        val player = playerUrl.toHttpUrlOrNull() ?: return false
        val target = targetUrl.toHttpUrlOrNull() ?: return false
        if (player.username.isNotEmpty() || player.password.isNotEmpty()
            || target.username.isNotEmpty() || target.password.isNotEmpty()
            || player.encodedQuery != null || target.encodedQuery != null
        ) return false

        return player.scheme == target.scheme
            && player.host == target.host
            && player.port == target.port
            && player.encodedPath.removeSuffix("/") == target.encodedPath.removeSuffix("/")
    }
}
