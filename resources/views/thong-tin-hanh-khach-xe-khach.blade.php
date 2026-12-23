@if(isset($flow))
@include('booking-flow.passenger.information')
@else
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Thông tin hành khách | TRAVELBOOKING</title>

    <link rel="icon" href="{{ asset('images/logoweb.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Arimo:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="{{ asset('css/thong-tin-hanh-khach-xe-khach.css') }}"
    >

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <script
        src="{{ asset('js/thong-tin-hanh-khach-xe-khach.js') }}"
        defer
    ></script>
</head>

<body>

@php
    $money = fn ($value) => number_format(
        $value,
        0,
        ',',
        '.'
    ) . ' đ';

    $basePrice = $chuyenXe['GiaVe']
        + $chuyenXe['PhiDichVu'];

    $availablePaths = collect(
        app('router')->getRoutes()->getRoutes()
    )->filter(
        fn ($route) => in_array('GET', $route->methods())
    )->map(
        fn ($route) => '/' . ltrim($route->uri(), '/')
    );

    $link = fn ($path) => $availablePaths->contains($path)
        ? url($path)
        : null;
@endphp

<!-- ==========================================
     01. THANH ĐIỀU HƯỚNG
=========================================== -->

<header class="navbar">

    <div class="navbar-inner">

        <a href="{{ url('/') }}" class="brand">

            <img
                src="{{ asset('images/logoweb.png') }}"
                alt="TravelBooking"
                width="32"
                height="32"
            >

            <span>TRAVELBOOKING</span>

        </a>

        <button
            type="button"
            class="mobile-menu-btn"
            id="mobileMenuBtn"
            aria-label="Mở menu"
            aria-expanded="false"
        >
            <i data-lucide="menu"></i>
        </button>

        <nav class="nav-center" id="navCenter">

            <a href="{{ url('/') }}">
                Trang chủ
            </a>

            <a
                @if ($link('/kham-pha'))
                    href="{{ $link('/kham-pha') }}"
                @else
                    aria-disabled="true"
                @endif
            >
                Khám phá
            </a>

            <a
                @if ($link('/uu-dai'))
                    href="{{ $link('/uu-dai') }}"
                @else
                    aria-disabled="true"
                @endif
            >
                Ưu đãi
            </a>

        </nav>

        <div class="nav-right" id="navRight">

            <a
                class="lookup-link"
                @if ($link('/tra-cuu-don'))
                    href="{{ $link('/tra-cuu-don') }}"
                @else
                    aria-disabled="true"
                @endif
            >
                Tra cứu đơn
            </a>

            <a
                href="{{ url('/trung-tam-ho-tro') }}"
                class="support-link"
            >
                <i data-lucide="headset"></i>
                Hỗ trợ
            </a>

            <a
                class="auth-btn"
                @if ($link('/dang-nhap'))
                    href="{{ $link('/dang-nhap') }}"
                @else
                    aria-disabled="true"
                @endif
            >
                Đăng nhập
            </a>

            <a
                class="auth-btn"
                @if ($link('/dang-ky'))
                    href="{{ $link('/dang-ky') }}"
                @else
                    aria-disabled="true"
                @endif
            >
                Đăng ký
            </a>

        </div>

    </div>

</header>

<!-- ==========================================
     02. BANNER VÀ THANH TIẾN TRÌNH
=========================================== -->

<section class="page-banner">

    <button
        type="button"
        class="back-btn"
        id="backBtn"
        data-fallback="{{ $link('/chon-ghe-xe-khach') ?? url('/') }}"
    >
        <i data-lucide="arrow-left"></i>
        Quay lại
    </button>

    <div class="page-container">

        <div class="booking-steps">

            <div class="step completed">

                <span class="step-number">
                    <i data-lucide="check"></i>
                </span>

                <span>Chọn ghế</span>

            </div>

            <div class="step-line"></div>

            <div class="step active" aria-current="step">

                <span class="step-number">2</span>

                <span>Điền thông tin</span>

            </div>

            <div class="step-line"></div>

            <div class="step">

                <span class="step-number">3</span>

                <span>Thanh toán</span>

            </div>

        </div>

        <div class="banner-title">

            <h1>Thông tin hành khách</h1>

            <p>
                Vui lòng kiểm tra và hoàn tất thông tin trước khi thanh toán
            </p>

        </div>

    </div>

