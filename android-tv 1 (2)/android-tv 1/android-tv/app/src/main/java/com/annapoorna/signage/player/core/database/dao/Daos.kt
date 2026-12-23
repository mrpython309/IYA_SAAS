package com.annapoorna.signage.player.core.database.dao

import androidx.room.Dao
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.Query
import androidx.room.Update
import com.annapoorna.signage.player.core.database.entities.CachedMediaEntity
import com.annapoorna.signage.player.core.database.entities.PlaybackStateEntity

@Dao
interface CachedMediaDao {
    @Query("SELECT * FROM cached_media WHERE mediaId = :mediaId LIMIT 1")
    suspend fun getMediaById(mediaId: Long): CachedMediaEntity?

    @Query("SELECT * FROM cached_media")
    suspend fun getAllCachedMedia(): List<CachedMediaEntity>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertOrUpdate(media: CachedMediaEntity)

    @Query("UPDATE cached_media SET lastAccessedAt = :time WHERE mediaId = :mediaId")
    suspend fun updateLastAccessed(mediaId: Long, time: Long = System.currentTimeMillis())

    @Query("DELETE FROM cached_media WHERE mediaId = :mediaId")
    suspend fun deleteById(mediaId: Long)

    @Query("SELECT SUM(fileSize) FROM cached_media")
    suspend fun getTotalCacheSize(): Long?

    @Query("SELECT * FROM cached_media ORDER BY lastAccessedAt ASC")
    suspend fun getOldestMedia(): List<CachedMediaEntity>
}

@Dao
interface PlaybackStateDao {
    @Query("SELECT * FROM playback_state WHERE screenCode = :screenCode LIMIT 1")
    suspend fun getStateForScreen(screenCode: String): PlaybackStateEntity?

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun saveState(state: PlaybackStateEntity)

    @Query("DELETE FROM playback_state WHERE screenCode = :screenCode")
    suspend fun clearState(screenCode: String)
}
