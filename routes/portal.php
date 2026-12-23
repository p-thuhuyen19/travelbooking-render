<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\BookingController;

Route::get('/', [PortalController::class,'page'])->name('home');
Route::get('/uu-dai', [PortalController::class,'page'])->name('offers');
Route::get('/kham-pha', [PortalController::class,'page'])->name('explore');
Route::get('/tim-chuyen', [PortalController::class,'search'])->name('portal.search');
Route::get('/chon-chuyen', [PortalController::class,'choose'])->name('booking.choose');
Route::get('/du-lieu-truc-tiep', [PortalController::class,'live'])->middleware('throttle:travel-live')->name('portal.live');
Route::get('/chuyen/{trip}/ghe', [BookingController::class,'seats'])->whereNumber('trip')->name('trip.seats');
Route::get('/dat-ve/{trip}', [BookingController::class,'form'])->whereNumber('trip')->name('booking.form');
Route::post('/dat-ve', [BookingController::class,'create'])->middleware('throttle:travel-auth')->block(10,10)->name('booking.create');
Route::get('/don-cua-toi', [BookingController::class,'mine'])->name('booking.mine');
Route::get('/don-dat-ve/{id}', [BookingController::class,'show'])->whereNumber('id')->name('booking.show');
Route::get('/don-dat-ve/{id}/truc-tiep', [BookingController::class,'live'])->whereNumber('id')->middleware('throttle:travel-live')->name('booking.live');
Route::post('/don-dat-ve/{id}/thanh-toan-thu', [BookingController::class,'pay'])->whereNumber('id')->middleware('throttle:travel-auth')->name('booking.pay');
Route::post('/don-dat-ve/{id}/huy', [BookingController::class,'cancel'])->whereNumber('id')->middleware('throttle:travel-auth')->name('booking.cancel');
Route::get('/chi-tiet-dat-ve', fn () => redirect()->route('booking.mine'))->name('booking.detail');
Route::get('/tra-cuu-don', [BookingController::class,'lookup'])->name('booking.lookup');
Route::post('/tra-cuu-don', [BookingController::class,'lookup'])->middleware('throttle:10,1')->name('booking.find');
Route::post('/don-cua-toi/danh-gia', [BookingController::class,'review'])->middleware('throttle:10,1')->name('booking.review');
