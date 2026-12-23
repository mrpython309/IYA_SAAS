package com.annapoorna.signage.player

import com.annapoorna.signage.player.core.network.WebPlayerUrl
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertThrows
import org.junit.Assert.assertTrue
import org.junit.Test

class WebPlayerUrlTest {
    private val player = "https://demo.araza.co.in/tv/TV-IDN-IND-AC-001"

    @Test
    fun `builds the paired screen URL without changing the configured origin`() {
        assertEquals(player, WebPlayerUrl.forScreen("https://demo.araza.co.in/", "TV-IDN-IND-AC-001"))
    }

    @Test
    fun `retains a server installation path with or without its trailing slash`() {
        for (server in listOf("https://example.com/signage", "https://example.com/signage/")) {
            assertEquals("https://example.com/signage/tv/TV-001", WebPlayerUrl.forScreen(server, "TV-001"))
        }
    }

    @Test
    fun `encodes a screen code as one path segment without leaking query parameters`() {
        assertEquals(
            "https://example.com/tv/TV%2F001%3Fpreview=1%23test",
            WebPlayerUrl.forScreen("https://example.com/?token=secret#old", "TV/001?preview=1#test")
        )
    }

    @Test
    fun `rejects missing or unsupported server addresses and embedded credentials`() {
        for (server in listOf("", "not-a-url", "file:///tmp/player", "javascript:alert(1)", "https://user:secret@example.com/")) {
            assertThrows(IllegalArgumentException::class.java) { WebPlayerUrl.forScreen(server, "TV-001") }
        }
    }

    @Test
    fun `rejects missing control-character and traversal screen codes`() {
        for (screen in listOf("", "   ", ".", "..", "TV\n001", "TV\u0000001")) {
            assertThrows(IllegalArgumentException::class.java) { WebPlayerUrl.forScreen("https://example.com/", screen) }
        }
    }

    @Test
    fun `permits the exact paired player including a fragment or single trailing slash`() {
        for (target in listOf(player, "$player/", "$player#playing", "$player/#playing", "https://DEMO.ARAZA.CO.IN:443/tv/TV-IDN-IND-AC-001")) {
            assertTrue(target, WebPlayerUrl.canNavigate(player, target))
        }
    }

    @Test
    fun `blocks external origins ports credentials and HTTPS downgrades`() {
        for (target in listOf(
            "https://evil.example/tv/TV-IDN-IND-AC-001",
            "http://demo.araza.co.in/tv/TV-IDN-IND-AC-001",
            "https://demo.araza.co.in:8443/tv/TV-IDN-IND-AC-001",
            "https://user@demo.araza.co.in/tv/TV-IDN-IND-AC-001"
        )) {
            assertFalse(target, WebPlayerUrl.canNavigate(player, target))
        }
    }

    @Test
    fun `blocks another screen admin routes and paths outside the installation`() {
        for (target in listOf(
            "https://demo.araza.co.in/tv/TV-OTHER",
            "https://demo.araza.co.in/login",
            "$player/other",
            "$player//",
            "https://demo.araza.co.in/other/tv/TV-IDN-IND-AC-001"
        )) {
            assertFalse(target, WebPlayerUrl.canNavigate(player, target))
        }
        assertFalse(WebPlayerUrl.canNavigate("https://example.com/signage/tv/TV-001", "https://example.com/tv/TV-001"))
    }

    @Test
    fun `blocks query parameters that could enter preview mode or carry authentication`() {
        for (query in listOf("?preview=1", "?token=secret", "?version=old", "?")) {
            assertFalse(query, WebPlayerUrl.canNavigate(player, player + query))
        }
    }

    @Test
    fun `blocks non-web schemes and invalid expected URLs`() {
        for (target in listOf("javascript:alert(1)", "data:text/html,test", "file:///tmp/page", "content://page", "about:blank", "//demo.araza.co.in/tv/TV-IDN-IND-AC-001")) {
            assertFalse(target, WebPlayerUrl.canNavigate(player, target))
        }
        assertFalse(WebPlayerUrl.canNavigate("not-a-player-url", player))
    }
}
