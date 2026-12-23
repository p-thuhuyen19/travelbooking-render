<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RecoveryController;

Route::middleware('guest')->group(function () {
    Route::get('/quen-mat-khau', [RecoveryController::class, 'request'])->name('password.request');
    Route::post('/quen-mat-khau', [RecoveryController::class, 'send'])->middleware('throttle:travel-recovery')->name('password.email');
    Route::get('/nhap-ma-xac-thuc', [RecoveryController::class, 'otp'])->name('password.otp');
    Route::post('/nhap-ma-xac-thuc', [RecoveryController::class, 'verify'])->middleware('throttle:travel-auth')->name('password.otp.verify');
    Route::post('/gui-lai-ma', [RecoveryController::class, 'resend'])->middleware('throttle:travel-recovery')->name('password.otp.resend');
    Route::get('/dat-lai-mat-khau', [RecoveryController::class, 'reset'])->name('password.reset');
    Route::post('/dat-lai-mat-khau', [RecoveryController::class, 'update'])->middleware('throttle:travel-auth')->name('password.update');
    Route::get('/dat-lai-mat-khau-thanh-cong', [RecoveryController::class, 'success'])->name('password.success');
});
