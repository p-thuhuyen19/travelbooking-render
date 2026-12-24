<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $type === 'xe-khach' ? 'Thông tin liên hệ' : 'Thông tin hành khách' }} · TravelBooking</title>
@foreach(['thong-tin-hanh-khach-'.$type,'booking-ui','customer-fields','passenger-live','customer-navigation'] as $sheet)
<link rel="stylesheet" href="{{ asset('css/'.$sheet.'.css') }}?v={{ filemtime(public_path('css/'.$sheet.'.css')) }}">
@endforeach
@include('partials.site-selects')
@foreach(['thong-tin-hanh-khach-'.$type,'customer-fields','booking-passengers','passenger-live'] as $script)
<script defer src="{{ asset('js/'.$script.'.js') }}?v={{ filemtime(public_path('js/'.$script.'.js')) }}"></script>
@endforeach
<link rel="stylesheet" href="{{ asset('css/services-passenger.css') }}">
<script defer src="{{ asset('js/services-passenger.js') }}"></script>
<link rel="stylesheet" href="{{ asset('css/customer-details.css') }}?v={{ filemtime(public_path('css/customer-details.css')) }}">
</head>
<body class="passenger-live">
@include('components.booking-header')
<section class="page-banner">
<button type="submit" form="passenger-information" name="intent" value="edit-seats" formnovalidate class="back-btn"><x-icon name="chevron-left" :size="16" /> Quay lại</button>
<div class="page-container">
<div class="booking-steps">
<div class="step completed">
<span class="step-number">
<x-icon name="check-circle" :size="18" />
</span>
<span>Chọn ghế</span>
</div>
<div class="step-line"></div>
<div class="step active" aria-current="step">
<span class="step-number">2</span>
<span>Điền thông tin</span>
</div>
<div class="step-line"></div>
<div class="step">
<span class="step-number">3</span>
<span>Thanh toán</span>
</div>
</div>
<div class="banner-title">
<h1>{{ $type === 'xe-khach' ? 'Thông tin liên hệ' : 'Thông tin hành khách' }}</h1>
<p> Vui lòng kiểm tra và hoàn tất thông tin trước khi thanh toán </p>
</div>
</div>
</section>
@php
    $value = fn($key,$default='') => old($key,data_get($draft,$key,$default));
    $money = fn($price) => number_format($price,0,',','.').' đ';
    $icon = ['may-bay'=>'plane','xe-khach'=>'bus','tau-hoa'=>'train'][$type];
    $fare = $extra = 0;
    $summaries = [];
