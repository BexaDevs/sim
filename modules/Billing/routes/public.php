<?php

use Illuminate\Support\Facades\Route;
use Modules\Billing\Http\Controllers\App\InvoiceController;
use Modules\Billing\Http\Controllers\App\VoucherRedeemController;

Route::middleware('auth')->prefix('app/api')->group(function () {
    Route::post('/vouchers/redeem', VoucherRedeemController::class)->middleware('throttle:10,1,voucher');
    Route::post('/lines/{line}/invoices', [InvoiceController::class, 'store'])->middleware('throttle:10,1,invoice');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
});
