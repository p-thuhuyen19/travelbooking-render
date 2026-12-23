@extends('layouts.public')

@section('title', 'Đơn đặt của tôi | TravelBooking')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/don-dat.css') }}?v={{ filemtime(public_path('css/don-dat.css')) }}">
@endpush

@include('portal.order-assets')
@section('content')
@php
    $customerName = auth()->user()->HoTen ?: 'Khách hàng';
    $initials = collect(preg_split('/\s+/u',trim($customerName)))->take(-2)->map(fn($word)=>mb_substr($word,0,1))->join('');
@endphp

<section class="dd-banner-wrap">
    <a href="{{ url('/') }}" class="dd-back" id="ddBack"><x-icon name="chevron-left" :size="14" /> Quay lại</a>
    <div class="dd-banner-inner">
        <div class="dd-banner">
            <h1>Đơn đặt của tôi</h1>
            <p>Theo dõi, quản lý và tìm lại mọi hành trình của bạn.</p>
        </div>
    </div>
</section>

<div class="dd-wrap">

    {{-- THANH BÊN --}}
    <aside class="dd-side">
        <div class="dd-profile">
            <div class="avatar avatar-lg">{{ $initials }}</div>
            <strong>{{ $customerName }}</strong>
            <small>Thành viên TRAVELBOOKING</small>
        </div>

        <nav class="dd-side-nav">
            <a href="{{ url('/ho-so-bao-mat') }}" class="dd-side-link">
                <x-icon name="user" :size="15" /> Hồ sơ &amp; bảo mật
            </a>
            <a href="{{ route('booking.mine') }}" class="dd-side-link active">
                <x-icon name="calendar" :size="15" /> Đơn đặt của tôi
            </a>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="dd-side-out">
            @csrf
            <button type="submit"><x-icon name="logout" :size="15" /> Đăng xuất</button>
        </form>
    </aside>

    {{-- NỘI DUNG --}}
    <main id="main-content" class="dd-main">

        <form class="dd-search" action="{{ route('booking.mine') }}">
    <x-icon name="search" :size="16"/>
    <input type="text" name="ma" maxlength="30" aria-label="Tìm đơn đặt" placeholder="Tìm mã đơn hoặc điểm đến" value="{{ $term }}">
    @if($term !== '')
        <a href="{{ route('booking.mine',request()->only('state')) }}" class="dd-search-clear" aria-label="Xóa tìm kiếm">×</a>
    @endif
    <input type="hidden" name="state" value="{{ request('state') }}">
    <button class="btn-search-sm" type="submit">Tìm đơn</button>
</form>
<nav class="dd-tabs" aria-label="Trạng thái đơn">
@foreach([''=>'Tất cả đơn','waiting'=>'Chờ thanh toán','active'=>'Đã xác nhận','done'=>'Đã hoàn thành','closed'=>'Đã hủy / hết hạn'] as $key=>$label)
    <a class="dd-tab {{ (string)request('state')===$key?'active':'' }}" href="{{ route('booking.mine',array_filter(['ma'=>$term,'state'=>$key],fn($v)=>$v!=='')) }}" @if((string)request('state')===$key) aria-current="page" @endif>{{ $label }} ({{ $counts[$key] }})</a>
@endforeach
</nav>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@forelse($orders as $order)
@php
    $journeys = $legs->get($order->MaDon, collect());
    [$icon,$service] = match($journeys->first()?->LoaiPhuongTien) {
        'Flight'=>['plane','Máy bay'], 'Bus'=>['bus','Xe khách'], 'Train'=>['train','Tàu hỏa'], default=>['calendar','Đặt vé']
    };
    [$tone,$status] = match($order->TrangThai) {
        'PendingConfirmation'=>['st-wait','Chờ thanh toán'], 'Confirmed'=>['st-ok','Đã xác nhận'],
        'Completed'=>['st-ok','Đã hoàn thành'], 'Expired'=>['st-bad','Hết hạn'],
        'Cancelled'=>['st-bad','Đã hủy'], default=>['st-wait',$order->TrangThai]
    };
@endphp
<article class="dd-card">
    <div class="dd-card-top">
        <div class="dd-ico"><x-icon :name="$icon" :size="20"/></div>
        <div class="dd-card-tags"><span class="dd-tag">{{ $service }}</span><span class="dd-code">Mã đơn: {{ $order->MaTraCuu }}</span></div>
        <span class="dd-status {{ $tone }}">{{ $status }}</span>
    </div>
