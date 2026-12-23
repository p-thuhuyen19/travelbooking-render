@php
    $navManaged = request()->routeIs('profile.index','support.index') || request()->is('thong-tin-hanh-khach-*');
    $currentNav = fn(...$routes) => request()->routeIs(...$routes) ? 'page' : 'false';
@endphp
<header id="travel-nav" class="navbar" @if(!$navManaged) data-nav-auto @endif>
    <div class="tn-inner">
        <a class="tn-brand" href="{{ route('home') }}" aria-label="TravelBooking - Trang chủ">
            <img src="{{ asset('assets/login/1d49f0bf5b1b7159.png') }}" width="38" height="38" alt="">
            <span>TRAVELBOOKING</span>
        </a>
        <button type="button" id="mobileMenuBtn" aria-controls="navbarContent" aria-expanded="false" aria-label="Menu">☰</button>
        <nav id="navbarContent" aria-label="Điều hướng chính">
            @foreach(['home'=>'Trang chủ','explore'=>'Khám phá','offers'=>'Ưu đãi'] as $target=>$caption)
                <a href="{{ route($target) }}" aria-current="{{ $currentNav($target) }}">{{ $caption }}</a>
            @endforeach
            <a class="tn-lookup" href="{{ route('booking.lookup') }}" aria-current="{{ $currentNav('booking.lookup','booking.find') }}">Tra cứu đơn</a>
            <a href="{{ route('support.index') }}" aria-current="{{ $currentNav('support.index') }}">
                <img src="{{ asset('assets/login/5220ab0f168c9b1b.svg') }}" width="20" height="20" alt="">Hỗ trợ
            </a>
            @auth
            <div class="account-menu">
                <button id="accountBtn" type="button" aria-expanded="false" aria-controls="accountDropdown" aria-current="{{ $currentNav('profile.index','booking.mine') }}">
                    <span class="js-customer-name">{{ auth()->user()->HoTen }}</span>
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m3 6 5 5 5-5"/></svg>
                </button>
                <div id="accountDropdown" hidden>
                    <a href="{{ route('profile.index') }}">Hồ sơ &amp; bảo mật</a>
                    <a href="{{ route('booking.mine') }}">Đơn đặt của tôi</a>
                    @if(auth()->user()->VaiTro==='Admin' && Route::has('dashboard'))<a href="{{ route('dashboard') }}">Quản trị</a>@endif
                </div>
            </div>
            @if(request()->routeIs('profile.index'))
                <button class="tn-outline" type="button" data-open="logoutModal">Đăng xuất</button>
            @else
                <form action="{{ route('logout') }}" method="post">@csrf<button class="tn-outline" type="submit">Đăng xuất</button></form>
            @endif
            @else
            <a class="tn-outline" href="{{ route('login') }}" aria-current="{{ $currentNav('login') }}">Đăng nhập</a>
            <a class="tn-outline" href="{{ route('register') }}" aria-current="{{ $currentNav('register') }}">Đăng ký</a>
            @endauth
        </nav>
    </div>
</header>
<script src="{{ asset('js/customer-nav.js') }}?v={{ filemtime(public_path('js/customer-nav.js')) }}"></script>
