<?php

use Illuminate\Support\Facades\Route;
use Modules\Relay\Http\Controllers\App\DeviceController;

Route::middleware('auth')->prefix('app/api')->group(function () {
    Route::post('/devices', [DeviceController::class, 'store'])->middleware('throttle:10,1');
    Route::put('/devices/{device}/push', [DeviceController::class, 'updatePush']);
    Route::delete('/devices/{device}', [DeviceController::class, 'destroy']);
});