</section>

<!-- ==========================================
     03. NỘI DUNG CHÍNH
=========================================== -->

<main class="page-container main-content">

    <form
        id="passengerForm"
        action="{{ route('bus.passenger.store') }}"
        method="POST"
        novalidate
        data-base-price="{{ $basePrice }}"
        data-discount="{{ $chuyenXe['GiamGia'] }}"
        data-promo="{{ $hanhKhach['MaKhuyenMai'] ?? '' }}"
    >

        @csrf

        <div class="booking-layout">

            <div class="booking-left">

                <!-- ======================================
                     04. THÔNG TIN CHUYẾN XE
                ======================================= -->

                <section class="booking-card bus-card">

                    <div class="bus-header">

                        <div class="bus-company">

                            <i data-lucide="bus-front"></i>

                            <h2>
                                {{ $chuyenXe['NhaXe'] }}
                                ·
                                {{ $chuyenXe['LoaiXe'] }}
                            </h2>

                        </div>

                        <button
                            type="button"
                            class="policy-link"
                            data-open="policyModal"
                        >
                            Chính sách nhà xe
                        </button>

                    </div>

                    <div class="bus-route">

                        <!-- Điểm đi -->

                        <div class="bus-station">

                            <i data-lucide="map-pin"></i>

                            <div>

                                <h3>{{ $chuyenXe['DiemDi'] }}</h3>

                                <strong>{{ $chuyenXe['GioDi'] }}</strong>

                                <span>{{ $chuyenXe['NgayDi'] }}</span>

                            </div>

                        </div>

                        <!-- Thời gian di chuyển -->

                        <div class="bus-duration">

                            <span>{{ $chuyenXe['ThoiGian'] }}</span>

                            <div class="bus-track">

                                <span></span>

                                <i data-lucide="bus-front"></i>

                                <span></span>

                            </div>

                        </div>

                        <!-- Điểm đến -->

                        <div class="bus-station destination">

                            <i data-lucide="map-pin"></i>

                            <div>

                                <h3>{{ $chuyenXe['DiemDen'] }}</h3>

                                <strong>{{ $chuyenXe['GioDen'] }}</strong>

                                <span>{{ $chuyenXe['NgayDen'] }}</span>

                            </div>

                        </div>

                    </div>

                </section>

                <!-- ======================================
                     05. THÔNG TIN HÀNH KHÁCH
                ======================================= -->

                <section class="booking-card bus-passenger-card">

                    <h2 class="bus-section-title">

                        <i data-lucide="user-round"></i>

                        Thông tin hành khách

                    </h2>

                    <!-- Họ và tên -->

                    <div class="form-grid">

                        <div class="form-group">

                            <label for="HoTen">
                                Họ và tên người đi xe <span>*</span>
                            </label>

                            <div class="input-box">

                                <i data-lucide="user-round"></i>

                                <input
                                    type="text"
                                    name="HoTen"
                                    id="HoTen"
                                    placeholder="Nhập họ và tên"
                                    value="{{ $hanhKhach['HoTen'] ?? '' }}"
                                    autocomplete="name"
                                    maxlength="100"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                    </div>

                    <!-- Số điện thoại và email -->

                    <div class="form-grid two-columns">

                        <div class="form-group">

                            <label for="SoDienThoai">
                                Số điện thoại liên hệ <span>*</span>
                            </label>

                            <div class="input-box">

                                <i data-lucide="phone"></i>

                                <input
                                    type="tel"
                                    id="SoDienThoai"
                                    name="SoDienThoai"
                                    placeholder="Nhập số điện thoại"
                                    value="{{ $hanhKhach['SoDienThoai'] ?? '' }}"
                                    autocomplete="tel-national"
                                    inputmode="numeric"
                                    maxlength="10"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                        <div class="form-group">

                            <label for="Email">
                                Email nhận vé <span>*</span>
                            </label>

                            <div class="input-box">

                                <i data-lucide="mail"></i>

                                <input
                                    type="email"
                                    name="Email"
                                    id="Email"
                                    placeholder="Nhập email nhận vé"
                                    value="{{ $hanhKhach['Email'] ?? '' }}"
                                    autocomplete="email"
                                    maxlength="150"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                    </div>

                </section>

                <!-- ======================================
                     06. THÔNG TIN ĐÓN KHÁCH
                ======================================= -->

                <section class="booking-card pickup-card">

                    <h2 class="bus-section-title">

                        <i data-lucide="map-pin"></i>

                        Thông tin đón khách

                    </h2>

                    <div class="pickup-box">

                        <div class="pickup-location">

                            <i data-lucide="map-pin"></i>

                            <strong>
                                {{ $chuyenXe['DiemDi'] }}
                            </strong>

                        </div>

                        <div class="pickup-details">

                            <div class="pickup-time">

                                <i data-lucide="clock-3"></i>

                                <span>
                                    Có mặt trước giờ đi 30 phút
                                </span>

                            </div>

                            <div class="pickup-reminder">

                                Kiểm tra điểm đón trước khi khởi hành.

                            </div>

                        </div>

                    </div>

                </section>

                <!-- ======================================
                     07. LƯU Ý QUAN TRỌNG
                ======================================= -->

                <section class="bus-warning">

                    <div class="warning-title">

                        <i data-lucide="triangle-alert"></i>

                        <h2>Lưu ý quan trọng</h2>

                    </div>

                    <ul>

                        <li>
                            Vui lòng có mặt tại điểm đón trước ít nhất
                            30 phút để làm thủ tục lên xe.
                        </li>

                        <li>
                            Vé điện tử sẽ được gửi qua email và SMS
                            sau khi thanh toán thành công.
                        </li>

                    </ul>

                </section>

            </div>

            <!-- ======================================
                 08. HÀNH TRÌNH CỦA BẠN
            ======================================= -->

            <aside class="summary-card">

                <div class="summary-heading">

                    <i data-lucide="bus-front"></i>

                    Hành trình của bạn

                </div>

                <h2>{{ $chuyenXe['NhaXe'] }}</h2>

                <h3>
                    {{ $chuyenXe['TinhDi'] }}
                    →
                    {{ $chuyenXe['TinhDen'] }}
                </h3>

                <p class="summary-date">

                    {{ $chuyenXe['NgayDi'] }}
                    ·
                    {{ $chuyenXe['GioDi'] }}
                    →
                    {{ $chuyenXe['GioDen'] }}

                </p>

                <div class="summary-divider"></div>

                <!-- Ghế đã chọn -->

                <div class="seat-info">

                    <i data-lucide="armchair"></i>

                    <span>
                        Ghế: {{ $chuyenXe['SoGhe'] }}
                        –
                        {{ $chuyenXe['ViTriGhe'] }}
                    </span>

                </div>

                <!-- Chi tiết giá -->

                <div class="price-list">

                    <div class="price-row">

                        <span>Giá vé (1 người)</span>

                        <strong>
                            {{ $money($chuyenXe['GiaVe']) }}
                        </strong>

                    </div>

                    <div class="price-row">

                        <div class="service-fee">

                            <div class="tooltip-wrapper">

                                <button
                                    type="button"
                                    class="bus-fee-label"
                                    aria-describedby="feeTooltip"
                                >
                                    Phí dịch vụ
                                </button>

                                <div
                                    class="fee-tooltip"
                                    id="feeTooltip"
                                    role="tooltip"
                                >

                                    <strong>Phí dịch vụ</strong>

                                    <ul>

                                        <li>
                                            Xử lý và xác nhận đặt chỗ
                                        </li>

                                        <li>
                                            Xuất và gửi vé điện tử qua email
                                        </li>

                                    </ul>

                                </div>

                            </div>

                        </div>

                        <strong>
                            {{ $money($chuyenXe['PhiDichVu']) }}
                        </strong>

                    </div>

                    <div
                        class="price-row discount-row"
                        id="discountRow"
                        hidden
                    >

                        <span>Khuyến mãi</span>

                        <strong id="discountPrice"></strong>

                    </div>

                </div>

                <!-- Mã khuyến mãi -->

                <div class="promo-area">

                    <label for="promoCode">
                        Mã khuyến mãi
                    </label>

                    <div class="promo-input">

                        <input
                            type="text"
                            id="promoCode"
                            placeholder="Nhập mã ưu đãi"
                            maxlength="30"
                            value="{{ $hanhKhach['MaKhuyenMai'] ?? '' }}"
                            autocomplete="off"
                        >

                        <button
                            type="button"
                            id="applyPromoBtn"
                        >
                            Áp dụng
                        </button>

                    </div>

                    <small
                        class="promo-message"
                        id="promoMessage"
                        aria-live="polite"
                        hidden
                    ></small>

                </div>

                <!-- Tổng thanh toán -->

                <div class="total-box">

                    <span>Tổng thanh toán</span>

                    <strong id="totalPrice" aria-live="polite">
                        {{ $money($basePrice) }}
                    </strong>

                </div>

                <button
                    type="submit"
                    class="continue-btn"
                    id="continueBtn"
                >
                    Tiếp tục
                </button>

                <p
                    class="submit-message"
                    id="submitMessage"
                    role="status"
                    hidden
                ></p>

                <div class="ticket-note">

                    <i data-lucide="ticket"></i>

                    <span>
                        Vé điện tử sẽ được gửi sau khi
                        thanh toán thành công.
                    </span>

                </div>

            </aside>

        </div>

    </form>

