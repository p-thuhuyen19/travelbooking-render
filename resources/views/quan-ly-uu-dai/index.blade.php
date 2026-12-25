@extends('layouts.admin-management')
@section('title', 'Quản lý ưu đãi')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/quan-ly-uu-dai.css') }}?v={{ filemtime(public_path('css/quan-ly-uu-dai.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/quan-ly-uu-dai.js') }}?v={{ filemtime(public_path('js/quan-ly-uu-dai.js')) }}" defer></script>
@endpush
@section('content')
@php
    $cards = [
        'all'=>['Tất cả','grid'], 'active'=>['Đang áp dụng','check-circle'],
        'paused'=>['Tạm dừng','pause-circle'], 'expired'=>['Hết hạn','x-circle']
    ];
    $url = route('admin.offers.index');
@endphp
<div class="page-banner">
    <div class="banner-content">
        <h1>Quản lý ưu đãi</h1>
        <p>Quản lý chương trình giảm giá, điều kiện áp dụng và thời gian hiệu lực.</p>
    </div>
    <nav class="service-tabs" aria-label="Phương tiện">
        @foreach(['all'=>['grid','Tất cả'],'Bus'=>['bus','Xe khách'],'Train'=>['train','Tàu hỏa'],'Flight'=>['plane','Máy bay']] as $mode=>[$icon,$label])
            @php
                $selected = (request('service') ?: 'all') === $mode;
                $value = $mode === 'all' && request('dashboard') !== 'orders' ? null : $mode;
            @endphp
            <a class="service-tab {{ $selected ? 'selected' : '' }}" @if($selected) aria-current="page" @endif
               href="{{ request()->fullUrlWithQuery(['service'=>$value,'page'=>null]) }}">
                <x-icon :name="$icon" :size="16" /> {{ $label }}
            </a>
        @endforeach
    </nav>
</div>
<div class="page-container offer-management">
    <div class="stats-grid stats-grid-4">
        @foreach($cards as $key => [$label,$icon])
            <a class="stat-card offer-{{ $key }}" @if($key === $status) aria-current="true" @endif
               href="{{ route('admin.offers.index', request()->only('service','search') + ['status'=>$key === 'all' ? null : $key]) }}">
                <span class="stat-icon"><x-icon :name="$icon" :size="16"/></span>
                <span>{{ $label }}</span><strong>{{ $totals[$key] ?? 0 }}</strong>
            </a>
        @endforeach
        <button type="button" class="btn-primary" id="newOffer"><x-icon name="plus" :size="15"/> Thêm ưu đãi</button>
    </div>
    <form action="{{ $url }}" class="filter-panel" style="--admin-filter-fields:2">
        <div class="filter-field">
            <label for="offerSearch">Tìm ưu đãi</label>
            <div class="input-icon"><x-icon name="search" :size="14"/>
                <input id="offerSearch" type="text" name="search" maxlength="120" value="{{ request('search') }}" placeholder="Mã, tên chương trình…">
            </div>
        </div>
        <input type="hidden" name="service" value="{{ request('service') }}">
        <div class="filter-field">
            <label for="status">Hiệu lực</label>
            <select name="status" id="status">
                <option value="">Tất cả</option>
                @foreach($states as $key=>$label)<option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="filter-field filter-buttons">
            <button class="btn-primary" type="submit"><x-icon name="filter" :size="13"/> Lọc</button>
            <a class="btn-light" href="{{ $url }}"><x-icon name="reset" :size="13"/> Đặt lại</a>
        </div>
    </form>
    <section class="table-panel">
        <div class="table-heading">
            <strong>{{ $offers->total() }} ưu đãi phù hợp</strong>
            <div class="table-tools">
                <div class="popover-wrapper"><button type="button" class="btn-light" data-import-open><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 15V3m-4 4 4-4 4 4M4 15v5h16v-5"/></svg> Nhập từ Excel</button></div>
                <div class="popover-wrapper">
                    <button type="button" class="btn-light" onclick="toggleMenuPanel('exportPanel')">
                        <x-icon name="download" :size="13"/> Xuất danh sách
                    </button>
                    @include('partials.export-panel', ['url' => route('admin.offers.index', request()->only('status','search','service') + ['export'=>1])])
                </div>
                <div class="popover-wrapper">
                    <button class="btn-light" data-column-page="offers"><x-icon name="columns" :size="13"/> Cột hiển thị</button>
                    <div class="popover popover-columns" id="columnMenu" hidden>
                        <div class="popover-title"><strong>Cột hiển thị</strong><button class="mini-close" onclick="closeAllMenus()" aria-label="Đóng">×</button></div>
                        @foreach($columns as $key=>$label)
                            <label class="popover-option"><input type="checkbox" checked @disabled($key==='code') data-column="{{ $key }}" onchange="toggleColumn(this)"> {{ $label }}</label>
                        @endforeach
                        <button class="link-button" onclick="resetColumns()">Khôi phục mặc định</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="supplier-table" id="offerTable">
                <thead><tr>
                    <th><input id="selectAll" type="checkbox" aria-label="Chọn tất cả trên trang"></th>
                    @foreach($columns as $key=>$label)<th data-column="{{ $key }}">{{ $label }}</th>@endforeach
                    <th>Thao tác</th>
                </tr></thead>
                <tbody>
                @forelse($offers as $offer)
                    <tr data-id="{{ $offer->MaUuDai }}">
                        <td><input class="row-checkbox" type="checkbox" value="{{ $offer->MaUuDai }}" aria-label="Chọn {{ $offer->MaApDung }}"></td>
                        @foreach($offer->cells as $key=>$value)
                            <td data-column="{{ $key }}" title="{{ $value }}">
                                @if($key==='status')
                                    <span class="offer-badge state-{{ $offer->state }}">{{ $value }}</span>
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach
                        <td>
                            <button class="icon-button" data-detail="{{ $offer->MaUuDai }}" aria-label="Xem {{ $offer->MaApDung }}"><x-icon name="eye" :size="14"/></button>
                            <button class="icon-button" data-edit="{{ $offer->MaUuDai }}" aria-label="Sửa {{ $offer->MaApDung }}"><x-icon name="pencil" :size="14"/></button>
                            @if($offer->state !== 'expired')
                                <button class="icon-button" data-actions="{{ $offer->MaUuDai }}" aria-label="Thao tác với {{ $offer->MaApDung }}"><x-icon name="more" :size="14"/></button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">Không tìm thấy ưu đãi phù hợp.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            <span>Hiển thị {{ $offers->firstItem() ?? 0 }}–{{ $offers->lastItem() ?? 0 }} / {{ $offers->total() }} ưu đãi</span>
            <nav class="pagination" aria-label="Phân trang">
                <a class="page-btn {{ $offers->onFirstPage() ? 'disabled':'' }}" @if($offers->previousPageUrl()) href="{{ $offers->previousPageUrl() }}" @endif aria-label="Trang trước">‹</a>
                @include('partials.admin-page-links', ['paginator' => $offers]) 
                <a class="page-btn {{ !$offers->hasMorePages()?'disabled':'' }}" @if($offers->nextPageUrl()) href="{{ $offers->nextPageUrl() }}" @endif aria-label="Trang sau">›</a>
            </nav>
        </div>
    </section>
    <div class="bottom-warning" role="status"><x-icon name="info" :size="14"/>
        {{ $errors->first() ?: session('offerMessage', 'Ưu đãi chỉ áp dụng cho các đơn đáp ứng đủ điều kiện của chương trình.') }}
    </div>
