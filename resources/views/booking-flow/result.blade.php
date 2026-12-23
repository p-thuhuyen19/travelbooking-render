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
@include('components.booking-back', ['backUrl'=>$success ? route('home') : route('booking.lookup'),'backClass'=>'tt-back tt-result-back'])
<main class="tt-result-main">
    @if(session('error'))<p class="tt-alert" role="alert">{{ session('error') }}</p>@endif
    <div class="tt-result-icon {{ $state }}"><x-payment-icon :name="$state"/></div>
    <h1 class="tt-result-title">{{ $title }}</h1><p class="tt-result-description">{{ $description }}</p>
    <div class="tt-booking-code"><strong>Mã đặt chỗ: <span id="booking-code">{{ $maDatCho }}</span></strong><span class="tt-code-divider"></span><button type="button" id="copy-code" data-copy="{{ $maDatCho }}"><x-payment-icon name="copy"/><span>Sao chép</span></button></div>

    @include('thanh-toan.partials.ticket')
    <div class="tt-result-actions">
        @if($pending)<a class="tt-result-primary" href="{{ route('booking.payment',$order->MaDon) }}">Tiếp tục thanh toán</a>@endif
        <a class="{{ $pending?'tt-result-secondary':'tt-result-primary' }}" href="{{ route('booking.show',$order->MaDon) }}">Xem chi tiết và vé</a>
        <a class="tt-result-secondary" href="{{ route('booking.lookup') }}">Tra cứu đơn</a>
        <a class="tt-result-secondary" href="{{ route('home') }}">Về trang chủ</a>
    </div>
    <section class="tt-support-box">
        <div class="tt-support-item"><x-payment-icon name="mail"/><div><h3>Mã đặt chỗ</h3><p>Lưu mã để tra cứu hành trình.</p></div></div>
        <div class="tt-support-item"><x-payment-icon name="support"/><div><h3>Cần hỗ trợ?</h3><a class="tt-help-link" href="{{ route('support.index') }}">Trung tâm hỗ trợ</a></div></div>
        <div class="tt-support-item"><x-payment-icon name="secure"/><div><h3>Bảo mật thông tin</h3><p>Không chia sẻ mã với người lạ.</p></div></div>
    </section>
    <p class="tt-demo-caption">Giao dịch mô phỏng · Không trừ tiền thật</p>
</main>
@endsection
