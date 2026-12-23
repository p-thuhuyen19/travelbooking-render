@extends('layouts.app')
@section('title', 'Đăng ký – TRAVELBOOKING')
@section('content')
<main id="main-content" class="login-page register-page">
    @include('partials.auth-journey')

    <section class="login-card register-card" aria-labelledby="register-title">
        <div class="login-heading register-heading">
            <h1 id="register-title">Tạo tài khoản mới</h1>
            <p>Đăng ký nhanh để bắt đầu hành trình cùng TRAVELBOOKING.</p>
        </div>
        <form id="register-form" action="{{ route('register.submit') }}" method="post" novalidate>
            @csrf
            <div class="register-fields">
                <div class="form-field">
                    <label for="full_name">Họ và tên <span class="required" aria-hidden="true">*</span></label>
                    <div class="input-wrapper">
                        <img src="{{ asset('assets/register/ec91662b7f1fa04e.svg') }}" width="22" height="22" alt="">
                        <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" autocomplete="name" placeholder="Nhập họ và tên" maxlength="100" required aria-describedby="full_name-error" @if($errors->has('full_name')) aria-invalid="true" @endif>
                    </div>
                    <p id="full_name-error" class="field-error" aria-live="polite">@error('full_name'){{ $message }}@enderror</p>
                </div>
                <div class="form-field">
                    <label for="phone">Số điện thoại <span class="required" aria-hidden="true">*</span></label>
                    <div class="input-wrapper">
                        <img src="{{ asset('assets/register/9f6150fe4aec4be8.svg') }}" width="22" height="22" alt="">
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="Nhập số điện thoại" maxlength="12" required aria-describedby="phone-error" @if($errors->has('phone')) aria-invalid="true" @endif>
                    </div>
                    <p id="phone-error" class="field-error" aria-live="polite">@error('phone'){{ $message }}@enderror</p>
                </div>
                <div class="form-field register-email">
                    <label for="email">Email <span class="required" aria-hidden="true">*</span></label>
                    <div class="input-wrapper">
                        <img src="{{ asset('assets/register/26ee5b9a79fc7fff.svg') }}" width="22" height="22" alt="">
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autocapitalize="none" spellcheck="false" placeholder="Nhập địa chỉ email" maxlength="150" required aria-describedby="email-error" @if($errors->has('email')) aria-invalid="true" @endif>
                    </div>
                    <p id="email-error" class="field-error" aria-live="polite">@error('email'){{ $message }}@enderror</p>
                </div>
                <div class="form-field">
                    <label for="password">Mật khẩu <span class="required" aria-hidden="true">*</span></label>
                    <div class="input-wrapper">
                        <img src="{{ asset('assets/register/84b9740e2f467687.svg') }}" width="22" height="22" alt="">
                        <input id="password" name="password" type="password" autocomplete="new-password" placeholder="Nhập mật khẩu" minlength="8" maxlength="1024" required aria-describedby="password-error password-hint" @if($errors->has('password')) aria-invalid="true" @endif>
                        <button class="password-toggle" type="button" data-password-target="password" aria-label="Hiện mật khẩu" aria-controls="password" aria-pressed="false"><img src="{{ asset('assets/register/5832bcd56e7fd021.svg') }}" width="20" height="20" alt=""></button>
                    </div>
                    <p id="password-hint" class="password-hint">Ít nhất 8 ký tự</p>
                    <p id="password-error" class="field-error" aria-live="polite">@error('password'){{ $message }}@enderror</p>
                </div>
                <div class="form-field">
                    <label for="password_confirmation">Xác nhận mật khẩu <span class="required" aria-hidden="true">*</span></label>
                    <div class="input-wrapper">
                        <img src="{{ asset('assets/register/84b9740e2f467687.svg') }}" width="22" height="22" alt="">
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Nhập lại mật khẩu" maxlength="1024" required aria-describedby="password_confirmation-error" @if($errors->has('password_confirmation')) aria-invalid="true" @endif>
                        <button class="password-toggle" type="button" data-password-target="password_confirmation" aria-label="Hiện mật khẩu xác nhận" aria-controls="password_confirmation" aria-pressed="false"><img src="{{ asset('assets/register/5832bcd56e7fd021.svg') }}" width="20" height="20" alt=""></button>
                    </div>
                    <p id="password_confirmation-error" class="field-error" aria-live="polite">@error('password_confirmation'){{ $message }}@enderror</p>
                </div>
            </div>
            <div class="terms-field">
                <div class="terms-row">
                    <input id="terms" name="terms" type="checkbox" value="1" required @checked(old('terms')) aria-labelledby="terms-text" aria-describedby="terms-error" @if($errors->has('terms')) aria-invalid="true" @endif>
                    <div id="terms-text"><label for="terms">Tôi đồng ý </label><a class="text-button" href="{{ route('terms') }}">Điều khoản sử dụng</a> và <a class="text-button" href="{{ route('privacy') }}">Chính sách bảo mật</a><label for="terms"> TRAVELBOOKING.</label></div>
                </div>
                <p id="terms-error" class="field-error" aria-live="polite">@error('terms'){{ $message }}@enderror</p>
            </div>
            <p class="login-notice" role="status" @if(!session('register_notice')) hidden @endif>{{ session('register_notice') }}</p>
            <button class="primary-button register-submit" type="submit">Tạo tài khoản</button>
        </form>
        <p class="register-prompt">Đã có tài khoản? <a class="text-button" href="{{ route('login') }}">Đăng nhập</a></p>
    </section>
</main>
@endsection
