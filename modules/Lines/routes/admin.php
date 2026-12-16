<?php

use Illuminate\Support\Facades\Route;
use Modules\Lines\Http\Controllers\Admin\CustomerController;
use Modules\Lines\Http\Controllers\Admin\LineController;

Route::middleware('can:lines.view')->group(function () {
    Route::get('/customers', [CustomerController::class, 'index'])->name('lines.customers.index');
    Route::get('/customers/{user}', [CustomerController::class, 'show'])->name('lines.customers.show');
    Route::get('/lines', [LineController::class, 'index'])->name('lines.index');
    Route::get('/lines/{line}', [LineController::class, 'show'])->name('lines.show');
});

Route::middleware('can:lines.manage')->group(function () {
    Route::post('/customers/{user}/suspend', [CustomerController::class, 'suspend'])->name('lines.customers.suspend');
    Route::post('/customers/{user}/unsuspend', [CustomerController::class, 'unsuspend'])->name('lines.customers.unsuspend');
    Route::delete('/customers/{user}', [CustomerController::class, 'destroy'])->name('lines.customers.destroy');
    Route::post('/lines/{line}/extend', [LineController::class, 'extend'])->name('lines.extend');
    Route::post('/lines/{line}/suspend', [LineController::class, 'suspend'])->name('lines.suspend');
    Route::post('/lines/{line}/unsuspend', [LineController::class, 'unsuspend'])->name('lines.unsuspend');
    Route::put('/lines/{line}/max-receivers', [LineController::class, 'maxReceivers'])->name('lines.max-receivers');
    Route::post('/senders/{sender}/revoke', [LineController::class, 'revokeSender'])->name('lines.senders.revoke');
    Route::post('/receivers/{device}/revoke', [LineController::class, 'revokeReceiver'])->name('lines.receivers.revoke');
});
