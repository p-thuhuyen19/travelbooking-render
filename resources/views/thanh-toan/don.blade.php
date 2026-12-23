@extends('layouts.booking')
@section('title', 'Chi tiết đơn đặt')
@section('content')
@php
    $state = match($trangThai) { 'Success' => 'success', 'Pending' => 'pending', default => 'failed' };
    $statusLabel = match($trangThai) { 'Success' => 'Đã thanh toán', 'Pending' => 'Chờ xác nhận', default => 'Thất bại' };
@endphp
@include('components.booking-back', ['backUrl' => route('thanh-toan.ket-qua', $maDatCho), 'backClass' => 'tt-back tt-result-back'])
<main class="tt-result-main"><h1 class="tt-result-title">Chi tiết đơn đặt</h1><p class="tt-booking-code">Mã đặt chỗ: <strong>{{ $maDatCho }}</strong></p>@include('thanh-toan.partials.ticket')<div class="tt-bank-details tt-order-contact"><div><span>Email liên hệ</span><strong>{{ $ve['lienHe']['email'] }}</strong></div><div><span>Số điện thoại</span><strong>{{ $ve['lienHe']['dien_thoai'] }}</strong></div><div><span>Cập nhật lúc</span><strong>{{ $thoiGianThanhToan }}</strong></div></div><p class="tt-demo-caption">Đơn mô phỏng · Chưa phát hành vé thật</p></main>
@endsection
