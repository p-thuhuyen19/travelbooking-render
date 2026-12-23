<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'TravelBooking')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/admin-supplier.css') }}">
    @stack('styles')
@include('partials.site-selects')
</head>
<body>

@php
    $menu = [
        ['icon' => 'grid',     'label' => 'Dashboard',            'href' => (Route::has('dashboard') ? route('dashboard') : '#'),              'active' => request()->routeIs('dashboard', 'dashboard.*')],
        ['icon' => 'route',    'label' => 'Quản lý tuyến',        'href' => (Route::has('transport-routes.index') ? route('transport-routes.index') : '#'),        'active' => request()->routeIs('transport-routes.*')],
        ['icon' => 'grid',     'label' => 'Quản lý chuyến',       'href' => (Route::has('transport-trips.index') ? route('transport-trips.index') : '#'),       'active' => request()->routeIs('transport-trips.*')],
        ['icon' => 'car',      'label' => 'Quản lý taxi',         'href' => '#',         'active' => request()->is('admin/taxi*')],
        ['icon' => 'building', 'label' => 'Quản lý khách sạn',    'href' => '#',    'active' => request()->is('admin/khach-san*')],
        ['icon' => 'ticket',   'label' => 'Quản lý đặt dịch vụ',  'href' => '#',  'active' => request()->is('admin/dat-dich-vu*')],
        ['icon' => 'building', 'label' => 'Quản lý nhà cung cấp', 'href' => (Route::has('admin.nha-cung-cap.index') ? route('admin.nha-cung-cap.index') : '#'), 'active' => request()->routeIs('admin.nha-cung-cap.*')],
        ['icon' => 'users',  'label' => 'Quản lý khách hàng', 'href' => (Route::has('admin.khach-hang.index') ? route('admin.khach-hang.index') : '#'), 'active' => request()->routeIs('admin.khach-hang.*')],
        ['icon' => 'wallet', 'label' => 'Quản lý thanh toán', 'href' => (Route::has('admin.thanh-toan.index') ? route('admin.thanh-toan.index') : '#'), 'active' => request()->routeIs('admin.thanh-toan.*')],
        ['icon' => 'tag',      'label' => 'Quản lý ưu đãi',       'href' => '#',       'active' => request()->is('admin/uu-dai*')],
        ['icon' => 'star',     'label' => 'Quản lý đánh giá',     'href' => '#',     'active' => request()->is('admin/danh-gia*')],
        ['icon' => 'users',    'label' => 'Quản lý nhân viên',    'href' => '#',    'active' => request()->is('admin/nhan-vien*')],
        ['icon' => 'shield',   'label' => 'Quản lý phân quyền',   'href' => '#',   'active' => request()->is('admin/phan-quyen*')],
    ];
@endphp

<div class="admin-layout">

    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon"><x-icon name="plane" :size="20" /></div>
            <div>
                <div class="brand-name">TRAVELBOOKING</div>
                <div class="brand-sub">Travel Admin</div>
            </div>
        </div>

        <nav class="sidebar-menu">
            @foreach($menu as $item)
                <a @if($item['href'] !== '#') href="{{ $item['href'] }}" @else aria-disabled="true" title="Chức năng chưa được triển khai" @endif class="menu-item {{ $item['active'] ? 'active' : '' }}">
                    <x-icon :name="$item['icon']" :size="18" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="sidebar-user" role="button" tabindex="0" onclick="toggleUserMenu()" onkeydown="if(event.key==='Enter')toggleUserMenu()">
            <div class="user-avatar">NA</div>
            <div class="user-info">
                <strong>{{ auth()->user()?->HoTen ?? 'Quản trị viên' }}</strong>
                <small>Quản trị viên</small>
            </div>
            <x-icon name="chevrons-up-down" :size="14" />
        </div>
    </aside>

    <main class="main-content">
        @yield('content')
    </main>

</div>

<div class="menu-scrim" id="menuScrim"></div>

<div class="user-menu" id="userMenu">
    <a href="{{ route('profile.index') }}" class="user-menu-item">
        <x-icon name="user" :size="16" /> Hồ sơ &amp; bảo mật
    </a>
    <form method="POST" action="{{ Route::has('logout') ? route('logout') : url('/logout') }}">
        @csrf
        <button type="submit" class="user-menu-item user-menu-danger">
            <x-icon name="logout" :size="16" /> Đăng xuất
        </button>
    </form>
</div>

<div id="toastContainer" class="toast-container"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
@stack('scripts')

</body>
</html>