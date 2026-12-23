@extends('layouts.admin')
@section('title','Quản lý nhân viên')
@push('styles')
@foreach(['quan-ly-danh-gia','quan-ly-nhan-vien'] as $style)
<link rel="stylesheet" href="{{ asset('css/'.$style.'.css') }}?v={{ filemtime(public_path('css/'.$style.'.css')) }}">
@endforeach
@endpush
@push('scripts')
<script src="{{ asset('js/quan-ly-nhan-vien.js') }}?v={{ filemtime(public_path('js/quan-ly-nhan-vien.js')) }}" defer></script>
@endpush
@section('content')
<div class="admin-page-body staff-admin">
    <header class="admin-banner">
        <div>
            <h1>Quản lý nhân viên</h1>
            <p>Quản lý thông tin, vai trò và trạng thái hoạt động của nhân viên.</p>
            <nav id="tabs" aria-label="Nhóm nhân viên"></nav>
        </div>
    </header>

    <section
        class="payments"
        data-url="{{ route('admin.staff.update') }}"
        data-rows="{{ json_encode($rows, JSON_UNESCAPED_UNICODE) }}"
        data-roles="{{ json_encode($roles, JSON_UNESCAPED_UNICODE) }}"
    >
        <div class="staff-summary">
            <div id="stats"></div>
            <button type="button" id="addStaff" class="primary"><i data-lucide="plus"></i>Thêm nhân viên</button>
        </div>

        <form id="filters">
            <label>
                Tìm nhân viên
                <input id="query" type="search" maxlength="150" autocomplete="off" placeholder="Mã, họ tên, email...">
            </label>
            <label>
                Vai trò
                <select id="service">
                    <option value="">Tất cả</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}">{{ $role }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Trạng thái
                <select id="method">
                    <option value="">Tất cả</option>
                    <option value="Active">Đang hoạt động</option>
                    <option value="Suspended">Đã khóa</option>
                </select>
            </label>
            <button class="primary" type="submit"><i data-lucide="filter"></i>Lọc</button>
            <button type="reset"><i data-lucide="rotate-ccw"></i>Đặt lại</button>
        </form>

        <section class="panel">
            <div class="tools">
                <strong id="total"></strong>
                <span id="count" hidden aria-live="polite"></span>
                <button type="button" id="clear" hidden>Bỏ chọn</button>
                <button type="button" data-import-open><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 15V3m-4 4 4-4 4 4M4 15v5h16v-5"/></svg>Nhập từ Excel</button>
                <button type="button" id="export"><i data-lucide="download"></i>Xuất danh sách</button>
                <button type="button" data-open="columns"><i data-lucide="columns-3"></i>Cột hiển thị</button>
            </div>
            <div class="scroll">
                <table aria-label="Danh sách nhân viên">
                    <thead></thead>
                    <tbody></tbody>
                </table>
            </div>
            <footer>
                <span id="range"></span>
                <div id="pages"></div>
            </footer>
        </section>

        <p class="note">
            <i data-lucide="info"></i>
            Vai trò và trạng thái khóa được đồng bộ với tài khoản nhân viên.
        </p>
    </section>
<dialog class="modal pay" id="options">
    <div class="modal-header">
        <h2>Thao tác nhân viên</h2>
        <button type="button" data-close aria-label="Đóng">×</button>
    </div>
    <button type="button" id="editStaff"><i data-lucide="pencil"></i>Chỉnh sửa thông tin</button>
    <button type="button" id="toggleStaff"><i data-lucide="lock"></i><span></span></button>
</dialog>

<dialog class="modal pay" id="details">
    <div class="modal-header">
        <h2>Chi tiết nhân viên <span id="code"></span></h2>
        <button type="button" data-close aria-label="Đóng">×</button>
    </div>
    <dl></dl>
</dialog>

<dialog class="modal pay" id="staffFormModal">
    <div class="modal-header">
        <h2 id="formTitle">Thêm nhân viên</h2>
        <button type="button" data-close aria-label="Đóng">×</button>
    </div>
    <form id="staffForm">
        <input type="hidden" name="id">
        <label>Họ và tên <input name="name" required maxlength="100" placeholder="Nhập họ và tên"></label>
        <label>Email <input name="email" type="email" required maxlength="150" placeholder="Nhập email"></label>
        <label>Số điện thoại <input name="phone" type="tel" maxlength="16" placeholder="Nhập số điện thoại"></label>
        <label>
            Vai trò
            <select name="role" required>
                @foreach ($roles as $role)
                    <option value="{{ $role }}">{{ $role }}</option>
                @endforeach
            </select>
        </label>
        <p id="formError" role="alert"></p>
        <div class="modal-actions">
            <button type="button" data-close>Hủy</button>
            <button type="submit" class="primary">Lưu thông tin</button>
        </div>
    </form>
</dialog>

<dialog class="modal pay" id="toggleModal">
    <div class="modal-header">
        <h2>Xác nhận thay đổi trạng thái</h2>
        <button type="button" data-close aria-label="Đóng">×</button>
    </div>
    <p id="question"></p>
    <div class="modal-actions">
        <button type="button" data-close>Quay lại</button>
        <button type="button" id="confirmToggle" class="primary">Xác nhận</button>
    </div>
</dialog>

<dialog class="modal pay" id="columns">
    <div class="modal-header">
        <h2>Cột hiển thị</h2>
        <button type="button" data-close aria-label="Đóng">×</button>
    </div>
    <p><span id="visible"></span><button type="button" id="restore">Khôi phục mặc định</button></p>
    <div id="choices"></div>
</dialog>

<dialog class="modal pay" id="download">
    <div class="modal-header">
        <h2>Xuất danh sách</h2>
        <button type="button" data-close aria-label="Đóng">×</button>
    </div>
    <strong>Phạm vi</strong>
    <label><input type="radio" name="scope" checked>Theo bộ lọc hiện tại</label>
    <label><input type="radio" name="scope" id="selected">Các dòng đã chọn</label>
    <strong>Định dạng</strong>
    <label><input type="radio" name="format" checked>Excel (.xlsx)</label>
    <label><input type="radio" name="format" id="pdf">PDF (in / lưu PDF)</label>
    <label><input type="checkbox" id="only" checked>Chỉ xuất các cột đang hiển thị</label>
    <button type="button" class="primary" id="save">Xuất danh sách</button>
    <p id="error" role="alert"></p>
</dialog>
<div id="print"></div>

<!-- ==========================================
     12. THÔNG BÁO KẾT QUẢ
=========================================== -->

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

</div>
@include('partials.import', ['module' => 'admin.staff', 'noun' => 'nhân viên'])
@endsection
