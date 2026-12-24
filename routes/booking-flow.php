<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DatabaseBookingController;

Route::get('/dat-ve/thanh-toan/{id}', [DatabaseBookingController::class,'payment'])->whereNumber('id')->name('booking.payment');
Route::post('/dat-ve/thanh-toan/{id}', [DatabaseBookingController::class,'pay'])->whereNumber('id')->middleware('throttle:travel-auth')->block(10,10)->name('booking.payment.store');
Route::post('/dat-ve/thanh-toan/{id}/sua', [DatabaseBookingController::class,'edit'])->whereNumber('id')->middleware('throttle:travel-auth')->block(10,10)->name('booking.payment.edit');
Route::post('/dat-ve/{type}/ma-uu-dai', [DatabaseBookingController::class,'coupon'])->whereIn('type',['may-bay','xe-khach','tau-hoa'])->middleware('throttle:travel-live')->name('booking.coupon');
Route::get('/dat-ve/ket-qua/{id}', [DatabaseBookingController::class,'result'])->whereNumber('id')->name('booking.result');
Route::get('/dat-ve/chuyen-khoan/{id}', [\App\Http\Controllers\SepayController::class,'qr'])->whereNumber('id')->name('sepay.qr');
Route::get('/dat-ve/chuyen-khoan/{id}/trang-thai', [\App\Http\Controllers\SepayController::class,'trangThai'])->whereNumber('id')->name('sepay.trang-thai');
Route::get('/dat-ve/vnpay/tra-ve', [\App\Http\Controllers\VnpayController::class,'return'])->name('vnpay.return');
Route::get('/dat-ve/momo/{id}', [\App\Http\Controllers\MomoController::class,'qr'])->whereNumber('id')->name('momo.qr');
Route::get('/dat-ve/momo/{id}/trang-thai', [\App\Http\Controllers\MomoController::class,'status'])->whereNumber('id')->name('momo.status');
Route::get('/dat-ve/momo/tra-ve', [\App\Http\Controllers\MomoController::class,'return'])->name('momo.return');
