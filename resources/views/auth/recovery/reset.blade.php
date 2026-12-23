@extends('auth.recovery.layout', ['pageTitle' => 'Đặt lại mật khẩu'])
@section('card-class', 'reset-card')
@section('recovery-content')
<div class="login-heading recovery-heading">
    <h1 id="recovery-title">Đặt lại mật khẩu</h1>
    <p>Tạo mật khẩu mới để bảo vệ tài khoản của bạn.</p>
</div>
<form id="recovery-reset-form" action="{{ route('password.update') }}" method="post" novalidate>
    @csrf
    @foreach(['password' => ['Mật khẩu mới', 'Nhập mật khẩu mới'], 'password_confirmation' => ['Xác nhận mật khẩu mới', 'Nhập lại mật khẩu mới']] as $name => $copy)
        <div class="form-field">
            <label for="{{ $name }}">{{ $copy[0] }} <span class="required">*</span></label>
            <div class="input-wrapper">
                <img src="{{ asset('assets/login/0cf6ecd51ab90b23.svg') }}" alt="">
                <input id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="new-password" maxlength="1024" placeholder="{{ $copy[1] }}" required aria-describedby="{{ $name }}-error password-requirements" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}">
                <button type="button" class="password-toggle" data-password-target="{{ $name }}" aria-controls="{{ $name }}" aria-label="Hiện {{ mb_strtolower($copy[0]) }}" aria-pressed="false"><img src="{{ asset('assets/login/657ea156f090af47.svg') }}" alt=""></button>
            </div>
            <p id="{{ $name }}-error" class="field-error" aria-live="polite">@error($name){{ $message }}@enderror</p>
        </div>
    @endforeach
    <div class="password-requirements" id="password-requirements">
        <p><span aria-hidden="true">♢</span> Mật khẩu cần có</p>
        <ul>
            <li data-rule="length">Tối thiểu 8 ký tự</li>
            <li data-rule="upper">Ít nhất 1 chữ hoa (A–Z)</li>
            <li data-rule="lower">Ít nhất 1 chữ thường (a–z)</li>
            <li data-rule="digit">Ít nhất 1 chữ số (0–9)</li>
        </ul>
    </div>
    <button class="primary-button recovery-submit" type="submit">Đặt lại mật khẩu</button>
</form>
@include('auth.recovery.back', ['url' => route('login'), 'label' => 'Quay lại đăng nhập'])
@endsection
