@forelse($coupons as $c)
<article class="portal-coupon" id="coupon-{{ $c[0] }}" data-category="{{ $c[1] }}" data-code="{{ $c[0] }}">
    <div class="portal-coupon-info"><span class="portal-service-badge">@include('portal.icon',['icon'=>$icons[$c[1]]]){{ $services[$c[1]] ?? 'Mọi dịch vụ' }}</span>
        <h3>{{ $c[2] }}</h3><p>{{ $c[4] }}<br>{{ $c[3] }}@if($more = implode(' · ', array_filter([$c[6], $c[7]])))<br>{{ $more }}@endif</p><small>Hạn sử dụng: {{ $c[5] }}</small></div>
    <div class="portal-coupon-stub"><small>Mã ưu đãi</small><strong>{{ $c[0] }}</strong><button class="portal-primary portal-copy" type="button" data-copy="{{ $c[0] }}">Chép mã</button></div>
</article>
@empty
<p>Hiện chưa có ưu đãi còn hiệu lực.</p>
@endforelse
