@extends('layouts.admin')
@section('title', 'Quản lý chuyến')
@section('heading', 'Quản lý chuyến')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/quan-ly-tuyen.css') }}?v={{ filemtime(public_path('css/quan-ly-tuyen.css')) }}">
<link rel="stylesheet" href="{{ asset('css/quan-ly-chuyen.css') }}?v={{ filemtime(public_path('css/quan-ly-chuyen.css')) }}">
@endpush
@section('content')
<script>window.transportBoot = @json($transportBoot);</script>


@php
    $icons = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'bus' => '<rect x="5" y="3" width="14" height="16" rx="3"/><path d="M5 11h14M8 19v2m8-2v2M8 15h1m6 0h1M9 6h6M2 7v4m20-4v4"/>',
        'train' => '<rect x="6" y="3" width="12" height="15" rx="4"/><path d="M6 10h12m-6-7v7M8 21l2-3m6 3-2-3M9 14h.01M15 14h.01"/>',
        'plane' => '<g transform="rotate(45 12 12)"><path d="M21 16v-2l-8-5V3.5a1 1 0 0 0-2 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3-1 3 1v-1.5L13 19v-5.5Z"/></g>',
        'depart' => '<path d="m21 3-6.5 18-3.8-7.7L3 9.5 21 3Z"/><path d="M21 3 10.7 13.3"/>',
        'cancel' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 8.5 7 7m0-7-7 7"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'filter' => '<path d="M3 4h18l-7 8v7l-4 2v-9Z"/>',
        'reset' => '<path d="M4 10a8 8 0 1 1 2 8M4 4v6h6"/>',
        'download' => '<path d="M12 3v12m-4-4 4 4 4-4M4 15v5h16v-5"/>',
        'columns' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16m6-16v16"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'edit' => '<path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15l-1 6Z"/>',
        'more' => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
    ];
    $icon = fn($name) => new \Illuminate\Support\HtmlString('<svg class="rt-ui-icon" viewBox="0 0 24 24" aria-hidden="true">'.$icons[$name].'</svg>');
@endphp
<svg class="rt-symbols" aria-hidden="true"><defs>
    @foreach($icons as $name => $drawing)
        <symbol id="ct-i-{{ $name }}" viewBox="0 0 24 24">{!! $drawing !!}</symbol>
    @endforeach
