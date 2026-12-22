<?php

use Illuminate\Support\Facades\Route;
use Modules\Lines\Http\Controllers\Sender\HeartbeatController;
use Modules\Lines\Http\Controllers\Sender\PairController;
use Modules\Lines\Http\Controllers\Sender\SimsController;

Route::prefix('sender')->group(function () {
    Route::post('/pair', PairController::class)->middleware('throttle:10,1,pair');

    Route::middleware(['sender', 'throttle:120,1,sender'])->group(function () {
        Route::put('/sims', SimsController::class);
        Route::post('/heartbeat', HeartbeatController::class);
    });
});
