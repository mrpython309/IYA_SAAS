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
import androidx.compose.foundation.layout.fillMaxWidth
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
import com.annapoorna.signage.player.ui.theme.AnnapoornaSaffron
import com.annapoorna.signage.player.ui.theme.TVCardBorder
import com.annapoorna.signage.player.ui.theme.TVFocusRing
import com.annapoorna.signage.player.ui.theme.TVSurface
import com.annapoorna.signage.player.ui.theme.TVSurfaceVariant
import com.annapoorna.signage.player.ui.theme.TVTextPrimary

@Composable
fun TVVirtualKeyboard(
    onChar: (String) -> Unit,
    onBackspace: () -> Unit,
    onClear: () -> Unit,
    modifier: Modifier = Modifier
) {
    val rows = listOf(
        listOf("A", "B", "C", "D", "E", "F", "G", "1", "2", "3"),
        listOf("H", "I", "J", "K", "L", "M", "N", "4", "5", "6"),
        listOf("O", "P", "Q", "R", "S", "T", "U", "7", "8", "9"),
        listOf("V", "W", "X", "Y", "Z", "-", "_", ":", "/", "0")
    )

    Column(
        modifier = modifier
            .background(TVSurface, RoundedCornerShape(12.dp))
            .border(1.dp, TVCardBorder, RoundedCornerShape(12.dp))
            .padding(12.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        rows.forEach { row ->
            Row(
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                row.forEach { char ->
                    TVKey(
                        label = char,
                        onClick = { onChar(char) }
                    )
                }
            }
        }

        // Action row: SPACE, BACKSPACE, CLEAR
        Row(
            horizontalArrangement = Arrangement.spacedBy(8.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            TVActionKey(label = "SPACE", width = 110.dp, onClick = { onChar(" ") })
            TVActionKey(label = "DEL", width = 90.dp, onClick = onBackspace)
            TVActionKey(label = "CLEAR", width = 90.dp, onClick = onClear)
        }
    }
}

@Composable
private fun TVKey(
    label: String,
    onClick: () -> Unit
) {
    var isFocused by remember { mutableStateOf(false) }

    Box(
        modifier = Modifier
            .size(38.dp)
            .onFocusChanged { isFocused = it.isFocused }
            .border(
                width = if (isFocused) 2.5.dp else 1.dp,
                color = if (isFocused) TVFocusRing else TVCardBorder,
                shape = RoundedCornerShape(6.dp)
            )
            .background(
                if (isFocused) AnnapoornaSaffron else TVSurfaceVariant,
                RoundedCornerShape(6.dp)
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
            fontSize = 15.sp,
            fontWeight = FontWeight.Bold,
            color = TVTextPrimary
        )
    }
}

@Composable
private fun TVActionKey(
    label: String,
    width: androidx.compose.ui.unit.Dp,
    onClick: () -> Unit
) {
    var isFocused by remember { mutableStateOf(false) }

    Box(
        modifier = Modifier
            .size(width = width, height = 38.dp)
            .onFocusChanged { isFocused = it.isFocused }
            .border(
                width = if (isFocused) 2.5.dp else 1.dp,
                color = if (isFocused) TVFocusRing else TVCardBorder,
                shape = RoundedCornerShape(6.dp)
            )
            .background(
                if (isFocused) AnnapoornaSaffron else TVSurfaceVariant,
                RoundedCornerShape(6.dp)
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
            fontSize = 13.sp,
            fontWeight = FontWeight.SemiBold,
            color = TVTextPrimary
        )
    }
}