</div>

<dialog class="offer-dialog" id="offerDialog" aria-labelledby="offerTitle">
    <div class="modal-header">
        <h2 id="offerTitle">Thêm ưu đãi</h2>
        <button class="modal-close" onclick="this.closest('dialog').close()" aria-label="Đóng">×</button>
    </div>
    <div class="modal-body">
        <form id="offerForm" action="{{ route('admin.offers.save') }}" method="post">
            @csrf
            <div class="offer-fields">
                <label>Mã ưu đãi *<span class="tf-code"><input required maxlength="30" name="MaApDung" pattern="[A-Z0-9_\-]+" title="Chữ không dấu, số, dấu gạch ngang hoặc gạch dưới" autocomplete="off" placeholder="Ví dụ TET2027"><button type="button" id="offerCode">Tạo mã</button></span></label>
                <label>Tên chương trình *<input required maxlength="150" name="TenUuDai" placeholder="Ví dụ Ưu đãi Tết 2027"></label>
                <label>Phương tiện áp dụng<select name="LoaiPhuongTien">
                    <option value="">Tất cả</option>
                    @foreach($services as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select></label>
                <label>Trạng thái<select name="HoatDong"><option value="1">Kích hoạt</option><option value="0">Tạm dừng</option></select></label>
                <label>Hình thức giảm<select name="LoaiGiamGia"><option value="Percentage">Phần trăm (%)</option><option value="FixedAmount">Số tiền (đ)</option></select></label>
                <label><span id="offerValueLabel">Mức giảm (%) *</span><input type="number" name="GiaTriGiam" required><small class="tf-hint" data-money="GiaTriGiam"></small></label>
                <label>Giá trị đơn tối thiểu (đ)<input name="GiaTriDonToiThieu" type="number" min="0" required value="0"><small class="tf-hint" data-money="GiaTriDonToiThieu"></small></label>
                <label>Giảm tối đa (đ)<input name="GiamToiDa" type="number" min="1" placeholder="Không giới hạn"><small class="tf-hint" data-money="GiamToiDa"></small></label>
                <div class="tf-field offer-time" role="group"><span>Bắt đầu *</span><input name="NgayBatDau" type="hidden" data-datetime-field data-required data-label="Bắt đầu"></div>
                <div class="tf-field offer-time" role="group"><span>Kết thúc *</span><input name="NgayKetThuc" type="hidden" data-datetime-field data-required data-label="Kết thúc"></div>
                <label>Tổng lượt dùng<input name="GioiHanLuotDung" type="number" min="1" placeholder="Không giới hạn"></label>
                <label>Lượt dùng mỗi khách<input name="GioiHanMoiKhach" type="number" min="1" placeholder="Không giới hạn"></label>
            </div>
            <p class="tf-error" id="offerError" role="alert" hidden></p>
            <button class="btn-primary" type="submit">Lưu ưu đãi</button>
        </form>
        <div id="offerDetails" hidden>
            <div id="offerRows"></div>
            <form method="post" id="offerToggle">
                @csrf
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="HoatDong">
                <button class="btn-primary" type="submit"></button>
            </form>
        </div>
    </div>
</dialog>
<script>
    window.offerRowsData = {{ Illuminate\Support\Js::from($offers->items()) }};
    window.offerColumns = {{ Illuminate\Support\Js::from($columns) }};
</script>
@include('partials.import', ['module' => 'admin.offers', 'noun' => 'ưu đãi'])
@endsection
