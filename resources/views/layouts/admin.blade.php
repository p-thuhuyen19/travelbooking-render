<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#edf4f8">
    <title>@yield('title', 'Dashboard') · TravelBooking</title>
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
    @stack('styles')
    @if(auth('travel')->user()?->VaiTro === 'Staff' && ($quyenModule = \App\Http\Middleware\AdminAccess::module(request()->route()->getName())))
    <script>window.ADMIN_QUYEN = @json(['module' => $quyenModule, 'grants' => (object) (request()->attributes->get('adminGrants', [])[$quyenModule] ?? [])]);</script>
    <script src="{{ asset('js/admin-quyen.js') }}?v={{ filemtime(public_path('js/admin-quyen.js')) }}"></script>
    @endif
    <link rel="stylesheet" href="{{ asset('css/admin-columns.css') }}?v={{ filemtime(public_path('css/admin-columns.css')) }}">
    <script src="{{ asset('js/admin-columns.js') }}?v={{ filemtime(public_path('js/admin-columns.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('css/admin-export.css') }}?v={{ filemtime(public_path('css/admin-export.css')) }}">
    <script src="{{ asset('js/admin-export.js') }}?v={{ filemtime(public_path('js/admin-export.js')) }}"></script>
    <script>window.TravelCalendarToday = @json(now('Asia/Ho_Chi_Minh')->toDateString());</script>
    <link rel="stylesheet" href="{{ asset('css/admin-site-selects.css') }}?v={{ filemtime(public_path('css/admin-site-selects.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-site-dates.css') }}?v={{ filemtime(public_path('css/admin-site-dates.css')) }}">
    <script src="{{ asset('js/admin-site-selects.js') }}" defer></script>
    <script src="{{ asset('js/admin-site-dates.js') }}?v={{ filemtime(public_path('js/admin-site-dates.js')) }}" defer></script>
    <script src="{{ asset('js/admin-form-fields.js') }}?v={{ filemtime(public_path('js/admin-form-fields.js')) }}" defer></script>
    <script src="{{ asset('js/admin-icons.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/admin-unified.css') }}?v={{ filemtime(public_path('css/admin-unified.css')) }}">
    <script src="{{ asset('js/admin-shell.js') }}?v={{ filemtime(public_path('js/admin-shell.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/admin-viewport.css') }}?v={{ filemtime(public_path('css/admin-viewport.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-components.css') }}?v={{ filemtime(public_path('css/admin-components.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-form-fields.css') }}?v={{ filemtime(public_path('css/admin-form-fields.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-account.css') }}?v={{ filemtime(public_path('css/admin-account.css')) }}">
</head>
<body class="admin-unified" data-column-account="{{ auth('travel')->id() }}"  data-plane="{{ asset('images/dashboard/plane.png') }}">
@php
    $img = asset('images/dashboard');
    $menu = [
        ['nav-dashboard', 'Dashboard', 'dashboard', request()->routeIs('dashboard', 'dashboard.*')],
        ['nav-route', 'Quản lý tuyến', 'transport-routes.index', request()->routeIs('transport-routes.*')],
        ['nav-trips', 'Quản lý chuyến', 'transport-trips.index', request()->routeIs('transport-trips.*')],
        ['nav-orders', 'Quản lý đặt dịch vụ', 'admin.orders.index', request()->routeIs('admin.orders.*')],
        ['nav-ticket', 'Quản lý vé', 'admin.ve.index', request()->routeIs('admin.ve.*')],
        ['nav-supplier', 'Quản lý nhà cung cấp', 'admin.nha-cung-cap.index', request()->routeIs('admin.nha-cung-cap.*')],
        ['nav-users', 'Quản lý khách hàng', 'admin.khach-hang.index', request()->routeIs('admin.khach-hang.*')],
        ['nav-payment', 'Quản lý thanh toán', 'admin.payments.index', request()->routeIs('admin.payments.*')],
        ['nav-offer', 'Quản lý ưu đãi', 'admin.offers.index', request()->routeIs('admin.offers.*')],
        ['nav-review', 'Quản lý đánh giá', 'admin.reviews.index', request()->routeIs('admin.reviews.*')],
        ['nav-staff', 'Quản lý nhân viên', 'admin.staff.index', request()->routeIs('admin.staff.*')],
        ['nav-shield', 'Quản lý phân quyền', 'admin.permissions.index', request()->routeIs('admin.permissions.*')],
    ];
    $account = auth('travel')->user();
    $adminName = $account->HoTen;
    $profileLabel = $account->VaiTro === 'Admin' ? 'Quản trị viên' : 'Nhân viên';
    if ($account->VaiTro === 'Staff') {
        $profileLabel = request()->attributes->get('staffLabel','Nhân viên');
        $menu = array_filter($menu,fn($item)=>\App\Http\Middleware\AdminAccess::canOpen($item[2],request()->attributes->get('adminGrants',[])));
    }
    $nameWords = collect(preg_split('/\s+/u', trim($adminName), -1, PREG_SPLIT_NO_EMPTY));
    $adminInitials = mb_strtoupper(mb_substr($nameWords->first(),0,1).($nameWords->count()>1 ? mb_substr($nameWords->last(),0,1) : ''));
