@extends('layouts.admin-management')

@section('title', 'Quản lý khách hàng')

@section('content')

@php
    $statusFilter = request('status');
    $hasStatus = in_array($statusFilter, ['Active', 'Suspended'], true);
    $keepQuery = request()->except('page');

    $oldCustomerForm = [
        'id' => old('_edit_id', ''),
        'code' => old('_edit_code', ''),
        'name' => old('HoTen', ''),
        'phone' => old('SoDienThoai', ''),
        'email' => old('Email', ''),
        'birth' => old('NgaySinh', ''),
        'gender' => old('GioiTinh', ''),
        'nationality' => old('QuocTich', ''),
        'status' => old('TrangThai', 'Active'),
    ];

    $columnOptions = [
        ['code', 'Mã khách hàng', true],
        ['name', 'Họ và tên', false],
        ['phone', 'Số điện thoại', false],
        ['email', 'Email', false],
        ['created', 'Ngày đăng ký', false],
        ['status', 'Trạng thái', false],
        ['action', 'Thao tác', true],
    ];
@endphp

<div class="page-banner">
    <div class="banner-content">
        <h1>Quản lý khách hàng</h1>
        <p>Theo dõi và quản lý thông tin, trạng thái tài khoản khách hàng.</p>
    </div>
</div>

