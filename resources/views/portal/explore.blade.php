@extends('portal.layout')
@section('title', 'Khám phá – TRAVELBOOKING')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/explore.css') }}?v={{ filemtime(public_path('css/explore.css')) }}">
@endpush

@section('portal-content')


<section class="portal-explore-hero">
    <a class="portal-back explore-back" href="{{ route('home') }}">
        @if(is_file(public_path('assets/portal/explore/1e642b84197a4c16.svg')))
            @include('portal.icon', ['icon' => 'explore/1e642b84197a4c16.svg'])
        @else
            <span aria-hidden="true">←</span>
        @endif
        Quay lại
    </a>

    <div class="portal-wrap portal-explore-hero-grid">
        <div class="explore-hero-copy">
            <strong>KHÁM PHÁ VIỆT NAM</strong>
            <h1>Đi muôn ngả<br>Chẳng ngại đường xa</h1>
            <p>Tìm một điểm đến mới, một trải nghiệm khác.<br>
                Lên kế hoạch cho chuyến đi mang dấu ấn riêng của bạn.</p>
        </div>

        <button class="portal-explore-banner portal-destination-detail" type="button"
            data-destination="Hà Giang" data-desc="Chạm tới những cung đường mơ ước">
            @include('portal.image', ['image' => 'explore/3a6865d501aec090.png', 'alt' => 'Cung đường Hà Giang', 'loading' => 'eager'])
            <span class="explore-banner-label">Hà Giang · Chạm tới những cung đường mơ ước</span>
        </button>
    </div>
</section>

<div class="portal-wrap portal-inner" id="portal-explore" data-destination="{{ request('destination', '') }}">
    <div class="portal-filter" role="group" aria-label="Phong cách du lịch">
        @foreach(['all' => 'Tất cả trải nghiệm', 'sea' => 'Biển & hải đảo', 'mountain' => 'Núi rừng', 'culture' => 'Văn hóa & di sản', 'food' => 'Ẩm thực'] as $key => $name)
            <button type="button" data-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">{{ $name }}</button>
        @endforeach
    </div>

    <section class="portal-section explore-destinations">
        <div class="portal-section-heading">
            <div>
                <h2>Điểm đến được yêu thích</h2>
                <p>Từ thành phố nhộn nhịp đến những miền bình yên.</p>
            </div>
            <button type="button" class="text-button portal-show-all" aria-controls="explore-places" aria-expanded="false">Xem tất cả điểm đến</button>
        </div>

        <div id="explore-places" class="portal-destination-grid" data-live-region="explore">@include('portal.live-explore')</div><p class="explore-empty" hidden>Chưa có điểm đến phù hợp. Bạn thử chọn trải nghiệm khác nhé.</p></section>

    <section class="portal-section explore-guides">
        <h2>Cảm hứng cho hành trình tiếp theo</h2>
        <div class="portal-guide-grid">
            @foreach([
                ['LỊCH TRÌNH', 'Đà Nẵng 3 ngày 2 đêm:', 'biển, phố và những món ngon', '6 phút đọc · Gợi ý cuối tuần', 'explore/fe6e1c7685c09b73.jpg', 'sea food'],
                ['KINH NGHIỆM', 'Một cuối tuần chậm rãi', 'giữa những đồi thông Đà Lạt', '5 phút đọc · Du lịch thư giãn', 'explore/ddc24e8913e8fb26.jpg', 'mountain'],
                ['KHÁM PHÁ', 'Hà Nội qua những góc phố', 'và hương vị thân quen', '7 phút đọc · Văn hóa & ẩm thực', 'explore/b6dd5e807ee4f1e0.jpg', 'culture food'],
            ] as $g)
                <article class="portal-guide" data-category="{{ $g[5] }}">
                    <button type="button" class="portal-guide-detail"
                        data-title="{{ $g[1] . ' ' . $g[2] }}" data-desc="{{ $g[3] }}">
                        <div class="portal-guide-photo">
                            @include('portal.image', ['image' => $g[4], 'alt' => $g[1] . ' ' . $g[2]])
                            <span>{{ $g[0] }}</span>
                        </div>
                        <div class="portal-guide-copy">
                            <h3>{{ $g[1] }}<br>{{ $g[2] }}</h3>
                            <p>
                                {{ $g[3] }}
                                <span class="explore-card-arrow" aria-hidden="true">
                                    @if(is_file(public_path('assets/portal/explore/f57f11f8f4149ebb.png')))
                                        @include('portal.icon', ['icon' => 'explore/f57f11f8f4149ebb.png'])
                                    @else
                                        ›
                                    @endif
                                </span>
                            </p>
                        </div>
                    </button>
                </article>
            @endforeach
        </div>
    </section>

    <section class="portal-explore-cta">
        <div class="explore-cta-community" aria-hidden="true">
            @include('portal.icon', ['icon' => 'explore/e70406ce151e7df4.svg'])
        </div>
        <div class="explore-cta-copy">
            <h2>Lưu cảm hứng, sẵn sàng lên đường</h2>
            <p>Tạo tài khoản để lưu điểm đến yêu thích và nhận ưu đãi cho chuyến đi tiếp theo.</p>
        </div>
        <a class="portal-primary explore-cta-button" href="{{ auth()->check() ? route('booking.mine') : route('register') }}">
            {{ auth()->check() ? 'Xem đơn của tôi' : 'Tạo tài khoản miễn phí' }}
            @if(is_file(public_path('assets/portal/explore/c3925fc6e1a72f55.svg')))
                @include('portal.icon', ['icon' => 'explore/c3925fc6e1a72f55.svg'])
            @else
                <span aria-hidden="true">→</span>
            @endif
        </a>
    </section>
</div>

{{-- Giữ tương thích portal.js; các trang chi tiết đầy đủ chưa nằm trong patch này. --}}
<dialog id="explore-dialog" class="portal-dialog">
    <h2></h2>
    <p class="portal-dialog-content"></p>
    <p class="portal-demo-note">Đây là xem trước; trang chi tiết và bài cẩm nang đầy đủ chưa triển khai.</p>
    <a class="portal-primary portal-plan" href="{{ route('home') }}">Lên kế hoạch chuyến đi</a>
    <form method="dialog"><button class="portal-outline">Đóng</button></form>
</dialog>
@endsection