</main>

<!-- ==========================================
     09. FOOTER
=========================================== -->

<footer class="page-container footer">

    <p>© 2026 TRAVELBOOKING · Đi muôn nơi, đặt thật dễ</p>

    <div class="footer-links">

        <a
            @if ($link('/dieu-khoan-su-dung'))
                href="{{ $link('/dieu-khoan-su-dung') }}"
            @else
                aria-disabled="true"
            @endif
        >
            Điều khoản sử dụng
        </a>

        <a
            @if ($link('/chinh-sach-bao-mat'))
                href="{{ $link('/chinh-sach-bao-mat') }}"
            @else
                aria-disabled="true"
            @endif
        >
            Chính sách bảo mật
        </a>

        <button type="button" id="openChat">
            Hỗ trợ 24/7
        </button>

    </div>

</footer>

<!-- ==========================================
     10. POPUP CHÍNH SÁCH NHÀ XE
=========================================== -->

<dialog
    class="modal policy-modal"
    id="policyModal"
    aria-labelledby="policyTitle"
>

    <div class="modal-header">

        <div class="policy-heading">

            <div class="policy-logo">

                <i data-lucide="bus-front"></i>

            </div>

            <div>

                <h2 id="policyTitle">

                    Chính sách vé Phương Trang · FUTA Bus Lines

                </h2>

                <div class="policy-tags">

                    <span>

                        <i data-lucide="bus-front"></i>

                        Vé xe khách

                    </span>

                    <span>

                        <i data-lucide="info"></i>

                        Áp dụng theo chuyến đã đặt

                    </span>

                </div>

            </div>

        </div>

        <button
            type="button"
            class="close-modal"
            data-close
            aria-label="Đóng chính sách"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <div class="policy-notice">

        <i data-lucide="info"></i>

        <span>
            Điều kiện tóm tắt theo chính sách đổi vé, hoàn tiền
            của FUTA. Mức khấu trừ phụ thuộc thời điểm yêu cầu
            và loại vé; kiểm tra lại với tổng đài trước khi thao tác.
        </span>

    </div>

    <!-- Hủy vé và hoàn tiền -->

    <div class="policy-row">

        <span class="policy-icon">

            <i data-lucide="refresh-ccw"></i>

        </span>

        <div>

            <h3>Hủy vé và hoàn tiền</h3>

            <p>
                Phí hủy từ 10%–30% giá vé, tùy thời điểm hủy
                so với giờ khởi hành và số lượng vé.
                Yêu cầu hủy/đổi vé đã thanh toán cần liên hệ
                chậm nhất 24 giờ trước giờ xe chạy.
            </p>

        </div>

    </div>

    <!-- Đổi chuyến -->

    <div class="policy-row">

        <span class="policy-icon">

            <i data-lucide="arrow-left-right"></i>

        </span>

        <div>

            <h3>Đổi chuyến và đổi thông tin</h3>

            <p>
                Mỗi vé chỉ được chuyển đổi 01 lần.
                Việc đổi còn phụ thuộc chỗ trống và xác nhận
                của FUTA; liên hệ tổng đài 1900 6067 hoặc quầy vé
                để được xử lý.
            </p>

        </div>

    </div>

    <!-- Điểm đón và trả khách -->

    <div class="policy-row">

        <span class="policy-icon">

            <i data-lucide="map-pin"></i>

        </span>

        <div>

            <h3>Điểm đón và trả khách</h3>

            <p>
                Đối chiếu đúng bến/điểm đón và điểm trả ghi
                trên vé điện tử. Có mặt tại điểm đón theo hướng dẫn
                của nhà xe; giờ xe đến có thể thay đổi theo
                tình hình vận hành.
            </p>

        </div>

    </div>

    <!-- Hành lý và lên xe -->

    <div class="policy-row">

        <span class="policy-icon">

            <i data-lucide="luggage"></i>

        </span>

        <div>

            <h3>Hành lý và lên xe</h3>

            <p>
                Chuẩn bị mã vé và giấy tờ của hành khách.
                Quy định hành lý, hàng hóa cấm và điều kiện
                trẻ em thực hiện theo hướng dẫn của FUTA
                tại thời điểm đi.
            </p>

        </div>

    </div>

