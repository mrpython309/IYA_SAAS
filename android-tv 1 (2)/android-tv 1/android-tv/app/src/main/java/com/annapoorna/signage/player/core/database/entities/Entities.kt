package com.annapoorna.signage.player.core.database.entities

import androidx.room.Entity
import androidx.room.PrimaryKey

@Entity(tableName = "cached_media")
data class CachedMediaEntity(
    @PrimaryKey
    val mediaId: Long,
    val name: String,
    val type: String,
    val remoteUrl: String,
    val localFilePath: String,
    val fileSize: Long,
    val durationSeconds: Float?,
    val cachedAt: Long = System.currentTimeMillis(),
    val lastAccessedAt: Long = System.currentTimeMillis()
)

@Entity(tableName = "playback_state")
data class PlaybackStateEntity(
    @PrimaryKey
    val screenCode: String,
    val version: String,
    val playback: String,
    val activeUntil: String?,
    val rawJson: String,
    val updatedAt: Long = System.currentTimeMillis()
)
