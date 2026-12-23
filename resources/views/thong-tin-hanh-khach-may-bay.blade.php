@if(isset($flow))
@include('booking-flow.passenger.information')
@else
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Thông tin hành khách | TRAVELBOOKING</title>

    <link
        rel="icon"
        href="{{ asset('images/logoweb.png') }}"
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Arimo:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="{{ asset('css/thong-tin-hanh-khach-may-bay.css') }}"
    >

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <script
        src="{{ asset('js/thong-tin-hanh-khach-may-bay.js') }}"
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

    $basePrice = $chuyenBay['GiaVe']
        + $chuyenBay['ThuePhi']
        + $chuyenBay['PhiDichVu'];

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
        data-fallback="{{ $link('/chon-ghe-may-bay') ?? url('/') }}"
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
        action="{{ route('flight.passenger.store') }}"
        method="POST"
        novalidate
        data-base-price="{{ $basePrice }}"
        data-baggage-price="{{ $chuyenBay['GiaHanhLy'] }}"
        data-insurance-price="{{ $chuyenBay['GiaBaoHiem'] }}"
        data-discount="{{ $chuyenBay['GiamGia'] }}"
        data-baggage="{{ $hanhKhach['HanhLyThem'] ?? 0 }}"
        data-insurance="{{ (int) ($hanhKhach['BaoHiem'] ?? false) }}"
        data-promo="{{ $hanhKhach['MaKhuyenMai'] ?? '' }}"
    >

        @csrf

        <div class="booking-layout">

            <div class="booking-left">

                <!-- ======================================
                     04. THÔNG TIN CHUYẾN BAY
                ======================================= -->

                <section class="booking-card flight-card">

                    <div class="flight-header">

                        <div class="airline-info">

                            <i data-lucide="plane"></i>

                            <div>

                                <h3>
                                    {{ $chuyenBay['HangBay'] }}
                                    ·
                                    {{ $chuyenBay['MaChuyen'] }}
                                </h3>

                                <p>{{ $chuyenBay['NgayBay'] }}</p>

                            </div>

                        </div>

                        <button
                            type="button"
                            class="policy-link"
                            data-open="policyModal"
                        >
                            Chính sách hãng bay
                        </button>

                    </div>

                    <div class="flight-route">

                        <div class="flight-time">

                            <strong>{{ $chuyenBay['GioDi'] }}</strong>

                            <span>{{ $chuyenBay['DiemDi'] }}</span>

                        </div>

                        <div class="flight-duration">

                            <span>{{ $chuyenBay['ThoiGian'] }}</span>

                            <div class="route-track">

                                <span></span>

                                <i data-lucide="plane"></i>

                                <span></span>

                            </div>

                        </div>

                        <div class="flight-time">

                            <strong>{{ $chuyenBay['GioDen'] }}</strong>

                            <span>{{ $chuyenBay['DiemDen'] }}</span>

                        </div>

                    </div>

                    <div class="flight-tags">

                        <div>
                            <i data-lucide="armchair"></i>
                            {{ $chuyenBay['HangGhe'] }}
                        </div>

                        <div>
                            <i data-lucide="baggage-claim"></i>
                            Hành lý xách tay
                            {{ $chuyenBay['HanhLyXachTay'] }}
                        </div>

                        <div>
                            <i data-lucide="luggage"></i>
                            {{ $chuyenBay['HanhLyKyGui'] }} ký gửi
                        </div>

                    </div>

                </section>

                <!-- ======================================
                     05. THÔNG TIN HÀNH KHÁCH
                ======================================= -->

                <section class="booking-card passenger-card">

                    <h2>Thông tin hành khách</h2>

                    <div class="passenger-type">

                        <strong>Hành khách 1</strong>

                        <span>· Người lớn</span>

                    </div>

                    <div class="form-grid two-columns">

                        <div class="form-group">

                            <label for="Ho">
                                Họ <span>*</span>
                            </label>

                            <div class="input-box">

                                <input
                                    type="text"
                                    id="Ho"
                                    name="Ho"
                                    placeholder="Nhập họ"
                                    value="{{ $hanhKhach['Ho'] ?? '' }}"
                                    maxlength="50"
                                    autocomplete="family-name"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                        <div class="form-group">

                            <label for="TenDemVaTen">
                                Tên đệm và tên <span>*</span>
                            </label>

                            <div class="input-box">

                                <input
                                    type="text"
                                    name="TenDemVaTen"
                                    id="TenDemVaTen"
                                    placeholder="Nhập tên đệm và tên"
                                    value="{{ $hanhKhach['TenDemVaTen'] ?? '' }}"
                                    maxlength="100"
                                    autocomplete="given-name"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                    </div>

                    <div class="form-grid three-columns">

                        <div class="form-group">

                            <label for="NgaySinh">
                                Ngày sinh <span>*</span>
                            </label>

                            <div class="input-box date-box">

                                <input
                                    type="date"
                                    id="NgaySinh"
                                    name="NgaySinh"
                                    value="{{ $hanhKhach['NgaySinh'] ?? '' }}"
                                    max="{{ now()->format('Y-m-d') }}"
                                    required
                                >

                                <span class="date-placeholder">
                                    Ngày/tháng/năm
                                </span>

                                <i data-lucide="calendar-days"></i>

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                        <div class="form-group">

                            <label for="GioiTinh">
                                Giới tính <span>*</span>
                            </label>

                            <div class="input-box select-box">

                                <select
                                    id="GioiTinh"
                                    name="GioiTinh"
                                    required
                                >
                                    <option value="">Chọn giới tính</option>

                                    @foreach (['Nam', 'Nữ', 'Khác'] as $gender)

                                        <option
                                            value="{{ $gender }}"
                                            @selected(
                                                ($hanhKhach['GioiTinh'] ?? '') === $gender
                                            )
                                        >
                                            {{ $gender }}
                                        </option>

                                    @endforeach

                                </select>

                                <i data-lucide="chevron-down"></i>

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                        <div class="form-group">

                            <label for="QuocTich">
                                Quốc tịch <span>*</span>
                            </label>

                            <div class="input-box select-box">

                                <select
                                    id="QuocTich"
                                    name="QuocTich"
                                    data-selected="{{ $hanhKhach['QuocTich'] ?? '' }}"
                                    required
                                >
                                    <option value="">Chọn quốc tịch</option>
                                </select>

                                <i data-lucide="chevron-down"></i>

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                    </div>

                    <div class="form-note">

                        <i data-lucide="info"></i>

                        Nhập họ tên đúng như giấy tờ tùy thân.

                    </div>

                </section>

                <!-- ======================================
                     06. THÔNG TIN LIÊN HỆ
                ======================================= -->

                <section class="booking-card contact-card">

                    <h2>Thông tin liên hệ</h2>

                    <div class="form-grid two-columns">

                        <div class="form-group">

                            <label for="Email">
                                Email <span>*</span>
                            </label>

                            <div class="input-box">

                                <i data-lucide="mail"></i>

                                <input
                                    type="email"
                                    name="Email"
                                    id="Email"
                                    placeholder="Nhập email nhận vé"
                                    value="{{ $hanhKhach['Email'] ?? '' }}"
                                    maxlength="150"
                                    autocomplete="email"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                        <div class="form-group">

                            <label for="SoDienThoai">
                                Số điện thoại <span>*</span>
                            </label>

                            <div class="input-box phone-box">

                                <i data-lucide="phone"></i>

                                <span class="phone-prefix">+84</span>

                                <input
                                    type="tel"
                                    name="SoDienThoai"
                                    id="SoDienThoai"
                                    placeholder="Nhập số điện thoại"
                                    value="{{ $hanhKhach['SoDienThoai'] ?? '' }}"
                                    maxlength="10"
                                    autocomplete="tel-national"
                                    inputmode="numeric"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                    </div>

                    <div class="form-note">

                        <i data-lucide="info"></i>

                        Vé điện tử và thông báo chuyến bay sẽ được gửi
                        đến thông tin này.

                    </div>

                </section>

                <!-- ======================================
                     07. DỊCH VỤ BỔ SUNG
                ======================================= -->

                <section class="booking-card extras-card">

                    <h2>Dịch vụ bổ sung</h2>

                    <div class="extras-grid">

                        <!-- Hành lý -->

                        <div class="extra-item" id="baggageCard">

                            <span class="extra-icon">
                                <i data-lucide="luggage"></i>
                            </span>

                            <div class="extra-info">

                                <h3>Thêm hành lý</h3>

                                <p id="baggageDescription">
                                    Mua thêm hành lý ký gửi
                                </p>

                            </div>

                            <div class="extra-actions">

                                <button
                                    type="button"
                                    data-open="baggageModal"
                                    id="editBaggage"
                                >
                                    + Thêm
                                </button>

                                <button
                                    type="button"
                                    class="remove-extra"
                                    id="removeBaggage"
                                    hidden
                                >
                                    Xóa
                                </button>

                            </div>

                        </div>

                        <!-- Bảo hiểm -->

                        <div class="extra-item" id="insuranceCard">

                            <span class="extra-icon">
                                <i data-lucide="shield-check"></i>
                            </span>

                            <div class="extra-info">

                                <h3>Bảo hiểm</h3>

                                <p id="insuranceDescription">
                                    Mua thêm bảo hiểm chuyến đi
                                </p>

                            </div>

                            <div class="extra-actions">

                                <button
                                    type="button"
                                    data-open="insuranceModal"
                                    id="editInsurance"
                                >
                                    + Thêm
                                </button>

                                <button
                                    type="button"
                                    class="remove-extra"
                                    id="removeInsurance"
                                    hidden
                                >
                                    Xóa
                                </button>

                            </div>

                        </div>

                    </div>

                </section>

            </div>

            <!-- ======================================
                 08. HÀNH TRÌNH CỦA BẠN
            ======================================= -->

            <aside class="summary-card">

                <div class="summary-heading">

                    <i data-lucide="plane"></i>

                    HÀNH TRÌNH CỦA BẠN

                </div>

                <h2>
                    {{ $chuyenBay['HangBay'] }}
                    ·
                    {{ $chuyenBay['MaChuyen'] }}
                </h2>

                <h3>
                    {{ $chuyenBay['DiemDi'] }}
                    →
                    {{ $chuyenBay['DiemDen'] }}
                </h3>

                <p class="summary-date">
                    {{ $chuyenBay['NgayBay'] }}
                    ·
                    {{ $chuyenBay['GioDi'] }}
                    →
                    {{ $chuyenBay['GioDen'] }}
                </p>

                <div class="summary-divider"></div>

                <div class="seat-info">

                    <i data-lucide="armchair"></i>

                    {{ $chuyenBay['SoGhe'] }}
                    ·
                    {{ $chuyenBay['ViTriGhe'] }}
                    ·
                    {{ $chuyenBay['HangGhe'] }}

                </div>

                <div class="price-list">

                    <div class="price-row">
                        <span>Giá vé</span>
                        <strong>{{ $money($chuyenBay['GiaVe']) }}</strong>
                    </div>

                    <div class="price-row">
                        <span>Thuế và phí</span>
                        <strong>{{ $money($chuyenBay['ThuePhi']) }}</strong>
                    </div>

                    <div class="price-row">

                        <div class="service-fee">

                            <span>Phí dịch vụ</span>

                            <div class="tooltip-wrapper">

                                <button
                                    type="button"
                                    class="info-btn"
                                    aria-label="Thông tin phí dịch vụ"
                                    aria-describedby="feeTooltip"
                                >
                                    <i data-lucide="info"></i>
                                </button>

                                <div
                                    class="fee-tooltip"
                                    id="feeTooltip"
                                    role="tooltip"
                                >
                                    <strong>Phí dịch vụ</strong>

                                    <ul>
                                        <li>Xử lý và xác nhận đặt chỗ</li>

                                        <li>
                                            Xuất và gửi vé điện tử qua email
                                        </li>
                                    </ul>
                                </div>

                            </div>

                        </div>

                        <strong>
                            {{ $money($chuyenBay['PhiDichVu']) }}
                        </strong>

                    </div>

                    <div
                        class="price-row"
                        id="baggagePriceRow"
                        hidden
                    >
                        <span>Hành lý ký gửi</span>

                        <strong id="baggagePrice"></strong>
                    </div>

                    <div
                        class="price-row"
                        id="insurancePriceRow"
                        hidden
                    >
                        <span>Bảo hiểm</span>

                        <strong id="insurancePrice"></strong>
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

                <div class="included-baggage">

                    <i data-lucide="luggage"></i>

                    <span id="includedBaggage">23 kg ký gửi</span>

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
     10. POPUP CHÍNH SÁCH HÃNG BAY
