@extends('portal.layout')
@section('title','Chi tiết đơn đặt – TRAVELBOOKING')
@push('styles')<link rel="stylesheet" href="{{ asset('css/booking-detail.css') }}?v={{ filemtime(public_path('css/booking-detail.css')) }}">@endpush
@push('scripts')<script src="{{ asset('js/booking-detail.js') }}?v={{ filemtime(public_path('js/booking-detail.js')) }}" defer></script>@endpush
@include('portal.order-assets')
@section('portal-content')
<div class="bd-page" data-booking-detail data-code="{{ $order->MaTraCuu }}">
    @if($errors->any())<div class="bd-wrap"><div class="db-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div></div>@endif
    <div data-live-region="order" data-live-endpoint="{{ route('booking.live',['id'=>$order->MaDon]) }}">@include('portal.live-order')</div>

    <dialog class="bd-dialog" id="bd-qr-dialog" aria-labelledby="bd-dialog-title">
        <form method="dialog" class="bd-close-form"><button class="bd-dialog-close" aria-label="Đóng" autofocus>×</button></form>
        <h2 id="bd-dialog-title">Mã vé điện tử</h2>
        <div data-bd-dialog-qr></div>
        <p class="bd-dialog-code" data-bd-dialog-code></p>
        <p class="bd-dialog-note" data-bd-dialog-name></p>
        <p class="bd-dialog-sample">Vé thử nghiệm, không có giá trị sử dụng với nhà vận chuyển.</p>
    </dialog>
    <div class="bd-toast" data-bd-toast hidden>
        <div role="status" aria-live="polite"><strong data-bd-toast-title></strong><p data-bd-toast-message></p></div>
        <button type="button" class="bd-toast-close" data-bd-toast-close aria-label="Đóng thông báo">×</button>
    </div>
</div>
@endsection
