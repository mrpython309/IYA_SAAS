package com.annapoorna.signage.player.core.network.models

import com.google.gson.annotations.SerializedName

data class AcknowledgeRequest(
    @SerializedName("playlist_id")
    val playlistId: Long?,
    @SerializedName("media_id")
    val mediaId: Long?,
    @SerializedName("assignment_id")
    val assignmentId: Long?,
    @SerializedName("status")
    val status: String? = "completed"
)

data class OfflineRequest(
    @SerializedName("screen_code")
    val screenCode: String
)
