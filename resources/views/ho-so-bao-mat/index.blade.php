@extends('layouts.admin')
@section('title','Hồ sơ & bảo mật')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-ho-so-bao-mat.css') }}?v={{ filemtime(public_path('css/admin-ho-so-bao-mat.css')) }}">
@endpush
@push('scripts')
<script defer src="{{ asset('js/admin-ho-so-bao-mat.js') }}?v={{ filemtime(public_path('js/admin-ho-so-bao-mat.js')) }}"></script>
@endpush
@section('content')
<div class="ap-root" data-update-url="{{ route('admin.profile.update') }}">
@php
    $hoTen = $taiKhoan['HoTen'];

    $email = $taiKhoan['Email'];

    $soDienThoai = $taiKhoan['SoDienThoai'];

    $maTaiKhoan = ($taiKhoan['VaiTro']==='Admin'?'AD-':'NV-') . str_pad(
        $taiKhoan['MaTaiKhoan'],
        4,
        '0',
        STR_PAD_LEFT
    );

    $ngayTao = \Carbon\Carbon::parse(
        $taiKhoan['NgayTao']
    )->format('d/m/Y');

@endphp
<div class="admin-main">

    <header class="admin-banner">
        <div>
            <h1>Hồ sơ & bảo mật</h1>

            <p>
                Quản lý thông tin tài khoản và thiết lập bảo mật
                cho tài khoản quản trị.
            </p>
        </div>
    </header>

    <div class="admin-content">

        <div class="profile-layout">

            <!-- ======================================
                 03. THẺ HỒ SƠ
            ======================================= -->

            <section class="admin-card profile-card">

                <div class="card-header">

                    <div class="card-title">
                        <i data-lucide="user"></i>

                        <div>
                            <h2>Hồ sơ</h2>
                            <p>Thông tin cơ bản của tài khoản quản trị.</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="outline-btn edit-btn"
                        data-open="profileModal"
                    >
                        <i data-lucide="pencil"></i>
                        Chỉnh sửa
                    </button>

                </div>

                <div class="profile-summary">

                    <h3 class="js-admin-name">{{ $hoTen }}</h3>

                    <span class="role-badge">
                        <i data-lucide="shield-check"></i>
                        {{ $taiKhoan['VaiTro']==='Admin'?'Quản trị viên':request()->attributes->get('staffLabel','Nhân viên') }}
                    </span>

                </div>

                <div class="profile-list">

                    <div class="profile-row">

                        <span class="icon-box">
                            <i data-lucide="mail"></i>
                        </span>

                        <span>Email</span>

                        <span class="profile-value js-admin-email">
                            {{ $email ?: 'Chưa cập nhật' }}
                        </span>

                    </div>

                    <div class="profile-row">

                        <span class="icon-box">
                            <i data-lucide="phone"></i>
                        </span>

                        <span>Số điện thoại</span>

                        <span class="profile-value js-admin-phone">
                            {{ $soDienThoai ?: 'Chưa cập nhật' }}
                        </span>

                    </div>

                    <div class="profile-row">

                        <span class="icon-box">
                            <i data-lucide="contact"></i>
                        </span>

                        <span>Mã tài khoản</span>

                        <span class="profile-value">
                            {{ $maTaiKhoan }}
                        </span>

                    </div>

                    <div class="profile-row">

                        <span class="icon-box">
                            <i data-lucide="calendar"></i>
                        </span>

                        <span>Ngày tạo tài khoản</span>

                        <span class="profile-value">
                            {{ $ngayTao }}
                        </span>

                    </div>

                </div>

            </section>

            <!-- ======================================
                 04. THẺ BẢO MẬT
            ======================================= -->

            <section class="admin-card security-card">

                <div class="card-header">

                    <div class="card-title">

                        <i data-lucide="shield-check"></i>

                        <div>
                            <h2>Bảo mật</h2>
                            <p>
                                Quản lý các thiết lập bảo mật
                                và hoạt động đăng nhập.
                            </p>
                        </div>

                    </div>

                </div>

                <div class="security-list">

                    <!-- Mật khẩu -->

                    <div class="security-row">

                        <span class="icon-box">
                            <i data-lucide="lock"></i>
                        </span>

                        <div class="security-info">
                            <h3>Mật khẩu</h3>
                            <p>Cập nhật định kỳ để bảo vệ tài khoản.</p>
                        </div>

                        <button
                            type="button"
                            class="outline-btn"
                            data-open="passwordModal"
                        >
                            Đổi mật khẩu
                        </button>

                    </div>

                    <!-- Email -->

                    <div class="security-row">

                        <span class="icon-box">
                            <i data-lucide="mail"></i>
                        </span>

                        <div class="security-info">

                            <h3>Email tài khoản</h3>

                            <div class="verification-info">

                                <span class="js-admin-email">
                                    {{ $email ?: 'Chưa cập nhật' }}
                                </span>

                                <span
                                    class="verified pending-status"
                                    id="emailVerified"
                                    @if (!$email) hidden @endif
                                >
                                    Chưa xác minh
                                </span>

                            </div>

                        </div>

                        <button
                            type="button"
                            class="outline-btn"
                            data-open="emailModal"
                        >
                            Cập nhật email
                        </button>

                    </div>

                    <!-- Số điện thoại -->

                    <div class="security-row">

                        <span class="icon-box">
                            <i data-lucide="phone"></i>
                        </span>

                        <div class="security-info">

                            <h3>Số điện thoại xác minh</h3>

                            <div class="verification-info">

                                <span class="js-admin-phone">
                                    {{ $soDienThoai ?: 'Chưa cập nhật' }}
                                </span>

                                <span
                                    class="verified pending-status"
                                    id="phoneVerified"
                                    @if (!$soDienThoai) hidden @endif
                                >
                                    Chưa xác minh
                                </span>

                            </div>

                        </div>

                        <button
                            type="button"
                            class="outline-btn"
                            data-open="phoneModal"
                        >
                            Cập nhật số điện thoại
                        </button>

                    </div>

                    <!-- Thiết bị đăng nhập -->

                    <div class="security-row">

                        <span class="icon-box">
                            <i data-lucide="monitor-smartphone"></i>
                        </span>

                        <div class="security-info">
                            <h3>Thiết bị đăng nhập</h3>
                            <p>Phiên hiện tại · Trình duyệt web</p>
                        </div>

                        <button
                            type="button"
                            class="outline-btn"
                            data-open="deviceModal"
                        >
                            Quản lý thiết bị
                        </button>

                    </div>

                    <!-- Xác thực hai bước -->

                    <div class="security-row">

                        <span class="icon-box">
                            <i data-lucide="shield-check"></i>
                        </span>

                        <div class="security-info">
                            <h3>Xác thực 2 bước</h3>
                            <p>Tính năng này chưa được hỗ trợ.</p>
                        </div>

                        <button
                            type="button"
                            class="toggle-switch"
                            id="twoFactorBtn" disabled
                            role="switch"
                            aria-label="Xác thực 2 bước"
                            aria-checked="false"
                        >
                            <span></span>
                        </button>

                    </div>

                    <!-- Lần đăng nhập gần nhất -->

                    <div class="security-row">

                        <span class="icon-box">
                            <i data-lucide="clock"></i>
                        </span>

                        <div class="security-info">

                            <h3>Lần đăng nhập gần nhất</h3>

                            <p>
                                Chưa có dữ liệu đăng nhập
                            </p>

                        </div>

                    </div>

                </div>

            </section>

        </div>

        <!-- ======================================
             05. LƯU Ý BẢO MẬT
        ======================================= -->

        <div class="security-note">

            <i data-lucide="info"></i>

            <strong>Lưu ý bảo mật</strong>

            <span>
                Dùng mật khẩu mạnh (chữ hoa, chữ thường, số,
                ký tự đặc biệt) và thường xuyên kiểm tra thiết bị đăng nhập.
            </span>

        </div>

    </div>

