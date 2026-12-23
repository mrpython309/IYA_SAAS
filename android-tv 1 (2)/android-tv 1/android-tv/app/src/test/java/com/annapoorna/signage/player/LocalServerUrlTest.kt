package com.annapoorna.signage.player

import com.annapoorna.signage.player.core.network.NetworkClient
import com.annapoorna.signage.player.core.network.WebPlayerUrl
import org.junit.Assert.assertEquals
import org.junit.Test

class LocalServerUrlTest {
    @Test
    fun `physical device loopback URL stays unchanged for ADB reverse`() {
        val server = NetworkClient.sanitizeServerUrl("http://127.0.0.1:8000")

        assertEquals("http://127.0.0.1:8000/", server)
        assertEquals("http://127.0.0.1:8000/tv/TV-001", WebPlayerUrl.forScreen(server, "TV-001"))
    }

    @Test
    fun `emulator host URL stays unchanged for API and web playback`() {
        val server = NetworkClient.sanitizeServerUrl(" http://10.0.2.2:8000 ")

        assertEquals("http://10.0.2.2:8000/", server)
        assertEquals("http://10.0.2.2:8000/tv/TV-001", WebPlayerUrl.forScreen(server, "TV-001"))
    }
}
