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
        href="{{ asset('css/thong-tin-hanh-khach-tau-hoa.css') }}"
    >

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <script
        src="{{ asset('js/thong-tin-hanh-khach-tau-hoa.js') }}"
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

    $basePrice = $chuyenTau['GiaVe']
        + $chuyenTau['PhiDichVu'];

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
        data-fallback="{{ $link('/chon-ghe-tau-hoa') ?? url('/') }}"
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
        action="{{ route('train.passenger.store') }}"
        method="POST"
        novalidate
        data-base-price="{{ $basePrice }}"
        data-meal-price="{{ $chuyenTau['GiaSuatAn'] }}"
        data-insurance-price="{{ $chuyenTau['GiaBaoHiem'] }}"
        data-discount="{{ $chuyenTau['GiamGia'] }}"
        data-meal="{{ $hanhKhach['SuatAn'] ?? 0 }}"
        data-insurance="{{ (int) ($hanhKhach['BaoHiem'] ?? false) }}"
        data-promo="{{ $hanhKhach['MaKhuyenMai'] ?? '' }}"
    >

        @csrf

        <div class="booking-layout">

            <div class="booking-left">

                <!-- ======================================
                     04. THÔNG TIN CHUYẾN TÀU
                ======================================= -->

                <section class="booking-card train-card">

                    <div class="train-header">

                        <div class="train-company">

                            <i data-lucide="train-front"></i>

                            <h2>
                                Tàu {{ $chuyenTau['MaTau'] }}
                                ·
                                {{ $chuyenTau['LoaiGhe'] }}
                            </h2>

                        </div>

                        <button
                            type="button"
                            class="policy-link"
                            data-open="policyModal"
                        >
                            Chính sách vé tàu
                        </button>

                    </div>

                    <div class="train-route">

                        <!-- Ga đi -->

                        <div class="train-station">

                            <i data-lucide="map-pin"></i>

                            <div>

                                <h3>{{ $chuyenTau['GaDi'] }}</h3>

                                <strong>{{ $chuyenTau['GioDi'] }}</strong>

                                <span>{{ $chuyenTau['NgayDi'] }}</span>

                            </div>

                        </div>

                        <!-- Thời gian di chuyển -->

                        <div class="train-duration">

                            <span>{{ $chuyenTau['ThoiGian'] }}</span>

                            <div class="train-track">

                                <span></span>

                                <i data-lucide="train-front"></i>

                                <span></span>

                            </div>

                        </div>

                        <!-- Ga đến -->

                        <div class="train-station destination">

                            <i data-lucide="map-pin"></i>

                            <div>

                                <h3>{{ $chuyenTau['GaDen'] }}</h3>

                                <strong>{{ $chuyenTau['GioDen'] }}</strong>

                                <span>{{ $chuyenTau['NgayDen'] }}</span>

                            </div>

                        </div>

                    </div>

                </section>

                <!-- ======================================
                     05. THÔNG TIN HÀNH KHÁCH
                ======================================= -->

                <section class="booking-card passenger-card">

                    <h2 class="section-title">

                        <i data-lucide="user-round"></i>

                        Thông tin hành khách

                    </h2>

                    <div class="form-grid">

                        <!-- Họ và tên -->

                        <div class="form-group">

                            <label for="HoTen">
                                Họ và tên hành khách <span>*</span>
                            </label>

                            <div class="input-box">

                                <i data-lucide="user-round"></i>

                                <input
                                    type="text"
                                    id="HoTen"
                                    name="HoTen"
                                    placeholder="Nhập họ và tên"
                                    value="{{ $hanhKhach['HoTen'] ?? '' }}"
                                    autocomplete="name"
                                    maxlength="100"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                        <!-- CCCD / Hộ chiếu -->

                        <div class="form-group">

                            <label for="SoGiayTo">
                                CCCD / Hộ chiếu <span>*</span>
                            </label>

                            <div class="input-box">

                                <i data-lucide="contact"></i>

                                <input
                                    type="text"
                                    id="SoGiayTo"
                                    name="SoGiayTo"
                                    placeholder="Nhập số giấy tờ tùy thân"
                                    value="{{ $hanhKhach['SoGiayTo'] ?? '' }}"
                                    maxlength="30"
                                    autocomplete="off"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                        <!-- Email nhận vé -->

                        <div class="form-group">

                            <label for="Email">
                                Email nhận vé <span>*</span>
                            </label>

                            <div class="input-box">

                                <i data-lucide="mail"></i>

                                <input
                                    type="email"
                                    id="Email"
                                    name="Email"
                                    placeholder="Nhập email nhận vé"
                                    value="{{ $hanhKhach['Email'] ?? '' }}"
                                    autocomplete="email"
                                    maxlength="150"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                        <!-- Số điện thoại -->

                        <div class="form-group">

                            <label for="SoDienThoai">
                                Số điện thoại <span>*</span>
                            </label>

                            <div class="input-box">

                                <i data-lucide="phone"></i>

                                <input
                                    type="tel"
                                    id="SoDienThoai"
                                    name="SoDienThoai"
                                    placeholder="Nhập số điện thoại liên hệ"
                                    value="{{ $hanhKhach['SoDienThoai'] ?? '' }}"
                                    autocomplete="tel-national"
                                    inputmode="numeric"
                                    maxlength="10"
                                    required
                                >

                            </div>

                            <small class="field-error" hidden></small>

                        </div>

                    </div>

                </section>

                <!-- ======================================
                     06. DỊCH VỤ BỔ SUNG
                ======================================= -->

                <section class="booking-card extras-card">

                    <h2>Dịch vụ bổ sung</h2>

                    <div class="extras-grid">

                        <!-- Thêm suất ăn -->

                        <div class="extra-item" id="mealCard">

                            <span class="extra-icon">

                                <i data-lucide="utensils"></i>

                            </span>

                            <div class="extra-info">

                                <h3>Thêm suất ăn</h3>

                                <p id="mealDescription">
                                    Mua thêm suất ăn (nếu có)
                                </p>

                            </div>

                            <div class="extra-actions">

                                <button
                                    type="button"
                                    data-open="mealModal"
                                    id="editMeal"
                                >
                                    + Thêm
                                </button>

                                <button
                                    type="button"
                                    class="remove-extra"
                                    id="removeMeal"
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

                <!-- ======================================
                     07. LƯU Ý TRƯỚC KHI TIẾP TỤC
                ======================================= -->

                <section class="train-warning">

                    <div class="warning-title">

                        <i data-lucide="triangle-alert"></i>

                        <h2>Lưu ý trước khi tiếp tục</h2>

                    </div>

                    <ul>

                        <li>
                            Thông tin hành khách phải trùng khớp
                            với CCCD / hộ chiếu dùng khi lên tàu.
                        </li>

                    </ul>

                </section>

            </div>

            <!-- ======================================
                 08. HÀNH TRÌNH CỦA BẠN
            ======================================= -->

            <aside class="summary-card">

                <div class="summary-heading">

                    <i data-lucide="train-front"></i>

                    HÀNH TRÌNH CỦA BẠN

                </div>

                <h2>Tàu {{ $chuyenTau['MaTau'] }}</h2>

                <h3>
                    {{ $chuyenTau['TinhDi'] }}
                    →
                    {{ $chuyenTau['TinhDen'] }}
                </h3>

                <p class="summary-date">

                    {{ $chuyenTau['NgayDi'] }}
                    ·
                    {{ $chuyenTau['GioDi'] }}
                    →
                    {{ $chuyenTau['GioDen'] }}

                </p>

                <div class="summary-divider"></div>

                <!-- Toa và ghế -->

                <div class="seat-info">

                    <i data-lucide="armchair"></i>

                    <span>
                        Toa {{ $chuyenTau['SoToa'] }}
                        ·
                        Ghế {{ $chuyenTau['SoGhe'] }}
                    </span>

                </div>

                <!-- Chi tiết giá -->

                <div class="price-list">

                    <div class="price-row">

                        <span>{{ $chuyenTau['LoaiGhe'] }}</span>

                        <strong>
                            {{ $money($chuyenTau['GiaVe']) }}
                        </strong>

                    </div>

                    <div class="price-row">

                        <div class="tooltip-wrapper">

                            <button
                                type="button"
                                class="fee-label"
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
                                    <li>Xử lý và xác nhận đặt chỗ</li>
                                    <li>Xuất và gửi vé điện tử qua email</li>
                                </ul>

                            </div>

                        </div>

                        <strong>
                            {{ $money($chuyenTau['PhiDichVu']) }}
                        </strong>

                    </div>

                    <!-- Phí suất ăn -->

                    <div
                        class="price-row"
                        id="mealPriceRow"
                        hidden
                    >
                        <span>Suất ăn</span>
                        <strong id="mealPrice"></strong>
                    </div>

                    <!-- Phí bảo hiểm -->

                    <div
                        class="price-row"
                        id="insurancePriceRow"
                        hidden
                    >
                        <span>Bảo hiểm</span>
                        <strong id="insurancePrice"></strong>
                    </div>

                    <!-- Khuyến mãi -->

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
                            value="{{ $hanhKhach['MaKhuyenMai'] ?? '' }}"
                            maxlength="30"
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

                    <i data-lucide="info"></i>

                    <span>
                        Mang giấy tờ trùng với thông tin trên vé.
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
     10. POPUP CHÍNH SÁCH VÉ TÀU
