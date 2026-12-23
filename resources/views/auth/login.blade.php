@extends('layouts.app')
@section('title', 'Đăng nhập – TRAVELBOOKING')
@section('content')
<main id="main-content" class="login-page">
    @include('partials.auth-journey')

    <section class="login-card" aria-labelledby="login-title">
        <div class="login-heading">
            <h1 id="login-title">Chào mừng bạn trở lại!</h1>
            <p>Đăng nhập để tiếp tục hành trình của bạn.</p>
        </div>
        <form id="login-form" action="{{ route('login.submit') }}" method="post" novalidate>
            @csrf
            <div class="form-field">
                <label for="identity">Email hoặc số điện thoại <span class="required" aria-hidden="true">*</span></label>
                <div class="input-wrapper">
                    <img src="{{ asset('assets/login/7990e301076d78d1.svg') }}" width="22" height="22" alt="">
                    <input id="identity" name="identity" type="text" value="{{ old('identity') }}" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Nhập email hoặc số điện thoại" required maxlength="254" aria-describedby="identity-error" @if($errors->has('identity')) aria-invalid="true" @endif>
                </div>
                <p id="identity-error" class="field-error" aria-live="polite">@error('identity'){{ $message }}@enderror</p>
            </div>
            <div class="form-field password-field">
                <label for="password">Mật khẩu <span class="required" aria-hidden="true">*</span></label>
                <div class="input-wrapper">
                    <img src="{{ asset('assets/login/0cf6ecd51ab90b23.svg') }}" width="22" height="22" alt="">
                    <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Nhập mật khẩu" required maxlength="1024" aria-describedby="password-error" @if($errors->has('password')) aria-invalid="true" @endif>
                    <button id="toggle-password" class="password-toggle" type="button" aria-label="Hiện mật khẩu" aria-pressed="false" aria-controls="password"><img src="{{ asset('assets/login/657ea156f090af47.svg') }}" width="20" height="20" alt=""></button>
                </div>
                <p id="password-error" class="field-error" aria-live="polite">@error('password'){{ $message }}@enderror</p>
            </div>
            <div class="login-options">
                <label class="remember-me"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Ghi nhớ đăng nhập</span></label>
                <a class="text-button" href="{{ route('password.request') }}">Quên mật khẩu?</a>
            </div>
            <p id="login-notice" class="login-notice" role="status" @if(!session('login_notice')) hidden @endif>{{ session('login_notice') }}</p>
            <button class="primary-button login-submit" type="submit">Đăng nhập</button>
        </form>
        <div class="social-divider"><span>Hoặc đăng nhập bằng</span></div>
        @include('partials.social-login')
        <p class="register-prompt">Chưa có tài khoản? <a class="text-button" href="{{ route('register') }}">Đăng ký ngay</a></p>
        <div class="guest-option"><a href="{{ url('/') }}">Tiếp tục đặt dịch vụ không cần đăng nhập</a></div>
    </section>
</main>
@endsection
