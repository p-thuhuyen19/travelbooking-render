@foreach(['outbound'=>$trips, 'return_trip'=>$returnTrips ?? collect()] as $direction=>$items)
@if($direction==='outbound' || $query['trip']==='roundtrip')
<h2>{{ $direction==='outbound' ? 'Chọn chuyến đi' : 'Chọn chuyến về' }}</h2>
@forelse($items as $trip)
<label class="db-trip"><input type="radio" name="{{ $direction }}" value="{{ $trip->MaChuyen }}" required>
    <span><strong>{{ $trip->TenNhaCungCap }} · {{ $trip->KyHieuChuyen }}</strong><br>{{ \App\Support\PlaceLabel::display($trip->NoiDi) }} → {{ \App\Support\PlaceLabel::display($trip->NoiDen) }}<br>
    {{ \Carbon\CarbonImmutable::parse($trip->ThoiGianKhoiHanh,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} → {{ \Carbon\CarbonImmutable::parse($trip->ThoiGianDen,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}<br>
    {{ number_format($trip->GiaVe,0,',','.') }} đ/người · {{ $trip->available }} ghế còn trống</span>
</label>
@empty <p>Không có chuyến phù hợp. Hãy thử ngày đi, điểm đến hoặc loại chỗ khác.</p> @endforelse
@endif
@endforeach
