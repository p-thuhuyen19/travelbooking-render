@php($money = fn($v) => number_format($v, 0, ',', '.').' đ')
<div class="tt-summary-heading">@if($ve['icon'] !== 'bus')<x-payment-icon :name="$ve['icon']"/>@else<x-icon name="bus-front" :size="20"/>@endif<span>Hành trình của bạn</span></div>
@foreach($ve['luot'] as $leg)
    <div class="tt-summary-leg">
        <h2>{{ $leg['ten'] }}{{ $dichVu === 'may-bay' ? ' · '.preg_replace('/^SMP-(.+)-\d{8}$/', '$1', $leg['soHieu']) : '' }}</h2>
        @if(count($ve['luot']) > 1)<p class="tt-leg-label">{{ $leg['nhan'] }}</p>@endif
        <p class="tt-route">{{ \App\Support\PlaceLabel::display($leg['tu']) }} → {{ \App\Support\PlaceLabel::display($leg['den']) }}</p>
        <div class="tt-date"><x-payment-icon name="calendar-small"/>{{ $leg['ngayHienThi'] }} · {{ $leg['gioDi'] }} → {{ $leg['gioDen'] }}</div>
        <div class="tt-seat"><x-payment-icon name="seat"/>{{ $leg['thongTinGhe'] }} · {{ $leg['loaiGhe'] ?? $leg['hang'] }}</div>
    </div>
@endforeach
<div class="tt-prices">
    @foreach($ve['chiTietGia'] as $label => $price)
        <div class="tt-price-row"><span>{{ $label }} @if($label === 'Phí dịch vụ')<button type="button" class="tt-info-button tt-inline-icon" data-open-dialog="fee-dialog" aria-label="Thông tin phí dịch vụ"><x-payment-icon name="fee"/></button>@endif</span><strong>{{ $money($price) }}</strong></div>
    @endforeach
</div>
<div class="tt-total"><span>Tổng thanh toán</span><strong>{{ $money($ve['tongTien']) }}</strong></div>
