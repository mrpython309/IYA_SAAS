package com.annapoorna.signage.player.ui.pairing

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.annapoorna.signage.player.core.common.Resource
import com.annapoorna.signage.player.data.repository.DeviceRepository
import com.annapoorna.signage.player.domain.model.ScreenConfig
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch

sealed class PairingUiState {
    object Idle : PairingUiState()
    object Pairing : PairingUiState()
    data class Success(val config: ScreenConfig) : PairingUiState()
    data class Error(val message: String) : PairingUiState()
}

class PairingViewModel(
    private val deviceRepository: DeviceRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow<PairingUiState>(PairingUiState.Idle)
    val uiState: StateFlow<PairingUiState> = _uiState.asStateFlow()

    // Zeetaminds Display Security Key (4-digit passcode shown on the TV)
    val displayPasscode = MutableStateFlow("8367")

    // Remote D-Pad Entered 4-digit Passcode
    val inputPasscode = MutableStateFlow("")

    val serverUrl = MutableStateFlow(deviceRepository.getStoredServerUrl())

    // Polling job for Zeetaminds zero-touch pairing
    private var pollJob: Job? = null

    init {
        // Zero-touch polling disabled; using remote 4-digit passcode entry
    }

    private fun startPolling() {
        pollJob?.cancel()
        pollJob = viewModelScope.launch {
            while (isActive) {
                delay(3000)
                if (_uiState.value is PairingUiState.Success) break
                val code = displayPasscode.value.trim()
                if (code.length == 4) {
                    when (val result = deviceRepository.pollPasscode(code)) {
                        is Resource.Success -> {
                            _uiState.value = PairingUiState.Success(result.data)
                            break
                        }
                        is Resource.Error -> {
                            // Keep polling quietly
                        }
                        is Resource.Loading -> {}
                    }
                }
            }
        }
    }

    fun appendDigit(digit: String) {
        if (_uiState.value is PairingUiState.Pairing || _uiState.value is PairingUiState.Success) return
        if (inputPasscode.value.length < 4 && digit.all { it.isDigit() }) {
            inputPasscode.value += digit
            if (inputPasscode.value.length == 4) {
                submitPasscode()
            }
        }
    }

    fun deleteDigit() {
        if (_uiState.value is PairingUiState.Pairing || _uiState.value is PairingUiState.Success) return
        if (inputPasscode.value.isNotEmpty()) {
            inputPasscode.value = inputPasscode.value.dropLast(1)
        }
    }

    fun clearDigits() {
        if (_uiState.value is PairingUiState.Pairing || _uiState.value is PairingUiState.Success) return
        inputPasscode.value = ""
    }

    fun submitPasscode() {
        if (_uiState.value is PairingUiState.Pairing || _uiState.value is PairingUiState.Success) return
        val code = inputPasscode.value.trim()
        if (code.length != 4) {
            _uiState.value = PairingUiState.Error("Please enter all 4 digits.")
            return
        }

        _uiState.value = PairingUiState.Pairing
        viewModelScope.launch {
            when (val result = deviceRepository.pairWithPasscode(code, serverUrl.value)) {
                is Resource.Success -> {
                    _uiState.value = PairingUiState.Success(result.data)
                }
                is Resource.Error -> {
                    _uiState.value = PairingUiState.Error(result.message)
                }
                is Resource.Loading -> {}
            }
        }
    }

    override fun onCleared() {
        super.onCleared()
        pollJob?.cancel()
    }
}