</div>

<!-- ==========================================
     06. POPUP CHỈNH SỬA HỒ SƠ
=========================================== -->

<dialog class="modal profile-modal" id="profileModal">

    <form id="profileForm">

        <div class="modal-header">

            <div class="card-title">

                <i data-lucide="user"></i>

                <div>
                    <h2>Hồ sơ</h2>
                    <p>Thông tin cơ bản của tài khoản quản trị.</p>
                </div>

            </div>

            <span class="editing-badge">
                <i data-lucide="pencil"></i>
                Đang chỉnh sửa
            </span>

            <button
                type="button"
                class="close-btn"
                data-close
                aria-label="Đóng"
            >
                <i data-lucide="x"></i>
            </button>

        </div>

        <div class="edit-name-area">

            <div class="edit-name-label">

                <label for="editName">Họ và tên</label>

                <button
                    type="button"
                    class="text-btn"
                    id="restoreNameBtn"
                >
                    Khôi phục tên đã lưu
                </button>

            </div>

            <div class="input-box">

                <input
                    type="text"
                    id="editName"
                    name="HoTen"
                    value="{{ $hoTen }}"
                    maxlength="100"
                    required
                    autofocus
                >

            </div>
            <label for="namePassword">Mật khẩu hiện tại</label>
            <div class="input-box"><input type="password" id="namePassword" autocomplete="current-password" required></div>

        </div>

        <div class="locked-list">

            <div class="locked-row">

                <span class="icon-box">
                    <i data-lucide="mail"></i>
                </span>

                <span>Email</span>

                <div>
                    <span class="js-admin-email">
                        {{ $email ?: 'Chưa cập nhật' }}
                    </span>

                    <small>
                        <i data-lucide="shield-check"></i>
                        Đổi trong mục Bảo mật
                    </small>
                </div>

                <i data-lucide="lock"></i>

            </div>

            <div class="locked-row">

                <span class="icon-box">
                    <i data-lucide="phone"></i>
                </span>

                <span>Số điện thoại</span>

                <div>
                    <span class="js-admin-phone">
                        {{ $soDienThoai ?: 'Chưa cập nhật' }}
                    </span>

                    <small>
                        <i data-lucide="shield-check"></i>
                        Đổi trong mục Bảo mật
                    </small>
                </div>

                <i data-lucide="lock"></i>

            </div>

            <div class="locked-row">

                <span class="icon-box">
                    <i data-lucide="contact"></i>
                </span>

                <span>Mã tài khoản</span>

                <div>{{ $maTaiKhoan }}</div>

                <i data-lucide="lock"></i>

            </div>

            <div class="locked-row">

                <span class="icon-box">
                    <i data-lucide="calendar"></i>
                </span>

                <span>Ngày tạo tài khoản</span>

                <div>{{ $ngayTao }}</div>

                <i data-lucide="lock"></i>

            </div>

        </div>

        <p class="form-error" role="alert" hidden></p>

        <div class="modal-actions">

            <button type="button" class="cancel-btn" data-close>
                Hủy
            </button>

            <button type="submit" class="primary-btn">
                <i data-lucide="save"></i>
                Lưu thay đổi
            </button>

        </div>

    </form>

