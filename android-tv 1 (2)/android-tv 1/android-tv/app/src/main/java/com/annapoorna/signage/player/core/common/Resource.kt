package com.annapoorna.signage.player.core.common

sealed class Resource<out T> {
    data class Success<out T>(val data: T) : Resource<T>()
    data class Error(val message: String, val throwable: Throwable? = null, val code: Int? = null) : Resource<Nothing>()
    object Loading : Resource<Nothing>()
}
