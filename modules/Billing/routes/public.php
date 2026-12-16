<?php

use Illuminate\Support\Facades\Route;
use Modules\Billing\Http\Controllers\App\VoucherRedeemController;

Route::middleware('auth')->prefix('app/api')->group(function () {
    Route::post('/vouchers/redeem', VoucherRedeemController::class)->middleware('throttle:10,1');
});