=========================================== -->

<dialog class="modal policy-modal" id="policyModal">

    <div class="modal-header">

        <div class="policy-heading">

            <div class="policy-logo">

                <svg
                    viewBox="0 0 48 40"
                    fill="currentColor"
                    aria-hidden="true"
                >
                    <path d="M24 31C12 21 24 3 24 3S36 21 24 31Z"/>
                    <path d="M21 32C7 30 7 10 7 10S22 16 21 32Z"/>
                    <path d="M27 32C41 30 41 10 41 10S26 16 27 32Z"/>
                    <path d="M22 35C10 24 1 25 1 25S7 38 22 35Z"/>
                    <path d="M26 35C38 24 47 25 47 25S41 38 26 35Z"/>
                </svg>

            </div>

            <div>

                <h2>Chính sách vé Vietnam Airlines</h2>

                <div class="policy-tags">

                    <span>
                        <i data-lucide="map-pin"></i>
                        Nội địa
                    </span>

                    <span>
                        <i data-lucide="armchair"></i>
                        Economy Classic
                    </span>

                    <span>
                        <i data-lucide="layers"></i>
                        Hạng đặt chỗ S/H/K/L
                    </span>

                </div>

            </div>

        </div>

        <button
            type="button"
            class="close-modal"
            data-close
            aria-label="Đóng"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <div class="policy-notice">

        <i data-lucide="info"></i>

        Mức phí phụ thuộc vào ngày xuất vé, hạng đặt chỗ
        và điều kiện tại thời điểm mua.

    </div>

    <div class="policy-row">

        <span class="policy-icon">
            <i data-lucide="ticket"></i>
        </span>

        <div>

            <h3>
                Hoàn vé
                <strong>500.000 đ/lần</strong>
            </h3>

            <p>
                Vé xuất hoặc đổi từ 25/03/2026 áp dụng phí hoàn
                theo điều kiện hạng Classic.
                <br>
                Số tiền được hoàn có thể thấp hơn giá vé đã mua.
            </p>

        </div>

    </div>

    <div class="policy-row">

        <span class="policy-icon">
            <i data-lucide="users-round"></i>
        </span>

        <div>

            <h3>
                Đổi vé
                <strong>360.000 đ/lần</strong>
            </h3>

            <p>
                Bạn có thể đổi chuyến nếu còn chỗ và đáp ứng
                quy định của hãng.
                <br>
                Nếu vé mới có giá cao hơn, bạn cần trả thêm
                phần chênh lệch.
            </p>

        </div>

    </div>

    <div class="policy-row">

        <span class="policy-icon">
            <i data-lucide="luggage"></i>
        </span>

        <div>

            <h3>Quy định hành lý</h3>

            <p>
                Ký gửi 1 kiện tối đa 23 kg. Xách tay 1 kiện
                tối đa 10 kg và 1 phụ kiện.
                <br>
                Riêng chuyến bay dùng máy bay ATR72,
                hành lý xách tay tối đa 7 kg.
            </p>

        </div>

    </div>

    <div class="policy-row">

        <span class="policy-icon">
            <i data-lucide="file-check-2"></i>
        </span>

        <div>

            <h3>Giấy tờ và thủ tục bay</h3>

            <p>
                Họ tên trên vé phải khớp với giấy tờ tùy thân.
                Kiểm tra giờ đóng quầy và cửa ra máy bay
                theo thông báo của hãng. Chuyến bay liên danh
                áp dụng quy định của hãng khai thác.
            </p>

        </div>

    </div>

