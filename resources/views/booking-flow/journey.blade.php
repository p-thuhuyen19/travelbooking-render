@foreach($legs as $leg)
@php
    $trip=$leg['trip'];
    $dep=\Carbon\CarbonImmutable::parse($trip->ThoiGianKhoiHanh,'UTC')->timezone('Asia/Ho_Chi_Minh');
    $arr=\Carbon\CarbonImmutable::parse($trip->ThoiGianDen,'UTC')->timezone('Asia/Ho_Chi_Minh');
    $duration=(int)$dep->diffInMinutes($arr);
@endphp
<section class="flow-journey">
    <h3><x-icon :name="['may-bay'=>'plane','tau-hoa'=>'train','xe-khach'=>'bus'][$type]" :size="20"/> {{ $trip->TenNhaCungCap }} · {{ $trip->KyHieuChuyen }}</h3>
    <small>{{ $leg['label'] }} · {{ $dep->format('d/m/Y') }}</small>
    <p class="stop"><x-icon name="map-pin" :size="17"/><strong>{{ $dep->format('H:i') }} · {{ \App\Support\PlaceLabel::display($trip->DiemDi) }}</strong><br>{{ \App\Support\PlaceLabel::display($trip->NoiDi) }}</p>
    <small class="travel-time">{{ intdiv($duration,60) }} giờ {{ $duration%60 ? ($duration%60).' phút' : '' }}</small>
    <p class="stop"><x-icon name="map-pin" :size="17"/><strong>{{ $arr->format('H:i') }} · {{ \App\Support\PlaceLabel::display($trip->DiemDen) }}</strong><br>{{ \App\Support\PlaceLabel::display($trip->NoiDen) }} @if(!$arr->isSameDay($dep))· {{ $arr->format('d/m') }}@endif</p>
    @if(isset($showSelection) && $showSelection)
        <p class="real-selected-seats" data-selection-for="{{ $leg['field'] }}">{{ $leg['label'] }}: Chưa chọn ghế</p>
    @endif
</section>
@endforeach
