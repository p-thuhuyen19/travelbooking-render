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

    <link rel="stylesheet" href="{{ asset('css/public.css') }}?v={{ filemtime(public_path('css/public.css')) }}">
    @stack('styles')
@include('partials.site-selects')
    <link rel="stylesheet" href="{{ asset('css/customer-navigation.css') }}?v={{ filemtime(public_path('css/customer-navigation.css')) }}">
<link rel="stylesheet" href="{{ asset('css/customer-details.css') }}?v={{ filemtime(public_path('css/customer-details.css')) }}">
<script defer src="{{ asset('js/customer-details.js') }}?v={{ filemtime(public_path('js/customer-details.js')) }}"></script>
</head>
<body>

@include('partials.header')

@yield('content')

<footer class="site-footer">
    <div class="site-footer-inner">
        <span>© {{ date('Y') }} TRAVELBOOKING · Đi muôn nơi, đặt thật dễ</span>
        <span class="footer-links">
            <a href="{{ route('terms') }}">Điều khoản sử dụng</a>
            <a href="{{ route('privacy') }}">Chính sách bảo mật</a>
            <a href="{{ route('support.index') }}">Hỗ trợ 24/7</a>
        </span>
    </div>
</footer>

<div id="toastContainer" class="toast-container"></div>

<script src="{{ asset('js/public.js') }}"></script>
@stack('scripts')

</body>
</html>