@endphp
<div class="app-shell">
    <aside class="sidebar" aria-label="Điều hướng quản trị">
        <a class="brand" href="{{ route('dashboard') }}">
            <img class="brand-emblem" src="{{ $img }}/brand.png" width="40" height="40" alt="">
            <span class="brand-text"><strong>TRAVELBOOKING</strong><small>Travel Admin</small></span>
        </a>
        <nav class="side-nav" aria-label="Menu quản trị">
            @foreach($menu as [$icon, $label, $routeName, $isActive])
                @if($routeName)
                    <a class="side-link {{ $isActive ? 'active' : '' }}" href="{{ route($routeName) }}" @if($isActive) aria-current="page" @endif>
                        <span class="side-icon {{ $icon === 'nav-dashboard' ? 'side-icon-dashboard' : '' }}">
                            @if($icon === 'nav-dashboard')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                                </svg>
                            @else
                                <img src="{{ $img }}/{{ $icon }}.svg" alt="">
                            @endif
                        </span>
                        <span>{{ $label }}</span>
                    </a>
                @else
                    <span class="side-link disabled" aria-disabled="true" title="Chức năng chưa được kết nối">
                        <span class="side-icon {{ $icon === 'nav-dashboard' ? 'side-icon-dashboard' : '' }}">
                            @if($icon === 'nav-dashboard')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                                </svg>
                            @else
                                <img src="{{ $img }}/{{ $icon }}.svg" alt="">
                            @endif
                        </span>
                        <span>{{ $label }}</span>
                    </span>
                @endif
            @endforeach
        </nav>
        <button type="button" class="profile" id="accountBtn" aria-haspopup="dialog" aria-controls="accountMenu" aria-expanded="false">
            <span class="avatar" id="adminAvatar">{{ $adminInitials }}</span>
            <span class="profile-copy">
                <strong class="js-admin-name" title="{{ $adminName }}">{{ $adminName }}</strong>
                <small>{{ $profileLabel }}</small>
            </span>
            <img class="profile-more" src="{{ $img }}/chevrons.svg" alt="">
        </button>
    </aside>
    <main class="main-area">
        <div class="dashboard-content">
            @yield('content')
        </div>
    </main>
</div>
<dialog id="accountMenu" aria-label="Tài khoản">
    <a href="{{ route('admin.profile.index') }}"><img src="{{ $img }}/profile-user.svg" alt="">Hồ sơ &amp; bảo mật</a>
    <button type="button" id="adminLogoutPrompt"><img src="{{ $img }}/profile-logout.svg" alt="">Đăng xuất</button>
</dialog>
<dialog id="adminLogout" aria-labelledby="adminLogoutTitle">
    <button type="button" id="adminLogoutClose" aria-label="Đóng">×</button>
    <h2 id="adminLogoutTitle">Xác nhận đăng xuất</h2>
    <p>Bạn có chắc muốn đăng xuất khỏi trang quản trị?</p>
    <form id="adminLogoutForm" method="post" action="{{ route('admin.permissions.logout') }}">@csrf</form>
    <div><button type="button" onclick="this.closest('dialog').close()">Hủy</button><button type="submit" form="adminLogoutForm">Đăng xuất</button></div>
</dialog>
@include('partials.admin-icon-templates')
@stack('scripts')
</body>
</html>