</defs></svg>
<div class="rt-screen ct-screen" id="ct-screen">
    <header class="rt-header">
        <div><h1>Quản lý chuyến</h1><p>@if(request('next24'))Dashboard · Lịch chuyến trong 24 giờ · <a href="{{ route('transport-trips.index') }}">Xem tất cả</a>@else Quản lý lịch trình, trạng thái và thông tin vận hành của từng chuyến đi.@endif</p></div>
        <img class="rt-plane" src="{{ asset('images/dashboard/plane.png') }}" alt="">
        <nav class="rt-tabs" aria-label="Phương tiện">
            @foreach(['all' => ['grid', 'Tất cả'], 'Bus' => ['bus', 'Xe khách'], 'Train' => ['train', 'Tàu hỏa'], 'Flight' => ['plane', 'Máy bay']] as $value => [$name, $label])
                <button type="button" data-service="{{ $value }}" class="{{ $value === 'all' ? 'selected' : '' }}" aria-pressed="{{ $value === 'all' ? 'true' : 'false' }}">{{ $icon($name) }}{{ $label }}</button>
            @endforeach
        </nav>
    </header>
    <section class="ct-summary" aria-label="Thống kê chuyến">
        @foreach(['all' => 'Tất cả', 'Scheduled' => 'Sắp khởi hành', 'Departed' => 'Đã khởi hành', 'Completed' => 'Đã hoàn thành', 'Cancelled' => 'Đã hủy'] as $value => $label)
            <button type="button" class="ct-stat {{ $value === 'all' ? 'selected' : '' }}" data-status="{{ $value }}" aria-pressed="{{ $value === 'all' ? 'true' : 'false' }}">
                <span class="ct-stat-icon">
                    @if($value === 'Scheduled')
                        <img src="{{ asset('images/dashboard/status-clock.svg') }}" width="18" height="18" alt="">
                    @else
                        {{ $icon(match($value) {
                            'Departed' => 'depart',
                            'Completed' => 'check',
                            'Cancelled' => 'cancel',
                            default => 'grid',
                        }) }}
                    @endif
                </span>
                <span>{{ $label }}</span><strong data-count="{{ $value }}">0</strong>
            </button>
        @endforeach
        <button class="rt-button rt-primary" type="button" id="ct-add"><svg aria-hidden="true" viewBox="0 0 16 16" stroke="currentColor" stroke-width="1.5"><path d="M8 2v12M2 8h12"/></svg> Thêm chuyến</button>
    </section>
    <form class="rt-filters ct-filters" id="ct-filters">
        <label>Tìm chuyến<span class="au-filter-search"><x-icon name="search" :size="16" /><input id="ct-search" type="search" placeholder="Mã chuyến, hành trình, nhà cung cấp…" maxlength="120"></span></label>
        <label>Tuyến<select id="ct-route-filter"><option value="">Tất cả</option></select></label>
        <label>Ngày khởi hành<input id="ct-date-filter" type="date"></label>
        <label>Nhà cung cấp<select id="ct-supplier-filter"><option value="">Tất cả</option></select></label>
        <button class="rt-button rt-primary" type="submit">{{ $icon('filter') }}Lọc</button>
        <button class="rt-button" type="button" id="ct-reset">{{ $icon('reset') }}Đặt lại</button>
    </form>
    <section class="rt-list">
        <div class="rt-list-heading">
            <div class="rt-result"><strong id="ct-result">0 chuyến phù hợp</strong><span id="ct-selected"></span><button class="rt-text-button" type="button" id="ct-clear" hidden>Bỏ chọn</button></div>
            <div class="rt-tools">
                <button class="rt-button" type="button" data-import-open><svg class="rt-ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V3m-4 4 4-4 4 4M4 15v5h16v-5"/></svg>Nhập từ Excel</button>
                <button class="rt-button" type="button" id="ct-export">{{ $icon('download') }}Xuất danh sách</button>
                <button class="rt-button" type="button" id="ct-columns">{{ $icon('columns') }}Cột hiển thị</button>
            </div>
        </div>
        <div class="rt-table-wrap" tabindex="0" role="region" aria-label="Danh sách chuyến">
            <table class="rt-table ct-table">
                <colgroup><col style="width:3%"><col style="width:8%"><col style="width:20%"><col style="width:7%"><col style="width:8%"><col style="width:10%"><col style="width:8%"><col style="width:10%"><col style="width:8%"><col style="width:9%"><col style="width:9%"></colgroup>
                <thead><tr><th><input type="checkbox" id="ct-select-page" aria-label="Chọn tất cả chuyến trong trang"></th>
                    @foreach(['code' => 'Mã chuyến', 'routeName' => 'Tuyến', 'service' => 'Phương tiện', 'plate' => 'Biển số / Số hiệu', 'supplier' => 'Nhà cung cấp', 'date' => 'Ngày khởi hành', 'times' => 'Giờ đi – Giờ đến', 'price' => 'Giá vé', 'status' => 'Trạng thái'] as $column => $label)
                        <th data-col="{{ $column }}">{{ $label }}</th>
                    @endforeach
                    <th>Thao tác</th>
                </tr></thead>
                <tbody id="ct-body"></tbody>
            </table>
        </div>
        <footer class="rt-pagination">
            <span id="ct-range"></span>
            <div><button class="rt-page-button" id="ct-prev" type="button" aria-label="Trang trước">‹</button><span id="ct-page"></span><button class="rt-page-button" id="ct-next" type="button" aria-label="Trang sau">›</button></div>
        </footer>
    </section>
    <div class="rt-note"><span class="rt-note-text">Biển số / Số hiệu hiển thị biển số xe hoặc số hiệu tàu, chuyến bay. Chuyến đã hủy sẽ không còn mở bán.</span></div>
