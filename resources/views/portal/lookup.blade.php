@extends('layouts.app')
@section('title','Tra cứu đơn – TRAVELBOOKING')
@include('portal.order-assets')
@section('content')
<main id="main-content" class="lk">
<section class="lk-sky">
<a class="lk-back" href="{{ route('home') }}" data-back>← &nbsp; Quay lại</a>
<div class="lk-emblem"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M3 6h26v6a4 4 0 0 0 0 8v6H3v-6a4 4 0 0 0 0-8Z M20 9v3m0 3v3m0 3v2M9 13h6m-6 5h6"/></svg></div>
<h1>Tra cứu đơn đặt của bạn</h1>
<p>Kiểm tra trạng thái đặt vé và xem chi tiết hành trình một cách nhanh chóng</p>
<form class="lk-form lk-search" method="post" action="{{ route('booking.find') }}" novalidate>
@csrf
<label for="lookup-code">Mã đặt chỗ / Mã đơn <b>*</b></label>
<input id="lookup-code" name="ma" required maxlength="30" placeholder="Ví dụ: TB26102001" value="{{ old('ma', $ma) }}" autocomplete="off" aria-describedby="ma-error" aria-invalid="{{ $errors->has('ma') ? 'true' : 'false' }}">
<small id="ma-error" role="alert">@error('ma')Vui lòng nhập mã đặt chỗ hoặc mã đơn hợp lệ.@enderror</small>
<label for="lookup-contact">Email hoặc số điện thoại <b>*</b></label>
<input id="lookup-contact" name="contact" required maxlength="150" placeholder="Nhập email hoặc số điện thoại" value="{{ old('contact', $contact) }}" autocomplete="off" aria-describedby="contact-error" aria-invalid="{{ $errors->has('contact') ? 'true' : 'false' }}">
<small id="contact-error" role="alert">@error('contact')Vui lòng nhập email hoặc số điện thoại hợp lệ.@enderror</small>
<button class="lk-btn" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="8"/><path d="m16 16 6 6"/></svg>Tra cứu đơn</button>
</form>
@if($submitted)
<section class="lk-card" tabindex="-1" id="result">
@isset($order)
@php
    $paid = ['Success'=>'Đã thanh toán','Refunded'=>'Đã hoàn tiền','RefundPending'=>'Đang hoàn tiền','Processing'=>'Đang xử lý','Failed'=>'Thanh toán thất bại','Expired'=>'Hết hạn','Pending'=>'Chờ thanh toán'][$payment] ?? 'Chưa thanh toán';
    $state = ['Expired'=>'Đã hết hạn','Cancelled'=>'Đã hủy','Confirmed'=>'Đã xác nhận','Completed'=>'Đã hoàn thành','PendingConfirmation'=>'Đang giữ chỗ'][$order->TrangThai] ?? '';
