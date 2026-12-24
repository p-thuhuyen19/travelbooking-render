@extends('portal.layout')
@section('title', 'Trang chủ – TRAVELBOOKING')
@section('portal-content')

<section class="portal-home-hero">
    @include('portal.image',['image'=>'e1bcbfadfcc36c29.png','alt'=>'Khung cảnh hành trình','loading'=>'eager'])
    <div class="portal-wrap hero-copy"><h1>Đi muôn ngả<br>Chẳng ngại <span class="journey-accent">đường xa</span></h1><p>Đặt vé thật dễ, khám phá muôn nơi.</p></div>
</section>
<div class="portal-wrap home-content">
    <p class="db-live-status" data-live-status role="status">Dữ liệu kết nối MySQL · Tự cập nhật mỗi 5 giây.</p><form data-pairs="{{ json_encode($pairs) }}" data-cities="{{ json_encode($cities) }}" data-search="{{ json_encode(session('portal_search',[])) }}" class="portal-booking" action="{{ route('portal.search') }}" method="get" id="portal-booking" novalidate>
    @if(is_string(request('coupon')) && request('coupon'))
        <input type="hidden" name="coupon" value="{{ request('coupon') }}">
    @endif
        <div class="portal-service-tabs" role="group" aria-label="Dịch vụ">
            @foreach($services as $key=>$name)
                <button type="button" data-service="{{ $key }}" aria-pressed="{{ $key==='flight'?'true':'false' }}"><span class="portal-icon" aria-hidden="true" style="--service-icon:url('{{ asset('assets/portal/'.$icons[$key]) }}')"></span>{{ $name }}</button>
            @endforeach
        </div>
        <input type="hidden" name="service" value="flight"><input type="hidden" name="trip" value="oneway">
        <div class="portal-preferences">
            <div class="portal-field"><label id="trip-label">Loại chuyến bay</label><div class="portal-trip" role="group" aria-labelledby="trip-label"><button type="button" data-trip="oneway" aria-pressed="true">Một chiều</button><button type="button" data-trip="roundtrip" aria-pressed="false">Khứ hồi</button></div></div>
            <div class="portal-field"><label for="passengers">Hành khách</label><select id="passengers" name="passengers">@for($i=1;$i<=9;$i++)<option value="{{ $i }}">{{ $i }} hành khách</option>@endfor</select></div>
            <div class="portal-field"><label id="seat-label" for="seat">Hạng ghế</label><select name="seat" id="seat"><option>Tất cả hạng</option><option>Phổ thông</option><option>Phổ thông đặc biệt</option><option>Thương gia</option></select></div>
        </div>
        <div class="portal-itinerary">
            <div class="portal-field"><label for="from">Điểm đi</label><select id="from" name="from" required>@foreach($cities['flight'] as $city)<option>{{ $city }}</option>@endforeach</select></div>
            <button class="portal-swap" type="button" aria-label="Đổi điểm đi và điểm đến">⇄</button>
            <div class="portal-field"><label for="to">Điểm đến</label><select id="to" name="to" required>@foreach($cities['flight'] as $city)<option @selected($city==='Nha Trang')>{{ $city }}</option>@endforeach</select></div>
            <div class="portal-field"><label for="depart">Ngày đi</label><input id="depart" name="depart" type="date" min="{{ \App\Support\TravelClock::today()->toDateString() }}" value="{{ \App\Support\TravelClock::defaultDeparture() }}" required></div>
            <div class="portal-field portal-return" hidden><label for="return">Ngày về</label><input id="return" name="return" type="date" value="{{ \App\Support\TravelClock::today()->addDays(3)->toDateString() }}" disabled></div>
            <button class="portal-primary portal-find" type="submit">@include('portal.icon',['icon'=>'c3acdfcdf33d1691.svg'])<span>Tìm chuyến bay</span></button>
        </div>
        <p class="portal-form-error" role="status" aria-live="polite"></p>
        @if($errors->any())<p class="portal-form-error">Vui lòng kiểm tra thông tin hành trình.</p>@endif
    </form>
    <section class="portal-benefits" aria-label="Cam kết dịch vụ">
        @foreach([['444e8203b60d2f6a.svg','So sánh nhiều lựa chọn','Dễ dàng chọn giá và giờ đi tốt nhất'],['5eef5683f2cf257d.svg','Thanh toán thuận tiện','Nhiều hình thức, bảo mật an toàn'],['f2002ca2d6351f77.svg','Hỗ trợ chuyên nghiệp','Luôn đồng hành cùng bạn 24/7']] as $b)
        <div><span class="portal-benefit-icon">@include('portal.icon',['icon'=>$b[0]])</span><div><strong>{{ $b[1] }}</strong><p>{{ $b[2] }}</p></div></div>
        @endforeach
    </section>
    <section class="portal-section"><div class="portal-section-heading"><h2>Ưu đãi cho chuyến đi của bạn</h2><a class="portal-outline" href="{{ route('offers') }}">Xem tất cả</a></div>
        <div class="portal-carousel" data-carousel><button class="portal-prev" aria-label="Trước" type="button">‹</button><div class="portal-scroll home-offers" data-live-region="home-offers">
            @include('portal.live-home-offers')
        </div><button class="portal-next" aria-label="Tiếp" type="button">›</button></div>
    </section>
    <section class="portal-section"><div class="portal-section-heading"><h2>Điểm đến được yêu thích</h2><a class="portal-outline" href="{{ route('explore') }}">Xem tất cả</a></div><div class="portal-carousel" data-carousel><button class="portal-prev" type="button" aria-label="Trước">‹</button><div class="portal-scroll home-destinations" data-live-region="destinations">
        @include('portal.live-destinations')
        </div><button class="portal-next" type="button" aria-label="Tiếp">›</button></div></section>
</div>
@endsection

@push('scripts')
<!-- Nút mở chat ở trang chủ, nhúng khung chat -->
<button type="button" class="portal-quick-support travel-launcher" aria-controls="chatbot" aria-expanded="false" aria-label="Mở trò chuyện">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a9 9 0 0 1-12.7 8.2L3 21l1.4-5A9 9 0 1 1 21 11.5Z"/><path d="M8 10h8M8 14h5"/></svg>
</button>
@include('chatbot')
@endpush
