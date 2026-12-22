<?php

use Illuminate\Support\Facades\Route;
use Modules\Relay\Http\Controllers\Sender\EventController;
use Modules\Relay\Http\Controllers\Sender\KeysController;

Route::prefix('sender')->middleware(['sender', 'throttle:120,1,sender'])->group(function () {
    Route::get('/lines/{line}/keys', KeysController::class)->whereNumber('line');
    Route::post('/lines/{line}/events', EventController::class)->whereNumber('line');
});
