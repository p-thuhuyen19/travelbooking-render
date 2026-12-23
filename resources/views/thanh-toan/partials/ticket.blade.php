@php($money = fn($v) => number_format($v, 0, ',', '.').' đ')
<section class="tt-ticket" id="ticket">
    <div class="tt-ticket-header"><h2>{{ $ve['tenChuyen'] }}</h2><div class="tt-ticket-payment"><span class="tt-ticket-method">@if($maPhuongThuc)<x-payment-icon :name="'result-'.$maPhuongThuc"/>@endif {{ $phuongThuc }}</span><span class="tt-ticket-status {{ $state }}"><x-payment-icon :name="'status-'.$state"/>{{ $statusLabel }}</span></div></div>
    @foreach($ve['luot'] as $leg)
        <div class="tt-ticket-leg">
            @if(count($ve['luot']) > 1)<h3 class="tt-leg-label">{{ $leg['nhan'] }} · {{ $leg['ngayHienThi'] }}</h3>@endif
            <div class="tt-ticket-journey"><div class="tt-station"><strong>{{ $leg['gioDi'] }}</strong><span>{{ \App\Support\PlaceLabel::display($leg['tu']) }}</span></div><div class="tt-ticket-duration"><span>{{ $leg['thoiLuong'] }}</span><img src="{{ asset('images/chon-ghe/duong-noi-'.$dichVu.'.svg') }}" alt=""></div><div class="tt-station tt-destination"><strong>{{ $leg['gioDen'] }}</strong><span>{{ \App\Support\PlaceLabel::display($leg['den']) }}</span></div></div>
            <div class="tt-ticket-details"><div><span>Ngày đi</span><strong>{{ $leg['ngayHienThi'] }}</strong></div><div><span>Hành khách</span><strong>{{ $ve['hanhKhach'] }}</strong></div><div><span>{{ $dichVu === 'tau-hoa' ? 'Toa / Ghế' : 'Số ghế' }}</span><strong>{{ $leg['thongTinGhe'] }}</strong></div>@if($loop->last)<div class="tt-ticket-total"><span>Tổng thanh toán</span><strong>{{ $money($ve['tongTien']) }}</strong></div>@endif</div>
            @if(isset($leg['hang']))<p class="tt-seat-fee-detail">{{ $leg['hang'] }}</p>@elseif($dichVu === 'may-bay' && isset($leg['phiChonGhe']))<p class="tt-seat-fee-detail">{{ $leg['loaiGhe'] ?? 'Ghế đã chọn' }} · Phí chọn ghế: {{ $money($leg['phiChonGhe'] ?? 0) }}/khách/lượt (demo)</p>@endif
        </div>
    @endforeach
</section>