@foreach($journeys as $trip)
    @php
        $start = \Carbon\CarbonImmutable::parse($trip->ThoiGianKhoiHanh,'UTC')->setTimezone('Asia/Ho_Chi_Minh');
        $end = \Carbon\CarbonImmutable::parse($trip->ThoiGianDen,'UTC')->setTimezone('Asia/Ho_Chi_Minh');
    @endphp
    <h2 class="dd-title">{{ \App\Support\PlaceLabel::display($trip->NoiDi) }} → {{ \App\Support\PlaceLabel::display($trip->NoiDen) }}</h2>
    <div class="dd-meta">
        <span><x-icon name="calendar" :size="14"/> {{ $trip->ChieuDi==='Outbound'?'Lượt đi':'Lượt về' }} · {{ $start->format('d/m/Y') }}</span>
        <span><x-icon name="clock" :size="14"/> {{ $start->format('H:i') }} → {{ $end->format($start->isSameDay($end)?'H:i':'H:i d/m') }}</span>
        <span><x-icon :name="$icon" :size="14"/> {{ $trip->TenNhaCungCap }} · {{ $trip->KyHieuChuyen }}</span>
    </div>
@if($trip->MaDanhGia)<small>Đã đánh giá</small>
@elseif($trip->TrangThai==='Completed' && in_array($order->TrangThai,['Confirmed','Completed']))
<button class="lk-back" data-open="review-{{ $trip->MaHanhTrinh }}">Đánh giá dịch vụ</button>
<dialog id="review-{{ $trip->MaHanhTrinh }}">
<form method="dialog"><button class="lk-close" aria-label="Đóng">×</button></form>
<h2>Đánh giá · {{ $trip->KyHieuChuyen }}</h2>
<form action="{{ route('booking.review') }}" method="post">@csrf
<input type="hidden" name="journey" value="{{ $trip->MaHanhTrinh }}">
<div class="lk-stars">@foreach(range(1,5) as $score)<label><input type="radio" name="stars" value="{{ $score }}" required aria-label="{{ $score }} sao">★</label>@endforeach</div>
<textarea name="comment" maxlength="1000" placeholder="Chia sẻ trải nghiệm chuyến đi" aria-label="Nhận xét"></textarea>
<button class="lk-btn">Gửi đánh giá</button></form></dialog>
@endif
@endforeach
<div class="dd-card-foot">
    <div class="dd-total"><span>Tổng thanh toán</span><strong>{{ number_format($order->TongTien,0,',','.') }} đ</strong></div>
    <a class="dd-btn dd-btn-light" href="{{ route('booking.show',$order->MaDon) }}">Xem chi tiết</a>
    @if($order->TrangThai==='PendingConfirmation')
        <a class="dd-btn dd-btn-primary" href="{{ route('booking.payment',$order->MaDon) }}">Thanh toán ngay</a>
    @endif
</div>
</article>
@empty
<div class="empty-box">
    @if(!$hasAny)
        <strong>Bạn chưa có đơn đặt nào</strong>
        <p>Hãy đặt chuyến đầu tiên của bạn.</p>
        <a href="{{ url('/') }}" class="dd-btn dd-btn-primary dd-empty-btn">Tìm chuyến ngay</a>
    @elseif($term !== '')
        <strong>Không tìm thấy đơn phù hợp</strong>
        <p>Hãy thử mã đơn hoặc tên điểm đến khác.</p>
    @else
        <strong>Chưa có đơn nào trong mục này</strong>
    @endif
    @if($hasAny)<a class="dd-btn dd-btn-light dd-empty-btn" href="{{ route('booking.mine') }}">Xem tất cả đơn</a>@endif
</div>
@endforelse
@if($orders->hasPages())
<nav class="pager" aria-label="Phân trang đơn đặt">
    @if($orders->previousPageUrl())<a class="page-btn" href="{{ $orders->previousPageUrl() }}" aria-label="Trang trước">‹</a>@endif
    @foreach($orders->getUrlRange(max(1,$orders->currentPage()-2),min($orders->lastPage(),$orders->currentPage()+2)) as $n=>$url)
        <a class="page-btn" href="{{ $url }}" @if($n===$orders->currentPage()) aria-current="page" @endif>{{ $n }}</a>
    @endforeach
    @if($orders->nextPageUrl())<a class="page-btn" href="{{ $orders->nextPageUrl() }}" aria-label="Trang sau">›</a>@endif
</nav>
@endif
</main></div>
@endsection
