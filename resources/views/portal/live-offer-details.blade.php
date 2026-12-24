@foreach($coupons as $c)
<dialog id="offer-popup-{{ $c[0] }}" class="offer-detail-dialog" aria-labelledby="offer-title-{{ $c[0] }}">
    <div class="offer-popup-header"><h2 id="offer-title-{{ $c[0] }}">Chi tiết ưu đãi</h2><form method="dialog"><button type="submit" class="offer-popup-close" aria-label="Đóng">×</button></form></div>
    <div class="offer-popup-summary"><span class="offer-popup-badge">{{ $services[$c[1]] ?? 'Mọi dịch vụ' }}</span><h3>{{ $c[4] }}</h3><strong class="offer-popup-discount">{{ $c[2] }}</strong><p>{{ $c[3] }}</p></div>
    <div class="offer-popup-code-box"><div class="offer-popup-code"><span>Mã ưu đãi</span><strong>{{ $c[0] }}</strong></div><div class="offer-popup-copy-area"><button type="button" class="portal-primary offer-popup-copy" data-copy="{{ $c[0] }}">Chép mã</button></div></div>
    <p class="offer-popup-status" role="status" aria-live="polite"></p>
    <div class="offer-popup-info-grid"><section class="offer-popup-info"><h3>Điều kiện áp dụng</h3><p>{{ implode(' · ', array_filter([$c[3], $c[6], $c[7]])) }}</p><p>Lượt dùng và điều kiện được kiểm tra lại khi tạo đơn.</p></section><section class="offer-popup-info"><h3>Hạn sử dụng</h3><p>{{ $c[5] }}</p></section></div>
    <a class="portal-primary offer-popup-cta" href="{{ route('home',['coupon'=>$c[0],'service'=>$c[1]==='all'?'flight':$c[1]]) }}#portal-booking">Chọn hành trình →</a>
</dialog>
@endforeach
