@extends('layouts.booking')
@section('title','Chọn ghế')
@section('body-class','cg-page '.$type.' '.($flow['return_trip']?'khu-hoi':'mot-chieu').' real-booking')
@section('content')
@include('thanh-toan.partials.banner',['step'=>1,'heading'=>'Chọn ghế '.['may-bay'=>'máy bay','xe-khach'=>'xe khách','tau-hoa'=>'tàu hỏa'][$type],'subtitle'=>\App\Support\PlaceLabel::display($legs[0]['trip']->NoiDi).' → '.\App\Support\PlaceLabel::display($legs[0]['trip']->NoiDen).' · '.$flow['count'].' hành khách','backUrl'=>$flow['searchUrl']])
@php
    $round=(bool)$flow['return_trip'];
    $plane=$type==='may-bay';
    $train=$type==='tau-hoa';
    $img=asset('images/chon-ghe');
    $icon=$plane?'bay':($train?'tau':'xe');
    $symbols=$plane?['dac-biet'=>'Ghế đặc biệt','phia-truoc'=>'Ghế phía trước','rong-chan'=>'Ghế rộng chân','tieu-chuan'=>'Ghế tiêu chuẩn']:['trong'=>'Ghế trống'];
    $symbols+=['da-dat'=>'Đã đặt / khóa','dang-chon'=>'Đang chọn'];

@endphp
<main class="tt-container tt-main flow-page">
@include('booking-flow.errors')
<form method="post" action="{{ route('chon-ghe.tiep-tuc',$type) }}" class="tt-layout real-seat-layout" data-real-seats data-count="{{ $flow['count'] }}" data-hold-url="{{ route('chon-ghe.giu',[],false) }}">
    @csrf<input type="hidden" name="flow_key" value="{{ $flow['key'] }}">
    <div class="tt-left real-legs" aria-label="Sơ đồ chọn chỗ">
    @foreach($legs as $leg)
        <section class="flow-leg real-leg" data-fare="{{ $leg['trip']->GiaVe }}" data-leg="{{ $leg['field'] }}" data-trip="{{ $leg['trip']->MaChuyen }}" data-seat-endpoint="{{ route('trip.seats',$leg['trip']->MaChuyen) }}">
            @include('booking-flow.trip',['trip'=>$leg['trip']])
            @include('booking-flow.seat-map')
        </section>
        @if($round && $loop->first && $train)
            @include('booking-flow.seat-legend')
        @endif
    @endforeach
    @if($round && !$train && !$plane)
        @include('booking-flow.seat-legend')
    @elseif(!$round && $plane)
        <div class="seat-help"><h3>Lưu ý trước khi tiếp tục</h3>Chọn đủ {{ $flow['count'] }} ghế. Hành lý và giá vé theo chuyến đã chọn.</div>
    @endif
    </div>
    <aside class="seat-side">
        <div class="tt-panel tt-summary">
            <h2 class="tt-section-title">{{ $plane && !$round?'HÀNH TRÌNH MỘT CHIỀU':'HÀNH TRÌNH CỦA BẠN' }}</h2>
            @include('booking-flow.journey',['showSelection'=>true])
            @foreach($legs as $leg)
                <p class="fare-line">{{ $leg['label'] }} · <span data-count-for="{{ $leg['field'] }}">0/{{ $flow['count'] }} ghế</span>
                    <strong data-subtotal="{{ $leg['field'] }}">0 đ</strong></p>
            @endforeach
            @if($plane)<p>Thuế và phí <strong>Đã bao gồm</strong></p>@endif
            <p>Phí dịch vụ <strong>0 đ</strong></p>
            <div class="real-total" role="status"><span>Tổng thanh toán</span><strong data-seat-total aria-live="polite">0 đ</strong></div>
            <p class="seat-hold" data-seat-hold="{{ $hold }}" role="timer" hidden>Giữ ghế cho bạn còn <b></b></p>
            <button class="tt-pay-button" type="submit" disabled>Tiếp tục</button>
            <p class="tt-form-note">{{ $plane?'Kiểm tra hành lý theo điều kiện vé.':($train?'Mang giấy tờ trùng với thông tin trên vé.':'Có mặt tại điểm đón trước 30 phút.') }}</p>
            <a class="tt-edit-link" href="{{ $flow['searchUrl'] }}">Đổi chuyến</a>
        </div>
        <div class="seat-help"><h3>Bạn cần hỗ trợ?</h3><a href="{{ route('support.index') }}">Xem điều kiện vé hoặc liên hệ hỗ trợ</a></div>
    </aside>
</form></main>
@endsection
