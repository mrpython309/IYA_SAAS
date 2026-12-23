package com.annapoorna.signage.player.ui.components

import androidx.compose.animation.animateColorAsState
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.focusable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.scale
import androidx.compose.ui.focus.onFocusChanged
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp
import androidx.tv.material3.MaterialTheme
import androidx.tv.material3.Text
import com.annapoorna.signage.player.ui.theme.AnnapoornaSaffron
import com.annapoorna.signage.player.ui.theme.TVCardBorder
import com.annapoorna.signage.player.ui.theme.TVFocusRing
import com.annapoorna.signage.player.ui.theme.TVSurface
import com.annapoorna.signage.player.ui.theme.TVTextPrimary

@Composable
fun TVFocusableButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    isPrimary: Boolean = false,
    contentPadding: PaddingValues = PaddingValues(horizontal = 24.dp, vertical = 12.dp)
) {
    var isFocused by remember { mutableStateOf(false) }
    val scale by animateFloatAsState(targetValue = if (isFocused) 1.05f else 1.0f, label = "button_scale")

    val backgroundColor by animateColorAsState(
        targetValue = when {
            isFocused && isPrimary -> AnnapoornaSaffron
            isFocused -> TVFocusRing.copy(alpha = 0.35f)
            isPrimary -> AnnapoornaSaffron.copy(alpha = 0.85f)
            else -> TVSurface
        },
        label = "button_bg"
    )

    val borderColor by animateColorAsState(
        targetValue = if (isFocused) TVFocusRing else TVCardBorder,
        label = "button_border"
    )

    Box(
        modifier = modifier
            .scale(scale)
            .onFocusChanged { isFocused = it.isFocused }
            .border(
                width = if (isFocused) 3.dp else 1.dp,
                color = borderColor,
                shape = RoundedCornerShape(8.dp)
            )
            .background(backgroundColor, RoundedCornerShape(8.dp))
            .clickable(
                interactionSource = remember { MutableInteractionSource() },
                indication = null,
                onClick = onClick
            )
            .focusable()
            .padding(contentPadding),
        contentAlignment = Alignment.Center
    ) {
        Text(
            text = text,
            style = MaterialTheme.typography.labelLarge,
            color = TVTextPrimary
        )
    }
}
