@php
    $start=\Carbon\CarbonImmutable::parse($trip->ThoiGianKhoiHanh,'UTC')->setTimezone('Asia/Ho_Chi_Minh');
    $end=\Carbon\CarbonImmutable::parse($trip->ThoiGianDen,'UTC')->setTimezone('Asia/Ho_Chi_Minh');
    $minutes=(int)$start->diffInMinutes($end);
@endphp
<div class="lk-leg">
<div><strong>{{ $trip->TenNhaCungCap }} · {{ $trip->KyHieuChuyen }}</strong><small>{{ $direction==='Outbound'?'Lượt đi':'Lượt về' }} · {{ $start->format('d/m/Y') }}</small></div>
<div><strong>{{ $start->format('H:i') }}</strong><small>{{ \App\Support\PlaceLabel::display($trip->NoiDi) }}</small></div>
<div><small>{{ intdiv($minutes,60) }} giờ {{ $minutes%60 }} phút</small>⟶</div>
<div><strong>{{ $end->format('H:i') }}</strong><small>{{ \App\Support\PlaceLabel::display($trip->NoiDen) }} {{ $start->isSameDay($end)?'':'· '.$end->format('d/m') }}</small></div>
</div>