package com.annapoorna.signage.player.core.database

import android.content.Context
import androidx.room.Database
import androidx.room.Room
import androidx.room.RoomDatabase
import com.annapoorna.signage.player.core.database.dao.CachedMediaDao
import com.annapoorna.signage.player.core.database.dao.PlaybackStateDao
import com.annapoorna.signage.player.core.database.entities.CachedMediaEntity
import com.annapoorna.signage.player.core.database.entities.PlaybackStateEntity

@Database(
    entities = [CachedMediaEntity::class, PlaybackStateEntity::class],
    version = 1,
    exportSchema = false
)
abstract class AppDatabase : RoomDatabase() {
    abstract fun cachedMediaDao(): CachedMediaDao
    abstract fun playbackStateDao(): PlaybackStateDao

    companion object {
        @Volatile
        private var INSTANCE: AppDatabase? = null

        fun getInstance(context: Context): AppDatabase {
            return INSTANCE ?: synchronized(this) {
                val instance = Room.databaseBuilder(
                    context.applicationContext,
                    AppDatabase::class.java,
                    "annapoorna_signage.db"
                ).fallbackToDestructiveMigration().build()
                INSTANCE = instance
                instance
            }
        }
    }
}
