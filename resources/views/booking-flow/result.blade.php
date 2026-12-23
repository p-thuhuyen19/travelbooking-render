@extends('layouts.booking')
@section('title','Kết quả đặt vé')
@section('body-class','real-booking real-result tt-result-page')
@section('content')
@php
    $pending = $order->TrangThai === 'PendingConfirmation';
    $success = in_array($order->TrangThai,['Confirmed','Completed'],true);
    $state = $success ? 'success' : ($pending ? 'pending' : 'failed');
    $title = ['Confirmed'=>'Đặt vé thành công','Completed'=>'Đã hoàn thành','Expired'=>'Đơn đã hết hạn giữ ghế','Cancelled'=>'Đơn đã hủy','PendingConfirmation'=>'Đang chờ thanh toán'][$order->TrangThai] ?? 'Trạng thái đặt vé';
    $description = $success ? 'Đã xác nhận thanh toán thử. Bạn có thể lưu mã đặt chỗ để tra cứu đơn.' : ($pending ? 'Hoàn tất thanh toán trước khi hết hạn giữ ghế.' : 'Xem chi tiết đơn để kiểm tra trạng thái hành trình.');
    $maDatCho = $order->MaTraCuu;
@endphp
@include('components.booking-back', ['backUrl'=>route('booking.lookup'),'backClass'=>'tt-back tt-result-back'])
<main class="tt-result-main">
    @if(session('error'))<p class="tt-alert" role="alert">{{ session('error') }}</p>@endif
    <div class="tt-result-icon {{ $state }}"><x-payment-icon :name="$state"/></div>
    <h1 class="tt-result-title">{{ $title }}</h1><p class="tt-result-description">{{ $description }}</p>
    <div class="tt-booking-code"><strong>Mã đặt chỗ: <span id="booking-code">{{ $maDatCho }}</span></strong><span class="tt-code-divider"></span><button type="button" id="copy-code" data-copy="{{ $maDatCho }}"><x-payment-icon name="copy"/><span>Sao chép</span></button></div>

    <div class="pay-reference"><span>Tổng tiền đơn</span><strong>{{ number_format($order->TongTien,0,',','.') }} đ</strong></div>
    <p class="tt-result-description">Giao dịch thử không thu tiền thật.</p>
    <div class="tt-result-actions">
        @if($pending)<a class="tt-result-primary" href="{{ route('booking.payment',$order->MaDon) }}">Tiếp tục thanh toán</a>@endif
        <a class="{{ $pending?'tt-result-secondary':'tt-result-primary' }}" href="{{ route('booking.show',$order->MaDon) }}">Xem chi tiết và vé</a>
        <a class="tt-result-secondary" href="{{ route('booking.lookup') }}">Tra cứu đơn</a>
        <a class="tt-result-secondary" href="{{ route('home') }}">Về trang chủ</a>
    </div>
</main>
@endsection
