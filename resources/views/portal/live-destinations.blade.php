@forelse($destinations as $d)
<a class="portal-home-destination" href="{{ route('explore',['destination'=>$d[0]]) }}">@include('portal.image',['image'=>$d[3],'alt'=>$d[0]])<div><h3>{{ \App\Support\PlaceLabel::display($d[0]) }}</h3><p>{{ \App\Support\PlaceLabel::display($d[1]) }}</p></div></a>
@empty <p>Chưa có địa phương trong cơ sở dữ liệu.</p> @endforelse
