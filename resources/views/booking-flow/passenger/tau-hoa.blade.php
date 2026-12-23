<section class="booking-card train-card">
<div class="train-header">
<div class="train-company">
<x-icon name="train" :size="18" />
<h2> Tàu {{ $routeInfo['MaTau'] }} · {{ $routeInfo['LoaiGhe'] }} </h2>
</div>
<button type="button" class="policy-link" data-policy="{{ $loop->index }}" aria-haspopup="dialog" > Chính sách vé tàu </button>
</div>
<div class="train-route">  <div class="train-station">
<x-icon name="map-pin" :size="18" />
<div>
<h3>{{ \App\Support\PlaceLabel::display($routeInfo['GaDi']) }}</h3>
<strong>{{ $routeInfo['GioDi'] }}</strong>
<span>{{ $routeInfo['NgayDi'] }}</span>
</div>
</div>  <div class="train-duration">
<span>{{ $routeInfo['ThoiGian'] }}</span>
<div class="train-track">
<span></span>
<x-icon name="train" :size="18" />
<span></span>
</div>
</div>  <div class="train-station destination">
<x-icon name="map-pin" :size="18" />
<div>
<h3>{{ \App\Support\PlaceLabel::display($routeInfo['GaDen']) }}</h3>
<strong>{{ $routeInfo['GioDen'] }}</strong>
<span>{{ $routeInfo['NgayDen'] }}</span>
</div>
</div>
</div>
</section>
