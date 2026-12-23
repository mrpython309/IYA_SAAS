package com.annapoorna.signage.player.ui.player

import android.net.Uri
import android.util.Base64
import android.view.ViewGroup
import android.widget.FrameLayout
import android.view.LayoutInflater
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.focusable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.BoxWithConstraints
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.offset
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clipToBounds
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Shadow
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.font.FontStyle
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.unit.IntOffset
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.compose.ui.zIndex
import androidx.media3.ui.PlayerView
import androidx.compose.material3.CircularProgressIndicator
import androidx.tv.material3.MaterialTheme
import androidx.tv.material3.Text
import coil.compose.AsyncImage
import coil.request.ImageRequest
import androidx.compose.runtime.key
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.compose.LocalLifecycleOwner
import androidx.lifecycle.repeatOnLifecycle
import com.annapoorna.signage.player.R
import com.annapoorna.signage.player.domain.model.PlaylistItemModel
import com.annapoorna.signage.player.domain.model.StudioLayerModel
import com.annapoorna.signage.player.playback.PlaybackState
import com.annapoorna.signage.player.ui.theme.AnnapoornaGold
import com.annapoorna.signage.player.ui.theme.AnnapoornaSaffron
import com.annapoorna.signage.player.ui.theme.StatusOffline
import com.annapoorna.signage.player.ui.theme.StatusOnline
import com.annapoorna.signage.player.ui.theme.TVBackground
import com.annapoorna.signage.player.ui.theme.TVSurface
import com.annapoorna.signage.player.ui.theme.TVTextPrimary
import com.annapoorna.signage.player.ui.theme.TVTextSecondary
import java.io.File

