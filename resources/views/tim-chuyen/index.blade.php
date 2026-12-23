@extends('layouts.public')

@section('title', $cfg['title'] . ' | TravelBooking')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/trip-search.css') }}?v={{ filemtime(public_path('css/trip-search.css')) }}">
@endpush
@section('content')

<section class="hero">
    <div class="search-card">

        <div class="svc-tabs">
            @foreach($tabs as $tab)
                <a href="{{ $tab['href'] ?? '#' }}"
                   class="svc-tab {{ $tab['active'] ? 'active' : '' }}"
                   @if(!$tab['href']) data-soon="Dịch vụ {{ $tab['label'] }} đang được phát triển." @endif>
                    <x-icon :name="$tab['icon']" :size="17" /> {{ $tab['label'] }}
                </a>
            @endforeach
        </div>

        <form id="searchForm" class="search-form" autocomplete="off" novalidate>
            <div class="sf-row sf-row-top">
                <div class="sf-field">
                    <label>{{ $cfg['tripLabel'] }}</label>
                    <div class="seg" role="group">
                        <button type="button" class="on" data-trip="mot-chieu">Một chiều</button>
                        <button type="button" data-trip="khu-hoi">Khứ hồi</button>
                    </div>
                </div>

                <div class="sf-field">
                    <label>Hành khách</label>
                    <div id="comboKhach"></div>
                </div>

                <div class="sf-field">
                    <label>{{ $cfg['seatLabel'] }}</label>
                    <div id="comboHang"></div>
                </div>
            </div>

            <div class="sf-row sf-row-bottom">
                <div class="sf-field sf-grow">
                    <label>Điểm đi</label>
                    <div id="comboDi"></div>
                </div>

                <button type="button" class="swap-btn" id="swapBtn" title="Đổi chiều điểm đi và điểm đến" aria-label="Đổi chiều">
                    <x-icon name="swap" :size="18" />
                </button>

                <div class="sf-field sf-grow">
                    <label>Điểm đến</label>
                    <div id="comboDen"></div>
                </div>

                <div class="sf-field sf-grow">
                    <label for="dateDi">Ngày đi</label>
                    <div class="date-field">
                        <x-icon name="calendar" :size="16" />
                        <input type="date" id="dateDi">
                    </div>
                </div>

                <div class="sf-field sf-grow" id="fieldVe" hidden>
                    <label for="dateVe">Ngày về</label>
                    <div class="date-field">
                        <x-icon name="calendar" :size="16" />
                        <input type="date" id="dateVe">
                    </div>
                </div>

                <button type="submit" class="btn-search">
                    <x-icon name="search" :size="16" /> {{ $cfg['searchBtn'] }}
                </button>
            </div>
        </form>
    </div>
</section>

<div class="results-wrap">

    {{-- BỘ LỌC --}}
    <aside class="filters" id="filters">
        <div class="f-top">
            <strong>Bộ lọc tìm kiếm</strong>
            <button type="button" class="link-btn" id="resetFilters">Đặt lại</button>
        </div>

        <div class="f-sec closed">
            <button type="button" class="f-head">Tùy chọn lọc <x-icon name="chevron-down" :size="14" /></button>
            <div class="f-body">
                <label class="chk"><input type="checkbox" data-group="min_cho"> <span>Chỉ chuyến còn từ 10 chỗ trống</span></label>
            </div>
        </div>

        <div class="f-sec">
            <button type="button" class="f-head">Khoảng giá <x-icon name="chevron-down" :size="14" /></button>
            <div class="f-body">
                <p class="f-note">Giá mỗi người / chuyến</p>
                <div class="price-inputs">
                    <label class="price-box">
                        <span>Giá từ</span>
                        <input type="text" inputmode="numeric" id="fGiaTu" placeholder="0">
                    </label>
                    <label class="price-box">
                        <span>Giá đến</span>
                        <input type="text" inputmode="numeric" id="fGiaDen" placeholder="Không giới hạn">
                    </label>
                </div>
                <p class="f-sub">Chọn nhanh</p>
                @foreach($cfg['quick'] as $q)
                    <label class="chk">
                        <input type="checkbox" data-group="khoang" value="{{ $q[1] }}-{{ $q[2] }}">
                        <span>{{ $q[0] }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div id="facetBox"></div>

        <div class="f-sec">
            <button type="button" class="f-head">Giờ khởi hành <x-icon name="chevron-down" :size="14" /></button>
            <div class="f-body">
                <label class="chk"><input type="checkbox" data-group="gio" value="rang-sang"> <span>Rạng sáng · 00:00–06:00</span></label>
                <label class="chk"><input type="checkbox" data-group="gio" value="sang"> <span>Sáng · 06:00–12:00</span></label>
                <label class="chk"><input type="checkbox" data-group="gio" value="chieu"> <span>Chiều · 12:00–18:00</span></label>
                <label class="chk"><input type="checkbox" data-group="gio" value="toi"> <span>Tối · 18:00–24:00</span></label>
            </div>
        </div>

        <a href="{{ route('support.index') }}" class="help-box">
            <strong>Cần thêm thông tin?</strong>
            <span>Hỗ trợ bạn 24/7</span>
        </a>
    </aside>

    {{-- KẾT QUẢ --}}
    <main class="main-col">

        <div class="leg-bar" id="legBar" hidden></div>

        <div class="list-search">
            <x-icon name="search" :size="16" />
            <input type="text" id="qInput" placeholder="{{ $cfg['searchHint'] }}">
            <button type="button" id="qBtn" class="btn-search-sm">Tìm kiếm</button>
        </div>

        <div class="list-head">
            <h2 id="countTitle">&nbsp;</h2>
            <label class="sort-box">
                <span>Sắp xếp:</span>
                <select id="sortSel">
                    <option value="de-xuat">Đề xuất cho bạn</option>
                    <option value="gia">Giá thấp nhất</option>
                    <option value="som">Giờ đi sớm nhất</option>
                    <option value="muon">Giờ đi muộn nhất</option>
                    <option value="nhanh">Thời gian ngắn nhất</option>
                </select>
            </label>
        </div>

        <div class="date-strip" id="dateStrip"></div>

        <div id="tripList" class="trip-list"></div>
        <div id="pager" class="pager"></div>
    </main>
</div>

{{-- THANH CHỌN --}}
<div class="sel-bar" id="selBar" hidden></div>

{{-- POPUP CHÍNH SÁCH --}}
<div class="pub-modal" id="policyModal" role="dialog" aria-modal="true" aria-labelledby="policyTitle" hidden>
    <div class="pub-modal-box">
        <div class="pub-modal-head">
            <h3 id="policyTitle">Chính sách</h3>
            <button type="button" class="pub-modal-close" id="policyClose" aria-label="Đóng"><x-icon name="x" :size="16" /></button>
        </div>
        <div class="pub-modal-body" id="policyBody"></div>
    </div>
</div>

@push('scripts')
<script>
    window.TC = @json($boot);
</script>
<script src="{{ asset('js/tim-chuyen.js') }}?v={{ filemtime(public_path('js/tim-chuyen.js')) }}"></script>
@endpush

@endsection
