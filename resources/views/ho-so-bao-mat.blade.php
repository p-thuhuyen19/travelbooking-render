<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Hồ sơ & bảo mật | TRAVELBOOKING</title>

    <link rel="icon" href="{{ asset('images/logoweb.png') }}">

    <!-- FONT CHỮ -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Arimo:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <!-- CSS -->
    <link rel="stylesheet" href="{{ asset('css/ho-so-bao-mat.css') }}?v={{ filemtime(public_path('css/ho-so-bao-mat.css')) }}">

    <!-- ICON -->
    <script defer src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

    <!-- JAVASCRIPT -->
    <script defer src="{{ asset('js/ho-so-bao-mat.js') }}?v={{ filemtime(public_path('js/ho-so-bao-mat.js')) }}?v={{ filemtime(public_path('js/ho-so-bao-mat.js')) }}"></script>
<script defer src="{{ asset('js/profile-connected.js') }}?v={{ filemtime(public_path('js/profile-connected.js')) }}"></script>
@include('partials.site-selects')
    <link rel="stylesheet" href="{{ asset('css/customer-navigation.css') }}?v={{ filemtime(public_path('css/customer-navigation.css')) }}">
</head>

<body>

    <!-- ======================================
         THANH ĐIỀU HƯỚNG
    ======================================= -->

    @include('partials.header')

    <!-- ======================================
         BANNER
    ======================================= -->

    <section class="page-banner">

        <button type="button" class="back-btn" id="backBtn">
            <i data-lucide="arrow-left"></i>
            Quay lại
        </button>

        <div class="page-container banner-content">

            <h1>Hồ sơ & bảo mật</h1>

            <p>Quản lý thông tin cá nhân và bảo mật tài khoản của bạn.</p>

        </div>

    </section>

    <!-- ======================================
         NỘI DUNG CHÍNH
    ======================================= -->

    <main class="page-container profile-layout">

        <!-- SIDEBAR -->

        <aside class="profile-sidebar">

            <div class="sidebar-profile">

                <button
                    type="button"
                    class="profile-avatar"
                    data-open="avatarModal"
                    aria-label="Ảnh đại diện"
                >
                    <i data-lucide="user-round"></i>
                </button>

                <h3 class="js-customer-name">
                    {{ $taiKhoan['HoTen'] }}
                </h3>

                <p>Thành viên TRAVELBOOKING</p>

            </div>

            <div class="sidebar-divider"></div>

           <nav class="sidebar-nav">

                <a href="{{ route('profile.index') }}" class="sidebar-link active">
                    <i data-lucide="user-round"></i>
                    Hồ sơ & bảo mật
                </a>

                <a href="{{ url('/don-dat-cua-toi') }}" class="sidebar-link">
                    <i data-lucide="calendar-days"></i>
                    Đơn đặt của tôi
                </a>

            </nav>

            <div class="sidebar-bottom">

                <div class="sidebar-divider"></div>

                <button
                    type="button"
                    class="sidebar-link logout-link"
                    data-open="logoutModal"
                >
                    <i data-lucide="log-out"></i>
                    Đăng xuất
                </button>

            </div>

        </aside>

        <!-- NỘI DUNG BÊN PHẢI -->

        <div class="profile-content">

            <!-- THÔNG TIN CÁ NHÂN -->

            <section class="profile-card">

                <div class="section-heading">

                    <i data-lucide="user-round"></i>

                    <h2>Thông tin cá nhân</h2>

                </div>

                <p class="section-description">
                    Thông tin được dùng để điền nhanh khi bạn đặt dịch vụ.
                </p>

                <form
                    id="profileForm"
                    method="POST"
                    action="{{ route('profile.update') }}"
                    novalidate
                >
                    @csrf

                    <div class="profile-fields">

                        <!-- HỌ VÀ TÊN -->

                        <div class="form-group">

                            <label for="fullName">Họ và tên</label>

                            <div class="input-box">

                                <i data-lucide="user-round"></i>

                                <input
                                    type="text"
                                    name="HoTen"
                                    id="fullName"
                                    value="{{ $taiKhoan['HoTen'] }}"
                                    placeholder="Nhập họ và tên"
                                    maxlength="100"
                                    autocomplete="name"
                                >

                            </div>

                            <small class="field-error" data-error="HoTen"></small>

                        </div>

                        <!-- NGÀY SINH -->

                        <div class="form-group">

                            <label for="birthDate">Ngày sinh</label>

                            <input
                                type="date"
                                max="{{ \App\Support\TravelClock::today()->toDateString() }}"
                                name="NgaySinh"
                                id="birthDate"
                                value="{{ $taiKhoan['NgaySinh'] }}"
                            >

                            <button
                                type="button"
                                class="input-box date-field tb-date-legacy"
                                id="birthdayBtn"
                            >
                                <i data-lucide="calendar"></i>

                                <span id="birthDateText">Chưa cập nhật</span>

                                <i data-lucide="chevron-down" class="end-icon"></i>
                            </button>

                            <small class="field-error" data-error="NgaySinh"></small>

                        </div>

                        <!-- EMAIL -->

                        <div class="form-group">

                            <label for="email">Email</label>

                            <div class="input-box">

                                <i data-lucide="mail"></i>

                                <input
                                    type="email"
                                    name="Email"
                                    id="email"
                                    value="{{ $taiKhoan['Email'] }}"
                                    placeholder="Chưa cập nhật"
                                    readonly
                                >

                                <button
                                    type="button"
                                    class="field-action"
                                    id="editEmailBtn"
                                    aria-label="Cập nhật email"
                                >
                                    <i data-lucide="pencil"></i>
                                </button>

                            </div>

                            <small class="field-error" data-error="Email"></small>

                        </div>

                        <!-- SỐ ĐIỆN THOẠI -->

                        <div class="form-group">

                            <label for="phone">Số điện thoại</label>

                            <div class="input-box">

                                <i data-lucide="phone"></i>

                                <input
                                    type="tel"
                                    name="SoDienThoai"
                                    id="phone"
                                    value="{{ $taiKhoan['SoDienThoai'] }}"
                                    placeholder="Chưa cập nhật"
                                    maxlength="10"
                                    inputmode="numeric"
                                    autocomplete="tel"
                                >

                            </div>

                            <small class="field-error" data-error="SoDienThoai"></small>

                        </div>

                        <!-- GIỚI TÍNH -->

                        <div class="form-group">

                            <label for="gender">Giới tính</label>

                            <div class="input-box">

                                <i data-lucide="user-round"></i>

                                <select name="GioiTinh" id="gender">

                                    <option value="">Chưa cập nhật</option>

                                    <option
                                        value="Nam"
                                        @selected($taiKhoan['GioiTinh'] === 'Nam')
                                    >
                                        Nam
                                    </option>

                                    <option
                                        value="Nữ"
                                        @selected($taiKhoan['GioiTinh'] === 'Nữ')
                                    >
                                        Nữ
                                    </option>

                                    <option
                                        value="Khác"
                                        @selected($taiKhoan['GioiTinh'] === 'Khác')
                                    >
                                        Khác
                                    </option>

                                </select>

                                <i data-lucide="chevron-down" class="end-icon"></i>

                            </div>

                            <small class="field-error" data-error="GioiTinh"></small>

                        </div>

                        <!-- QUỐC TỊCH -->

                        <div class="form-group country-group">

                            <label for="country">Quốc tịch</label>

                            <div class="input-box">

                                <i data-lucide="flag"></i>

                                <input
                                    type="text"
                                    name="QuocTich"
                                    id="country"
                                    value="{{ $taiKhoan['QuocTich'] }}"
                                    placeholder="Chọn hoặc nhập quốc tịch"
                                    autocomplete="off"
                                    maxlength="50"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-expanded="false"
                                    aria-controls="countryList"
                                >

                                <button
                                    type="button"
                                    class="field-action"
                                    id="countryToggle"
                                    aria-label="Danh sách quốc tịch"
                                >
                                    <i data-lucide="chevron-down"></i>
                                </button>

                            </div>

                            <div
                                class="country-dropdown"
                                id="countryList"
                                role="listbox"
                                hidden
                            ></div>

                            <small class="field-error" data-error="QuocTich"></small>

                        </div>

                    </div>

                    <!-- NÚT LƯU -->

                    <div class="profile-actions">

                        <span id="saveStatus" role="status"></span>

                        <button
                            type="button"
                            class="outline-btn"
                            id="undoBtn"
                            hidden
                        >
                            <i data-lucide="undo-2"></i>
                            Hoàn tác
                        </button>

                        <button
                            type="submit"
                            class="primary-btn save-btn"
                            id="saveBtn"
                            disabled
                        >
                            <i data-lucide="save"></i>
                            Lưu thay đổi
                        </button>

                    </div>

                </form>

            </section>

            <!-- BẢO MẬT TÀI KHOẢN -->

            <section class="profile-card security-card">

                <div class="section-heading">

                    <i data-lucide="shield-check"></i>

                    <h2>Bảo mật tài khoản</h2>

                </div>

                <div class="security-row">

                    <div class="security-info">

                        <i data-lucide="lock-keyhole"></i>

                        <div>
                            <h3>Mật khẩu</h3>
                            <p>Cập nhật mật khẩu định kỳ để bảo vệ tài khoản.</p>
                        </div>

                    </div>

                    <button
                        type="button"
                        class="outline-btn security-btn"
                        data-open="passwordModal"
                    >
                        Đổi mật khẩu
                    </button>

                </div>

                <div class="security-row">

                    <div class="security-info">

                        <i data-lucide="monitor"></i>

                        <div>
                            <h3>Thiết bị đăng nhập</h3>
                            <p>Phiên hiện tại · Trình duyệt web</p>
                        </div>

                    </div>

                    <button
                        type="button"
                        class="outline-btn security-btn"
                        data-open="deviceModal"
                    >
                        Quản lý thiết bị
                    </button>

                </div>

            </section>

        </div>

    </main>

    <!-- ======================================
         FOOTER
    ======================================= -->

    <footer class="footer page-container">

        <p>© 2026 TRAVELBOOKING · Đi muôn nơi, đặt thật dễ</p>

        <div class="footer-links">

            <a href="{{ url('/dieu-khoan-su-dung') }}">
                Điều khoản sử dụng
            </a>

            <a href="{{ url('/chinh-sach-bao-mat') }}">
                Chính sách bảo mật
            </a>

            <a href="{{ url('/trung-tam-ho-tro') }}">
                Hỗ trợ 24/7
            </a>

        </div>

    </footer>

    <!-- ======================================
         POPUP 01 - CẬP NHẬT EMAIL
    ======================================= -->

    <dialog class="modal" id="emailModal" aria-labelledby="emailTitle">

        <div class="modal-heading">

            <h2 id="emailTitle">Cập nhật email</h2>

            <button type="button" class="close-btn" data-close aria-label="Đóng">
                <i data-lucide="x"></i>
            </button>

        </div>

        <form id="emailForm" novalidate>

            <div class="form-group">

                <label for="newEmail">
                    Email mới <span class="required">*</span>
                </label>

                <div class="input-box">

                    <i data-lucide="mail"></i>

                    <input
                        type="email"
                        id="newEmail"
                        placeholder="Nhập địa chỉ email mới"
                        maxlength="150"
                        autocomplete="off"
                    >

                </div>

                <small class="field-error" id="newEmailError"></small>

            </div>

            <div class="form-group">

                <label for="emailOtp">
                    Mã xác thực <span class="required">*</span>
                </label>

                <div class="otp-row">

                    <div class="input-box">

                        <input
                            type="text"
                            id="emailOtp"
                            placeholder="Nhập mã 6 chữ số"
                            maxlength="6"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                        >

                    </div>

                    <button type="button" class="outline-btn" id="sendOtpBtn">
                        Gửi mã
                    </button>

                </div>

                <small class="field-error" id="otpError"></small>

            </div>

            <div class="modal-note">

                <i data-lucide="info"></i>

                <span id="otpNote">
                    Chọn email mới để nhận mã xác thực.
                </span>

            </div>

            <div class="modal-actions">

                <button type="button" class="outline-btn" data-close>
                    Hủy
                </button>

                <button type="submit" class="primary-btn">
                    Cập nhật
                </button>

            </div>

        </form>

    </dialog>

    <!-- ======================================
         POPUP 02 - NGÀY SINH
    ======================================= -->

    <dialog class="modal calendar-modal" id="birthdayModal" aria-labelledby="birthdayTitle">

        <div class="modal-heading">

            <h2 id="birthdayTitle">Ngày sinh</h2>

            <button type="button" class="close-btn" data-close aria-label="Đóng">
                <i data-lucide="x"></i>
            </button>

        </div>

        <div class="calendar-controls">

            <button
                type="button"
                id="previousMonth"
                class="calendar-arrow"
                aria-label="Tháng trước"
            >
                <i data-lucide="chevron-left"></i>
            </button>

            <div class="calendar-select">

                <select id="calendarMonth" aria-label="Chọn tháng"></select>

                <i data-lucide="chevron-down"></i>

            </div>

            <div class="calendar-select">

                <select id="calendarYear" aria-label="Chọn năm"></select>

                <i data-lucide="chevron-down"></i>

            </div>

            <button
                type="button"
                id="nextMonth"
                class="calendar-arrow"
                aria-label="Tháng sau"
            >
                <i data-lucide="chevron-right"></i>
            </button>

        </div>

        <div class="calendar-weekdays">

            <span>T2</span>
            <span>T3</span>
            <span>T4</span>
            <span>T5</span>
            <span>T6</span>
            <span>T7</span>
            <span>CN</span>

        </div>

        <div class="calendar-days" id="calendarDays"></div>

        <div class="calendar-actions">

            <button type="button" class="soft-btn" data-close>
                Hủy
            </button>

            <button type="button" class="primary-btn" id="confirmBirthday">
                Xác nhận
            </button>

        </div>

    </dialog>

    <!-- ======================================
         POPUP 03 - ĐỔI MẬT KHẨU
    ======================================= -->

    <dialog class="modal" id="passwordModal" aria-labelledby="passwordTitle">

        <div class="modal-heading">

            <h2 id="passwordTitle">Đổi mật khẩu</h2>

            <button type="button" class="close-btn" data-close aria-label="Đóng">
                <i data-lucide="x"></i>
            </button>

        </div>

        <form id="passwordForm" data-endpoint="{{ route('profile.password') }}" novalidate>

            <div class="form-group">

                <label for="currentPassword">
                    Mật khẩu hiện tại <span class="required">*</span>
                </label>

                <div class="input-box">

                    <input
                        type="password"
                        id="currentPassword"
                        placeholder="Nhập mật khẩu hiện tại"
                        autocomplete="off"
                    >

                    <button
                        type="button"
                        class="field-action password-toggle"
                        data-target="currentPassword"
                        aria-label="Hiện mật khẩu"
                    >
                        <i data-lucide="eye"></i>
                    </button>

                </div>

                <small class="field-error" id="currentPasswordError"></small>

            </div>

            <div class="form-group">

                <label for="newPassword">
                    Mật khẩu mới <span class="required">*</span>
                </label>

                <div class="input-box">

                    <input
                        type="password"
                        id="newPassword"
                        placeholder="Nhập mật khẩu mới"
                        autocomplete="new-password"
                        maxlength="72"
                    >

                    <button
                        type="button"
                        class="field-action password-toggle"
                        data-target="newPassword"
                        aria-label="Hiện mật khẩu"
                    >
                        <i data-lucide="eye"></i>
                    </button>

                </div>

                <div class="password-rules">

                    <span id="lengthRule">
                        <i data-lucide="check"></i>
                        Từ 8 ký tự
                    </span>

                    <span id="characterRule">
                        <i data-lucide="check"></i>
                        Có chữ hoa và chữ số
                    </span>

                </div>

                <small class="field-error" id="newPasswordError"></small>

            </div>

            <div class="form-group">

                <label for="confirmPassword">
                    Xác nhận mật khẩu mới <span class="required">*</span>
                </label>

                <div class="input-box">

                    <input
                        type="password"
                        id="confirmPassword"
                        placeholder="Nhập lại mật khẩu mới"
                        autocomplete="new-password"
                        maxlength="72"
                    >

                    <button
                        type="button"
                        class="field-action password-toggle"
                        data-target="confirmPassword"
                        aria-label="Hiện mật khẩu"
                    >
                        <i data-lucide="eye"></i>
                    </button>

                </div>

                <small class="field-error" id="confirmPasswordError"></small>

            </div>

            <div class="modal-note">

                <i data-lucide="info"></i>

                <span id="passwordNote">
                    Bản thử nghiệm, chỉ nhập mật khẩu mẫu.
                </span>

            </div>

            <div class="modal-actions">

                <button type="button" class="outline-btn" data-close>
                    Hủy
                </button>

                <button type="submit" class="primary-btn">
                    Đổi mật khẩu
                </button>

            </div>

        </form>

    </dialog>

    <!-- ======================================
         POPUP 04 - QUẢN LÝ THIẾT BỊ
    ======================================= -->

    <dialog class="modal device-modal" id="deviceModal" aria-labelledby="deviceTitle">

        <div class="modal-heading">

            <h2 id="deviceTitle">Quản lý thiết bị</h2>

            <button type="button" class="close-btn" data-close aria-label="Đóng">
                <i data-lucide="x"></i>
            </button>

        </div>

        <h3 class="device-title">Thiết bị hiện tại</h3>

        <div class="device-item current-device">

            <i data-lucide="laptop"></i>

            <div class="device-info">
                <strong>Windows · Chrome</strong>
                <span>TP. Hồ Chí Minh, Việt Nam</span>
                <span>Đang hoạt động</span>
            </div>

            <span class="device-badge">Thiết bị này</span>

        </div>

        <h3 class="device-title" id="otherDeviceTitle">
            Các thiết bị khác (2)
        </h3>

        <div id="deviceList"></div>

        <button type="button" class="outline-btn logout-all-btn" id="logoutAllDevices">
            Đăng xuất khỏi tất cả thiết bị khác
        </button>

        <p class="demo-device-note">Danh sách thiết bị thử nghiệm.</p>

    </dialog>

    <!-- ======================================
         POPUP 05 - XÁC NHẬN ĐĂNG XUẤT
    ======================================= -->

    <dialog class="modal confirm-modal" id="logoutModal" aria-labelledby="logoutTitle">

        <div class="modal-heading">

            <h2 id="logoutTitle">Xác nhận đăng xuất</h2>

            <button type="button" class="close-btn" data-close aria-label="Đóng">
                <i data-lucide="x"></i>
            </button>

        </div>

        <p>Bạn có chắc chắn muốn thoát phiên hồ sơ thử nghiệm này?</p>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <div class="modal-actions">

                <button type="button" class="outline-btn" data-close>
                    Hủy
                </button>

                <button type="submit" class="primary-btn">
                    Đăng xuất
                </button>

            </div>

        </form>

    </dialog>

    <!-- ======================================
         POPUP 07 - ẢNH ĐẠI DIỆN
    ======================================= -->

    <dialog class="modal avatar-modal" id="avatarModal" aria-labelledby="avatarTitle">

        <div class="modal-heading">

            <h2 id="avatarTitle">Ảnh đại diện</h2>

            <button type="button" class="close-btn" data-close aria-label="Đóng">
                <i data-lucide="x"></i>
            </button>

        </div>

        <button type="button" class="avatar-option" data-close>

            <span class="account-avatar">
                <i data-lucide="user-round"></i>
            </span>

            <span>Biểu tượng mặc định</span>

            <i data-lucide="check"></i>

        </button>

    </dialog>

</body>
</html>