<div class="page-container customer-management">

    {{-- THỐNG KÊ --}}
    <div class="stats-grid stats-grid-3">
        <a href="{{ route('admin.khach-hang.index', array_diff_key($keepQuery, ['status' => 1])) }}"
           class="stat-card stat-all {{ !$hasStatus ? 'is-selected' : '' }}" @if(!$hasStatus) aria-current="true" @endif>
            <span class="stat-icon"><x-icon name="grid" :size="16" /></span>
            <span>Tất cả</span>
            <strong>{{ $total }}</strong>
        </a>

        <a href="{{ route('admin.khach-hang.index', array_merge($keepQuery, ['status' => 'Active'])) }}"
           class="stat-card stat-active {{ $statusFilter === 'Active' ? 'is-selected' : '' }}" @if($statusFilter === 'Active') aria-current="true" @endif>
            <span class="stat-icon"><x-icon name="check-circle" :size="16" /></span>
            <span>Đang hoạt động</span>
            <strong>{{ $active }}</strong>
        </a>

        <a href="{{ route('admin.khach-hang.index', array_merge($keepQuery, ['status' => 'Suspended'])) }}"
           class="stat-card stat-danger {{ $statusFilter === 'Suspended' ? 'is-selected' : '' }}" @if($statusFilter === 'Suspended') aria-current="true" @endif>
            <span class="stat-icon"><x-icon name="lock" :size="16" /></span>
            <span>Đã khóa</span>
            <strong>{{ $suspended }}</strong>
        </a>
    </div>

    {{-- TÌM KIẾM VÀ LỌC --}}
    <form method="GET" action="{{ route('admin.khach-hang.index') }}" class="filter-panel filter-panel-3">
        @if($hasStatus)
            <input type="hidden" name="status" value="{{ $statusFilter }}">
        @endif

        <div class="filter-field">
            <label for="filterSearch">Tìm khách hàng</label>
            <div class="input-icon">
                <x-icon name="search" :size="14" />
                <input type="text" id="filterSearch" name="search" value="{{ request('search') }}" placeholder="Tên, email, SĐT...">
            </div>
        </div>

        <div class="filter-field">
            <label for="filterDate">Ngày đăng ký</label>
            <input type="date" id="filterDate" name="date" value="{{ request('date') }}">
        </div>

        <div class="filter-field filter-buttons">
            <button class="btn-primary admin-filter-action" type="submit"><x-icon name="filter" :size="13" /> Lọc</button>
            <a href="{{ route('admin.khach-hang.index') }}" class="btn-light admin-filter-action"><x-icon name="reset" :size="13" /> Đặt lại</a>
        </div>
    </form>

    {{-- BẢNG --}}
    <section class="table-panel">

        <div class="table-heading">
            <strong>{{ $customers->total() }} khách hàng phù hợp</strong>

            <div class="table-tools">
                <div class="popover-wrapper"><button type="button" class="btn-light" data-import-open><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 15V3m-4 4 4-4 4 4M4 15v5h16v-5"/></svg> Nhập từ Excel</button></div>

                {{-- XUẤT DANH SÁCH --}}
                <div class="popover-wrapper">
                    <button type="button" class="btn-light" onclick="toggleMenuPanel('exportPanel')">
                        <x-icon name="download" :size="13" /> Xuất danh sách
                    </button>

                    <div class="popover popover-export" id="exportPanel"
                         data-url="{{ route('admin.khach-hang.export') }}">
                        <div class="popover-title">
                            <strong>Xuất danh sách</strong>
                            <button type="button" class="mini-close" onclick="closeAllMenus()" aria-label="Đóng">
                                <x-icon name="x" :size="13" />
                            </button>
                        </div>

                        <div class="popover-label">Phạm vi</div>
                        <label class="popover-option">
                            <input type="radio" name="exportScope" value="filter" checked>
                            <span>Theo bộ lọc hiện tại</span>
                        </label>
                        <label class="popover-option">
                            <input type="radio" name="exportScope" value="selected">
                            <span>Các dòng đã chọn</span>
                            <em id="exportSelectedCount">0 dòng</em>
                        </label>

                        <hr class="popover-divider">

                        <div class="popover-label">Định dạng</div>
                        <label class="popover-option">
                            <input type="radio" name="exportFormat" value="xlsx" checked>
                            <span>Excel (.xlsx)</span>
                        </label>
                        <label class="popover-option">
                            <input type="radio" name="exportFormat" value="pdf">
                            <span>PDF</span>
                        </label>

                        <hr class="popover-divider">

                        <label class="popover-option">
                            <input type="checkbox" id="exportVisibleOnly">
                            <span>Chỉ xuất các cột đang hiển thị</span>
                        </label>

                        <button type="button" class="btn-primary" id="exportSubmitBtn" onclick="submitExport()">
                            Xuất danh sách
                        </button>
                    </div>
                </div>

                {{-- CỘT HIỂN THỊ --}}
                <div class="popover-wrapper">
                    <button type="button" class="btn-light" onclick="toggleMenuPanel('columnMenu')">
                        <x-icon name="columns" :size="13" /> Cột hiển thị
                    </button>

                    <div class="popover popover-columns" id="columnMenu">
                        <div class="popover-title">
                            <strong>Cột hiển thị</strong>
                            <button type="button" class="mini-close" onclick="closeAllMenus()" aria-label="Đóng">
                                <x-icon name="x" :size="13" />
                            </button>
                        </div>

                        <div class="popover-summary">
                            <span id="columnSummary">Hiển thị 6 /6 cột</span>
                            <button type="button" class="link-button" onclick="resetColumns()">Khôi phục mặc định</button>
                        </div>

                        @foreach($columnOptions as $option)
                            @php($fixed = $option[2])
                            <label class="popover-option {{ $fixed ? 'is-fixed' : '' }}">
                                <input type="checkbox" checked
                                       data-column="{{ $option[0] }}"
                                       {{ $fixed ? 'disabled' : '' }}
                                       onchange="toggleColumn(this)">
                                <span>{{ $option[1] }}</span>
                                @if($fixed)<em>Cố định</em>@endif
                            </label>
                        @endforeach

                        <p class="popover-hint">Cột Mã khách hàng và Thao tác luôn hiển thị.</p>
                    </div>
                </div>

            </div>
        </div>

        <div class="table-responsive">
            <table class="supplier-table" id="customerTable">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll" aria-label="Chọn tất cả"></th>
                        <th data-column="code">Mã khách hàng</th>
                        <th data-column="name">Họ và tên</th>
                        <th data-column="phone">Số điện thoại</th>
                        <th data-column="email">Email</th>
                        <th data-column="created">Ngày đăng ký</th>
                        <th data-column="status">Trạng thái</th>
                        <th data-column="action">Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($customers as $customer)
                        @php($isActive = $customer->TrangThai === 'Active')
                        <tr data-id="{{ $customer->MaTaiKhoan }}"
                            data-code="{{ $customer->code }}"
                            data-name="{{ $customer->HoTen }}"
                            data-phone="{{ $customer->SoDienThoai }}"
                            data-email="{{ $customer->Email }}"
                            data-birth="{{ $customer->NgaySinh }}"
                            data-birth-text="{{ $customer->birthText }}"
                            data-gender="{{ $customer->GioiTinh }}"
                            data-nationality="{{ $customer->QuocTich }}"
                            data-created="{{ $customer->created }}"
                            data-orders="{{ $customer->SoDon }}"
                            data-status="{{ $customer->TrangThai }}">

                            <td><input type="checkbox" class="row-checkbox" value="{{ $customer->MaTaiKhoan }}"></td>

                            <td data-column="code"><a href="#" class="supplier-code" onclick="openCustomerDetail(this); return false;">{{ $customer->code }}</a></td>
                            <td data-column="name">{{ $customer->HoTen }}</td>
                            <td data-column="phone">{{ $customer->SoDienThoai ?: '—' }}</td>
                            <td data-column="email">{{ $customer->Email ?: '—' }}</td>
                            <td data-column="created">{{ $customer->created }}</td>
                            <td data-column="status">
                                @if($isActive)
                                    <span class="status-badge active-badge">{{ $customer->statusLabel }}</span>
                                @else
                                    <span class="status-badge danger-badge">{{ $customer->statusLabel }}</span>
                                @endif
                            </td>

                            <td data-column="action">
                                <div class="action-buttons">
                                    <button type="button" class="icon-button" title="Xem chi tiết" onclick="openCustomerDetail(this)">
                                        <x-icon name="eye" :size="14" />
                                    </button>

                                    <button type="button" class="icon-button" title="Chỉnh sửa" onclick="openCustomerEdit(this)">
                                        <x-icon name="pencil" :size="13" />
                                    </button>

                                    <div class="more-wrapper">
                                        <button type="button" class="icon-button" title="Thao tác khác" onclick="toggleMore(this)">
                                            <x-icon name="more" :size="14" />
                                        </button>

                                        <div class="more-menu">
                                            <button type="button" onclick="openCustomerStatusModal(this)">
                                                {{ $isActive ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}
                                            </button>
                                            <button type="button" class="more-menu-danger" onclick="openCustomerDeleteModal(this)">
                                                Xóa khách hàng
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-row">Không tìm thấy khách hàng phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PHÂN TRANG --}}
        <div class="table-footer">
            <span>Hiển thị {{ $customers->firstItem() ?? 0 }}–{{ $customers->lastItem() ?? 0 }} / {{ $customers->total() }} khách hàng</span>

            <div class="pagination">
                @if($customers->onFirstPage())
                    <span class="page-btn disabled"><x-icon name="chevron-left" :size="13" /></span>
                @else
                    <a href="{{ $customers->previousPageUrl() }}" class="page-btn"><x-icon name="chevron-left" :size="13" /></a>
                @endif

                @foreach($customers->getUrlRange(1, $customers->lastPage()) as $page => $url)
                    <a href="{{ $url }}" class="page-btn {{ $customers->currentPage() == $page ? 'current' : '' }}">{{ $page }}</a>
                @endforeach

                @if($customers->hasMorePages())
                    <a href="{{ $customers->nextPageUrl() }}" class="page-btn"><x-icon name="chevron-right" :size="13" /></a>
                @else
                    <span class="page-btn disabled"><x-icon name="chevron-right" :size="13" /></span>
                @endif
            </div>
        </div>
    </section>

    <div class="bottom-warning">
        <x-icon name="info" :size="12" /> Thông tin khách hàng được bảo mật. Chỉ quản trị viên có quyền mới được chỉnh sửa, khóa hoặc mở khóa tài khoản.
    </div>
</div>


{{-- POPUP SỬA --}}
<div class="modal-backdrop" id="customerModal" role="dialog" aria-modal="true" aria-labelledby="customerModalTitle">
    <div class="modal-box modal-form">

        <div class="modal-header">
            <h2 id="customerModalTitle">Sửa khách hàng</h2>
            <button type="button" class="modal-close" onclick="closeModal('customerModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <form id="customerForm" method="POST" data-base-url="{{ url('/admin/khach-hang') }}">
            @csrf
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" id="customerEditId" name="_edit_id" value="">
            <input type="hidden" id="customerEditCode" name="_edit_code" value="">

            <div class="modal-body">
                <div class="supplier-grid">

                    <div class="form-group f-full">
                        <label for="customerName">Họ và tên <span class="req">*</span></label>
                        <input type="text" name="HoTen" id="customerName" required maxlength="100" placeholder="Nhập họ và tên">
                        @error('HoTen')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group">
                        <label for="customerPhone">Số điện thoại</label>
                        <input type="text" name="SoDienThoai" id="customerPhone" maxlength="16" placeholder="Nhập số điện thoại">
                        @error('SoDienThoai')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group">
                        <label for="customerEmail">Email</label>
                        <input type="email" name="Email" id="customerEmail" maxlength="150" placeholder="Nhập email">
                        @error('Email')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group">
                        <label for="customerBirth">Ngày sinh</label>
                        <input type="date" name="NgaySinh" id="customerBirth" max="{{ now()->format('Y-m-d') }}">
                        @error('NgaySinh')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group">
                        <label for="customerGender">Giới tính</label>
                        <select name="GioiTinh" id="customerGender">
                            <option value="">Chưa cập nhật</option>
                            <option value="Nam">Nam</option>
                            <option value="Nữ">Nữ</option>
                            <option value="Khác">Khác</option>
                        </select>
                        @error('GioiTinh')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group">
                        <label for="customerNationality">Quốc tịch</label>
                        <input type="text" name="QuocTich" id="customerNationality" maxlength="50" placeholder="Nhập quốc tịch">
                        @error('QuocTich')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group">
                        <label for="customerStatus">Trạng thái</label>
                        <select name="TrangThai" id="customerStatus">
                            <option value="Active">Đang hoạt động</option>
                            <option value="Suspended">Đã khóa</option>
                        </select>
                        @error('TrangThai')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-light" onclick="closeModal('customerModal')">Hủy</button>
                <button type="submit" class="btn-primary" id="customerSubmitBtn">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>


{{-- POPUP CHI TIẾT --}}
<div class="modal-backdrop" id="customerDetailModal" role="dialog" aria-modal="true" aria-labelledby="customerDetailTitle">
    <div class="modal-box modal-detail">
        <div class="modal-header">
            <h2 id="customerDetailTitle">Chi tiết khách hàng <span id="cdCode"></span></h2>
            <button type="button" class="modal-close" onclick="closeModal('customerDetailModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <div class="modal-body">
            <div class="detail-content">
                <div class="detail-row"><span>Họ và tên</span><strong id="cdName"></strong></div>
                <div class="detail-row"><span>Số điện thoại</span><strong id="cdPhone"></strong></div>
                <div class="detail-row"><span>Email</span><strong id="cdEmail"></strong></div>
                <div class="detail-row"><span>Ngày sinh</span><strong id="cdBirth"></strong></div>
                <div class="detail-row"><span>Giới tính</span><strong id="cdGender"></strong></div>
                <div class="detail-row"><span>Quốc tịch</span><strong id="cdNationality"></strong></div>
                <div class="detail-row"><span>Ngày đăng ký</span><strong id="cdCreated"></strong></div>
                <div class="detail-row"><span>Số đơn đặt dịch vụ</span><strong id="cdOrders"></strong></div>
                <div class="detail-row"><span>Trạng thái</span><div id="cdStatus"></div></div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-primary" onclick="editCustomerFromDetail()">Sửa</button>
        </div>
    </div>
</div>


{{-- POPUP XÁC NHẬN KHÓA / MỞ KHÓA --}}
<div class="modal-backdrop" id="customerStatusModal" role="dialog" aria-modal="true" aria-labelledby="customerStatusTitle">
    <div class="modal-box modal-confirm">
        <div class="modal-header">
            <h2 id="customerStatusTitle">Xác nhận đổi trạng thái</h2>
            <button type="button" class="modal-close" onclick="closeModal('customerStatusModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <form id="customerStatusForm" method="POST" data-base-url="{{ url('/admin/khach-hang') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="toggle_status_only" value="1">
            <input type="hidden" name="TrangThai" id="customerStatusValue">

            <div class="modal-body">
                <p class="confirm-text" id="customerStatusMessage"></p>
                <div class="confirm-hint" id="customerStatusHint"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-light" onclick="closeModal('customerStatusModal')">Quay lại</button>
                <button type="submit" class="btn-primary" id="customerStatusSubmit">Xác nhận</button>
            </div>
        </form>
    </div>
</div>


{{-- POPUP XÓA --}}
<div class="modal-backdrop" id="customerDeleteModal" role="dialog" aria-modal="true" aria-labelledby="customerDeleteTitle">
    <div class="modal-box modal-confirm">
        <div class="modal-header">
            <h2 id="customerDeleteTitle">Xác nhận xóa</h2>
            <button type="button" class="modal-close" onclick="closeModal('customerDeleteModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <form id="customerDeleteForm" method="POST" data-base-url="{{ url('/admin/khach-hang') }}">
            @csrf
            @method('DELETE')

            <div class="modal-body">
                <p class="confirm-text">Bạn có chắc muốn xóa khách hàng <span id="customerDeleteCode"></span>?</p>
                <div class="confirm-hint">Thao tác này không thể hoàn tác. Khách hàng đã có đơn đặt dịch vụ sẽ không xóa được, hãy khóa tài khoản thay thế.</div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-light" onclick="closeModal('customerDeleteModal')">Quay lại</button>
                <button type="submit" class="btn-danger">Xóa</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    window.TABLE_CONFIG = {
        tableId: 'customerTable',
        columnLabels: {
            code: 'Mã khách hàng',
            name: 'Họ và tên',
            phone: 'Số điện thoại',
            email: 'Email',
            created: 'Ngày đăng ký',
            status: 'Trạng thái'
        },
        exportFileName: 'danh-sach-khach-hang.xlsx',
        exportSheetName: 'Khách hàng',
        exportTitle: 'Danh sách khách hàng',
        exportUnit: 'khách hàng',
        exportSuccessText: 'Đã thực hiện: Xuất danh sách khách hàng.'
    };
</script>
<script src="{{ asset('js/khach-hang.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const successMessage = @json(session('success'));
        const errorMessage = @json(session('error'));
        const validationError = @json($errors->first());
        const hasErrors = @json($errors->any());
        const oldCustomerForm = @json($oldCustomerForm);

        if (successMessage) showToast(successMessage);
        if (errorMessage) showToast(errorMessage, 'error');
        if (validationError) showToast(validationError, 'error');
        if (hasErrors && oldCustomerForm.id) reopenCustomerModalFromOld(oldCustomerForm);
    });
</script>
@endpush

@include('partials.import', ['module' => 'admin.khach-hang', 'noun' => 'khách hàng'])
@endsection

