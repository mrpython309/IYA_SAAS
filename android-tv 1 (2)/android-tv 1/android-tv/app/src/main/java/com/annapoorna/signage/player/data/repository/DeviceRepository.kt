package com.annapoorna.signage.player.data.repository

import com.annapoorna.signage.player.core.common.Resource
import com.annapoorna.signage.player.core.network.NetworkClient
import com.annapoorna.signage.player.core.network.models.OfflineRequest
import com.annapoorna.signage.player.core.network.models.RegisterRequest
import com.annapoorna.signage.player.core.security.SecureStorage
import com.annapoorna.signage.player.domain.model.ScreenConfig
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

class DeviceRepository(
    private val networkClient: NetworkClient,
    private val secureStorage: SecureStorage
) {

    suspend fun pairWithPasscode(
        passcode: String,
        serverUrl: String = secureStorage.getServerUrl()
    ): Resource<ScreenConfig> = withContext(Dispatchers.IO) {
        try {
            if (serverUrl.isNotBlank()) {
                secureStorage.saveServerUrl(serverUrl)
            }
            val api = networkClient.getApiService()
            val response = api.register(
                RegisterRequest(
                    screenCode = null,
                    pairingCode = passcode.trim()
                )
            )

            if (response.isSuccessful && response.body() != null) {
                val body = response.body()!!
                secureStorage.saveAuthToken(body.token)
                secureStorage.saveScreenCode(body.screen.code)
                secureStorage.saveScreenName(body.screen.name)
                secureStorage.saveOrientation(body.screen.orientation)

                val config = ScreenConfig(
                    code = body.screen.code,
                    name = body.screen.name ?: body.screen.code,
                    orientation = body.screen.orientation ?: "landscape"
                )
                Resource.Success(config)
            } else {
                val errorMsg = response.errorBody()?.string() ?: "Pairing failed (${response.code()})"
                Resource.Error(
                    message = if (response.code() == 422) "Invalid 4-digit passcode: $passcode." else errorMsg,
                    code = response.code()
                )
            }
        } catch (e: Exception) {
            Resource.Error(
                message = "Unable to connect to server: ${e.localizedMessage}",
                throwable = e
            )
        }
    }

    suspend fun pollPasscode(passcode: String): Resource<ScreenConfig> = withContext(Dispatchers.IO) {
        try {
            val api = networkClient.getApiService()
            val response = api.pollCode(passcode.trim())

            if (response.isSuccessful && response.body() != null) {
                val body = response.body()!!
                if (body.paired && body.token != null && body.screen != null) {
                    secureStorage.saveAuthToken(body.token)
                    secureStorage.saveScreenCode(body.screen.code)
                    secureStorage.saveScreenName(body.screen.name)
                    secureStorage.saveOrientation(body.screen.orientation)

                    val config = ScreenConfig(
                        code = body.screen.code,
                        name = body.screen.name ?: body.screen.code,
                        orientation = body.screen.orientation ?: "landscape"
                    )
                    Resource.Success(config)
                } else {
                    Resource.Error("Screen is waiting for pairing.")
                }
            } else {
                Resource.Error("Passcode not recognized.")
            }
        } catch (e: Exception) {
            Resource.Error("Poll error: ${e.localizedMessage}", throwable = e)
        }
    }

    suspend fun pairDevice(
        screenCode: String,
        pairingCode: String,
        serverUrl: String
    ): Resource<ScreenConfig> = withContext(Dispatchers.IO) {
        try {
            secureStorage.saveServerUrl(serverUrl)

            val api = networkClient.getApiService()
            val response = api.register(
                RegisterRequest(
                    screenCode = screenCode.trim(),
                    pairingCode = pairingCode.trim()
                )
            )

            if (response.isSuccessful && response.body() != null) {
                val body = response.body()!!
                secureStorage.saveAuthToken(body.token)
                secureStorage.saveScreenCode(body.screen.code)
                secureStorage.saveScreenName(body.screen.name)
                secureStorage.saveOrientation(body.screen.orientation)

                val config = ScreenConfig(
                    code = body.screen.code,
                    name = body.screen.name ?: body.screen.code,
                    orientation = body.screen.orientation ?: "landscape"
                )
                Resource.Success(config)
            } else {
                val errorMsg = response.errorBody()?.string() ?: "Pairing failed (${response.code()})"
                Resource.Error(
                    message = if (response.code() == 422) "Pairing code is not valid for screen $screenCode." else errorMsg,
                    code = response.code()
                )
            }
        } catch (e: Exception) {
            Resource.Error(
                message = "Unable to connect to Annapoorna SMS server: ${e.localizedMessage}",
                throwable = e
            )
        }
    }

    suspend fun sendOfflineSignal(): Boolean = withContext(Dispatchers.IO) {
        val screenCode = secureStorage.getScreenCode() ?: return@withContext false
        try {
            val response = networkClient.getApiService().sendOffline(OfflineRequest(screenCode))
            response.isSuccessful
        } catch (e: Exception) {
            false
        }
    }

    fun unpair(): Unit {
        secureStorage.clearAll()
    }

    fun isPaired(): Boolean = secureStorage.isPaired()

    fun getStoredScreenCode(): String? = secureStorage.getScreenCode()

    fun getStoredScreenName(): String? = secureStorage.getScreenName()

    fun getStoredServerUrl(): String = secureStorage.getServerUrl()

    fun getStoredOrientation(): String = secureStorage.getOrientation()

    fun isAudioEnabled(): Boolean = secureStorage.isAudioEnabled()

    fun getVolume(): Int = secureStorage.getVolume()
}
