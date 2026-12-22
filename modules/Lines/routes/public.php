<?php

use Illuminate\Support\Facades\Route;
use Modules\Lines\Http\Controllers\App\LineController;
use Modules\Lines\Http\Controllers\App\PairingCodeController;

// Receiver page JSON API (same-origin session + CSRF).
Route::middleware('auth')->prefix('app/api')->group(function () {
    Route::get('/lines', [LineController::class, 'index']);
    Route::post('/pairing-codes', [PairingCodeController::class, 'store'])->middleware('throttle:5,1,pairing-code');
});
