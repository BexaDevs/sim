<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/app');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1,register');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');


// Android sender APK (rate limited: it is the largest response the server sends).
Route::get('/download/simping.apk', \App\Http\Controllers\ApkDownloadController::class)->middleware('throttle:20,1,apk')->name('apk');

// Privacy policy and account deletion: public pages linked from the app and the Google Play listing.
Route::get('/privacy', [\App\Http\Controllers\AccountController::class, 'privacy'])->name('privacy');
Route::get('/account/delete', [\App\Http\Controllers\AccountController::class, 'deletionInfo'])->name('account.delete');
Route::delete('/app/api/account', [\App\Http\Controllers\AccountController::class, 'destroy'])->middleware(['auth', 'throttle:5,1,account-delete']);
