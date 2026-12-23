package com.annapoorna.signage.player.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.focusable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.focus.onFocusChanged
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.tv.material3.Text
import com.annapoorna.signage.player.ui.theme.AnnapoornaGold
import com.annapoorna.signage.player.ui.theme.AnnapoornaSaffron
import com.annapoorna.signage.player.ui.theme.TVCardBorder
import com.annapoorna.signage.player.ui.theme.TVFocusRing
import com.annapoorna.signage.player.ui.theme.TVSurface
import com.annapoorna.signage.player.ui.theme.TVSurfaceVariant
import com.annapoorna.signage.player.ui.theme.TVTextPrimary

@Composable
fun TVNumericKeypad(
    onDigit: (String) -> Unit,
    onDelete: () -> Unit,
    onSubmit: () -> Unit,
    modifier: Modifier = Modifier
) {
    val rows = listOf(
        listOf("1", "2", "3"),
        listOf("4", "5", "6"),
        listOf("7", "8", "9"),
        listOf("DEL", "0", "OK")
    )

    Column(
        modifier = modifier
            .background(TVSurface, RoundedCornerShape(16.dp))
            .border(1.5.dp, TVCardBorder, RoundedCornerShape(16.dp))
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        rows.forEach { row ->
            Row(
                horizontalArrangement = Arrangement.spacedBy(10.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                row.forEach { key ->
                    when (key) {
                        "DEL" -> TVNumpadKey(
                            label = "⌫",
                            isAction = true,
                            onClick = onDelete
                        )
                        "OK" -> TVNumpadKey(
                            label = "PAIR",
                            isPrimary = true,
                            onClick = onSubmit
                        )
                        else -> TVNumpadKey(
                            label = key,
                            onClick = { onDigit(key) }
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun TVNumpadKey(
    label: String,
    isAction: Boolean = false,
    isPrimary: Boolean = false,
    onClick: () -> Unit
) {
    var isFocused by remember { mutableStateOf(false) }

    Box(
        modifier = Modifier
            .size(width = 62.dp, height = 48.dp)
            .onFocusChanged { isFocused = it.isFocused }
            .border(
                width = if (isFocused) 2.5.dp else 1.dp,
                color = when {
                    isFocused -> TVFocusRing
                    isPrimary -> AnnapoornaGold.copy(alpha = 0.5f)
                    else -> TVCardBorder
                },
                shape = RoundedCornerShape(10.dp)
            )
            .background(
                when {
                    isFocused -> AnnapoornaSaffron
                    isPrimary -> AnnapoornaSaffron.copy(alpha = 0.35f)
                    isAction -> TVSurfaceVariant.copy(alpha = 0.7f)
                    else -> TVSurfaceVariant
                },
                RoundedCornerShape(10.dp)
            )
            .clickable(
                interactionSource = remember { MutableInteractionSource() },
                indication = null,
                onClick = onClick
            )
            .focusable(),
        contentAlignment = Alignment.Center
    ) {
        Text(
            text = label,
            fontSize = if (label.length > 2) 13.sp else 18.sp,
            fontWeight = FontWeight.Bold,
            color = when {
                isFocused -> TVTextPrimary
                isPrimary -> AnnapoornaGold
                else -> TVTextPrimary
            }
        )
    }
}
