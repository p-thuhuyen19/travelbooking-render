@extends('auth.recovery.layout', ['pageTitle' => 'Quên mật khẩu'])
@section('recovery-content')
@php
    $selected = old('method', $method ?? 'email') === 'phone' ? 'phone' : 'email';
    $isPhone = $selected === 'phone';
    $mailIcon = asset('assets/register/26ee5b9a79fc7fff.svg');
    $phoneIcon = asset('assets/register/9f6150fe4aec4be8.svg');
@endphp
<div class="login-heading recovery-heading">
    <h1 id="recovery-title">Quên mật khẩu?</h1>
    <p>Chúng tôi sẽ giúp bạn lấy lại quyền truy cập tài khoản.</p>
</div>
<form id="recovery-contact-form" action="{{ route('password.email') }}" method="post" novalidate>
    @csrf
    <input type="hidden" name="method" id="recovery-method" value="{{ $selected }}">
    <p class="recovery-label" id="method-label">Bạn muốn nhận mã xác thực qua đâu?</p>
    <div class="recovery-options" role="group" aria-labelledby="method-label">
        <button type="button" class="recovery-option" data-method="email" data-icon="{{ $mailIcon }}" aria-pressed="{{ $isPhone ? 'false' : 'true' }}"><img src="{{ $mailIcon }}" alt="">Email</button>
        <button type="button" class="recovery-option" data-method="phone" data-icon="{{ $phoneIcon }}" aria-pressed="{{ $isPhone ? 'true' : 'false' }}"><img src="{{ $phoneIcon }}" alt="">Số điện thoại</button>
    </div>
    <div class="form-field recovery-contact-field">
        <label for="recovery-contact"><span id="contact-label">{{ $isPhone ? 'Số điện thoại đã đăng ký' : 'Email đã đăng ký' }}</span> <span class="required">*</span></label>
        <div class="input-wrapper">
            <img id="contact-icon" src="{{ $isPhone ? $phoneIcon : $mailIcon }}" alt="">
            <input id="recovery-contact" name="contact" type="{{ $isPhone ? 'tel' : 'email' }}" autocomplete="{{ $isPhone ? 'tel' : 'email' }}" maxlength="{{ $isPhone ? 12 : 254 }}" placeholder="{{ $isPhone ? 'Nhập số điện thoại' : 'Nhập địa chỉ email' }}" value="{{ old('contact') }}" required aria-describedby="recovery-contact-error" aria-invalid="{{ $errors->has('contact') ? 'true' : 'false' }}">
        </div>
        <p class="field-error" id="recovery-contact-error" aria-live="polite">@error('contact'){{ $message }}@enderror</p>
    </div>
    <button class="primary-button recovery-submit" type="submit">Gửi mã xác thực</button>
</form>
@include('auth.recovery.back', ['url' => route('login'), 'label' => 'Quay lại đăng nhập'])
@endsection
