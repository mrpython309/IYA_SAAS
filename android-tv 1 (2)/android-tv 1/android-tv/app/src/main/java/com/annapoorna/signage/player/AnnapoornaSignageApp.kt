package com.annapoorna.signage.player

import android.app.Application
import com.annapoorna.signage.player.core.database.AppDatabase
import com.annapoorna.signage.player.core.network.NetworkClient
import com.annapoorna.signage.player.core.security.SecureStorage
import com.annapoorna.signage.player.data.repository.ContentRepository
import com.annapoorna.signage.player.data.repository.DeviceRepository
import com.annapoorna.signage.player.data.repository.MediaCacheRepository

class AnnapoornaSignageApp : Application() {

    lateinit var secureStorage: SecureStorage
        private set
    lateinit var networkClient: NetworkClient
        private set
    lateinit var database: AppDatabase
        private set
    lateinit var mediaCacheRepository: MediaCacheRepository
        private set
    lateinit var deviceRepository: DeviceRepository
        private set
    lateinit var contentRepository: ContentRepository
        private set

    override fun onCreate() {
        super.onCreate()
        instance = this

        secureStorage = SecureStorage(this)
        networkClient = NetworkClient(secureStorage)
        database = AppDatabase.getInstance(this)
        mediaCacheRepository = MediaCacheRepository(this, networkClient, database)
        deviceRepository = DeviceRepository(networkClient, secureStorage)
        contentRepository = ContentRepository(
            networkClient = networkClient,
            secureStorage = secureStorage,
            database = database,
            mediaCacheRepository = mediaCacheRepository
        )
    }

    companion object {
        lateinit var instance: AnnapoornaSignageApp
            private set
    }
}
