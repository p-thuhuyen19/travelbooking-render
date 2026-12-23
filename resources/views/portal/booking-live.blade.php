@extends('portal.layout')
@section('title','Chi tiết đặt vé – TRAVELBOOKING')
@push('styles')<link rel="stylesheet" href="{{ asset('css/booking-detail.css') }}?v={{ filemtime(public_path('css/booking-detail.css')) }}">@endpush
@include('portal.order-assets')
@section('portal-content')
<div class="bd-page"><section class="bd-hero"><div class="bd-wrap bd-title-row"><div><a href="{{ route('booking.lookup') }}">← Tra cứu đơn</a>@auth <a href="{{ route('booking.mine') }}">Đơn đặt của tôi</a> @endauth <h1>{{ request()->boolean('review') ? 'Kiểm tra thông tin hành khách' : 'Chi tiết đặt vé' }}</h1><p class="bd-sample-note">Mã đơn {{ $order->MaTraCuu }}</p></div></div></section>
<div class="portal-wrap portal-inner db-booking">
    @if($errors->any())<div class="db-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <p class="db-live-status" data-live-status role="status">Tự cập nhật từ database mỗi 5 giây.</p>
    <div data-live-region="order" data-live-endpoint="{{ route('booking.live',['id'=>$order->MaDon]) }}">@include('portal.live-order')</div>
</div>
</div>
@endsection
