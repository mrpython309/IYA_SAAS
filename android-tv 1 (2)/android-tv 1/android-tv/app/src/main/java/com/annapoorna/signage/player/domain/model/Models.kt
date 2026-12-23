package com.annapoorna.signage.player.domain.model

data class StudioLayerModel(
    val id: String? = null,
    val type: String = "image",
    val url: String? = null,
    val text: String? = null,
    val calories: String? = null,
    val subtitle: String? = null,
    val protein: String? = null,
    val carbs: String? = null,
    val fat: String? = null,
    val showFlame: Boolean = true,
    val theme: String? = null,
    val fontSize: Float? = null,
    val color: String? = null,
    val bgColor: String? = null,
    val fontFamily: String? = null,
    val fontWeight: String? = null,
    val fontStyle: String? = null,
    val textDecoration: String? = null,
    val textTransform: String? = null,
    val letterSpacing: String? = null,
    val textAlign: String? = null,
    val padding: String? = null,
    val borderRadius: String? = null,
    val border: String? = null,
    val stroke: Boolean = false,
    val x: Float = 50f,
    val y: Float = 50f,
    val scale: Float = 100f,
    val widthPx: Float? = null,
    val opacity: Float = 100f,
    val zIndex: Int = 1,
    val visible: Boolean = true
)

data class PlaylistItemModel(
    val id: Long,
    val mediaId: Long,
    val name: String,
    val type: String, // "image" or "video"
    val remoteUrl: String,
    val localUri: String? = null,
    val durationSeconds: Float,
    val trimStart: Float? = null,
    val trimEnd: Float? = null,
    val fitMode: String = "contain",
    val playOnce: Boolean = false,
    val assignmentId: Long? = null,
    val isAssignedVideo: Boolean = false,
    val layers: List<StudioLayerModel> = emptyList()
) {
    val isVideo: Boolean get() = type.equals("video", ignoreCase = true)
    val isImage: Boolean get() = type.equals("image", ignoreCase = true)
    val effectiveUri: String get() = localUri ?: remoteUrl
}

data class PlaylistModel(
    val id: Long,
    val name: String,
    val version: String,
    val items: List<PlaylistItemModel>,
    val playbackRule: String? = null,
    val isComposite: Boolean = false
)

data class ScreenConfig(
    val code: String,
    val name: String,
    val orientation: String = "landscape",
    val audioEnabled: Boolean = false,
    val volume: Int = 100,
    val isOperating: Boolean = true,
    val pollIntervalSeconds: Int = 20,
    val heartbeatIntervalSeconds: Int = 45,
    val activeUntil: String? = null
)

data class DeviceCredentials(
    val screenCode: String,
    val token: String,
    val serverUrl: String
)
