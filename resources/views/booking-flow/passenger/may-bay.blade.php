<section class="booking-card flight-card">
<div class="flight-header">
<div class="airline-info">
<x-icon name="plane" :size="18" />
<div>
<h3> {{ $routeInfo['HangBay'] }} · {{ $routeInfo['MaChuyen'] }} </h3>
<p>{{ $routeInfo['NgayBay'] }}</p>
</div>
</div>
<button type="button" class="policy-link" data-policy="{{ $loop->index }}" aria-haspopup="dialog" > Chính sách hãng bay </button>
</div>
<div class="flight-route">
<div class="flight-time">
<strong>{{ $routeInfo['GioDi'] }}</strong>
<span>{{ \App\Support\PlaceLabel::display($routeInfo['DiemDi']) }}</span>
</div>
<div class="flight-duration">
<span>{{ $routeInfo['ThoiGian'] }}</span>
<div class="route-track">
<span></span>
<x-icon name="plane" :size="18" />
<span></span>
</div>
</div>
<div class="flight-time">
<strong>{{ $routeInfo['GioDen'] }}</strong>
<span>{{ \App\Support\PlaceLabel::display($routeInfo['DiemDen']) }}</span>
</div>
</div>
<div class="flight-tags">
<div>
<x-icon name="armchair" :size="18" /> {{ $routeInfo['HangGhe'] }} </div>
@if($trip->HanhLyXachTay ?? null)
<div><x-icon name="bag" :size="18" /> Xách tay {{ (float)$trip->HanhLyXachTay }} kg</div>
@endif
@if($trip->HanhLyKyGui ?? null)
<div><x-icon name="bag" :size="18" /> Ký gửi {{ (float)$trip->HanhLyKyGui }} kg</div>
@endif
</div>
</section>
