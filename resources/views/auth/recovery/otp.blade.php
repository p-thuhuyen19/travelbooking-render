@extends('auth.recovery.layout', ['pageTitle' => 'Nhập mã xác thực'])
@section('card-class', 'otp-card')
@section('recovery-content')
<div class="login-heading recovery-heading">
    <h1 id="recovery-title">Nhập mã xác thực</h1>
    <p>Phương thức nhận mã: {{ $state['masked'] }}.</p>
</div>
<p class="recovery-demo" role="status">Nếu thông tin khớp tài khoản, mã đã được gửi qua {{ $state['method'] === 'phone' ? 'SMS' : 'email' }}. Mã có hiệu lực 5 phút, tối đa 5 lần thử.
@if(app()->environment('local') && config($state['method'] === 'phone' ? 'services.sms.driver' : 'mail.default') === 'log')<br>Chế độ local: nội dung được ghi tại storage/logs/laravel.log, chưa gửi ra ngoài.@endif</p>
<form id="recovery-otp-form" method="post" action="{{ route('password.otp.verify') }}" novalidate>
    @csrf
    <p id="otp-label" class="otp-label">Nhập mã gồm 6 chữ số để tiếp tục.</p>
    <div class="otp-inputs" role="group" aria-labelledby="otp-label">
        @for($i = 0; $i < 6; $i++)
            <input type="text" name="digits[]" class="otp-digit" inputmode="numeric" maxlength="6" pattern="[0-9]" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" aria-label="Chữ số {{ $i + 1 }}" placeholder="–" required aria-describedby="otp-error" aria-invalid="{{ $errors->has('otp') ? 'true' : 'false' }}">
        @endfor
    </div>
    <p class="field-error" id="otp-error" aria-live="polite">@error('otp'){{ $message }}@enderror</p>
    <div class="otp-resend">Chưa nhận được mã? <button type="submit" class="text-button" form="recovery-resend-form" id="resend-code" data-seconds="{{ max(0, $state['resend_at'] - time()) }}" @disabled($state['resend_at'] > time())>Gửi lại mã</button></div>
    <button type="submit" class="primary-button recovery-submit">Xác thực mã</button>
</form>
<form id="recovery-resend-form" method="post" action="{{ route('password.otp.resend') }}">@csrf</form>
@include('auth.recovery.back', ['url' => route('password.request'), 'label' => 'Đổi phương thức nhận mã'])
@endsection
