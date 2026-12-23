# Annapoorna Signage Player Proguard Rules

# Keep Retrofit and Gson models
-keepattributes Signature
-keepattributes *Annotation*
-keep class com.annapoorna.signage.player.core.network.models.** { *; }

# Keep Room entities and DAOs
-keep class androidx.room.** { *; }
-keep class com.annapoorna.signage.player.core.database.entities.** { *; }
-dontwarn androidx.room.paging.**

# Media3 ExoPlayer
-keep class androidx.media3.exoplayer.** { *; }
-keep class androidx.media3.ui.** { *; }
-keep class androidx.media3.common.** { *; }

# OkHttp & Retrofit
-dontwarn okhttp3.**
-dontwarn okio.**
-dontwarn retrofit2.**