</div>
<dialog class="rt-dialog ct-editor" id="ct-editor" aria-labelledby="ct-editor-title">
    <form id="ct-form">
        <header class="rt-dialog-heading">
            <div><h2 id="ct-editor-title">Thêm chuyến</h2><p>Chọn tuyến, phương tiện và giờ chạy, hệ thống lọc ra các xe còn trống.</p></div>
            <button class="rt-close" type="button" data-close aria-label="Đóng">×</button>
        </header>
        <div class="ct-editor-body">
            <p class="rt-note" id="ct-locked" hidden></p>
            <h3>Tuyến &amp; phương tiện</h3>
            <div class="rt-form-grid ct-route-grid">
                <label>Tuyến *<select id="ct-route" required></select></label>
                <label>Phương tiện *<select id="ct-service" required></select></label>
            </div>
            <h3>Lịch trình</h3>
            <div class="rt-form-grid ct-time-grid">
                <label>Ngày khởi hành *<input id="ct-date" type="date" required></label>
                <div class="tf-field" role="group"><span>Giờ đi *</span><input id="ct-depart" type="hidden" data-time-field data-required data-label="Giờ đi"></div>
                <label>Ngày đến *<input id="ct-arrival-date" type="date" required></label>
                <div class="tf-field" role="group"><span>Giờ đến *</span><input id="ct-arrive" type="hidden" data-time-field data-required data-label="Giờ đến"></div>
            </div>
            <p class="ct-hint" id="ct-time-hint"></p>
            <h3>Xe chạy chuyến</h3>
            <div class="rt-form-grid ct-route-grid">
                <label>Biển số / Số hiệu *<select id="ct-plate" required></select></label>
                <label>Nhà cung cấp<select id="ct-supplier"></select></label>
            </div>
            <p class="ct-hint" id="ct-plate-hint" role="status"></p>
            <div class="rt-form-grid ct-pair-grid">
                <label>Điểm đón *<select id="ct-pickup" required></select></label>
                <label>Điểm trả *<select id="ct-dropoff" required></select></label>
                <label>Giá vé (đ) *<input id="ct-price" type="number" min="1" max="1000000000" step="1" required></label>
                <label>Trạng thái<select id="ct-status"></select></label>
            </div>
            <p class="ct-hint" id="ct-route-hint"></p>
            <p id="ct-error" class="rt-form-error" role="alert" hidden></p>
        </div>
        <footer class="rt-dialog-actions"><button class="rt-button" type="button" data-close>Hủy</button><button class="rt-button rt-primary" type="submit" id="ct-save">Lưu chuyến</button></footer>
    </form>
</dialog>
<dialog class="rt-dialog rt-detail-dialog" id="ct-detail" aria-labelledby="ct-detail-title">
    <header class="rt-dialog-heading"><h2 id="ct-detail-title">Chi tiết chuyến</h2><button class="rt-close" type="button" data-close aria-label="Đóng">×</button></header>
    <dl class="rt-detail-list" id="ct-details"></dl>
    <footer class="rt-dialog-actions"><button class="rt-button" type="button" data-close>Đóng</button><button class="rt-button rt-primary" id="ct-detail-edit" type="button">Sửa</button></footer>
</dialog>
<dialog class="rt-dialog rt-action-dialog" id="ct-actions" aria-labelledby="ct-actions-title">
    <header class="rt-dialog-heading"><h2 id="ct-actions-title">Thao tác chuyến</h2><button class="rt-close" type="button" data-close aria-label="Đóng">×</button></header>
    <div class="rt-action-options"><button class="rt-button rt-delete-outline" id="ct-cancel" type="button">Hủy chuyến</button><button class="rt-button rt-delete-outline" id="ct-delete" type="button">Xóa chuyến</button></div>
</dialog>
<dialog class="rt-dialog rt-confirm-dialog" id="ct-confirm" aria-labelledby="ct-confirm-title">
    <header class="rt-dialog-heading"><h2 id="ct-confirm-title">Xác nhận</h2><button class="rt-close" type="button" data-close aria-label="Đóng">×</button></header>
    <p id="ct-confirm-text"></p>
    <footer class="rt-dialog-actions"><button class="rt-button" type="button" data-close>Quay lại</button><button class="rt-button rt-danger" id="ct-confirm-save" type="button">Xác nhận</button></footer>
</dialog>

<div class="rt-toast" id="ct-toast" role="status" hidden></div>
<script>
window.baoLoiTrangChuyen = function (message) {
    const result = document.getElementById('ct-result');
    if (result) result.textContent = 'Chưa tải được dữ liệu chuyến';
    const tbody = document.getElementById('ct-body');
    if (tbody) {
        const row = document.createElement('tr'), cell = document.createElement('td');
        cell.colSpan = 11;
        cell.className = 'rt-empty';
        cell.textContent = message;
        row.append(cell);
        tbody.replaceChildren(row);
    }
};
window.chayTrangChuyen = function () {
    try {
        if (typeof window.khoiTaoQuanLyChuyen !== 'function') {
            throw new Error('JavaScript chưa đúng phiên bản hoặc có lỗi cú pháp.');
        }
        window.khoiTaoQuanLyChuyen();
    } catch (error) {
        console.error('Quản lý chuyến:', error);
        window.baoLoiTrangChuyen('Không khởi tạo được trang: ' + error.message);
    }
};
</script>
<script src="{{ asset('js/quan-ly-chuyen.js') }}?v={{ filemtime(public_path('js/quan-ly-chuyen.js')) }}" defer onload="chayTrangChuyen()" onerror="baoLoiTrangChuyen('Không tải được public/js/quan-ly-chuyen.js. Kiểm tra tên file và thư mục public/js.')"></script>
@include('partials.import', ['module' => 'transport-trips', 'noun' => 'chuyến'])
@endsection