</dialog>

<!-- ==========================================
     07. POPUP ĐỔI MẬT KHẨU
=========================================== -->

<dialog class="modal" id="passwordModal">

    <form id="passwordForm" autocomplete="off">

        <div class="modal-header">

            <h2>Đổi mật khẩu</h2>

            <button
                type="button"
                class="close-btn"
                data-close
                aria-label="Đóng"
            >
                <i data-lucide="x"></i>
            </button>

        </div>

        <div class="form-group">

            <label for="currentPassword">Mật khẩu hiện tại</label>

            <div class="input-box">

                <i data-lucide="lock"></i>

                <input
                    type="password"
                    id="currentPassword"
                    placeholder="Nhập mật khẩu hiện tại"
                    autocomplete="off"
                    required
                >

                <button
                    type="button"
                    class="eye-btn"
                    aria-label="Hiện mật khẩu"
                >
                    <i data-lucide="eye"></i>
                </button>

            </div>

        </div>

        <div class="form-group">

            <label for="newPassword">Mật khẩu mới</label>

            <div class="input-box">

                <i data-lucide="lock"></i>

                <input
                    type="password"
                    id="newPassword"
                    placeholder="8–16 ký tự, đủ hoa, thường, số và ký tự đặc biệt"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >

                <button
                    type="button"
                    class="eye-btn"
                    aria-label="Hiện mật khẩu"
                >
                    <i data-lucide="eye"></i>
                </button>

            </div>

        </div>

        <div class="form-group">

            <label for="confirmPassword">Xác nhận mật khẩu mới</label>

            <div class="input-box">

                <i data-lucide="lock"></i>

                <input
                    type="password"
                    id="confirmPassword"
                    placeholder="Nhập lại mật khẩu mới"
                    autocomplete="new-password"
                    required
                >

                <button
                    type="button"
                    class="eye-btn"
                    aria-label="Hiện mật khẩu"
                >
                    <i data-lucide="eye"></i>
                </button>

            </div>

        </div>

        <p class="form-error" role="alert" hidden></p>

        <div class="modal-actions">

            <button type="button" class="cancel-btn" data-close>
                Hủy
            </button>

            <button type="submit" class="primary-btn">
                Cập nhật mật khẩu
            </button>

        </div>

    </form>

</dialog>

<!-- ==========================================
     08. POPUP CẬP NHẬT EMAIL
=========================================== -->