</dialog>

<!-- ==========================================
     11. POPUP THÊM HÀNH LÝ KÝ GỬI
=========================================== -->

<dialog class="modal service-modal" id="baggageModal">

    <div class="modal-header">

        <h2>Thêm hành lý ký gửi</h2>

        <button
            type="button"
            class="close-modal"
            data-close
            aria-label="Đóng"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <h3 class="modal-flight">
        Vietnam Airlines · TP. Hồ Chí Minh → Nha Trang
    </h3>

    <p class="modal-description">
        Vé đã bao gồm 1 kiện ký gửi 23 kg.
    </p>

    <div class="service-option" id="baggageOption">

        <div>

            <h3>Thêm 1 kiện 23 kg</h3>

            <p>{{ $money($chuyenBay['GiaHanhLy']) }} / kiện</p>

        </div>

        <div class="quantity-control">

            <button
                type="button"
                id="minusBaggage"
                aria-label="Giảm hành lý"
            >
                −
            </button>

            <strong id="baggageQuantity">0</strong>

            <button
                type="button"
                id="plusBaggage"
                aria-label="Tăng hành lý"
            >
                +
            </button>

        </div>

    </div>

    <p class="service-description">
        Mỗi kiện tối đa 23 kg, tổng ba chiều không quá 158 cm.
    </p>

    <div class="modal-price">

        <strong id="baggageTotalLabel">
            Tổng ký gửi · 1 kiện × 23 kg
        </strong>

        <div>

            <strong id="baggageModalPrice">0 đ</strong>

            <small>Đã gồm thuế và phí</small>

        </div>

    </div>

    <div class="modal-actions">

        <button type="button" class="cancel-btn" data-close>
            Hủy
        </button>

        <button
            type="button"
            class="primary-btn"
            id="confirmBaggage"
        >
            Xác nhận
        </button>

    </div>

