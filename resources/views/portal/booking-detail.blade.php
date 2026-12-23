@extends('portal.layout')

@section('title', 'Chi tiết đơn đặt ' . $booking['name'] . ' | TRAVELBOOKING')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/booking-detail.css') }}?v={{ filemtime(public_path('css/booking-detail.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/booking-detail.js') }}?v={{ filemtime(public_path('js/booking-detail.js')) }}" defer></script>
@endpush

@section('portal-content')
@php
    $assetDir = 'assets/portal/booking-detail/';
    $price = number_format($booking['price'], 0, ',', '.') . ' đ';
@endphp

<div class="bd-page" data-booking-detail data-code="{{ $booking['code'] }}">
    <section class="bd-hero" aria-labelledby="bd-title">
        <a href="{{ url('/') }}" class="bd-back" data-bd-back>
            <img src="{{ asset($assetDir . '1e642b84197a4c16.svg') }}" alt="">
            Quay lại
        </a>
        <div class="bd-wrap bd-title-row">
            <div>
                <h1 id="bd-title">Chi tiết đơn đặt {{ $booking['name'] }}</h1>
                <p class="bd-sample-note">Dữ liệu minh họa · Không phải vé thật</p>
            </div>
            <span class="bd-confirmed">
                <img src="{{ asset($assetDir . '07bf2d1c59d112ef.svg') }}" alt="">
                Đã xác nhận
            </span>
        </div>
    </section>

    <div class="bd-wrap bd-grid">
        <div class="bd-column">
            <section class="bd-card bd-itinerary" aria-labelledby="bd-trip-title">
                <div class="bd-card-heading">
                    <h2 id="bd-trip-title">{{ $booking['trip_title'] }}</h2>
                    <time datetime="2026-11-20">20/11/2026</time>
                </div>
                <div class="bd-carrier">
                    @if($booking['carrier_icon'])
                    <img src="{{ asset($assetDir . $booking['carrier_icon']) }}" alt="">
                    @endif
                    <strong>{{ $booking['carrier'] }}</strong>
                </div>

                <div class="bd-route">
                    <div class="bd-stop">
                        <time class="bd-time">{{ $booking['departure'] }}</time>
                        <strong>TP Hồ Chí Minh</strong>
                        <span>{{ $booking['from'] }}</span>
                        @if($service === 'bus')
                        <a class="bd-map" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($booking['from'] . ', TP. Hồ Chí Minh, Việt Nam') }}" target="_blank" rel="noopener noreferrer">Xem bản đồ</a>
                        @endif
                    </div>
                    <div class="bd-route-middle">
                        <strong>{{ $booking['duration'] }}</strong>
                        <img src="{{ asset($assetDir . $booking['route_icon']) }}" alt="">
                        @if($service !== 'flight')<span>Thời gian dự kiến</span>@endif
                    </div>
                    <div class="bd-stop bd-stop-end">
                        <time class="bd-time">{{ $booking['arrival'] }}</time>
                        <strong>Nha Trang</strong>
                        <span>{{ $booking['to'] }}</span>
                        @if($service === 'bus')
                        <a class="bd-map" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($booking['to'] . ', Nha Trang, Việt Nam') }}" target="_blank" rel="noopener noreferrer">Xem bản đồ</a>
                        @endif
                    </div>
                </div>

                <dl class="bd-specs">
                    @foreach($booking['specs'] as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </section>

            <section class="bd-card bd-passenger" aria-labelledby="bd-passenger-title">
                <h2 id="bd-passenger-title">Thông tin hành khách</h2>
                <dl class="bd-passenger-grid">
                    <div><dt>Họ và tên</dt><dd>NGUYEN VAN A</dd></div>
                    <div><dt>Ngày sinh</dt><dd>01/01/2000</dd></div>
                    <div><dt>Giới tính</dt><dd>Nam</dd></div>
                    <div><dt>Quốc tịch</dt><dd>Việt Nam</dd></div>
                </dl>
            </section>

            <section class="bd-card bd-notes" aria-labelledby="bd-notes-title">
                <h2 id="bd-notes-title">{{ $booking['notes_title'] }}</h2>
                <div class="bd-note-highlights {{ $service === 'flight' ? 'bd-note-pair' : '' }}">
                    @foreach($booking['notes_highlight'] as $highlight)
                    <p>{{ $highlight }}</p>
                    @endforeach
                </div>
                <div class="bd-note-copy {{ $service === 'flight' ? 'bd-note-flight' : '' }}">
                    @if($service === 'flight')
                    <img src="{{ asset($assetDir . 'ef28b78bf5045c8f.svg') }}" alt="">
                    @endif
                    <div>
                        @foreach($booking['notes'] as $note)
                        <p>{{ $note }}</p>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        <aside class="bd-column bd-sidebar" aria-label="Mã đặt vé và thanh toán">
            <section class="bd-card bd-qr-card" aria-labelledby="bd-qr-title">
                <h2 id="bd-qr-title">{{ $booking['ticket_title'] }}</h2>
                <button class="bd-qr-button" aria-label="Phóng to mã QR minh họa" type="button" data-bd-qr>
                    <img src="{{ asset($assetDir . $booking['qr']) }}" alt="Mã QR minh họa cho {{ $booking['code'] }}">
                </button>
                <div class="bd-code-row">
                    <strong>{{ $booking['code'] }}</strong>
                    <button type="button" class="bd-copy" data-bd-copy aria-label="Sao chép mã đơn" title="Sao chép mã đơn">
                        <img src="{{ asset($assetDir . '4bee1b9197f94466.svg') }}" alt="">
                    </button>
                </div>
                <button class="bd-qr-hint" type="button" data-bd-qr>Nhấn vào mã QR để phóng to</button>
            </section>

            <section class="bd-card bd-payment" aria-labelledby="bd-payment-title">
                <h2 id="bd-payment-title">Chi tiết thanh toán</h2>
                <dl class="bd-price-list">
                    <div><dt>{{ $booking['fare_label'] }}</dt><dd>{{ $price }}</dd></div>
                    <div><dt>Ưu đãi</dt><dd>0 đ</dd></div>
                    <div><dt>Phương thức</dt><dd>Thẻ ngân hàng</dd></div>
                    <div class="bd-total"><dt>Tổng tiền</dt><dd>{{ $price }}</dd></div>
                </dl>
                <p class="bd-paid">✓&nbsp; Đã thanh toán</p>
            </section>

            <section class="bd-card bd-support">
                <h2>Cần hỗ trợ?</h2>
                <a class="bd-primary" type="button" href="{{ route('support.index') }}">Liên hệ hỗ trợ</a>
            </section>
        </aside>
    </div>

    <dialog class="bd-dialog" id="bd-qr-dialog" aria-labelledby="bd-dialog-title">
        <form method="dialog" class="bd-close-form">
            <button class="bd-dialog-close" aria-label="Đóng" autofocus>×</button>
        </form>
        <h2 id="bd-dialog-title">{{ $booking['ticket_title'] }}</h2>
        <img class="bd-expanded-qr" src="{{ asset($assetDir . $booking['qr']) }}" alt="Mã QR minh họa được phóng to">
        <p class="bd-dialog-code">{{ $booking['code'] }}</p>
        <p class="bd-dialog-note">{{ $service === 'flight' ? 'Mã tra cứu không thay thế thẻ lên máy bay.' : 'Xuất trình mã vé khi làm thủ tục lên ' . ($service === 'bus' ? 'xe.' : 'tàu.') }}</p>
        <p class="bd-dialog-sample">Mã minh họa, không có giá trị sử dụng thực tế.</p>
    </dialog>
    <div class="bd-toast" data-bd-toast hidden>
        <div role="status" aria-live="polite">
            <strong data-bd-toast-title></strong>
            <p data-bd-toast-message></p>
        </div>
        <button type="button" class="bd-toast-close" data-bd-toast-close aria-label="Đóng thông báo">×</button>
    </div>
</div>
@endsection
