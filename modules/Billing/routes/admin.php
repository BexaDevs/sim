<?php

use Illuminate\Support\Facades\Route;
use Modules\Billing\Http\Controllers\Admin\PaymentController;
use Modules\Billing\Http\Controllers\Admin\VoucherController;

Route::prefix('billing')->name('billing.')->group(function () {
    Route::middleware('can:billing.view')->group(function () {
        Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
        Route::get('/vouchers/export', [VoucherController::class, 'export'])->name('vouchers.export');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    });
    Route::middleware('can:billing.manage')->group(function () {
        Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::post('/payments/{transfer}/resolve', [PaymentController::class, 'resolve'])->name('payments.resolve');
    });
});
