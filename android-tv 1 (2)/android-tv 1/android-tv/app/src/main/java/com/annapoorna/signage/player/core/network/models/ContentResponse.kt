package com.annapoorna.signage.player.core.network.models

import com.google.gson.annotations.SerializedName

data class ContentResponse(
    @SerializedName("changed")
    val changed: Boolean = true,
    @SerializedName("playback")
    val playback: String?,
    @SerializedName("reason")
    val reason: String?,
    @SerializedName("version")
    val version: String?,
    @SerializedName("server_time")
    val serverTime: String?,
    @SerializedName("poll_interval_seconds")
    val pollIntervalSeconds: Int? = 20,
    @SerializedName("heartbeat_interval_seconds")
    val heartbeatIntervalSeconds: Int? = 45,
    @SerializedName("active_until")
    val activeUntil: String?,
    @SerializedName("screen")
    val screen: ContentScreenDto?,
    @SerializedName("assignment_id")
    val assignmentId: Long?,
    @SerializedName("playlist")
    val playlist: ContentPlaylistDto?,
    @SerializedName("layout")
    val layout: Map<String, Any>?
)

data class ContentScreenDto(
    @SerializedName("code")
    val code: String?,
    @SerializedName("name")
    val name: String?,
    @SerializedName("orientation")
    val orientation: String?,
    @SerializedName("audio_enabled")
    val audioEnabled: Boolean = true,
    @SerializedName("volume")
    val volume: Int = 100,
    @SerializedName("is_powered_on")
    val isPoweredOn: Boolean = true,
    @SerializedName("power_schedule_enabled")
    val powerScheduleEnabled: Boolean = true,
    @SerializedName("power_on_time")
    val powerOnTime: String = "06:00",
    @SerializedName("power_off_time")
    val powerOffTime: String = "23:00",
    @SerializedName("is_operating")
    val isOperating: Boolean = true
)

data class ContentPlaylistDto(
    @SerializedName("id")
    val id: Long?,
    @SerializedName("name")
    val name: String?,
    @SerializedName("is_composite")
    val isComposite: Boolean = false,
    @SerializedName("has_default_playlist")
    val hasDefaultPlaylist: Boolean = false,
    @SerializedName("playback_rule")
    val playbackRule: String?,
    @SerializedName("updated_at")
    val updatedAt: String?,
    @SerializedName("items")
    val items: List<ContentPlaylistItemDto> = emptyList()
)

data class ContentPlaylistItemDto(
    @SerializedName("id")
    val id: Long,
    @SerializedName("media_id")
    val mediaId: Long,
    @SerializedName("name")
    val name: String?,
    @SerializedName("type")
    val type: String?, // "image" or "video"
    @SerializedName("mime_type")
    val mimeType: String?,
    @SerializedName("url")
    val url: String,
    @SerializedName("duration_seconds")
    val durationSeconds: Float?,
    @SerializedName("studio")
    val studio: StudioDto?,
    @SerializedName("is_assigned_video")
    val isAssignedVideo: Boolean = false,
    @SerializedName("assignment_id")
    val assignmentId: Long?,
    @SerializedName("playback_rule")
    val playbackRule: String?,
    @SerializedName("play_once")
    val playOnce: Boolean = false
)

data class StudioDto(
    @SerializedName("aspectRatio")
    val aspectRatio: String?,
    @SerializedName("fitMode")
    val fitMode: String?,
    @SerializedName("trimStart")
    val trimStart: Float?,
    @SerializedName("trimEnd")
    val trimEnd: Float?,
    @SerializedName("layers")
    val layers: List<StudioLayerDto>? = null
)

data class StudioLayerDto(
    @SerializedName("id")
    val id: String? = null,
    @SerializedName("type")
    val type: String? = null,
    @SerializedName("url")
    val url: String? = null,
    @SerializedName("text")
    val text: String? = null,
    @SerializedName("calories")
    val calories: String? = null,
    @SerializedName("subtitle")
    val subtitle: String? = null,
    @SerializedName("protein")
    val protein: String? = null,
    @SerializedName("carbs")
    val carbs: String? = null,
    @SerializedName("fat")
    val fat: String? = null,
    @SerializedName("showFlame")
    val showFlame: Boolean? = null,
    @SerializedName("theme")
    val theme: String? = null,
    @SerializedName("fontSize")
    val fontSize: Float? = null,
    @SerializedName("color")
    val color: String? = null,
    @SerializedName("bgColor")
    val bgColor: String? = null,
    @SerializedName("fontFamily")
    val fontFamily: String? = null,
    @SerializedName("fontWeight")
    val fontWeight: String? = null,
    @SerializedName("fontStyle")
    val fontStyle: String? = null,
    @SerializedName("textDecoration")
    val textDecoration: String? = null,
    @SerializedName("textTransform")
    val textTransform: String? = null,
    @SerializedName("letterSpacing")
    val letterSpacing: String? = null,
    @SerializedName("textAlign")
    val textAlign: String? = null,
    @SerializedName("padding")
    val padding: String? = null,
    @SerializedName("borderRadius")
    val borderRadius: String? = null,
    @SerializedName("border")
    val border: String? = null,
    @SerializedName("stroke")
    val stroke: Boolean? = null,
    @SerializedName("x")
    val x: Float? = 50f,
    @SerializedName("y")
    val y: Float? = 50f,
    @SerializedName("scale")
    val scale: Float? = 100f,
    @SerializedName("widthPx")
    val widthPx: Float? = null,
    @SerializedName("opacity")
    val opacity: Float? = 100f,
    @SerializedName("zIndex")
    val zIndex: Int? = 1,
    @SerializedName("visible")
    val visible: Boolean? = true
)
