<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Http\Controllers\AccountController;

Route::get('/nhut', fn () => 'Hello');
Route::get('/dang-nhap', fn () => auth('travel')->check() ? redirect()->route('dashboard') : view('auth.login'))->middleware('guest')->name('login');
Route::redirect('/login', '/dang-nhap');
Route::view('/dang-ky', 'auth.register')->middleware('guest')->name('register');
Route::redirect('/register', '/dang-ky');
Route::post('/dang-nhap', [AccountController::class, 'login'])->middleware(['guest:web,travel', 'throttle:travel-auth'])->name('login.submit');
Route::post('/dang-ky', [AccountController::class, 'register'])->middleware(['guest:web,travel', 'throttle:travel-auth'])->name('register.submit');
Route::post('/dang-xuat', [AccountController::class, 'logout'])->middleware('auth')->name('logout');

require __DIR__.'/recovery.php';
require __DIR__.'/social.php';
require __DIR__.'/portal.php';

require __DIR__.'/admin.php';
require __DIR__.'/phan-quyen.php';

Route::view('/trung-tam-ho-tro', 'trung-tam-ho-tro')
    ->name('support.index');

// Trip selection for flights, buses and trains.
Route::get('/tim-chuyen/{slug}', [\App\Http\Controllers\TimChuyenController::class, 'index'])
    ->whereIn('slug', ['may-bay', 'xe-khach', 'tau-hoa'])->name('tim-chuyen');
Route::get('/tim-chuyen/{slug}/du-lieu', [\App\Http\Controllers\TimChuyenController::class, 'data'])
    ->whereIn('slug', ['may-bay', 'xe-khach', 'tau-hoa'])->name('tim-chuyen.du-lieu');
Route::get('/dat-ve/tom-tat', [\App\Http\Controllers\TimChuyenController::class, 'tomTat'])->name('dat-ve.tom-tat');

require __DIR__.'/chon-ghe.php';
require __DIR__.'/thanh-toan.php';

require __DIR__.'/site-integration.php';
require __DIR__.'/booking-flow.php';



// Legacy links used by the independently developed screens.

Route::redirect('/don-dat-cua-toi', '/don-cua-toi');

Route::post('/chatbot', [\App\Http\Controllers\ChatbotController::class, 'reply'])
    ->middleware('throttle:10,1')->name('chatbot');