@endphp
<main class="page-container main-content">
@include('booking-flow.errors')
<form id="passenger-information" data-passenger-form data-field-errors="{{ json_encode($errors->messages()) }}" method="post" action="{{ route('dien-thong-tin.store',$type) }}">
@csrf
<input type="hidden" name="flow_key" value="{{ $flow['key'] }}">
<div class="booking-layout">
<div class="booking-left">
@foreach($legs as $leg)
    @php
        $trip = $leg['trip'];
        $dep = \Carbon\CarbonImmutable::parse($trip->ThoiGianKhoiHanh,'UTC')->timezone('Asia/Ho_Chi_Minh');
        $arr = \Carbon\CarbonImmutable::parse($trip->ThoiGianDen,'UTC')->timezone('Asia/Ho_Chi_Minh');
        $duration = (int)$dep->diffInMinutes($arr);
        $byId = $leg['seats']->keyBy('MaGhe');
        $selected = collect($flow['selected'][$leg['field']])->map(fn($id) => $byId->get($id));
        $class = $selected->pluck('LoaiGhe')->unique()->map(fn($kind)=>\App\Support\SeatClassLabels::label($kind))->join(', ');
        $fare += $trip->GiaVe * $selected->count();
        $extra += $selected->sum('PhuThu');
        $routeInfo = [
            'MaChuyen'=>$trip->KyHieuChuyen, 'MaTau'=>$trip->KyHieuChuyen,
            'HangBay'=>$trip->TenNhaCungCap,'NhaXe'=>$trip->TenNhaCungCap,
            'NgayBay'=>$dep->format('d/m/Y'),'NgayDi'=>$dep->format('d/m/Y'),'NgayDen'=>$arr->format('d/m/Y'),
            'GioDi'=>$dep->format('H:i'),'GioDen'=>$arr->format('H:i'),
            'DiemDi'=>$type==='may-bay'?$trip->NoiDi:$trip->DiemDi,'GaDi'=>$trip->DiemDi,
            'DiemDen'=>$type==='may-bay'?$trip->NoiDen:$trip->DiemDen,'GaDen'=>$trip->DiemDen,
            'LoaiXe'=>$class,'HangGhe'=>$class,'LoaiGhe'=>$class,
            'ThoiGian'=>intdiv($duration,60).' giờ '.($duration%60 ? ($duration%60).' phút' : ''),
        ];
        $summaries[] = compact('trip','dep','arr','selected') + ['label'=>$leg['label']];
    @endphp
    @if(count($legs)>1)<strong class="leg-tag">{{ $leg['label'] }}</strong>@endif
    @include('booking-flow.passenger.'.$type)
    <dialog class="trip-policy" id="policy-{{ $loop->index }}" aria-labelledby="policy-title-{{ $loop->index }}">
        <button type="button" aria-label="Đóng" data-close-policy>×</button>
        <h2 id="policy-title-{{ $loop->index }}">Chính sách · {{ $trip->TenNhaCungCap }}</h2>
        <p>{{ $policies[$trip->MaTuyen] ?? 'Vui lòng liên hệ nhà cung cấp để xác nhận điều kiện vé.' }}</p>
        <details><summary>Đổi, trả vé và hoàn tiền</summary><p>Kiểm tra điều kiện của {{ $trip->TenNhaCungCap }} ở trên. Liên hệ hỗ trợ trước khi đổi vé để xác nhận hạn đổi và phần chênh lệch giá.</p></details>
        @if($type==='may-bay')
        <details><summary>Quy định hành lý</summary><p>{{ isset($trip->HanhLyKyGui) ? 'Ký gửi theo vé: '.(float)$trip->HanhLyKyGui.' kg.' : 'Kiểm tra hạn mức ký gửi theo điều kiện hạng vé.' }} Có thể chọn thêm một kiện 23 kg cho từng khách và từng lượt.</p></details>
        <details><summary>Giấy tờ và thủ tục bay</summary><p>Họ tên trên vé phải khớp với giấy tờ tùy thân. Kiểm tra giờ đóng quầy và cửa ra máy bay theo thông báo của hãng.</p></details>
        @elseif($type==='tau-hoa')
        <details><summary>Loại chỗ và tiện nghi</summary><p>{{ $class }} · {{ $trip->KyHieuChuyen }}. Sử dụng đúng số toa và chỗ ghi trên vé.</p></details>
        <details><summary>Giấy tờ và thông tin trên vé</summary><p>Họ tên và giấy tờ tùy thân (CCCD / hộ chiếu) phải khớp thông tin vé.</p></details>
        @else
        <details><summary>Điểm đón và trả khách</summary><p>{{ \App\Support\PlaceLabel::display($trip->DiemDi) }} → {{ \App\Support\PlaceLabel::display($trip->DiemDen) }}. Có mặt trước {{ $dep->format('H:i') }} ít nhất 30 phút.</p></details>
        @endif
        @if($type!=='may-bay')
        <details><summary>Hành lý và lên {{ $type==='tau-hoa'?'tàu':'xe' }}</summary><p>Chuẩn bị mã vé và giấy tờ của hành khách. Liên hệ nhà cung cấp nếu cần mang hành lý quá khổ.</p></details>
        @endif
    </dialog>
