package com.annapoorna.signage.player.core.network

import com.annapoorna.signage.player.core.network.models.AcknowledgeRequest
import com.annapoorna.signage.player.core.network.models.ContentResponse
import com.annapoorna.signage.player.core.network.models.HeartbeatRequest
import com.annapoorna.signage.player.core.network.models.HeartbeatResponse
import com.annapoorna.signage.player.core.network.models.OfflineRequest
import com.annapoorna.signage.player.core.network.models.RegisterRequest
import com.annapoorna.signage.player.core.network.models.RegisterResponse
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Path
import retrofit2.http.Query

interface ApiService {

    @POST("api/tv/register")
    suspend fun register(
        @Body request: RegisterRequest
    ): Response<RegisterResponse>

    @GET("api/tv/poll-code/{pairingCode}")
    suspend fun pollCode(
        @Path("pairingCode") pairingCode: String
    ): Response<com.annapoorna.signage.player.core.network.models.PollResponse>

    @POST("api/tv/offline")
    suspend fun sendOffline(
        @Body request: OfflineRequest
    ): Response<Map<String, Any>>

    @POST("api/tv/{screenCode}/live-state")
    suspend fun reportLiveState(
        @Path("screenCode") screenCode: String,
        @Body state: Map<String, @JvmSuppressWildcards Any>
    ): Response<Map<String, Any>>

    @POST("api/tv/heartbeat")
    suspend fun sendHeartbeat(
        @Body request: HeartbeatRequest
    ): Response<HeartbeatResponse>

    @GET("api/tv/{screenCode}/content")
    suspend fun getContent(
        @Path("screenCode") screenCode: String,
        @Query("version") version: String? = null
    ): Response<ContentResponse>

    @GET("api/tv/{screenCode}/playlist")
    suspend fun getPlaylist(
        @Path("screenCode") screenCode: String
    ): Response<ContentResponse>

    @POST("api/tv/{screenCode}/acknowledge")
    suspend fun acknowledge(
        @Path("screenCode") screenCode: String,
        @Body request: AcknowledgeRequest
    ): Response<Map<String, Any>>
}
