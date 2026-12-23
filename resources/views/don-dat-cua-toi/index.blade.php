@extends('layouts.public')

@section('title', 'Đơn đặt của tôi | TravelBooking')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/don-dat.css') }}?v={{ filemtime(public_path('css/don-dat.css')) }}">
@endpush

@section('content')

<section class="dd-banner-wrap">
    <a href="{{ url('/') }}" class="dd-back" id="ddBack"><x-icon name="chevron-left" :size="14" /> Quay lại</a>
    <div class="dd-banner-inner">
        <div class="dd-banner">
            <h1>Đơn đặt của tôi</h1>
            <p>Theo dõi, quản lý và tìm lại mọi hành trình của bạn.</p>
        </div>
    </div>
</section>

<div class="dd-wrap">

    {{-- THANH BÊN --}}
    <aside class="dd-side">
        <div class="dd-profile">
            <div class="avatar avatar-lg">{{ $initials }}</div>
            <strong>{{ $khach['ten'] }}</strong>
            <small>Thành viên TRAVELBOOKING</small>
        </div>

        <nav class="dd-side-nav">
            <a href="{{ route('profile.index') }}" class="dd-side-link">
                <x-icon name="user" :size="15" /> Hồ sơ &amp; bảo mật
            </a>
            <a href="{{ route('booking.mine') }}" class="dd-side-link active">
                <x-icon name="calendar" :size="15" /> Đơn đặt của tôi
            </a>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="dd-side-out">
            @csrf
            <button type="submit"><x-icon name="logout" :size="15" /> Đăng xuất</button>
        </form>
    </aside>

    {{-- NỘI DUNG --}}
    <main class="dd-main">

        <form method="GET" action="{{ route('booking.mine') }}" class="dd-search">
            <x-icon name="search" :size="16" />
            <input type="text" name="ma" maxlength="30" value="{{ $q }}" placeholder="Tìm mã đơn hoặc điểm đến (ví dụ TB26112002, Đà Nẵng, Hà Nội…)" aria-label="Tìm đơn đặt">
            @if($tab !== 'tat-ca')<input type="hidden" name="state" value="{{ $tab }}">@endif
            @if($q !== '')
                <a href="{{ route('booking.mine', $tab !== 'tat-ca' ? ['state' => $tab] : []) }}" class="dd-search-clear" aria-label="Xóa tìm kiếm"><x-icon name="x" :size="14" /></a>
            @endif
            <button type="submit" class="btn-search-sm">Tìm kiếm</button>
        </form>

        <div class="dd-tabs" role="tablist">
            @foreach($tabs as $key => $t)
                <a href="{{ $t['url'] }}" role="tab" aria-selected="{{ $t['active'] ? 'true' : 'false' }}"
                   class="dd-tab {{ $t['active'] ? 'active' : '' }}">{{ $t['label'] }} ({{ $t['count'] }})</a>
            @endforeach
        </div>

        @forelse($orders as $i => $o)
            <article class="dd-card" data-ma="{{ $o['ma'] }}">
                <div class="dd-card-top">
                    <div class="dd-ico"><x-icon :name="$o['icon']" :size="20" /></div>
                    <div class="dd-card-tags">
                        <span class="dd-tag">{{ $o['loai_label'] }}</span>
                        <span class="dd-code">Mã đơn: {{ $o['ma'] }}</span>
                    </div>
                    <span class="dd-status {{ $o['tt_class'] }}"><x-icon :name="$o['tt_icon']" :size="14" /> {{ $o['tt_label'] }}</span>
                </div>

                <h2 class="dd-title">{{ $o['title'] }}</h2>

                <div class="dd-meta">
                    @if($o['ngay_text'])<span><x-icon name="calendar" :size="13" /> {{ $o['ngay_text'] }}</span>@endif
                    @if($o['gio_text'])<span><x-icon name="clock" :size="13" /> {{ $o['gio_text'] }}</span>@endif
                    @if($o['extra'])<span><x-icon :name="$o['icon']" :size="13" /> {{ $o['extra'] }}</span>@endif
                </div>

                <div class="dd-card-foot">
                    <div class="dd-total">
                        <span>Tổng thanh toán</span>
                        <strong>{{ $o['tong'] }}</strong>
                    </div>
                    <button type="button" class="dd-btn dd-btn-light" data-act="detail" data-ma="{{ $o['ma'] }}">Xem chi tiết</button>
                    @if($o['waiting'])
                        <a class="dd-btn dd-btn-primary" href="{{ route('booking.payment',$o['id']) }}">Thanh toán ngay</a>
                    @endif
                    @foreach($o['buttons'] as $b)
                        <button type="button" class="dd-btn dd-btn-primary" data-act="review"
                                data-ma="{{ $o['ma'] }}" data-ht="{{ $b['id'] }}">{{ $b['label'] }}</button>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="empty-box">
                @if(!$hasAny)
                    <strong>Bạn chưa có đơn đặt nào</strong>
                    Hãy đặt chuyến đầu tiên của bạn.
                    <div><a href="{{ url('/') }}" class="btn-search btn-inline dd-empty-btn">Tìm chuyến ngay</a></div>
                @elseif($q !== '')
                    <strong>Không tìm thấy đơn phù hợp</strong>
                    Hãy thử mã đơn hoặc tên địa điểm khác.
                @else
                    <strong>Chưa có đơn nào trong mục này</strong>
                @endif
            </div>
        @endforelse

        @if(count($pager))
            <div class="pager">
                @if($prevUrl)<a href="{{ $prevUrl }}" class="page-btn" aria-label="Trang trước"><x-icon name="chevron-left" :size="14" /></a>@endif
                @foreach($pager as $p)
                    <a href="{{ $p['url'] }}" class="page-btn {{ $p['current'] ? 'current' : '' }}">{{ $p['n'] }}</a>
                @endforeach
                @if($nextUrl)<a href="{{ $nextUrl }}" class="page-btn" aria-label="Trang sau"><x-icon name="chevron-right" :size="14" /></a>@endif
            </div>
        @endif
    </main>