=========================================== -->

<dialog
    class="modal policy-modal"
    id="policyModal"
    aria-labelledby="policyTitle"
>

    <div class="modal-header">

        <div class="policy-heading">

            <div class="policy-logo">

                <i data-lucide="train-front"></i>

            </div>

            <div>

                <h2 id="policyTitle">
                    Chính sách vé Đường sắt Việt Nam · SE8
                </h2>

                <div class="policy-tags">

                    <span>
                        <i data-lucide="armchair"></i>
                        Ngồi mềm điều hòa
                    </span>

                    <span>
                        <i data-lucide="map-pin"></i>
                        TP. Hồ Chí Minh → Nha Trang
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

        <span>
            Áp dụng cho vé tàu cá nhân đã xuất. Phí đổi/trả thay đổi
            theo thời điểm, loại vé và thông báo của ngành đường sắt;
            kiểm tra biểu phí tại ngày yêu cầu.
        </span>

    </div>

    <!-- Đổi, trả vé -->

    <div class="policy-row">

        <span class="policy-icon">
            <i data-lucide="refresh-ccw"></i>
        </span>

        <div>

            <h3>Đổi, trả vé và hoàn tiền</h3>

            <p>
                Hành khách được đổi hoặc trả vé trước giờ tàu chạy
                theo điều kiện hiện hành. Mức khấu trừ và hạn chót
                có thể thay đổi theo đợt vận tải, đặc biệt dịp cao điểm/Tết.
            </p>

        </div>

    </div>

    <!-- Loại chỗ -->

    <div class="policy-row">

        <span class="policy-icon">
            <i data-lucide="armchair"></i>
        </span>

        <div>

            <h3>Loại chỗ và tiện nghi</h3>

            <p>
                Thông tin toa, loại chỗ và số ghế/giường được ghi trên vé.
                Hành khách sử dụng đúng vị trí đã đặt; thay đổi chỗ
                cần được nhân viên đường sắt chấp thuận.
            </p>

        </div>

    </div>

    <!-- Giấy tờ -->

    <div class="policy-row">

        <span class="policy-icon">
            <i data-lucide="file-text"></i>
        </span>

        <div>

            <h3>Giấy tờ và thông tin trên vé</h3>

            <p>
                Họ tên và giấy tờ tùy thân (CCCD / hộ chiếu) phải khớp
                thông tin vé. Kiểm tra ga đi, ga đến, ngày chạy,
                số tàu SE8, toa và chỗ trước khi lên tàu.
            </p>

        </div>

    </div>

    <!-- Hành lý -->

    <div class="policy-row">

        <span class="policy-icon">
            <i data-lucide="luggage"></i>
        </span>

        <div>

            <h3>Hành lý và lên tàu</h3>

            <p>
                Tuân thủ quy định hành lý xách tay và hàng hóa của
                ngành đường sắt. Hành lý vượt giới hạn hoặc thuộc nhóm
                phải ký gửi cần làm thủ tục và trả phí theo quy định.
            </p>

        </div>

    </div>

