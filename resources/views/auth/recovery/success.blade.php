@extends('auth.recovery.layout', ['pageTitle' => 'Đặt lại mật khẩu thành công'])
@section('card-class', 'success-card')
@section('recovery-content')
<div class="recovery-success-icon" aria-hidden="true">✓</div>
<h1 id="recovery-title">Đặt lại mật khẩu thành công!</h1>
<p>Mật khẩu đã được cập nhật.<br>Bạn có thể đăng nhập bằng mật khẩu mới.</p>
<a class="primary-button recovery-submit" href="{{ route('login') }}">Đăng nhập ngay</a>
<p class="success-note">Hãy bảo mật mật khẩu để giữ an toàn cho tài khoản của bạn.</p>
@endsection
