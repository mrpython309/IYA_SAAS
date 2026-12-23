package com.annapoorna.signage.player.ui.pairing

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.input.key.Key
import androidx.compose.ui.input.key.KeyEventType
import androidx.compose.ui.input.key.key
import androidx.compose.ui.input.key.onPreviewKeyEvent
import androidx.compose.ui.input.key.type
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.tv.material3.Text
import com.annapoorna.signage.player.domain.model.ScreenConfig
import com.annapoorna.signage.player.ui.components.TVNumericKeypad
import com.annapoorna.signage.player.ui.theme.AnnapoornaGold
import com.annapoorna.signage.player.ui.theme.AnnapoornaSaffron
import com.annapoorna.signage.player.ui.theme.StatusOffline
import com.annapoorna.signage.player.ui.theme.TVCardBorder
import com.annapoorna.signage.player.ui.theme.TVSurface
import com.annapoorna.signage.player.ui.theme.TVSurfaceVariant
import com.annapoorna.signage.player.ui.theme.TVTextPrimary
import com.annapoorna.signage.player.ui.theme.TVTextSecondary

@Composable
fun PairingScreen(
    viewModel: PairingViewModel,
    onPairedSuccess: (ScreenConfig) -> Unit,
    modifier: Modifier = Modifier
) {
    val uiState by viewModel.uiState.collectAsState()
    val inputPasscode by viewModel.inputPasscode.collectAsState()
    val serverUrl by viewModel.serverUrl.collectAsState()

    LaunchedEffect(uiState) {
        if (uiState is PairingUiState.Success) {
            onPairedSuccess((uiState as PairingUiState.Success).config)
        }
    }

    Box(
        modifier = modifier
            .fillMaxSize()
            .background(
                Brush.radialGradient(
                    colors = listOf(
                        Color(0xFF0F172A),
                        Color(0xFF060A12)
                    ),
                    radius = 1800f
                )
            )
            .onPreviewKeyEvent { event ->
                if (event.type == KeyEventType.KeyDown) {
                    when (event.key) {
                        Key.Zero, Key.NumPad0 -> { viewModel.appendDigit("0"); true }
                        Key.One, Key.NumPad1 -> { viewModel.appendDigit("1"); true }
                        Key.Two, Key.NumPad2 -> { viewModel.appendDigit("2"); true }
                        Key.Three, Key.NumPad3 -> { viewModel.appendDigit("3"); true }
                        Key.Four, Key.NumPad4 -> { viewModel.appendDigit("4"); true }
                        Key.Five, Key.NumPad5 -> { viewModel.appendDigit("5"); true }
                        Key.Six, Key.NumPad6 -> { viewModel.appendDigit("6"); true }
                        Key.Seven, Key.NumPad7 -> { viewModel.appendDigit("7"); true }
                        Key.Eight, Key.NumPad8 -> { viewModel.appendDigit("8"); true }
                        Key.Nine, Key.NumPad9 -> { viewModel.appendDigit("9"); true }
                        Key.Backspace -> { viewModel.deleteDigit(); true }
                        Key.Enter, Key.DirectionCenter -> {
                            if (inputPasscode.length == 4) {
                                viewModel.submitPasscode()
                                true
                            } else false
                        }
                        else -> false
                    }
                } else false
            },
        contentAlignment = Alignment.Center
    ) {
        // Only the 4-digit passcode keypad card (as shown in image 2)
        Column(
            modifier = Modifier
                .widthIn(max = 360.dp)
                .background(TVSurface, RoundedCornerShape(20.dp))
                .border(1.5.dp, TVCardBorder, RoundedCornerShape(20.dp))
                .padding(horizontal = 28.dp, vertical = 24.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.Center
        ) {
            Text(
                text = "ENTER 4-DIGIT PASSCODE",
                fontSize = 12.sp,
                fontWeight = FontWeight.Bold,
                color = AnnapoornaSaffron,
                letterSpacing = 1.5.sp
            )

            Spacer(modifier = Modifier.height(6.dp))
            Text(
                text = "Server: ${serverUrl.removePrefix("https://").removePrefix("http://").trimEnd('/')}",
                fontSize = 11.sp,
                color = TVTextSecondary
            )

            Spacer(modifier = Modifier.height(14.dp))

            // 4-Digit Input PIN Slots
            Row(
                horizontalArrangement = Arrangement.spacedBy(10.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                for (i in 0 until 4) {
                    val digit = inputPasscode.getOrNull(i)
                    val isCurrentSlot = i == inputPasscode.length
                    Box(
                        modifier = Modifier
                            .size(width = 46.dp, height = 54.dp)
                            .clip(RoundedCornerShape(10.dp))
                            .background(if (digit != null) TVSurfaceVariant else Color(0xFF0F172A))
                            .border(
                                width = if (isCurrentSlot) 2.dp else 1.dp,
                                color = when {
                                    isCurrentSlot -> AnnapoornaGold
                                    digit != null -> AnnapoornaSaffron
                                    else -> TVCardBorder
                                },
                                shape = RoundedCornerShape(10.dp)
                            ),
                        contentAlignment = Alignment.Center
                    ) {
                        Text(
                            text = digit?.toString() ?: "•",
                            fontSize = 24.sp,
                            fontWeight = FontWeight.Bold,
                            color = if (digit != null) TVTextPrimary else Color.DarkGray
                        )
                    }
                }
            }

            Spacer(modifier = Modifier.height(16.dp))

            // TV Remote Number Pad (3x4 Grid)
            TVNumericKeypad(
                onDigit = { viewModel.appendDigit(it) },
                onDelete = { viewModel.deleteDigit() },
                onSubmit = { viewModel.submitPasscode() }
            )

            // Progress / Error display
            AnimatedVisibility(
                visible = uiState is PairingUiState.Pairing,
                enter = fadeIn(),
                exit = fadeOut()
            ) {
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    modifier = Modifier.padding(top = 10.dp)
                ) {
                    CircularProgressIndicator(
                        color = AnnapoornaSaffron,
                        modifier = Modifier.size(18.dp),
                        strokeWidth = 2.dp
                    )
                    Spacer(modifier = Modifier.width(8.dp))
                    Text(text = "Verifying Passcode...", fontSize = 12.sp, color = AnnapoornaGold)
                }
            }

            if (uiState is PairingUiState.Error) {
                Text(
                    text = (uiState as PairingUiState.Error).message,
                    fontSize = 11.sp,
                    color = StatusOffline,
                    fontWeight = FontWeight.SemiBold,
                    textAlign = TextAlign.Center,
                    modifier = Modifier.padding(top = 8.dp)
                )
            }
        }
    }
}