</dialog>

<!-- ==========================================
     11. POPUP THÊM SUẤT ĂN
=========================================== -->

<dialog
    class="modal service-modal"
    id="mealModal"
    aria-labelledby="mealTitle"
>

    <div class="modal-header">

        <h2 id="mealTitle">Thêm suất ăn</h2>

        <button
            type="button"
            class="close-modal"
            data-close
            aria-label="Đóng"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <h3 class="modal-train">
        Tàu SE8 · TP. Hồ Chí Minh → Nha Trang
    </h3>

    <p class="modal-description">
        Suất ăn trên tàu dành cho 1 hành khách
    </p>

    <div class="service-option" id="mealOption">

        <div>

            <h3>Cơm gà và nước suối</h3>

            <p>
                {{ $money($chuyenTau['GiaSuatAn']) }} / suất
            </p>

        </div>

        <div class="quantity-control">

            <button
                type="button"
                id="minusMeal"
                aria-label="Giảm suất ăn"
                disabled
            >
                −
            </button>

            <strong id="mealQuantity">0</strong>

            <button
                type="button"
                id="plusMeal"
                aria-label="Tăng suất ăn"
            >
                +
            </button>

        </div>

    </div>

    <p class="service-description">
        Bao gồm một phần cơm gà và một chai nước suối.
    </p>

    <div class="modal-price">

        <strong>Phí suất ăn</strong>

        <div>

            <strong id="mealModalPrice">0 đ</strong>

            <small>Đã gồm thuế và phí</small>

        </div>

    </div>

    <div class="modal-actions">

        <button
            type="button"
            class="cancel-btn"
            data-close
        >
            Hủy
        </button>

        <button
            type="button"
            class="primary-btn"
            id="confirmMeal"
        >
            Xác nhận
        </button>

    </div>

