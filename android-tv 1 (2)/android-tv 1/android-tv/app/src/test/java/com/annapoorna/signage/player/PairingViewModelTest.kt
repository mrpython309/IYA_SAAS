package com.annapoorna.signage.player

import com.annapoorna.signage.player.core.common.Resource
import com.annapoorna.signage.player.data.repository.DeviceRepository
import com.annapoorna.signage.player.domain.model.ScreenConfig
import com.annapoorna.signage.player.ui.pairing.PairingUiState
import com.annapoorna.signage.player.ui.pairing.PairingViewModel
import io.mockk.coEvery
import io.mockk.coVerify
import io.mockk.every
import io.mockk.mockk
import kotlinx.coroutines.CompletableDeferred
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.test.StandardTestDispatcher
import kotlinx.coroutines.test.resetMain
import kotlinx.coroutines.test.runCurrent
import kotlinx.coroutines.test.runTest
import kotlinx.coroutines.test.setMain
import org.junit.After
import org.junit.Assert.assertTrue
import org.junit.Before
import org.junit.Test

@OptIn(ExperimentalCoroutinesApi::class)
class PairingViewModelTest {
    private val dispatcher = StandardTestDispatcher()
    private val repository = mockk<DeviceRepository>()

    @Before
    fun setUp() {
        Dispatchers.setMain(dispatcher)
        every { repository.getStoredServerUrl() } returns BuildConfig.DEFAULT_SERVER_URL
    }

    @After
    fun tearDown() {
        Dispatchers.resetMain()
    }

    @Test
    fun `fourth digit and repeated submit send one request while allowing retry after failure`() = runTest(dispatcher) {
        val pending = CompletableDeferred<Resource<ScreenConfig>>()
        coEvery { repository.pairWithPasscode("4076", BuildConfig.DEFAULT_SERVER_URL) } coAnswers {
            pending.await()
        }
        val viewModel = PairingViewModel(repository)

        "4076".forEach { viewModel.appendDigit(it.toString()) }
        viewModel.submitPasscode()
        viewModel.submitPasscode()
        runCurrent()

        coVerify(exactly = 1) { repository.pairWithPasscode("4076", BuildConfig.DEFAULT_SERVER_URL) }
        assertTrue(viewModel.uiState.value is PairingUiState.Pairing)

        pending.complete(Resource.Error("Connection interrupted"))
        runCurrent()
        assertTrue(viewModel.uiState.value is PairingUiState.Error)

        viewModel.submitPasscode()
        runCurrent()
        coVerify(exactly = 2) { repository.pairWithPasscode("4076", BuildConfig.DEFAULT_SERVER_URL) }
    }

    @Test
    fun `submitting after success does not rotate the pairing token again`() = runTest(dispatcher) {
        coEvery { repository.pairWithPasscode("4076", BuildConfig.DEFAULT_SERVER_URL) } returns
            Resource.Success(ScreenConfig("TV-TEST", "Test screen", "landscape"))
        val viewModel = PairingViewModel(repository)

        "4076".forEach { viewModel.appendDigit(it.toString()) }
        runCurrent()
        assertTrue(viewModel.uiState.value is PairingUiState.Success)

        viewModel.submitPasscode()
        runCurrent()
        coVerify(exactly = 1) { repository.pairWithPasscode("4076", BuildConfig.DEFAULT_SERVER_URL) }
    }
}