</div>

{{-- POPUP CHI TIẾT --}}
<div class="pub-modal" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="detailTitle" hidden>
    <div class="pub-modal-box dd-modal-box dd-detail-box">
        <div class="pub-modal-head">
            <h3 id="detailTitle">Chi tiết đơn</h3>
            <button type="button" class="pub-modal-close" data-close aria-label="Đóng"><x-icon name="x" :size="16" /></button>
        </div>
        <div class="dd-detail-body" id="detailBody"></div>
        <div class="pub-modal-foot"><div>Tổng thanh toán<strong id="ddTotal"></strong></div><a id="ddOrderLink" class="dd-btn dd-btn-primary">Mở trang đơn đặt</a></div>
    </div>
</div>

{{-- POPUP ĐÁNH GIÁ --}}
<div class="pub-modal" id="reviewModal" role="dialog" aria-modal="true" aria-labelledby="reviewTitle" hidden>
    <div class="pub-modal-box dd-modal-box">
        <div class="dd-rv-head">
            <div class="dd-ico dd-ico-lg" id="rvIcon"></div>
            <div class="dd-rv-titles">
                <h3 id="reviewTitle">Đánh giá dịch vụ</h3>
                <p id="rvSub">Chia sẻ trải nghiệm của bạn.</p>
            </div>
            <button type="button" class="pub-modal-close" data-close aria-label="Đóng"><x-icon name="x" :size="16" /></button>
        </div>

        <div class="dd-rv-trip" id="rvTrip"></div>

        <div class="dd-rv-sec">
            <label class="dd-rv-label">Mức độ hài lòng của bạn <span class="req">*</span></label>
            <div class="dd-stars-row">
                <div class="dd-stars" id="rvStars" role="radiogroup" aria-label="Số sao">
                    @for($s = 1; $s <= 5; $s++)
                        <button type="button" class="dd-star" data-v="{{ $s }}" role="radio" aria-checked="false" aria-label="{{ $s }} sao">
                            <x-icon name="star" :size="30" />
                        </button>
                    @endfor
                </div>
                <div class="dd-star-text" id="rvStarText">Chọn số sao</div>
            </div>
        </div>

        <div class="dd-rv-sec">
            <label class="dd-rv-label" for="rvText">Nhận xét <span class="opt">(không bắt buộc)</span></label>
            <textarea id="rvText" maxlength="500" rows="4" placeholder="Chia sẻ trải nghiệm của bạn về chuyến đi, chất lượng dịch vụ…"></textarea>
            <div class="dd-count"><span id="rvCount">0</span>/500 ký tự</div>
        </div>

        <div class="dd-rv-foot">
            <button type="button" class="dd-btn dd-btn-light" data-close>Hủy</button>
            <button type="button" class="dd-btn dd-btn-primary" id="rvSend" disabled>Gửi đánh giá</button>
        </div>
    </div>
</div>

{{-- Kho biểu tượng cho JS --}}
<div id="icoBank" hidden>
    @foreach(['plane', 'bus', 'train', 'calendar', 'clock', 'star'] as $ic)
        <span data-ico="{{ $ic }}"><x-icon :name="$ic" :size="16" /></span>
    @endforeach
</div>

@push('scripts')
<script>
    window.DD = {
        orders: @json(collect($orders)->mapWithKeys(fn($o) => [$o['ma'] => $o['chi_tiet']])),
        reviewUrl: @json(route('booking.review')),
        icons: { Flight: 'plane', Bus: 'bus', Train: 'train' },
        nouns: { Flight: 'chuyến bay', Bus: 'chuyến xe', Train: 'chuyến tàu' },
        loaiOf: @json(collect($orders)->mapWithKeys(fn($o) => [$o['ma'] => $o['loai']]))
    };
</script>
<script src="{{ asset('js/don-dat.js') }}?v={{ filemtime(public_path('js/don-dat.js')) }}"></script>
@endpush

@endsection