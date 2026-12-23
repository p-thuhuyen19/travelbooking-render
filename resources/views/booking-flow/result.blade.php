@extends('layouts.booking')
@section('title','Kết quả đặt vé')
@section('body-class','real-booking real-result tt-result-page')
@section('content')
@php
    $pending = $order->TrangThai === 'PendingConfirmation';
    $success = in_array($order->TrangThai,['Confirmed','Completed'],true);
    // Tiền đã vào nhưng đơn không còn hiệu lực.
    $refund = !$success && ($payment->TrangThai ?? '') === 'RefundPending';
    $state = $success ? 'success' : ($pending || $refund ? 'pending' : 'failed');
    $title = ['Confirmed'=>'Đặt vé thành công!','Completed'=>'Đã hoàn thành','Expired'=>'Đơn đã hết hạn giữ ghế','Cancelled'=>'Đơn đã hủy','PendingConfirmation'=>'Đang chờ thanh toán'][$order->TrangThai] ?? 'Trạng thái đặt vé';
    $description = $success ? (\App\Services\TicketMailer::enabled() ? 'Đã xác nhận thanh toán. Vé điện tử kèm mã QR sẽ được gửi tới '.$order->EmailLienHe.' trong ít phút.' : 'Đã xác nhận thanh toán. Bạn có thể lưu mã đặt chỗ để tra cứu đơn.')
        : ($refund ? 'Chúng tôi đã nhận tiền nhưng đơn không còn hiệu lực. Khoản này đang chờ hoàn lại.'
        : ($pending ? 'Hoàn tất thanh toán trước khi hết hạn giữ ghế.' : 'Đơn chưa được thanh toán. Bạn có thể tìm chuyến và đặt lại.'));
    $statusLabel = $success ? 'Đã thanh toán' : ($refund ? 'Chờ hoàn tiền' : ($pending ? 'Chờ thanh toán' : 'Chưa thanh toán'));
    $maDatCho = $order->MaTraCuu;
    $phuongThuc = \App\Support\PaymentLabels::method($payment);
    $maPhuongThuc = ['Card'=>'card','EWallet'=>'wallet','BankTransfer'=>'bank'][$payment->PhuongThuc ?? ''] ?? 'card';
@endphp
@include('components.booking-back', ['backUrl'=>$success ? route('home') : route('booking.lookup'),'backClass'=>'tt-back tt-result-back'])
<main class="tt-result-main">
    @if(session('error'))<p class="tt-alert" role="alert">{{ session('error') }}</p>@endif
    <div class="tt-result-icon {{ $state }}"><x-payment-icon :name="$state"/></div>
    <h1 class="tt-result-title">{{ $title }}</h1><p class="tt-result-description">{{ $description }}</p>
    <div class="tt-booking-code"><strong>Mã đặt chỗ: <span id="booking-code">{{ $maDatCho }}</span></strong><span class="tt-code-divider"></span><button type="button" id="copy-code" data-copy="{{ $maDatCho }}"><x-payment-icon name="copy"/><span>Sao chép</span></button></div>
    @include('thanh-toan.partials.ticket')
    @if($refund)<div class="tt-result-warning" role="status"><x-payment-icon name="warning"/>Vui lòng không thanh toán lại. Liên hệ hỗ trợ và cung cấp mã đặt chỗ.</div>@endif
    <div class="tt-result-actions">
        @if($pending)
            <a class="tt-result-primary" href="{{ route('booking.payment',$order->MaDon) }}">Tiếp tục thanh toán</a>
        @else
            <a class="tt-result-primary" href="{{ route('home') }}">Về trang chủ</a>
        @endif
        <a class="tt-result-secondary" href="{{ route('booking.show',$order->MaDon) }}">Xem đơn đặt</a>
    </div>
    <section class="tt-support-box">
        <div class="tt-support-item"><x-payment-icon name="mail"/><div><h3>Tra cứu đơn</h3><a class="tt-help-link" href="{{ route('booking.lookup') }}">Xem lại bằng mã đặt chỗ</a></div></div>
        <div class="tt-support-item"><x-payment-icon name="support"/><div><h3>Cần hỗ trợ?</h3><a class="tt-help-link" href="{{ route('support.index') }}">Mở trung tâm hỗ trợ</a></div></div>
        <div class="tt-support-item"><x-payment-icon name="secure"/><div><h3>Bảo mật thông tin</h3><p>Không chia sẻ mã với người lạ.</p></div></div>
    </section>
    @if(($payment->CongThanhToan ?? '') !== 'SePay')<p class="tt-demo-caption">Giao dịch thử nghiệm · Không trừ tiền thật</p>@endif
</main>
@endsection