</dialog>

<!-- ==========================================
     12. POPUP BẢO HIỂM CHUYẾN ĐI
=========================================== -->

<dialog
    class="modal service-modal"
    id="insuranceModal"
    aria-labelledby="insuranceTitle"
>

    <div class="modal-header">

        <h2 id="insuranceTitle">Bảo hiểm chuyến đi</h2>

        <button
            type="button"
            class="close-modal"
            data-close
            aria-label="Đóng"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <h3 class="modal-train">
        Tàu SE8 · TP. Hồ Chí Minh → Nha Trang
    </h3>

    <p class="modal-description">
        Gói cơ bản cho 1 hành khách
    </p>

    <div class="service-option" id="insuranceOption">

        <div>

            <h3>Bảo hiểm cơ bản</h3>

            <p>
                {{ $money($chuyenTau['GiaBaoHiem']) }} / người
            </p>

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
        Hỗ trợ trễ chuyến, thất lạc hành lý và tai nạn trong chuyến đi.
    </p>

    <div class="modal-price">

        <strong>Phí bảo hiểm</strong>

        <div>

            <strong id="insuranceModalPrice">0 đ</strong>

            <small>Đã gồm thuế và phí</small>

        </div>

    </div>

    <div class="modal-actions">

        <button
            type="button"
            class="cancel-btn"
            data-close
        >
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