<dialog class="modal" id="emailModal">

    <form id="emailForm" autocomplete="off">

        <div class="modal-header">

            <h2>Cập nhật email</h2>

            <button
                type="button"
                class="close-btn"
                data-close
                aria-label="Đóng"
            >
                <i data-lucide="x"></i>
            </button>

        </div>

        <div class="form-group">

            <label for="newEmail">Email mới</label>

            <div class="input-box">

                <i data-lucide="mail"></i>

                <input
                    type="email"
                    id="newEmail"
                    placeholder="Nhập email mới"
                    maxlength="150"
                    required
                >

            </div>

        </div>

        <div class="form-group">

            <label for="emailPassword">Mật khẩu hiện tại</label>

            <div class="input-box">

                <i data-lucide="lock"></i>

                <input
                    type="password"
                    id="emailPassword"
                    placeholder="Nhập mật khẩu"
                    autocomplete="off"
                    required
                >

                <button
                    type="button"
                    class="eye-btn"
                    aria-label="Hiện mật khẩu"
                >
                    <i data-lucide="eye"></i>
                </button>

            </div>

        </div>

        <p class="form-error" role="alert" hidden></p>

        <div class="modal-actions">

            <button type="button" class="cancel-btn" data-close>
                Hủy
            </button>

            <button type="submit" class="primary-btn">
                Lưu email
            </button>

        </div>

    </form>

</dialog>

<!-- ==========================================
     09. POPUP CẬP NHẬT SỐ ĐIỆN THOẠI
=========================================== -->

<dialog class="modal" id="phoneModal">

    <form id="phoneForm" autocomplete="off">

        <div class="modal-header">

            <h2>Cập nhật số điện thoại</h2>

            <button
                type="button"
                class="close-btn"
                data-close
                aria-label="Đóng"
            >
                <i data-lucide="x"></i>
            </button>

        </div>

        <div class="form-group">

            <label for="newPhone">Số điện thoại mới</label>

            <div class="input-box">

                <i data-lucide="phone"></i>

                <input
                    type="tel"
                    id="newPhone"
                    placeholder="Nhập số điện thoại mới"
                    inputmode="numeric"
                    maxlength="16"
                    required
                >

            </div>

        </div>

        <div class="form-group">

            <label for="phonePassword">Mật khẩu hiện tại</label>

            <div class="input-box">

                <i data-lucide="lock"></i>

                <input
                    type="password"
                    id="phonePassword"
                    placeholder="Nhập mật khẩu"
                    autocomplete="off"
                    required
                >

                <button
                    type="button"
                    class="eye-btn"
                    aria-label="Hiện mật khẩu"
                >
                    <i data-lucide="eye"></i>
                </button>

            </div>

        </div>

        <p class="form-error" role="alert" hidden></p>

        <div class="modal-actions">

            <button type="button" class="cancel-btn" data-close>
                Hủy
            </button>

            <button type="submit" class="primary-btn">
                Lưu số điện thoại
            </button>

        </div>

    </form>

</dialog>

<!-- ==========================================
     10. POPUP THIẾT BỊ ĐĂNG NHẬP
=========================================== -->

<dialog class="modal device-modal" id="deviceModal">

    <div class="modal-header">

        <h2>Thiết bị đăng nhập</h2>

        <button
            type="button"
            class="close-btn"
            data-close
            aria-label="Đóng"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <div class="device-row">

        <i data-lucide="monitor"></i>

        <div>

            <div class="device-title">
                Trình duyệt hiện tại

                <span class="device-badge">
                    Thiết bị này
                </span>
            </div>

            <p>{{ request()->attributes->get('adminPreview') ? 'Chế độ xem trước' : 'Đang hoạt động' }}</p>

        </div>

    </div>

</dialog>



<div
    class="admin-toast"
    id="adminToast"
    role="status"
    aria-live="polite"
    hidden
>
    <i data-lucide="check"></i>

    <span id="toastMessage">Đã lưu thay đổi.</span>

    <button
        type="button"
        id="closeToast"
        aria-label="Đóng thông báo"
    >
        <i data-lucide="x"></i>
    </button>
</div>

</div>
<template data-admin-icon="mail"><svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18v14H3z M3 6l9 7 9-7"/></svg></template>
<template data-admin-icon="phone"><svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3h4l2 5-3 2q2 5 7 7l2-3 5 2v4q-1 2-5 1Q3 17 3 5Z"/></svg></template>
<template data-admin-icon="save"><svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3h12l5 5v13H3V3z M7 21v-8h10v8M7 3v6h9V3"/></svg></template>
<template data-admin-icon="monitor"><svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h20v14H2z M12 17v4M7 21h10"/></svg></template>
<template data-admin-icon="monitor-smartphone"><svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17H2V4h18v3M7 21h6M10 17v4M15 10h7v11h-7z"/></svg></template>
<template data-admin-icon="contact"><svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4h20v16H2z M5 16q3-5 6 0M8 8a2 2 0 1 1-.01 0M14 10h5M14 14h4"/></svg></template>
<template data-admin-icon="shield-check"><svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l9 4v6q0 6-9 10-9-4-9-10V6z M8 12l3 3 5-6"/></svg></template>
<template data-admin-icon="eye-off"><svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M9 5q8-2 13 7l-3 4M5 7l-3 5q4 8 13 7M10 10a3 3 0 0 0 4 4"/></svg></template>
@endsection
