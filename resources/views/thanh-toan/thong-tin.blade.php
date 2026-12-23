@extends('layouts.booking')
@section('title', 'Thông tin hành khách')
@section('content')
@php
    $dichVu = $phuongTien;
    $ve = \App\Support\DatVeDemo::ticket($selection, $information + ['ho_ten' => '']);
@endphp
@include('thanh-toan.partials.banner', ['step' => 2, 'heading' => 'Thông tin hành khách', 'subtitle' => 'Vui lòng kiểm tra và hoàn tất thông tin trước khi thanh toán', 'backUrl' => $ve['chonUrl']])
<main class="tt-container tt-main">
    @if(session('error'))<div class="tt-alert" role="alert">{{ session('error') }}</div>@endif
    @if(session('thong_bao'))<div class="tt-alert" role="status">{{ session('thong_bao') }}</div>@endif
    <form method="POST" action="{{ route('dien-thong-tin.store', $phuongTien) }}" class="tt-layout" data-contact-journey="{{ $selection['ma'] }}" data-contact-errors="{{ $errors->any() ? 'true' : 'false' }}">
        @csrf
        <div class="tt-left">
            <section class="tt-panel tt-payment-panel">
                <h2 class="tt-section-title">Thông tin hành khách</h2><p class="tt-form-note">1 hành khách · Sử dụng cùng thông tin cho cả hai lượt nếu đặt khứ hồi.</p>
                <div class="tt-field"><label for="passenger-name">Họ và tên <span>*</span></label><div class="tt-input-wrap"><x-payment-icon name="user"/><input id="passenger-name" name="ho_ten" value="{{ old('ho_ten', $information['ho_ten'] ?? '') }}" autocomplete="name" maxlength="100" placeholder="Nhập họ tên đúng theo giấy tờ tùy thân" required @error('ho_ten') aria-invalid="true" @enderror></div>@error('ho_ten')<p class="tt-field-error" role="alert">{{ $message }}</p>@enderror</div>
            </section>
            <section class="tt-panel tt-payment-panel"><h2 class="tt-section-title">Thông tin liên hệ</h2>
                <div class="tt-field tt-info-contact"><label for="contact-email">Email <span>*</span></label><div class="tt-input-wrap"><x-payment-icon name="mail"/><input id="contact-email" name="email" type="email" autocomplete="email" maxlength="150" value="{{ old('email', $information['email'] ?? '') }}" placeholder="Nhập email nhận vé" required></div>@error('email')<p class="tt-field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div class="tt-field"><label for="contact-phone">Số điện thoại <span>*</span></label><div class="tt-input-wrap"><x-payment-icon name="phone"/><input id="contact-phone" name="dien_thoai" type="tel" autocomplete="tel" maxlength="16" pattern="[+]?[0-9]{8,15}" value="{{ old('dien_thoai', $information['dien_thoai'] ?? '') }}" placeholder="Nhập số điện thoại" required></div>@error('dien_thoai')<p class="tt-field-error" role="alert">{{ $message }}</p>@enderror</div>
                <p class="tt-form-note">Bản demo lưu thông tin trong phiên trình duyệt, chưa gửi email hoặc SMS.</p>
            </section>
        </div>
        <aside class="tt-panel tt-summary">@include('thanh-toan.partials.summary')<button type="submit" class="tt-pay-button">Tiếp tục</button><a class="tt-edit-link" href="{{ $ve['chonUrl'] }}">Thay đổi ghế</a></aside>
    </form>
</main>
@endsection
