@php
    $start=\Carbon\CarbonImmutable::parse($trip->ThoiGianKhoiHanh,'UTC')->timezone('Asia/Ho_Chi_Minh');
    $end=\Carbon\CarbonImmutable::parse($trip->ThoiGianDen,'UTC')->timezone('Asia/Ho_Chi_Minh');
    $minutes=(int)$start->diffInMinutes($end);
    $plane=$type==='may-bay';
    $train=$type==='tau-hoa';
    $round=(bool)$flow['return_trip'];
    $img=asset('images/chon-ghe');
    $policy=$plane?'Chính sách hãng bay':($train?'Chính sách vé tàu':'Chính sách nhà xe');
@endphp
<article class="cg-trip cg-panel">
    <div class="trip-heading">
        <h2>
            @if($plane)
                @if($round)<span class="leg-tag">{{ $leg['label'] }}</span> {{ $trip->TenNhaCungCap }} · {{ $trip->KyHieuChuyen }}
                @else Chuyến bay đã chọn <span class="leg-tag">Một chiều</span>
                @endif
            @elseif($train)
                Tàu {{ $trip->KyHieuChuyen }} · {{ $leg['className'] }}
            @else
                {{ $trip->TenNhaCungCap }} · {{ $leg['className'] }} {{ $leg['seats']->count() }} chỗ
            @endif
        </h2>
        <button type="button" data-open-dialog="policy-dialog">{{ $policy }}</button>
    </div>
    <div class="trip-body">
        @if($plane)
            <div class="carrier"><img src="{{ $img }}/may-bay.svg" alt=""><div><strong>{{ $trip->TenNhaCungCap }} · {{ $trip->KyHieuChuyen }}</strong><small>{{ $start->format('d/m/Y') }}</small></div></div>
        @endif
    <div class="cg-timeline">
        <div><strong>{{ $start->format('H:i') }}</strong><span>{{ \App\Support\PlaceLabel::display($trip->DiemDi) }}</span><small>{{ \App\Support\PlaceLabel::display($trip->NoiDi) }}</small></div>
        <div class="cg-duration"><span>{{ intdiv($minutes,60) }} giờ {{ $minutes%60 ? ($minutes%60).' phút' : '' }}</span><img src="{{ asset("images/chon-ghe/duong-noi-".$type.".svg") }}" alt=""></div>
        <div><strong>{{ $end->format('H:i') }}</strong><span>{{ \App\Support\PlaceLabel::display($trip->DiemDen) }}</span><small>{{ \App\Support\PlaceLabel::display($trip->NoiDen) }}@if($end->toDateString()!==$start->toDateString()) · {{ $end->format('d/m') }}@endif</small></div>
    </div>
    </div>
    @if($plane)
        <div class="flight-extras">
            @if($flow['class'])<span><img src="{{ $img }}/hang-ghe.svg" alt=""> {{ \App\Support\SeatClassLabels::label($flow['class']) }}</span>@endif
            @foreach(['HanhLyXachTay'=>'Xách tay','HanhLyKyGui'=>'Ký gửi'] as $field=>$label)
                @if(isset($trip->$field))<span><img src="{{ $img }}/hanh-ly.svg" alt=""> {{ $label }} · {{ $trip->$field }}{{ is_numeric($trip->$field)?' kg':'' }}</span>@endif
            @endforeach
        </div>
    @endif
</article>
