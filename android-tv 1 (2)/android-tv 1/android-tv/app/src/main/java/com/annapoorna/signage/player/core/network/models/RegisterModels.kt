package com.annapoorna.signage.player.core.network.models

import com.google.gson.annotations.SerializedName

data class RegisterRequest(
    @SerializedName("screen_code")
    val screenCode: String? = null,
    @SerializedName("pairing_code")
    val pairingCode: String
)

data class RegisterResponse(
    @SerializedName("token")
    val token: String,
    @SerializedName("screen")
    val screen: ScreenInfoDto
)

data class PollResponse(
    @SerializedName("found")
    val found: Boolean,
    @SerializedName("paired")
    val paired: Boolean,
    @SerializedName("token")
    val token: String?,
    @SerializedName("screen")
    val screen: ScreenInfoDto?
)

data class ScreenInfoDto(
    @SerializedName("code")
    val code: String,
    @SerializedName("name")
    val name: String?,
    @SerializedName("orientation")
    val orientation: String?
)

