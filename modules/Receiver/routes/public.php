<?php

use Illuminate\Support\Facades\Route;
use Modules\Receiver\Http\Controllers\AppController;

// Receiver app pages. Data comes from the /app/api/* JSON endpoints of the Lines, Relay and Billing modules.
Route::middleware('auth')->prefix('app')->controller(AppController::class)->group(function () {
    Route::get('/', 'home')->name('app');
    Route::get('/pair', 'pair')->name('app.pair');
    Route::get('/guide', 'guide')->name('app.guide');
    Route::get('/settings', 'settings')->name('app.settings');
    Route::get('/lines/{line}', 'line')->whereNumber('line')->name('app.line');
    Route::get('/lines/{line}/pay', 'pay')->whereNumber('line')->name('app.pay');
});