</dialog>

<!-- ==========================================
     11. POPUP HỖ TRỢ 24/7
=========================================== -->

<aside class="chat-window" id="chatWindow" hidden>

    <div class="chat-header">

        <span class="chat-avatar">
            <i data-lucide="headset"></i>
        </span>

        <div>

            <h3>Hỗ trợ TRAVELBOOKING</h3>

            <p>
                <span></span>
                Đang trực tuyến
            </p>

        </div>

        <button
            type="button"
            id="minimizeChat"
            aria-label="Thu nhỏ"
        >
            <i data-lucide="minus"></i>
        </button>

        <button
            type="button"
            id="closeChat"
            aria-label="Đóng"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <div class="chat-body" id="chatBody">

        <div class="chat-date">Hôm nay</div>

        <div class="chat-message">

            <span class="chat-avatar">
                <i data-lucide="headset"></i>
            </span>

            <div>

                <p>Xin chào! Mình có thể hỗ trợ gì cho bạn hôm nay?</p>

                <small id="chatTime"></small>

            </div>

        </div>

        <div class="quick-replies" id="quickReplies">

            <button type="button">
                Tra cứu đơn đặt
            </button>

            <button type="button">
                Đổi hoặc hủy vé
            </button>

            <button type="button">
                Vấn đề thanh toán
            </button>

            <button type="button">
                Hỗ trợ khác
            </button>

        </div>

    </div>

    <form class="chat-input-area" id="chatForm">

        <input type="file" id="chatFile" hidden>

        <button
            type="button"
            id="attachChat"
            aria-label="Đính kèm"
        >
            <i data-lucide="paperclip"></i>
        </button>

        <input
            type="text"
            id="chatInput"
            maxlength="1000"
            placeholder="Nhập tin nhắn..."
            aria-label="Nhập tin nhắn"
        >

        <button
            type="submit"
            class="send-chat-btn"
            aria-label="Gửi tin nhắn"
        >
            <i data-lucide="send-horizontal"></i>
        </button>

    </form>

</aside>

<!-- Nút mở lại chat -->

<button
    type="button"
    class="chat-floating-btn"
    id="chatFloatingBtn"
    aria-label="Mở lại trò chuyện"
    hidden
>
    <i data-lucide="headset"></i>
</button>

</body>
</html>
@endif
