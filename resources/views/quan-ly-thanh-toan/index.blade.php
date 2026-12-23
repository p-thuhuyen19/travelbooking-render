@extends('layouts.admin')
@section('title','Quản lý thanh toán')
@push('styles')

<link
        rel="stylesheet"
        href="{{ asset('css/quan-ly-thanh-toan.css') }}?v={{ filemtime(public_path('css/quan-ly-thanh-toan.css')) }}"
    >
@endpush
@push('scripts')

<script
        src="{{ asset('js/quan-ly-thanh-toan.js') }}?v={{ filemtime(public_path('js/quan-ly-thanh-toan.js')) }}"
        defer
    ></script>
@endpush
@section('content')
<div class="admin-page-body payment-management">
    <header class="admin-banner rt-header"><div>
        <h1>Quản lý thanh toán</h1>
        <p>@if(request('dashboard') === 'payment')Dashboard · {{ request('task') === 'processing' ? 'Đang xử lý' : 'Chờ thanh toán' }} · {{ request('from') }} – {{ request('to') }} · <a href="{{ route('admin.payments.index') }}">Xem tất cả</a>@else Theo dõi giao dịch và trạng thái thanh toán của khách hàng.@endif</p>
    </div>
        <nav id="tabs" aria-label="Dịch vụ"></nav>
    </header>
    <section class="payments" data-url="{{ route('admin.payments.update') }}" data-rows="{{ json_encode($rows) }}" data-actions="{{ json_encode($actions) }}">
        <div id="stats"></div>
        <form id="filters">
            <label>Tìm giao dịch<input id="query" type="search" maxlength="100" placeholder="Mã giao dịch, mã đặt vé, tên khách..."></label>
            <label>Dịch vụ<select id="service"></select></label>
            <label>Ngày thanh toán<select id="date"></select></label>
            <label>Phương thức<select id="method"></select></label>
            <button class="primary admin-filter-action"><i data-lucide="filter"></i>Lọc</button>
            <button type="reset" class="admin-filter-action"><i data-lucide="rotate-ccw"></i>Đặt lại</button>
        </form>
        <section class="panel">
            <div class="tools">
                <strong id="total"></strong><span id="count" aria-live="polite"></span>
                <button id="export"><i data-lucide="download"></i>Xuất danh sách</button>
                <button data-open="columns"><i data-lucide="columns-3"></i>Cột hiển thị</button>
            </div>
            <div class="scroll"><table><thead></thead><tbody></tbody></table></div>
            <footer><span id="range"></span><div id="pages"></div></footer>
        </section>
        <p class="note"><i data-lucide="info"></i>Theo dõi trạng thái và đối soát giao dịch thanh toán.</p>
    </section>
</div>
<div id="options" hidden>
    @foreach($actionLabels as $action=>$label)
    <button data-action="{{ $action }}">{{ $label }}</button>
    @endforeach
</div>
<dialog class="modal pay" id="details">
    <div class="modal-header"><h2>Chi tiết giao dịch <span id="code"></span></h2><button data-close aria-label="Đóng">×</button></div>
    <dl></dl>
</dialog>
<dialog class="modal pay" id="columns">
    <div class="modal-header"><h2>Cột hiển thị</h2><button data-close aria-label="Đóng">×</button></div>
    <p><span id="visible"></span> <button id="restore">Khôi phục mặc định</button></p>
    <div id="choices"></div>
    <small>Chỉ có thể ẩn hoặc hiện cột thứ hai.</small>
</dialog>
<dialog class="modal pay" id="download">
    <div class="modal-header"><h2>Xuất danh sách</h2><button data-close aria-label="Đóng">×</button></div>
    <strong>Phạm vi</strong>
    <label><input type="radio" name="scope" checked>Theo bộ lọc hiện tại</label>
    <label><input type="radio" name="scope" id="selected">Các dòng đã chọn <span id="qty"></span></label>
    <strong>Định dạng</strong>
    <label><input type="radio" name="format" checked>Excel (.xlsx)</label>
    <label><input type="radio" name="format" id="pdf">PDF</label>
    <label><input type="checkbox" checked id="only">Chỉ xuất các cột đang hiển thị</label>
    <button class="primary" id="save"></button>
    <p role="alert" id="error"></p>
</dialog>
<div id="print"></div>
<div
    class="admin-toast"
    id="adminToast"
    role="status"
    aria-live="polite"
    hidden
>
    <i data-lucide="check"></i>

    <span id="toastMessage">Đã lưu thay đổi.</span>

    <button
        type="button"
        id="closeToast"
        aria-label="Đóng thông báo"
    >
        <i data-lucide="x"></i>
    </button>
</div>


@endsection
