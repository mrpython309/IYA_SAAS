<?php

use App\Http\Controllers\Api\TvController;
use Illuminate\Support\Facades\Route;

Route::post('/tv/register', [TvController::class, 'register'])->middleware('throttle:tv-pairing');
Route::post('/tv/pair-code', [TvController::class, 'pairByCode'])->middleware('throttle:tv-pairing');
Route::get('/tv/poll-code/{pairingCode}', [TvController::class, 'pollByCode'])->middleware('throttle:tv-pairing');

Route::middleware(['screen.token', 'throttle:tv'])->group(function () {
    Route::match(['get', 'post'], '/tv/{screen:screen_code}/live-state', [TvController::class, 'liveState']);
    Route::post('/tv/offline', [TvController::class, 'offline']);
    Route::post('/tv/heartbeat', [TvController::class, 'heartbeat']);
    Route::get('/tv/{screen:screen_code}/content', [TvController::class, 'content']);
    Route::get('/tv/{screen:screen_code}/playlist', [TvController::class, 'playlist']);
    Route::post('/tv/{screen:screen_code}/acknowledge', [TvController::class, 'acknowledge']);
});
