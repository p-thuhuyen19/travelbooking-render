@extends('portal.layout')
@section('title', 'Ưu đãi – TRAVELBOOKING')
@push('styles')<link rel="stylesheet" href="{{ asset('css/offer-popup.css') }}">@endpush
@section('portal-content')

<section class="portal-offer-hero"><div class="portal-offer-hero-image">@include('portal.image',['image'=>'53f2b04de2068681.png','alt'=>'Vịnh Hạ Long','loading'=>'eager'])</div><a class="portal-back" href="{{ route('home') }}">← Quay lại</a><div class="portal-wrap portal-offer-hero-copy"><div><strong>ƯU ĐÃI CHO MỌI HÀNH TRÌNH</strong><h1>Đi muôn ngả<br>Chẳng ngại đường xa</h1><p>Chọn mã phù hợp để chuyến đi tiếp theo thêm trọn vẹn.</p>@guest<a class="portal-member" href="{{ route('login') }}">Đăng nhập để sử dụng ưu đãi theo tài khoản</a>@endguest</div><div class="portal-highlight"><strong>ƯU ĐÃI ĐANG MỞ</strong><b>{{ count($coupons) }} mã</b><p>Kiểm tra điều kiện khi đặt vé</p></div></div></section>
<div class="portal-wrap portal-inner" id="portal-offers" data-initial="{{ request('service','all') }}">
    <div class="portal-filter" role="group" aria-label="Danh mục ưu đãi">@foreach(['all'=>'Tất cả']+$services as $key=>$name)<button type="button" data-filter="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}">{{ $name }}</button>@endforeach</div>
    <div class="portal-featured" data-live-region="featured">@include('portal.live-featured')</div>
    <section class="portal-section"><div class="portal-section-heading offer-search-heading"><h2>Mã ưu đãi dành cho bạn</h2><form id="portal-offer-search" role="search"><div class="portal-search-field"><input id="offer-query" type="search" placeholder="Bạn muốn xem ưu đãi nào?" aria-label="Tìm mã ưu đãi" autocomplete="off"><button class="portal-primary" type="submit">Tìm kiếm</button></div><div id="offer-suggestions" class="portal-suggestions" hidden></div></form></div><p class="db-live-status" data-live-status role="status">Ưu đãi còn hiệu lực từ database · Tự cập nhật mỗi 5 giây.</p>
        <div class="portal-coupons" data-live-region="coupons">@include('portal.live-coupons')</div><p id="offer-empty" hidden>Không tìm thấy mã phù hợp.</p><p id="portal-copy-status" class="portal-demo-note" aria-live="polite"></p>
    </section>
    <section class="portal-how"><h3>Dùng ưu đãi thật dễ</h3><span>1. Chép mã phù hợp</span><span>2. Chọn dịch vụ và hành trình</span><span>3. Nhập mã ở bước điền thông tin</span></section>
</div>
<div data-live-region="offer-details">@include('portal.live-offer-details')</div>

@endsection
