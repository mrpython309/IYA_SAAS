package com.annapoorna.signage.player.core.network

import android.os.Build
import com.annapoorna.signage.player.BuildConfig
import com.annapoorna.signage.player.core.security.SecureStorage
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

class NetworkClient(private val secureStorage: SecureStorage) {

    private var currentBaseUrl: String = ""
    private var cachedApiService: ApiService? = null

    companion object {
        fun isEmulator(): Boolean {
            val fp = Build.FINGERPRINT.orEmpty()
            val model = Build.MODEL.orEmpty()
            val hardware = Build.HARDWARE.orEmpty()
            val product = Build.PRODUCT.orEmpty()
            return (fp.startsWith("generic")
                    || fp.startsWith("unknown")
                    || model.contains("google_sdk", ignoreCase = true)
                    || model.contains("Emulator", ignoreCase = true)
                    || model.contains("Android SDK", ignoreCase = true)
                    || hardware.contains("goldfish", ignoreCase = true)
                    || hardware.contains("ranchu", ignoreCase = true)
                    || product.contains("sdk", ignoreCase = true)
                    || product.contains("emulator", ignoreCase = true)
                    || product.contains("vbox86p", ignoreCase = true))
        }

        fun sanitizeServerUrl(rawUrl: String): String {
            var url = rawUrl.trim()
            if (url.isBlank()) {
                return BuildConfig.DEFAULT_SERVER_URL
            }
            if (!url.startsWith("http://", ignoreCase = true) && !url.startsWith("https://", ignoreCase = true)) {
                url = "http://$url"
            }
            if (!url.endsWith("/")) {
                url += "/"
            }
            if (isEmulator()) {
                url = url.replace("://127.0.0.1", "://10.0.2.2")
                    .replace("://localhost", "://10.0.2.2")
            }
            return url
        }
    }

    val okHttpClient: OkHttpClient by lazy {
        val logging = HttpLoggingInterceptor().apply {
            level = HttpLoggingInterceptor.Level.BASIC
        }

        OkHttpClient.Builder()
            .addInterceptor(AuthInterceptor(secureStorage))
            .addInterceptor(logging)
            .connectTimeout(15, TimeUnit.SECONDS)
            .readTimeout(30, TimeUnit.SECONDS)
            .writeTimeout(30, TimeUnit.SECONDS)
            .retryOnConnectionFailure(true)
            .build()
    }

    @Synchronized
    fun getApiService(): ApiService {
        val serverUrl = sanitizeServerUrl(secureStorage.getServerUrl())
        if (cachedApiService != null && currentBaseUrl == serverUrl) {
            return cachedApiService!!
        }

        currentBaseUrl = serverUrl
        val retrofit = Retrofit.Builder()
            .baseUrl(currentBaseUrl)
            .client(okHttpClient)
            .addConverterFactory(GsonConverterFactory.create())
            .build()

        cachedApiService = retrofit.create(ApiService::class.java)
        return cachedApiService!!
    }

    fun resolveMediaUrl(url: String): String {
        val serverUrl = sanitizeServerUrl(secureStorage.getServerUrl())
        val resolved = if (url.startsWith("http://", ignoreCase = true) || url.startsWith("https://", ignoreCase = true)) {
            url
        } else {
            val base = serverUrl.trimEnd('/')
            val path = if (url.startsWith("/")) url else "/$url"
            base + path
        }
        return resolved
    }
}
