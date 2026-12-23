<section class="booking-card bus-card">
<div class="bus-header">
<div class="bus-company">
<x-icon name="bus" :size="18" />
<h2> {{ $routeInfo['NhaXe'] }} · {{ $routeInfo['LoaiXe'] }} </h2>
</div>
<button type="button" class="policy-link" data-policy="{{ $loop->index }}" aria-haspopup="dialog" > Chính sách nhà xe </button>
</div>
<div class="bus-route">  <div class="bus-station">
<x-icon name="map-pin" :size="18" />
<div>
<h3>{{ \App\Support\PlaceLabel::display($routeInfo['DiemDi']) }}</h3>
<strong>{{ $routeInfo['GioDi'] }}</strong>
<span>{{ $routeInfo['NgayDi'] }}</span>
</div>
</div>  <div class="bus-duration">
<span>{{ $routeInfo['ThoiGian'] }}</span>
<div class="bus-track">
<span></span>
<x-icon name="bus" :size="18" />
<span></span>
</div>
</div>  <div class="bus-station destination">
<x-icon name="map-pin" :size="18" />
<div>
<h3>{{ \App\Support\PlaceLabel::display($routeInfo['DiemDen']) }}</h3>
<strong>{{ $routeInfo['GioDen'] }}</strong>
<span>{{ $routeInfo['NgayDen'] }}</span>
</div>
</div>
</div>
</section>
<section class="booking-card pickup-card">
<h2 class="bus-section-title">
<x-icon name="map-pin" :size="18" /> Thông tin đón khách </h2>
<div class="pickup-box">
<div class="pickup-location">
<x-icon name="map-pin" :size="18" />
<strong> {{ \App\Support\PlaceLabel::display($routeInfo['DiemDi']) }} </strong>
</div>
<div class="pickup-details">
<div class="pickup-time">
<x-icon name="clock" :size="18" />
<span> Có mặt trước giờ đi 30 phút </span>
</div>
<div class="pickup-reminder"> Kiểm tra điểm đón trước khi khởi hành. </div>
</div>
</div>
</section>
