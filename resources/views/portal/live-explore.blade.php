@php

    $explorePhotos = [
        'fe6e1c7685c09b73.png' => 'explore/fe6e1c7685c09b73.jpg',
        'ddc24e8913e8fb26.png' => 'explore/ddc24e8913e8fb26.jpg',
        'a55831f48fb21691.png' => 'explore/a55831f48fb21691.jpg',
        'b6dd5e807ee4f1e0.png' => 'explore/b6dd5e807ee4f1e0.jpg',
        '3a6865d501aec090.png' => 'explore/3a6865d501aec090.png',
    ];
    $cards = (static function () {
        require resource_path('views/portal/data.php');
        return collect($destinations)->keyBy(fn($card) => $card[0]);
    })();
    $categories = ['Nha Trang'=>'sea food', 'Vũng Tàu'=>'sea food', 'Hạ Long'=>'sea culture', 'Quy Nhơn'=>'sea food', 'Sa Pa'=>'mountain culture', 'Buôn Ma Thuột'=>'mountain food'];
@endphp
@php
    $featured = array_flip(['Đà Nẵng','Đà Lạt','Phú Quốc','Hà Nội']);
    $places = collect($destinations)->sortBy(fn($place) => $featured[$place[0]] ?? 4);
@endphp
@forelse($places as $place)
@php
    $d = $cards->get($place[0], $place);
    $d[2] = $explorePhotos[$d[2]] ?? $d[2];
    $d[4] = $categories[$d[0]] ?? $d[4];
@endphp
<article @if($loop->index >= 4) hidden @endif class="portal-destination" data-category="{{ $d[4] }}"><button class="portal-destination-detail" type="button" data-destination="{{ $d[0] }}" data-desc="{{ $d[1] }}">
    @include('portal.image',['image'=>$d[2],'alt'=>$d[0]])<div class="explore-destination-copy"><h3>{{ \App\Support\PlaceLabel::display($d[0]) }}</h3><p>{{ \App\Support\PlaceLabel::display($d[1]) }}</p><span class="portal-card-link">Khám phá {{ \App\Support\PlaceLabel::display($d[0]) }}<span class="explore-card-arrow" aria-hidden="true"></span></span></div>
</button></article>
@empty <p>Chưa có điểm đến trong cơ sở dữ liệu.</p> @endforelse
