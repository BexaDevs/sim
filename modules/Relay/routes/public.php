<?php

use Illuminate\Support\Facades\Route;
use Modules\Relay\Http\Controllers\App\DeviceController;
use Modules\Relay\Http\Controllers\App\EnvelopeController;

Route::middleware('auth')->prefix('app/api')->group(function () {
    Route::post('/devices', [DeviceController::class, 'store'])->middleware('throttle:10,1,device');
    Route::put('/devices/{device}/push', [DeviceController::class, 'updatePush']);
    Route::delete('/devices/{device}', [DeviceController::class, 'destroy']);
    Route::post('/devices/{device}/test-push', [DeviceController::class, 'testPush'])->middleware('throttle:6,1,test-push');
    Route::get('/devices/{device}/envelopes', [EnvelopeController::class, 'index']);
    Route::post('/devices/{device}/ack', [EnvelopeController::class, 'ack']);
});
