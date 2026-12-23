package com.annapoorna.signage.player

import com.annapoorna.signage.player.domain.model.PlaylistItemModel
import com.annapoorna.signage.player.domain.model.PlaylistModel
import com.annapoorna.signage.player.playback.PlaybackState
import com.annapoorna.signage.player.playback.PlaybackStateMachine
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertTrue
import org.junit.Before
import org.junit.Test

class PlaybackStateMachineTest {

    private lateinit var stateMachine: PlaybackStateMachine
    private val stateHistory = mutableListOf<PlaybackState>()
    private val completedItems = mutableListOf<PlaylistItemModel>()

    private val sampleItems = listOf(
        PlaylistItemModel(
            id = 1L,
            mediaId = 101L,
            name = "Thali Combo Image",
            type = "image",
            remoteUrl = "http://example.com/thali.jpg",
            durationSeconds = 10f
        ),
        PlaylistItemModel(
            id = 2L,
            mediaId = 102L,
            name = "Annapoorna Promo Video",
            type = "video",
            remoteUrl = "http://example.com/promo.mp4",
            durationSeconds = 30f
        ),
        PlaylistItemModel(
            id = 3L,
            mediaId = 103L,
            name = "Dessert Special Image",
            type = "image",
            remoteUrl = "http://example.com/dessert.jpg",
            durationSeconds = 8f
        )
    )

    private val samplePlaylist = PlaylistModel(
        id = 10L,
        name = "Dining Room Loop",
        version = "hash123",
        items = sampleItems
    )

    @Test
    fun `a revised playlist starts at its first item rather than a stale index`() {
        val old = PlaylistModel(id = 1, name = "Playlist", version = "old", items = sampleItems)
        stateMachine.setPlaylist(old)
        stateMachine.advanceToNext()
        stateMachine.setPlaylist(old.copy(version = "new", items = sampleItems.reversed()))
        assertEquals(sampleItems.last().mediaId, stateMachine.getCurrentItem()?.mediaId)
    }
    @Before
    fun setup() {
        stateHistory.clear()
        completedItems.clear()
        stateMachine = PlaybackStateMachine(
            onStateChanged = { stateHistory.add(it) },
            onItemCompleted = { completedItems.add(it) }
        )
    }

    @Test
    fun `initial state is Idle`() {
        assertEquals(PlaybackState.Idle, stateMachine.currentState)
    }

    @Test
    fun `setting empty playlist transitions to EmptyPlaylist`() {
        stateMachine.setPlaylist(null)
        assertEquals(PlaybackState.EmptyPlaylist, stateMachine.currentState)

        stateMachine.setPlaylist(PlaylistModel(1L, "Empty", "v1", emptyList()))
        assertEquals(PlaybackState.EmptyPlaylist, stateMachine.currentState)
    }

    @Test
    fun `setting playlist starts with first item as PlayingImage`() {
        stateMachine.setPlaylist(samplePlaylist)

        val state = stateMachine.currentState
        assertTrue("Expected PlayingImage but got $state", state is PlaybackState.PlayingImage)
        val imageState = state as PlaybackState.PlayingImage
        assertEquals(101L, imageState.item.mediaId)
        assertEquals(10000L, imageState.durationMillis)
        assertEquals(0, imageState.itemIndex)
        assertEquals(3, imageState.totalItems)
    }

    @Test
    fun `onMediaEnded advances to next video item and notifies completed item`() {
        stateMachine.setPlaylist(samplePlaylist)

        // Advance from Image 1 to Video 2
        stateMachine.onMediaEnded()

        assertEquals(1, completedItems.size)
        assertEquals(101L, completedItems[0].mediaId)

        val state = stateMachine.currentState
        assertTrue("Expected PlayingVideo but got $state", state is PlaybackState.PlayingVideo)
        val videoState = state as PlaybackState.PlayingVideo
        assertEquals(102L, videoState.item.mediaId)
        assertEquals(1, videoState.itemIndex)
    }

    @Test
    fun `playlist loops continuously from last item back to first`() {
        stateMachine.setPlaylist(samplePlaylist)

        // 1st item (index 0)
        assertEquals(101L, stateMachine.getCurrentItem()?.mediaId)

        // Advance to 2nd item (index 1)
        stateMachine.onMediaEnded()
        assertEquals(102L, stateMachine.getCurrentItem()?.mediaId)

        // Advance to 3rd item (index 2)
        stateMachine.onMediaEnded()
        assertEquals(103L, stateMachine.getCurrentItem()?.mediaId)

        // Loop back to 1st item (index 0)
        stateMachine.onMediaEnded()
        assertEquals(101L, stateMachine.getCurrentItem()?.mediaId)
        assertEquals(3, completedItems.size)
    }

    @Test
    fun `single item playlist sets loopSingle to true`() {
        val singleItemPlaylist = PlaylistModel(
            id = 20L,
            name = "Single Video",
            version = "v1",
            items = listOf(sampleItems[1])
        )
        stateMachine.setPlaylist(singleItemPlaylist)

        val state = stateMachine.currentState
        assertTrue(state is PlaybackState.PlayingVideo)
        val videoState = state as PlaybackState.PlayingVideo
        assertTrue("Single item video must have loopSingle set to true", videoState.loopSingle)
    }

    @Test
    fun `media error skips corrupt item and advances to next rather than halting playlist`() {
        stateMachine.setPlaylist(samplePlaylist)
        assertEquals(101L, stateMachine.getCurrentItem()?.mediaId)

        // Simulate decode error on 1st item
        stateMachine.onMediaError("Decode failed for thali.jpg")

        // Should have skipped to 2nd item
        val state = stateMachine.currentState
        assertTrue("Should have advanced to next item after error", state is PlaybackState.PlayingVideo)
        assertEquals(102L, stateMachine.getCurrentItem()?.mediaId)
    }

    @Test
    fun `setting audio enabled updates video muted state`() {
        stateMachine.setAudioEnabled(false)
        stateMachine.setPlaylist(samplePlaylist)
        stateMachine.advanceToNext() // Move to video

        val state = stateMachine.currentState as PlaybackState.PlayingVideo
        assertTrue("Video must be muted when audioEnabled is false", state.isMuted)

        stateMachine.setAudioEnabled(true)
        val updatedState = stateMachine.currentState as PlaybackState.PlayingVideo
        assertTrue("Video must be unmuted when audioEnabled is true", !updatedState.isMuted)
    }
}