@Composable
fun PlayerScreen(
    viewModel: PlayerViewModel,
    onNavigateToPairing: () -> Unit,
    onOpenDiagnostics: () -> Unit,
    modifier: Modifier = Modifier
) {
    val playbackState by viewModel.playbackState.collectAsState()
    val syncStatus by viewModel.syncStatus.collectAsState()
    val navigateToPairing by viewModel.navigateToPairing.collectAsState()

    LaunchedEffect(Unit) {
        viewModel.initializePlayer()
    }

    LaunchedEffect(navigateToPairing) {
        if (navigateToPairing) {
            viewModel.onClearedNavigation()
            onNavigateToPairing()
        }
    }

    Box(
        modifier = modifier
            .fillMaxSize()
            .background(TVBackground)
            .clickable(
                interactionSource = remember { MutableInteractionSource() },
                indication = null,
                onClick = onOpenDiagnostics
            )
            .focusable()
    ) {
        // Main Media Display Area
        when (val state = playbackState) {
            is PlaybackState.PlayingImage -> {
                ImagePlaybackView(item = state.item, serverUrl = viewModel.serverUrl)
            }
            is PlaybackState.PlayingVideo -> {
                VideoPlaybackView(item = state.item, viewModel = viewModel)
            }
            is PlaybackState.Initializing -> {
                FullscreenStatusView(
                    title = "Annapoorna Signage Player",
                    subtitle = "Connecting to display network...",
                    showLoading = true
                )
            }
            is PlaybackState.EmptyPlaylist -> {
                FullscreenStatusView(
                    title = "No Content Assigned",
                    subtitle = "This screen is online and waiting for playlist assignment from the web dashboard.",
                    showLoading = false
                )
            }
            is PlaybackState.Disabled -> {
                FullscreenStatusView(
                    title = "Screen Paused",
                    subtitle = "Playback on this display has been temporarily disabled by the administrator.",
                    showLoading = false
                )
            }
            is PlaybackState.Standby -> {
                StandbyScreenView(reason = state.reason)
            }
            is PlaybackState.Error -> {
                FullscreenStatusView(
                    title = "Playback Error",
                    subtitle = state.message,
                    showLoading = state.willRetry
                )
            }
            is PlaybackState.Idle -> {
                FullscreenStatusView(
                    title = "Annapoorna Signage Player",
                    subtitle = "Ready",
                    showLoading = false
                )
            }
        }

        // Discreet Offline / Sync status badge in top-right corner
        AnimatedVisibility(
            visible = !syncStatus.isOnline,
            enter = fadeIn(),
            exit = fadeOut(),
            modifier = Modifier
                .align(Alignment.TopEnd)
                .padding(24.dp)
        ) {
            Row(
                modifier = Modifier
                    .background(Color.Black.copy(alpha = 0.7f), RoundedCornerShape(20.dp))
                    .padding(horizontal = 14.dp, vertical = 8.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Box(
                    modifier = Modifier
                        .size(10.dp)
                        .background(StatusOffline, CircleShape)
                )
                Spacer(modifier = Modifier.width(8.dp))
                Text(
                    text = "Offline Mode (Playing from Cache)",
                    fontSize = 12.sp,
                    color = TVTextPrimary,
                    fontWeight = FontWeight.Medium
                )
            }
        }
    }
}

@Composable
private fun ImagePlaybackView(item: PlaylistItemModel, serverUrl: String) {
    val context = LocalContext.current
    val imageModel = remember(item.effectiveUri) {
        if (!item.localUri.isNullOrBlank()) {
            File(item.localUri)
        } else {
            item.remoteUrl
        }
    }

    val contentScale = when (item.fitMode.lowercase()) {
        "cover", "fill" -> ContentScale.Crop
        else -> ContentScale.Fit
    }

    Box(
        modifier = Modifier.fillMaxSize(),
        contentAlignment = Alignment.Center
    ) {
        AsyncImage(
            model = ImageRequest.Builder(context)
                .data(imageModel)
                .crossfade(300)
                .build(),
            contentDescription = item.name,
            contentScale = contentScale,
            modifier = Modifier.fillMaxSize()
        )

        if (item.layers.isNotEmpty()) {
            StudioOverlaysView(
                layers = item.layers,
                serverUrl = serverUrl,
                fitMode = item.fitMode
            )
        }
    }
}

@Composable
@androidx.annotation.OptIn(androidx.media3.common.util.UnstableApi::class)
private fun VideoPlaybackView(item: PlaylistItemModel, viewModel: PlayerViewModel) {
    val manager = viewModel.exoPlayerManager
    val currentPlayer = manager.player
    val lifecycle = LocalLifecycleOwner.current.lifecycle
    LaunchedEffect(currentPlayer, item.id, item.effectiveUri, lifecycle) {
        if (currentPlayer != null) lifecycle.repeatOnLifecycle(Lifecycle.State.RESUMED) {
            manager.monitorVideo(currentPlayer)
        }
    }
    Box(modifier = Modifier.fillMaxSize()) {
        key(manager.useTextureSurface) {
            AndroidView(
                onReset = null,
                onRelease = { it.player = null },
                factory = { ctx ->
                    val layout = if (manager.useTextureSurface) {
                        R.layout.tv_player_view_texture
                    } else {
                        R.layout.tv_player_view
                    }
                    (LayoutInflater.from(ctx).inflate(layout, FrameLayout(ctx), false) as PlayerView).apply {
                        setEnableComposeSurfaceSyncWorkaround(true)
                        setKeepContentOnPlayerReset(true)
                        player = currentPlayer
                        keepScreenOn = true
                        useController = false
                        layoutParams = FrameLayout.LayoutParams(
                            ViewGroup.LayoutParams.MATCH_PARENT,
                            ViewGroup.LayoutParams.MATCH_PARENT
                        )
                    }
                },
                update = { playerView ->
                    if (playerView.player != currentPlayer) {
                        playerView.player = currentPlayer
                    }
                },
                modifier = Modifier.fillMaxSize()
            )
        }

        if (item.layers.isNotEmpty()) {
            StudioOverlaysView(
                layers = item.layers,
                serverUrl = viewModel.serverUrl,
                fitMode = item.fitMode
            )
        }
    }
}

@Composable
private fun StudioOverlaysView(
    layers: List<StudioLayerModel>,
    serverUrl: String,
    fitMode: String
) {
    BoxWithConstraints(modifier = Modifier.fillMaxSize().clipToBounds()) {
        val hostW = maxWidth
        val hostH = maxHeight

        val mediaAspect = 16f / 9f
        val hostAspect = if (hostH.value > 0) hostW.value / hostH.value else mediaAspect

        val isCoverOrFill = fitMode.equals("cover", ignoreCase = true) || fitMode.equals("fill", ignoreCase = true)

        val renderW: androidx.compose.ui.unit.Dp
        val renderH: androidx.compose.ui.unit.Dp
        val offsetX: androidx.compose.ui.unit.Dp
        val offsetY: androidx.compose.ui.unit.Dp

        if (isCoverOrFill) {
            renderW = hostW
            renderH = hostH
            offsetX = 0.dp
            offsetY = 0.dp
        } else if (hostAspect > mediaAspect) {
            renderH = hostH
            renderW = hostH * mediaAspect
            offsetX = (hostW - renderW) / 2f
            offsetY = 0.dp
        } else {
            renderW = hostW
            renderH = hostW / mediaAspect
            offsetX = 0.dp
            offsetY = (hostH - renderH) / 2f
        }

        val scale = (renderW.value / 780f).coerceAtLeast(0.5f)

        for (layer in layers) {
            if (!layer.visible) continue

            val rawUrl = layer.url?.takeIf { it.isNotBlank() } ?: "/images/annapoorna-logo.png"
            val hostReplacement = try {
                val uriHost = java.net.URI(serverUrl).host
                if (!uriHost.isNullOrBlank() && uriHost != "127.0.0.1" && uriHost != "localhost") uriHost else "10.0.2.2"
            } catch (e: Exception) {
                "10.0.2.2"
            }
            val fullUrl = when {
                rawUrl.startsWith("data:", ignoreCase = true) -> rawUrl
                rawUrl.startsWith("http://", ignoreCase = true) || rawUrl.startsWith("https://", ignoreCase = true) ->
                    rawUrl.replace("://127.0.0.1", "://$hostReplacement").replace("://localhost", "://$hostReplacement")
                else -> {
                    val base = serverUrl.trimEnd('/')
                    val path = if (rawUrl.startsWith("/")) rawUrl else "/$rawUrl"
                    val resolved = "$base$path"
                    resolved.replace("://127.0.0.1", "://$hostReplacement").replace("://localhost", "://$hostReplacement")
                }
            }

            val posX = offsetX + (renderW * (layer.x / 100f))
            val posY = offsetY + (renderH * (layer.y / 100f))
            val layerModifier = Modifier
                .offset { IntOffset(posX.roundToPx(), posY.roundToPx()) }
                .graphicsLayer {
                    val layerScale = if (layer.type.equals("calories", ignoreCase = true)) layer.scale / 100f else 1f
                    scaleX = scale * layerScale
                    scaleY = scale * layerScale
                    translationX = -size.width / 2f
                    translationY = -size.height / 2f
                    alpha = (layer.opacity / 100f).coerceIn(0f, 1f)
                }
                .zIndex(layer.zIndex.toFloat())

            when {
                layer.type.equals("logo", ignoreCase = true) || layer.type.equals("image", ignoreCase = true) -> {
                    val isLogo = layer.type.equals("logo", ignoreCase = true)
                    val baseWidth = if (isLogo) 120f else 160f
                    val minimumWidth = if (isLogo) 30f else 40f
                    val fallbackWidth = (baseWidth * (layer.scale / 100f)).coerceAtLeast(minimumWidth)
                    val imageData = remember(rawUrl, fullUrl) { decodeImageDataUri(rawUrl) ?: fullUrl }
                    AsyncImage(
                        model = ImageRequest.Builder(LocalContext.current)
                            .data(imageData)
                            .crossfade(true)
                            .build(),
                        contentDescription = if (isLogo) "Logo layer" else "Image layer",
                        contentScale = ContentScale.Fit,
                        modifier = layerModifier.width((layer.widthPx ?: fallbackWidth).dp)
                    )
                }
                layer.type.equals("text", ignoreCase = true) -> {
                    val fontSize = layer.fontSize ?: 22f
                    val text = when (layer.textTransform?.lowercase()) {
                        "uppercase" -> layer.text.orEmpty().uppercase()
                        "lowercase" -> layer.text.orEmpty().lowercase()
                        else -> layer.text.orEmpty()
                    }
                    val radius = layer.borderRadius?.filter { it.isDigit() || it == '.' }?.toFloatOrNull() ?: 8f
                    val (verticalPadding, horizontalPadding) = parseCssPadding(layer.padding)
                    val shape = RoundedCornerShape(radius.dp)
                    val background = parseCssColor(layer.bgColor, Color(0xD90F172A))
                    val borderTokens = layer.border?.split(Regex("\\s+")).orEmpty()
                    val borderWidth = borderTokens.firstOrNull()?.filter { it.isDigit() || it == '.' }?.toFloatOrNull() ?: 0f
                    val borderColor = borderTokens.firstOrNull { it.startsWith("#") || it.startsWith("rgb", ignoreCase = true) }
                        ?.let { parseCssColor(it, Color.Transparent) }
                    val decoration = when (layer.textDecoration?.lowercase()) {
                        "underline" -> TextDecoration.Underline
                        "line-through" -> TextDecoration.LineThrough
                        "underline line-through", "line-through underline" -> TextDecoration.combine(
                            listOf(TextDecoration.Underline, TextDecoration.LineThrough)
                        )
                        else -> TextDecoration.None
                    }
                    val alignment = when (layer.textAlign?.lowercase()) {
                        "left" -> TextAlign.Start
                        "right" -> TextAlign.End
                        else -> TextAlign.Center
                    }
                    val letterSpacing = layer.letterSpacing?.let { value ->
                        val trimmed = value.trim()
                        if (trimmed.endsWith("em")) {
                            (fontSize * (trimmed.removeSuffix("em").toFloatOrNull() ?: 0f)).sp
                        } else {
                            trimmed.removeSuffix("px").toFloatOrNull()?.sp
                        }
                    } ?: 0.sp
                    Text(
                        text = text,
                        color = parseCssColor(layer.color, Color.White),
                        textAlign = alignment,
                        style = TextStyle(
                            fontSize = fontSize.sp,
                            fontWeight = parseFontWeight(layer.fontWeight),
                            fontFamily = parseFontFamily(layer.fontFamily),
                            fontStyle = if (layer.fontStyle.equals("italic", ignoreCase = true)) FontStyle.Italic else FontStyle.Normal,
                            textDecoration = decoration,
                            letterSpacing = letterSpacing,
                            lineHeight = (fontSize * 1.25f).sp,
                            shadow = if (layer.stroke == true) Shadow(Color.Black, Offset(2f, 2f), 3f) else Shadow(Color.Black.copy(alpha = 0.6f), Offset(0f, 3f), 10f)
                        ),
                        modifier = layerModifier
                            .then(layer.widthPx?.let { Modifier.width(it.dp) } ?: Modifier)
                            .background(background, shape)
                            .then(if (borderWidth > 0f && borderColor != null) Modifier.border(borderWidth.dp, borderColor, shape) else Modifier)
                            .padding(horizontal = horizontalPadding.dp, vertical = verticalPadding.dp)
                    )
                }
                layer.type.equals("calories", ignoreCase = true) -> {
                    val cardShape = RoundedCornerShape(14.dp)
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(10.dp),
                        modifier = layerModifier
                            .width(224.dp)
                            .shadow(12.dp, cardShape)
                            .background(Color(0xE00F172A), cardShape)
                            .border(1.dp, Color.White.copy(alpha = 0.16f), cardShape)
                            .padding(horizontal = 16.dp, vertical = 12.dp)
                    ) {
                        if (layer.showFlame) Text(text = "🔥", fontSize = 22.sp)
                        Column(modifier = Modifier.weight(1f)) {
                            Row(verticalAlignment = Alignment.Bottom) {
                                Text(
                                    text = layer.calories?.takeIf { it.isNotBlank() } ?: "450",
                                    color = Color.White,
                                    fontSize = 22.sp,
                                    fontWeight = FontWeight.ExtraBold
                                )
                                Spacer(modifier = Modifier.width(2.dp))
                                Text(text = "kcal", color = Color(0xFF94A3B8), fontSize = 13.sp)
                            }
                            Text(
                                text = layer.subtitle?.takeIf { it.isNotBlank() } ?: "Per Serving",
                                color = Color(0xFFCBD5E1),
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Medium
                            )
                            Spacer(modifier = Modifier.height(8.dp))
                            Column {
                                Box(Modifier.fillMaxWidth().height(1.dp).background(Color.White.copy(alpha = 0.1f)))
                                Row(
                                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                                    modifier = Modifier.fillMaxWidth().padding(top = 6.dp)
                                ) {
                                    listOf(
                                        "P: ${layer.protein?.takeIf { it.isNotBlank() } ?: "24g"}",
                                        "C: ${layer.carbs?.takeIf { it.isNotBlank() } ?: "45g"}",
                                        "F: ${layer.fat?.takeIf { it.isNotBlank() } ?: "12g"}"
                                    ).forEach { label ->
                                        Text(
                                            text = label,
                                            color = Color(0xFFCBD5E1),
                                            fontSize = 11.sp,
                                            fontWeight = FontWeight.SemiBold,
                                            modifier = Modifier
                                                .background(Color.White.copy(alpha = 0.08f), RoundedCornerShape(6.dp))
                                                .padding(horizontal = 7.dp, vertical = 2.dp)
                                        )
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

private fun decodeImageDataUri(value: String): ByteArray? {
    if (!value.startsWith("data:", ignoreCase = true)) return null
    val commaIndex = value.indexOf(',')
    if (commaIndex < 0) return null

    val metadata = value.substring(5, commaIndex)
    val encodedData = value.substring(commaIndex + 1)
    return try {
        if (metadata.split(';').any { it.equals("base64", ignoreCase = true) }) {
            Base64.decode(encodedData, Base64.DEFAULT)
        } else {
            Uri.decode(encodedData).toByteArray(Charsets.UTF_8)
        }
    } catch (_: IllegalArgumentException) {
        null
    }
}

private fun parseCssColor(value: String?, fallback: Color): Color {
    if (value.isNullOrBlank()) return fallback
    val color = value.trim()
    if (color.equals("transparent", ignoreCase = true)) return Color.Transparent
    if (color.startsWith("rgba(", ignoreCase = true) && color.endsWith(")")) {
        val channels = color.substringAfter('(').substringBeforeLast(')').split(',').map { it.trim() }
        if (channels.size == 4) {
            val red = channels[0].toFloatOrNull()?.div(255f) ?: return fallback
            val green = channels[1].toFloatOrNull()?.div(255f) ?: return fallback
            val blue = channels[2].toFloatOrNull()?.div(255f) ?: return fallback
            val alpha = channels[3].toFloatOrNull() ?: return fallback
            return Color(red.coerceIn(0f, 1f), green.coerceIn(0f, 1f), blue.coerceIn(0f, 1f), alpha.coerceIn(0f, 1f))
        }
    }
    return try {
        Color(android.graphics.Color.parseColor(color))
    } catch (_: IllegalArgumentException) {
        fallback
    }
}

private fun parseCssPadding(value: String?): Pair<Float, Float> {
    if (value.isNullOrBlank()) return 6f to 14f
    val values = value.trim().split(Regex("\\s+")).mapNotNull { token ->
        token.filter { it.isDigit() || it == '.' || it == '-' }.toFloatOrNull()
    }
    if (values.isEmpty()) return 6f to 14f
    val vertical = values[0]
    val horizontal = if (values.size >= 2) values[1] else values[0]
    return vertical.coerceAtLeast(0f) to horizontal.coerceAtLeast(0f)
}

private fun parseFontWeight(value: String?): FontWeight {
    val weight = value?.lowercase()?.let {
        when (it) {
            "normal" -> 400
            "bold" -> 700
            else -> it.toIntOrNull()
        }
    } ?: 700
    return when {
        weight < 350 -> FontWeight.Light
        weight < 550 -> FontWeight.Normal
        weight < 650 -> FontWeight.Medium
        weight < 750 -> FontWeight.Bold
        else -> FontWeight.ExtraBold
    }
}

private fun parseFontFamily(value: String?): FontFamily = when {
    value.isNullOrBlank() -> FontFamily.SansSerif
    value.contains("cursive", ignoreCase = true) -> FontFamily.Cursive
    value.contains("mono", ignoreCase = true) -> FontFamily.Monospace
    value.contains("serif", ignoreCase = true) && !value.contains("sans-serif", ignoreCase = true) -> FontFamily.Serif
    else -> FontFamily.SansSerif
}

@Composable
private fun FullscreenStatusView(
    title: String,
    subtitle: String,
    showLoading: Boolean
) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(TVBackground)
            .padding(48.dp),
        contentAlignment = Alignment.Center
    ) {
        Column(
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Text(
                text = title,
                style = MaterialTheme.typography.headlineMedium,
                color = AnnapoornaGold,
                fontWeight = FontWeight.Bold
            )
            Spacer(modifier = Modifier.height(12.dp))
            Text(
                text = subtitle,
                style = MaterialTheme.typography.bodyLarge,
                color = TVTextSecondary
            )

            if (showLoading) {
                Spacer(modifier = Modifier.height(28.dp))
                CircularProgressIndicator(
                    color = AnnapoornaSaffron,
                    modifier = Modifier.size(36.dp)
                )
            }
        }
    }
}

@Composable
private fun StandbyScreenView(reason: String) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Color.Black),
        contentAlignment = Alignment.BottomEnd
    ) {
        Text(
            text = "Standby • $reason",
            color = Color.White.copy(alpha = 0.15f),
            fontSize = 12.sp,
            modifier = Modifier.padding(24.dp)
        )
    }
}
