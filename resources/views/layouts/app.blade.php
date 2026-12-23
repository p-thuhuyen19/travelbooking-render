<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d6477">
    <title>@yield('title', 'TRAVELBOOKING')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/login/1d49f0bf5b1b7159.png') }}">
    <link rel="stylesheet" href="{{ asset('css/travelbooking.css') }}?v={{ filemtime(public_path('css/travelbooking.css')) }}">
    @stack('styles')
@include('partials.site-selects')
    <link rel="stylesheet" href="{{ asset('css/customer-navigation.css') }}?v={{ filemtime(public_path('css/customer-navigation.css')) }}">
<link rel="stylesheet" href="{{ asset('css/customer-details.css') }}?v={{ filemtime(public_path('css/customer-details.css')) }}">
<script defer src="{{ asset('js/customer-details.js') }}?v={{ filemtime(public_path('js/customer-details.js')) }}"></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Đến nội dung chính</a>
    @include('partials.header')
    @if(session('status'))<p class="db-flash" role="status">{{ session('status') }}</p>@endif
    @yield('content')
    @include('partials.footer')

    <dialog id="feature-dialog" class="feature-dialog" aria-labelledby="dialog-title" aria-describedby="dialog-description">
        <h2 id="dialog-title"></h2>
        <p id="dialog-description"></p>
        <form method="dialog"><button class="primary-button" autofocus>Đã hiểu</button></form>
    </dialog>
    <script src="{{ asset('vendor/jquery-3.7.1.min.js') }}" defer></script>
    <script src="{{ asset('js/travelbooking.js') }}?v={{ filemtime(public_path('js/travelbooking.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
