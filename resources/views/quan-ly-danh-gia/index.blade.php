@extends('layouts.admin')
@section('title','Quản lý đánh giá')
@push('styles')

<link
        rel="stylesheet"
        href="{{ asset('css/quan-ly-danh-gia.css') }}?v={{ filemtime(public_path('css/quan-ly-danh-gia.css')) }}"
    >
@endpush
@push('scripts')

<script
        src="{{ asset('js/quan-ly-danh-gia.js') }}?v={{ filemtime(public_path('js/quan-ly-danh-gia.js')) }}"
        defer
    ></script>
@endpush
@section('content')
<div class="admin-page-body review-management">
    <header class="admin-banner"><div>
        <h1>Quản lý đánh giá</h1>
        <p>@if(request('dashboard') === 'reviews')Dashboard · Chờ duyệt · {{ request('from') }} – {{ request('to') }} · <a href="{{ route('admin.reviews.index') }}">Xem tất cả</a>@else Theo dõi phản hồi của khách hàng và kiểm duyệt nội dung đánh giá.@endif</p>
    <nav id="tabs" aria-label="Dịch vụ"></nav></div></header>
    <section class="payments" data-url="{{ route('admin.reviews.update') }}" data-rows="{{ json_encode($rows) }}">
        <div id="stats"></div>
        <form id="filters">
            <label>Tìm đánh giá<input id="query" type="search" maxlength="100" autocomplete="off" placeholder="Mã, tên..."></label>
            <label>Loại dịch vụ<select id="service"></select></label>
            <label>Số sao<select id="method"></select></label>
            <button class="primary"><i data-lucide="filter"></i>Lọc</button>
            <button type="reset"><i data-lucide="rotate-ccw"></i>Đặt lại</button>
        </form>
        <section class="panel">
            <div class="tools">
                <strong id="total"></strong><button hidden id="approve" class="primary"></button>
                <button hidden id="hide"></button>
                <span hidden id="count" aria-live="polite"></span>
                <button hidden id="clear">Bỏ chọn</button><button id="export" style="margin-left:auto"><i data-lucide="download"></i>Xuất danh sách</button>
                <button data-open="columns"><i data-lucide="columns-3"></i>Cột hiển thị</button>
            </div>
            <div class="scroll"><table><thead></thead><tbody></tbody></table></div>
            <footer><span id="range"></span><div id="pages"></div></footer>
        </section>
        <p class="note"><i data-lucide="info"></i>Nội dung đánh giá của khách hàng được giữ nguyên trong quá trình kiểm duyệt.</p>
    </section>
</div>
<div id="options" hidden>
    <button data-action="approve">Duyệt hiển thị</button>
    <button data-action="hide">Ẩn đánh giá</button>
    <button data-action="delete">Xóa đánh giá</button>
</div>
<dialog class="modal pay" id="remove">
    <div class="modal-header"><h2>Xác nhận xóa</h2><button data-close aria-label="Đóng">×</button></div>
    <p id="question"></p><small>Thao tác này không thể hoàn tác.</small>
    <div class="modal-actions"><button data-close>Quay lại</button><button id="erase">Xóa</button></div>
</dialog>
<dialog class="modal pay" id="details">
    <div class="modal-header"><h2>Chi tiết đánh giá <span id="code"></span></h2><button data-close aria-label="Đóng">×</button></div>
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