@endforeach
@include('booking-flow.passenger.form-'.$type)
@include('booking-flow.passenger.services')
</div>
<aside class="summary-card">
<div class="summary-heading"><x-icon :name="['may-bay'=>'send','xe-khach'=>'bus-front','tau-hoa'=>'train'][$type]" :size="20" /> Hành trình của bạn</div>
@foreach($summaries as $summary)
    @php
        $trip=$summary['trip'];
        $dep=$summary['dep'];
        $arr=$summary['arr'];
    @endphp
    <h2>{{ $trip->TenNhaCungCap }}{{ $type==='may-bay' ? ' · '.preg_replace('/^SMP-(.+)-\d{8}$/', '$1', $trip->KyHieuChuyen) : '' }}</h2>
    <h3 class="pax-route">{{ \App\Support\PlaceLabel::display($trip->NoiDi) }} <span aria-hidden="true">→</span> {{ \App\Support\PlaceLabel::display($trip->NoiDen) }}</h3>
    <p class="summary-date">{{ count($summaries)>1 ? $summary['label'].' · ' : '' }}{{ $dep->format('d/m/Y · H:i') }} → {{ $arr->format($arr->isSameDay($dep)?'H:i':'H:i d/m') }}</p>
    <div class="summary-divider"></div>
    @foreach($summary['selected'] as $seat)
        @php
            $kind=\App\Support\SeatClassLabels::label($seat->LoaiGhe);
            $row=(int)($seat->SoHang ?: $seat->KyHieuGhe);
            if($type==='may-bay' && $seat->LoaiGhe==='Economy') {
                $kind=match(true){$row<=6=>'Ghế đặc biệt',$row<=9=>'Ghế phía trước',$row<=11=>'Ghế rộng chân',default=>'Ghế tiêu chuẩn'};
            }
        @endphp
        <div class="seat-info">
            <x-icon name="armchair" :size="16" />
            <span>@if(!empty($seat->KhoangToa) && $type!=='may-bay'){{ $type==='tau-hoa'?'Toa':'Khoang' }} {{ $seat->KhoangToa }} · @endif{{ str_starts_with($seat->LoaiGhe,'Sleeper')?'Giường':'Ghế' }}: {{ $seat->KyHieuGhe }} – {{ $kind }}</span>
        </div>
    @endforeach
@endforeach
<div class="price-list">
    <div class="price-row"><span>Giá vé ({{ $flow['count'] }} người)</span><strong>{{ $money($fare) }}</strong></div>
    <div class="price-row"><span>Phí dịch vụ</span><strong>{{ $money(0) }}</strong></div>
    @if($extra)<div class="price-row"><span>Phụ thu ghế</span><strong>{{ $money($extra) }}</strong></div>@endif
@foreach(\App\Support\PassengerExtras::catalog($legs[0]['trip']->LoaiPhuongTien) as $code=>$item)
    <div class="price-row" id="price-{{ $code }}" hidden><span>{{ $item[2] }}</span><strong></strong></div>
@endforeach
    <div class="price-row discount-row" id="price-discount" hidden><span>Ưu đãi</span><strong></strong></div>
</div>
<div class="promo-area"><label for="coupon">Mã khuyến mãi</label>
<div class="promo-input"><input id="coupon" name="coupon" maxlength="30" value="{{ $value('coupon') }}" placeholder="Nhập mã ưu đãi" autocomplete="off" aria-describedby="coupon-message"><button type="button" id="coupon-apply" data-url="{{ route('booking.coupon',$type) }}">Áp dụng</button></div>
<p class="promo-message" id="coupon-message" role="status" hidden></p></div>
<div class="total-box" aria-live="polite"><span>Tổng thanh toán</span><strong data-base-fare="{{ $fare+$extra }}">{{ $money($fare+$extra) }}</strong></div>
<button type="submit" class="continue-btn tt-pay-button">Tiếp tục</button>
<p class="ticket-note"><x-icon name="ticket" :size="16" /> Vé điện tử sẽ được gửi sau khi thanh toán thành công.</p>
<div class="summary-foot">
@if($hold !== null)<p class="seat-hold" data-seat-hold="{{ $hold }}" data-late="Đã hết giờ giữ ghế. Đang đưa bạn về trang chọn ghế…" role="timer">Giữ ghế cho bạn còn <b></b></p>@endif
<button type="submit" class="edit-seats" name="intent" value="edit-seats" formnovalidate>Đổi ghế</button>
</div>
</aside>
</div>
</form>
</main>
<footer class="page-container footer"><span>© 2026 TRAVELBOOKING</span><a href="{{ route('support.index') }}">Hỗ trợ 24/7</a></footer>
</body>
</html>
