@foreach(array_slice($coupons,0,4) as $c)
<article class="portal-feature" data-category="{{ $c[1] }}"><div><small>{{ $services[$c[1]] ?? 'Mọi dịch vụ' }}</small><h3>{{ $c[4] }}</h3><p>{{ $c[3] }}</p><b>{{ $c[2] }}</b><div class="portal-feature-bottom"><strong>Mã ưu đãi: {{ $c[0] }}</strong><button type="button" class="portal-primary offer-popup-trigger" data-code="{{ $c[0] }}">Xem chi tiết</button></div></div>@include('portal.image',['image'=>match($c[1]) {'bus'=>'1fceac13365c1270.png','train'=>'e76b561f87cdedeb.png',default=>'146aeaf0e5e69e21.png'},'alt'=>$c[4]])</article>
@endforeach