@endphp
<div class="lk-row"><strong>{{ $order->MaTraCuu }} · {{ $state }}</strong><span class="lk-pill {{ $payment==='Success'?'ok':'other' }}">{{ $paid }}</span></div>
@foreach($journeys as $j)
@include('portal.order-leg',['trip'=>$j->trip,'direction'=>$j->ChieuDi])
@foreach($details->where('MaHanhTrinh',$j->MaHanhTrinh) as $seat)
<p>{{ $seat->HoTen }} · {{ $seat->KhoangToa ? 'Toa '.$seat->KhoangToa.' · ' : '' }}Ghế {{ $seat->KyHieuGhe }} · {{ \App\Support\SeatClassLabels::label($seat->LoaiGhe) }}</p>
@endforeach
@endforeach
<div class="lk-row"><strong class="lk-price">{{ number_format($order->TongTien,0,',','.') }} đ</strong>
<button type="button" class="lk-btn" data-open="detail">Xem chi tiết đơn</button></div>
<dialog id="detail" aria-labelledby="detail-title">
<form method="dialog"><button class="lk-close" aria-label="Đóng">×</button></form>
<h2 id="detail-title">Chi tiết đơn đặt và vé điện tử</h2>
<p>{{ $order->MaTraCuu }} · {{ $state }} · {{ $paid }}</p>
<div class="compact-legs">
@foreach($journeys as $j)
<div data-leg-name="{{ $j->ChieuDi === 'Outbound' ? 'Lượt đi' : 'Lượt về' }}">
@include('portal.order-leg',['trip'=>$j->trip,'direction'=>$j->ChieuDi])
<p>{{ \App\Support\PlaceLabel::display($j->trip->DiemDi) }} → {{ \App\Support\PlaceLabel::display($j->trip->DiemDen) }}</p>
@foreach($details->where('MaHanhTrinh',$j->MaHanhTrinh) as $seat)
<div class="lk-row"><span>{{ $seat->HoTen }} · {{ $seat->KhoangToa ? 'Toa '.$seat->KhoangToa.' · ' : '' }}Ghế {{ $seat->KyHieuGhe }} · {{ \App\Support\SeatClassLabels::label($seat->LoaiGhe) }}</span>
@if($seat->VeTrangThai==='Issued' && in_array($order->TrangThai,['Confirmed','Completed']) && $payment==='Success')
<div data-ticket="{{ \App\Services\TicketGate::token($seat->KyHieuVe) }}">{{ $seat->KyHieuVe }}</div>
@else<span>{{ $seat->VeTrangThai==='Used' ? 'Vé đã sử dụng' : 'Chưa có vé khả dụng' }}</span>@endif</div>
@endforeach
</div>
@endforeach
</div>
@foreach(['TienVe'=>'Tiền vé','Thue'=>'Thuế','PhiBoSung'=>'Phí bổ sung','TienGiam'=>'Ưu đãi','TongTien'=>'Tổng tiền'] as $field=>$label)
@if($field==='PhiBoSung')
@foreach(\App\Support\PassengerExtras::breakdown($order) as $serviceName=>$cost)
@if($cost)<div class="lk-row">{{ $serviceName }}<strong>{{ number_format($cost,0,',','.') }} đ</strong></div>@endif
@endforeach
@continue
@endif
@if($order->$field || $field==='TongTien')<div class="lk-row">{{ $label }}<strong>{{ $field==='TienGiam'?'−':'' }}{{ number_format($order->$field,0,',','.') }} đ</strong></div>@endif
@endforeach
<div class="lk-row"><a href="{{ route('support.index') }}">Liên hệ hỗ trợ</a>
@if($owned)<a class="lk-btn" href="{{ route('booking.show',$order->MaDon) }}">Quản lý đơn</a>@endif</div>
</dialog>
@else
<div role="alert"><h2>Không tìm thấy đơn đặt nào</h2>
<p>Vui lòng kiểm tra lại mã đặt chỗ/mã đơn hoặc email/số điện thoại và thử tra cứu lại.</p>
<div class="lk-actions"><button class="lk-btn" data-retry>Thử lại</button><a href="{{ route('support.index') }}">Cần hỗ trợ?</a></div></div>
@endisset
</section>
@endif
</section>
<section class="lk-benefits">
<div><svg viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg><strong>Tra cứu thành công</strong><small>Chỉ với mã đặt chỗ và email/số điện thoại</small></div>
<div><svg viewBox="0 0 24 24"><path d="M5 2h9l5 5v15H5zM14 2v6h5M8 12h8m-8 4h8"/></svg><strong>Xem chi tiết hành trình</strong><small>Thông tin chuyến đi, vé điện tử, thanh toán</small></div>
<div><svg viewBox="0 0 24 24"><path d="m12 2 9 4v6q0 6-9 10-9-4-9-10V6zM8 12l3 3 5-6"/></svg><strong>An toàn và bảo mật</strong><small>Bảo vệ thông tin đặt dịch vụ của bạn</small></div>
</section>
</main>
@endsection
