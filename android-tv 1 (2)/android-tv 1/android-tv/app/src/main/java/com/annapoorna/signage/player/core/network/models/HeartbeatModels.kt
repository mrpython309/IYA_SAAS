package com.annapoorna.signage.player.core.network.models

import com.google.gson.annotations.SerializedName

data class HeartbeatRequest(
    @SerializedName("screen_code")
    val screenCode: String?,
    @SerializedName("status")
    val status: String?,
    @SerializedName("current_playlist")
    val currentPlaylist: Long?,
    @SerializedName("current_media")
    val currentMedia: Long?,
    @SerializedName("timestamp")
    val timestamp: String?
)

data class HeartbeatResponse(
    @SerializedName("ok")
    val ok: Boolean,
    @SerializedName("server_time")
    val serverTime: String?
)
