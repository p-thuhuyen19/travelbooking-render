<?php

use App\Http\Controllers\Auth\SocialLoginController;
use Illuminate\Support\Facades\Route;

// Các đường dẫn đăng nhập mạng xã hội dành cho người chưa đăng nhập.
Route::middleware('guest')->group(function () {
    // Bước 1: Chuyển trình duyệt từ website sang Google.
    Route::get('/auth/google', [
        SocialLoginController::class,
        'redirectToGoogle',
    ])->name('social.google.redirect');

    // Bước 2: Nhận kết quả khi Google chuyển người dùng về website.
    // Đường dẫn này phải khớp với GOOGLE_REDIRECT_URI trong .env
    // và Authorized redirect URIs đã đăng ký trên Google Cloud.
    Route::get('/auth/google/callback', [
        SocialLoginController::class,
        'handleGoogleCallback',
    ])->name('social.google.callback');

    // Bắt đầu đăng nhập Facebook:
    // gọi hàm chuyển người dùng sang trang xác thực của Facebook.
    Route::get('/auth/facebook', [
        SocialLoginController::class,
        'redirectToFacebook',
    ])->name('social.facebook.redirect');

    // Nhận kết quả sau khi Facebook chuyển người dùng về website.
    // Đường dẫn phải khớp với FACEBOOK_REDIRECT_URI trong .env.
    Route::get('/auth/facebook/callback', [
        SocialLoginController::class,
        'handleFacebookCallback',
    ])->name('social.facebook.callback');
});