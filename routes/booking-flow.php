<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DatabaseBookingController;

Route::get('/dat-ve/thanh-toan/{id}', [DatabaseBookingController::class,'payment'])->whereNumber('id')->name('booking.payment');
Route::post('/dat-ve/thanh-toan/{id}', [DatabaseBookingController::class,'pay'])->whereNumber('id')->middleware('throttle:travel-auth')->block(10,10)->name('booking.payment.store');
Route::get('/dat-ve/ket-qua/{id}', [DatabaseBookingController::class,'result'])->whereNumber('id')->name('booking.result');
