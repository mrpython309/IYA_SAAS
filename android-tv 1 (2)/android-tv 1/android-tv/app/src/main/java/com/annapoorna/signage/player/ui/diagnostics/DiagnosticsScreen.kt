package com.annapoorna.signage.player.ui.diagnostics

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.tv.material3.MaterialTheme
import androidx.tv.material3.Text
import com.annapoorna.signage.player.BuildConfig
import com.annapoorna.signage.player.ui.components.TVFocusableButton
import com.annapoorna.signage.player.ui.theme.AnnapoornaGold
import com.annapoorna.signage.player.ui.theme.AnnapoornaSaffron
import com.annapoorna.signage.player.ui.theme.TVBackground
import com.annapoorna.signage.player.ui.theme.TVCardBorder
import com.annapoorna.signage.player.ui.theme.TVSurface
import com.annapoorna.signage.player.ui.theme.TVTextPrimary
import com.annapoorna.signage.player.ui.theme.TVTextSecondary

@Composable
fun DiagnosticsScreen(
    viewModel: DiagnosticsViewModel,
    lastVideoRecovery: String?,
    onBackToPlayer: () -> Unit,
    onUnpaired: () -> Unit,
    onExitApp: () -> Unit = {},
    modifier: Modifier = Modifier
) {
    val info by viewModel.info.collectAsState()
    val isBusy by viewModel.isBusy.collectAsState()
    val actionMessage by viewModel.actionMessage.collectAsState()
    val context = LocalContext.current

    LaunchedEffect(Unit) {
        viewModel.loadDiagnostics()
    }

    Box(
        modifier = modifier
            .fillMaxSize()
            .background(TVBackground)
            .padding(48.dp),
        contentAlignment = Alignment.Center
    ) {
        Column(
            modifier = Modifier
                .width(760.dp)
                .background(TVSurface, RoundedCornerShape(16.dp))
                .border(1.dp, TVCardBorder, RoundedCornerShape(16.dp))
                .padding(32.dp)
                .verticalScroll(rememberScrollState())
        ) {
            // Header
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box(
                    modifier = Modifier
                        .width(5.dp)
                        .height(28.dp)
                        .background(AnnapoornaSaffron, RoundedCornerShape(2.dp))
                )
                Spacer(modifier = Modifier.width(12.dp))
                Text(
                    text = "Player Diagnostics & Settings",
                    style = MaterialTheme.typography.headlineSmall,
                    color = AnnapoornaGold,
                    fontWeight = FontWeight.Bold
                )
            }

            Spacer(modifier = Modifier.height(24.dp))

            // Details List
            val currentInfo = info
            if (currentInfo != null) {
                DiagnosticRow(label = "Application Version", value = BuildConfig.APP_VERSION_NAME)
                DiagnosticRow(label = "Playback Engine", value = "Android Media3")
                DiagnosticRow(label = "Last video recovery", value = lastVideoRecovery ?: "None recorded")
                DiagnosticRow(label = "Screen Code", value = currentInfo.screenCode)
                DiagnosticRow(label = "Screen Name", value = currentInfo.screenName)
                DiagnosticRow(label = "Server URL", value = currentInfo.serverUrl)
                DiagnosticRow(label = "Display URL", value = currentInfo.playerUrl)
                DiagnosticRow(
                    label = "Previous Native Cache",
                    value = "${currentInfo.cachedFilesCount} files (${formatBytes(currentInfo.cacheSizeBytes)})"
                )
            }

            Spacer(modifier = Modifier.height(28.dp))

            // Action Buttons
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(12.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                TVFocusableButton(
                    text = "Back to Playback",
                    onClick = { if (!isBusy) onBackToPlayer() },
                    isPrimary = true
                )

                TVFocusableButton(
                    text = if (isBusy) "Please Wait…" else "Clear Cache",
                    onClick = { viewModel.clearCache(context) }
                )

                TVFocusableButton(
                    text = "Unpair Screen",
                    onClick = { viewModel.unpair(context, onUnpaired) }
                )

                TVFocusableButton(
                    text = "Exit App",
                    onClick = onExitApp
                )
            }
            actionMessage?.let { message ->
                Spacer(modifier = Modifier.height(12.dp))
                Text(text = message, fontSize = 13.sp, color = TVTextSecondary)
            }
        }
    }
}

@Composable
private fun DiagnosticRow(label: String, value: String) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(vertical = 6.dp),
        horizontalArrangement = Arrangement.SpaceBetween
    ) {
        Text(
            text = label,
            modifier = Modifier.weight(1f),
            fontSize = 15.sp,
            color = TVTextSecondary
        )
        Text(
            text = value,
            modifier = Modifier.weight(2f),
            fontSize = 15.sp,
            fontWeight = FontWeight.SemiBold,
            textAlign = TextAlign.End,
            color = TVTextPrimary
        )
    }
}

private fun formatBytes(bytes: Long): String {
    return when {
        bytes >= 1024 * 1024 * 1024 -> String.format("%.2f GB", bytes.toDouble() / (1024 * 1024 * 1024))
        bytes >= 1024 * 1024 -> String.format("%.1f MB", bytes.toDouble() / (1024 * 1024))
        bytes >= 1024 -> String.format("%.1f KB", bytes.toDouble() / 1024)
        else -> "$bytes B"
    }
}
