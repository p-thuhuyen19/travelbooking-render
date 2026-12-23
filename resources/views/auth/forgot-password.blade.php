@extends('layouts.app')
@section('title', 'Quên mật khẩu – TRAVELBOOKING')

@section('content')
@php
    $method = old('method') === 'phone' ? 'phone' : 'email';
    $isPhone = $method === 'phone';
    $emailIcon = asset(file_exists(public_path('assets/forgot/f347c1f39d7a1a52.svg')) ? 'assets/forgot/f347c1f39d7a1a52.svg' : 'assets/register/26ee5b9a79fc7fff.svg');
    $phoneIcon = asset(file_exists(public_path('assets/forgot/3077d1b85512be65.svg')) ? 'assets/forgot/3077d1b85512be65.svg' : 'assets/register/9f6150fe4aec4be8.svg');
@endphp
<main id="main-content" class="login-page forgot-page">
    @include('partials.auth-journey')

    <section class="login-card forgot-card" aria-labelledby="forgot-title">
        <div class="login-heading forgot-heading">
            <h1 id="forgot-title">Quên mật khẩu?</h1>
            <p>Chúng tôi sẽ giúp bạn lấy lại quyền truy cập tài khoản.</p>
        </div>
        <form id="forgot-form" action="{{ route('password.email') }}" method="post" novalidate>
            @csrf
            <input type="hidden" id="recovery-method" name="method" value="{{ $method }}">
            <div class="recovery-choice" role="group" aria-labelledby="recovery-label">
                <p id="recovery-label">Bạn muốn nhận mã xác thực qua đâu?</p>
                <div class="recovery-options">
                    <button type="button" class="recovery-option" data-method="email" data-icon="{{ $emailIcon }}" aria-pressed="{{ $isPhone ? 'false' : 'true' }}">
                        <img src="{{ $emailIcon }}" alt="">Email
                    </button>
                    <button type="button" class="recovery-option" data-method="phone" data-icon="{{ $phoneIcon }}" aria-pressed="{{ $isPhone ? 'true' : 'false' }}">
                        <img src="{{ $phoneIcon }}" alt="">Số điện thoại
                    </button>
                </div>
            </div>
            <div class="form-field recovery-field">
                <label for="recovery-contact"><span id="recovery-contact-label">{{ $isPhone ? 'Số điện thoại đã đăng ký' : 'Email đã đăng ký' }}</span> <span class="required" aria-hidden="true">*</span></label>
                <div class="input-wrapper">
                    <img id="recovery-icon" src="{{ $isPhone ? $phoneIcon : $emailIcon }}" alt="">
                    <input id="recovery-contact" name="contact" type="{{ $isPhone ? 'tel' : 'email' }}" value="{{ old('contact') }}" placeholder="{{ $isPhone ? 'Nhập số điện thoại' : 'Nhập địa chỉ email' }}" autocomplete="{{ $isPhone ? 'tel' : 'email' }}" maxlength="{{ $isPhone ? 12 : 254 }}" required aria-describedby="recovery-contact-error" @if($errors->has('contact')) aria-invalid="true" @endif>
                </div>
                <p id="recovery-contact-error" class="field-error" aria-live="polite">@error('contact'){{ $message }}@enderror</p>
            </div>
            <p id="forgot-notice" class="login-notice" role="status" @if(!session('forgot_notice')) hidden @endif>{{ session('forgot_notice') }}</p>
            <button type="submit" class="primary-button forgot-submit">Gửi mã xác thực</button>
        </form>
        <div class="forgot-back">
            <a class="text-button" href="{{ route('login') }}">
                @if(file_exists(public_path('assets/forgot/89c2f8b9a6eebe3f.svg')))
                    <img src="{{ asset('assets/forgot/89c2f8b9a6eebe3f.svg') }}" alt="">
                @else
                    <span aria-hidden="true">←</span>
                @endif
                Quay lại đăng nhập
            </a>
        </div>
    </section>
</main>
@endsection
