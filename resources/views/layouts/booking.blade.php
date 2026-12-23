<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="{{ asset('css/chon-ghe.css') }}">
    <title>@yield('title', 'Đặt vé') · TravelBooking</title>
    <link rel="stylesheet" href="{{ asset('css/thanh-toan.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/booking-ui.css') }}?v={{ filemtime(public_path('css/booking-ui.css')) }}">
<link rel="stylesheet" href="{{ asset('css/booking-flow.css') }}?v={{ filemtime(public_path('css/booking-flow.css')) }}">
<script src="{{ asset('js/booking-flow.js') }}?v={{ filemtime(public_path('js/booking-flow.js')) }}" defer></script>
<script src="{{ asset('js/booking-passengers.js') }}?v={{ filemtime(public_path('js/booking-passengers.js')) }}" defer></script>
@include('partials.site-selects')
<link rel="stylesheet" href="{{ asset('css/cabin.css') }}?v={{ filemtime(public_path('css/cabin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/customer-navigation.css') }}?v={{ filemtime(public_path('css/customer-navigation.css')) }}">
<link rel="stylesheet" href="{{ asset('css/customer-details.css') }}?v={{ filemtime(public_path('css/customer-details.css')) }}">
</head>
<body class="tt-body @yield('body-class')">
    @include('components.booking-header')
    @if(request()->routeIs('thanh-toan.*') || (request()->routeIs('dien-thong-tin.*') && !request()->filled('flow')))
    <div class="tt-alert" role="status">Đây là giao diện mẫu độc lập. <a href="{{ route('tim-chuyen', $phuongTien ?? $dichVu ?? 'may-bay') }}">Chọn chuyến thật để đặt vé</a>.</div>
    @endif
    @yield('content')
    @include('thanh-toan.partials.dialogs')
    <div class="tt-toast" id="payment-toast" role="status" aria-live="polite" hidden></div>
    <footer class="tt-footer tt-container">
        <span>© 2026 TRAVELBOOKING · Đi muôn nơi, đặt thật dễ</span>
        <div><a href="{{ route('terms') }}">Điều khoản sử dụng</a><a href="{{ route('privacy') }}">Chính sách bảo mật</a><a href="{{ route('support.index') }}">Hỗ trợ 24/7</a></div>
    </footer>
    <script src="{{ asset('js/thanh-toan.js') }}?v={{ filemtime(public_path('js/thanh-toan.js')) }}" defer></script>
</body>
</html>
