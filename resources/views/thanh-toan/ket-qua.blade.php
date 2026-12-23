@extends('layouts.booking')
@section('title', 'Kết quả thanh toán')
@section('body-class', 'tt-result-page')
@section('content')
@php
    $success = $trangThai === 'Success';
    $pending = in_array($trangThai, ['Pending', 'Processing'], true);
    $state = $success ? 'success' : ($pending ? 'pending' : 'failed');
    $title = $success ? 'Thanh toán thành công' : ($pending ? 'Đang chờ xác nhận thanh toán' : 'Thanh toán thất bại');
    $description = $success ? 'Bạn có thể lưu mã đặt chỗ bên dưới để tra cứu đơn.' : ($pending ? 'Hệ thống đang chờ ngân hàng xác nhận giao dịch của bạn.' : 'Đơn chưa được thanh toán. Hãy thử lại bằng thẻ ngân hàng hoặc chuyển khoản.');
    $statusLabel = $success ? 'Đã thanh toán' : ($pending ? 'Chờ xác nhận' : 'Thất bại');
@endphp
@include('components.booking-back', ['backUrl' => $success ? route('home') : route('thanh-toan.tra-cuu'), 'backClass' => 'tt-back tt-result-back'])
<main class="tt-result-main">
    @if(session('error'))<div class="tt-alert" role="alert">{{ session('error') }} <a href="{{ route('thanh-toan.index', $dichVu) }}">Kiểm tra lựa chọn hiện tại</a></div>@endif
    <div class="tt-result-icon {{ $state }}"><x-payment-icon :name="$state"/></div>
    <h1 class="tt-result-title">{{ $title }}</h1><p class="tt-result-description">{{ $description }}</p>
    <div class="tt-booking-code"><strong>Mã đặt chỗ: <span id="booking-code">{{ $maDatCho }}</span></strong><span class="tt-code-divider"></span><button type="button" id="copy-code" data-copy="{{ $maDatCho }}"><x-payment-icon name="copy"/><span>Sao chép</span></button></div>
    @include('thanh-toan.partials.ticket')
    @if(!$success)<div class="tt-result-warning {{ $pending ? '' : 'tt-result-error' }}" role="status"><x-payment-icon :name="$pending ? 'warning' : 'warning-failed'"/>{{ $pending ? 'Vui lòng không thanh toán lại khi giao dịch đang được xác nhận.' : 'Nếu tài khoản đã bị trừ tiền, hãy liên hệ hỗ trợ trước khi thanh toán lại.' }}</div>@endif
    <div class="tt-result-actions">
        @if($success)
            <a class="tt-result-primary" href="{{ url('/') }}">Về trang chủ</a><a class="tt-result-secondary" href="{{ route('thanh-toan.don', $maDatCho) }}">Xem đơn đặt</a>
        @elseif($pending)
            <a class="tt-result-secondary" href="{{ route('thanh-toan.tra-cuu', ['ma' => $maDatCho]) }}">Tra cứu đơn</a>
        @else
            <form method="POST" action="{{ route('thanh-toan.thu-lai', $maDatCho) }}">@csrf<button class="tt-result-primary" type="submit">Thử thanh toán lại</button></form><a class="tt-result-secondary" href="{{ route('thanh-toan.tra-cuu', ['ma' => $maDatCho]) }}">Tra cứu đơn</a>
        @endif
    </div>
    <section class="tt-support-box">
        <div class="tt-support-item"><x-payment-icon name="mail"/><div><h3>{{ $success ? 'Kiểm tra email' : 'Tra cứu đơn' }}</h3><p>{{ $success ? 'Bản demo chưa gửi email hoặc vé thật.' : 'Xem trạng thái và chi tiết đơn nhanh.' }}</p></div></div>
        <div class="tt-support-item"><x-payment-icon name="support"/><div><h3>Cần hỗ trợ?</h3><button type="button" class="tt-help-link" data-open-dialog="support-dialog">Mở khung hỗ trợ</button></div></div>
        <div class="tt-support-item"><x-payment-icon name="secure"/><div><h3>Bảo mật thông tin</h3><p>Không chia sẻ mã với người lạ.</p></div></div>
    </section>
    <p class="tt-demo-caption">Giao dịch mô phỏng · Không trừ tiền · Chưa phát hành vé thật</p>
</main>
@endsection