</dialog>

<!-- ==========================================
     12. POPUP BẢO HIỂM
=========================================== -->

<dialog class="modal service-modal" id="insuranceModal">

    <div class="modal-header">

        <h2>Bảo hiểm chuyến đi</h2>

        <button
            type="button"
            class="close-modal"
            data-close
            aria-label="Đóng"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <h3 class="modal-flight">
        Vietnam Airlines · TP. Hồ Chí Minh → Nha Trang
    </h3>

    <p class="modal-description">
        Gói cơ bản cho 1 hành khách
    </p>

    <div class="service-option" id="insuranceOption">

        <div>

            <h3>Bảo hiểm cơ bản</h3>

            <p>{{ $money($chuyenBay['GiaBaoHiem']) }} / người</p>

        </div>

        <button
            type="button"
            class="choose-insurance"
            id="chooseInsurance"
            aria-pressed="false"
        >
            Chọn gói
        </button>

    </div>

    <p class="service-description">
        Hỗ trợ trễ chuyến, thất lạc hành lý và tai nạn
        trong chuyến đi.
    </p>

    <div class="modal-price">

        <strong>Phí bảo hiểm</strong>

        <div>

            <strong id="insuranceModalPrice">0 đ</strong>

            <small>Đã gồm thuế và phí</small>

        </div>

    </div>

    <div class="modal-actions">

        <button type="button" class="cancel-btn" data-close>
            Hủy
        </button>

        <button
            type="button"
            class="primary-btn"
            id="confirmInsurance"
        >
            Xác nhận
        </button>

    </div>

</dialog>

<!-- ==========================================
     13. POPUP HỖ TRỢ 24/7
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

            <button type="button">Tra cứu đơn đặt</button>

            <button type="button">Đổi hoặc hủy vé</button>

            <button type="button">Vấn đề thanh toán</button>

            <button type="button">Hỗ trợ khác</button>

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
