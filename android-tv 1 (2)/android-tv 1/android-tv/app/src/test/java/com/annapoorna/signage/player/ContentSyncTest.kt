package com.annapoorna.signage.player

import com.annapoorna.signage.player.core.network.models.ContentPlaylistItemDto
import com.annapoorna.signage.player.core.network.models.ContentPlaylistDto
import com.annapoorna.signage.player.core.network.models.ContentResponse
import com.annapoorna.signage.player.core.network.models.ContentScreenDto
import com.annapoorna.signage.player.core.network.models.StudioDto
import com.google.gson.Gson
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertTrue
import org.junit.Test

class ContentSyncTest {

    private val gson = Gson()

    @Test
    fun `parses content response with changed=false correctly`() {
        val json = """
            {
                "changed": false,
                "version": "v1_hash_abc",
                "playback": "playing",
                "orientation": "landscape",
                "server_time": "2026-10-26T16:00:00+05:30",
                "poll_interval_seconds": 25,
                "heartbeat_interval_seconds": 50
            }
        """.trimIndent()

        val response = gson.fromJson(json, ContentResponse::class.java)

        assertFalse(response.changed)
        assertEquals("v1_hash_abc", response.version)
        assertEquals("playing", response.playback)
        assertEquals(25, response.pollIntervalSeconds)
        assertEquals(50, response.heartbeatIntervalSeconds)
    }

    @Test
    fun `parses full content response with assigned items and studio trim`() {
        val json = """
            {
                "changed": true,
                "playback": "playing",
                "version": "v2_hash_xyz",
                "server_time": "2026-10-26T16:00:00+05:30",
                "poll_interval_seconds": 20,
                "heartbeat_interval_seconds": 45,
                "active_until": "2026-10-26T20:00:00+05:30",
                "screen": {
                    "code": "TV-CHN-MGR-001",
                    "name": "Dining Room 1",
                    "orientation": "landscape",
                    "audio_enabled": true
                },
                "assignment_id": 12,
                "playlist": {
                    "id": 5,
                    "name": "Special Offer",
                    "is_composite": false,
                    "playback_rule": "interleave",
                    "items": [
                        {
                            "id": 10,
                            "media_id": 44,
                            "name": "Offer Clip",
                            "type": "video",
                            "mime_type": "video/mp4",
                            "url": "/tv-media/uuid-99?v=1730000000",
                            "duration_seconds": 15.5,
                            "studio": {
                                "aspectRatio": "16:9",
                                "fitMode": "contain",
                                "trimStart": 2.0,
                                "trimEnd": 12.0
                            },
                            "play_once": false
                        }
                    ]
                }
            }
        """.trimIndent()

        val response = gson.fromJson(json, ContentResponse::class.java)

        assertTrue(response.changed)
        assertEquals("TV-CHN-MGR-001", response.screen?.code)
        assertTrue(response.screen?.audioEnabled == true)
        assertEquals(1, response.playlist?.items?.size)

        val item = response.playlist?.items?.first()
        assertNotNull(item)
        assertEquals(44L, item?.mediaId)
        assertEquals("video", item?.type)
        assertEquals(15.5f, item?.durationSeconds)
        assertEquals(2.0f, item?.studio?.trimStart)
        assertEquals(12.0f, item?.studio?.trimEnd)
    }
}
