@foreach(array_slice($coupons,0,4) as $c)
<a class="portal-home-offer" href="{{ route('offers',['service'=>$c[1]]) }}"><div><h3>{{ $c[4] }}</h3><p>{{ $c[2] }} · {{ $c[3] }}</p><span class="portal-outline">Khám phá ngay →</span></div>
    @include('portal.image',['image'=>match($c[1]) {'bus'=>'1fceac13365c1270.png','train'=>'e76b561f87cdedeb.png',default=>'2c0fbf6cb2655015.png'},'alt'=>$c[4]])
</a>
@endforeach
@if(!$coupons)<p>Chưa có ưu đãi còn hiệu lực.</p>@endif
