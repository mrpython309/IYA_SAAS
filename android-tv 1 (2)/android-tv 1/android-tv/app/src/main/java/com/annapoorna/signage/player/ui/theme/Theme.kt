package com.annapoorna.signage.player.ui.theme

import androidx.compose.runtime.Composable
import androidx.tv.material3.MaterialTheme
import androidx.tv.material3.darkColorScheme

val TVDarkColorScheme = darkColorScheme(
    primary = AnnapoornaSaffron,
    onPrimary = TVTextPrimary,
    primaryContainer = AnnapoornaMaroon,
    onPrimaryContainer = TVTextPrimary,
    secondary = AnnapoornaAmber,
    onSecondary = TVBackground,
    secondaryContainer = AnnapoornaGold,
    onSecondaryContainer = TVBackground,
    tertiary = AnnapoornaGold,
    onTertiary = TVBackground,
    tertiaryContainer = AnnapoornaAmber,
    onTertiaryContainer = TVBackground,
    background = TVBackground,
    onBackground = TVTextPrimary,
    surface = TVSurface,
    onSurface = TVTextPrimary,
    surfaceVariant = TVSurfaceVariant,
    onSurfaceVariant = TVTextSecondary,
    error = StatusOffline,
    onError = TVTextPrimary,
    border = TVCardBorder
)

@Composable
fun AnnapoornaSignageTheme(
    content: @Composable () -> Unit
) {
    MaterialTheme(
        colorScheme = TVDarkColorScheme,
        typography = TVTypography,
        content = content
    )
}
