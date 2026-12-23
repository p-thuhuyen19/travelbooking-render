@extends('layouts.admin-management')

@section('title', 'Quản lý nhà cung cấp')

@section('content')

@php
    $statusFilter = request('status');
    $hasStatus = $statusFilter !== null && $statusFilter !== '';
    $tabIcons = ['Bus' => 'bus', 'Train' => 'train', 'Flight' => 'plane', 'Taxi' => 'car', 'Hotel' => 'building'];
    $keepQuery = request()->except('page');

    $oldSupplierForm = [
        'mode' => old('_form_mode', 'create'),
        'id' => old('_edit_id', ''),
        'code' => old('_edit_code', ''),
        'name' => old('TenNhaCungCap', ''),
        'phone' => old('SoDienThoai', ''),
        'locationId' => old('MaDiaPhuong', ''),
        'status' => old('HoatDong', '1'),
        'services' => old('services', []),
    ];

    $columnOptions = [
        ['code', 'Mã NCC', true],
        ['name', 'Tên nhà cung cấp', false],
        ['phone', 'Liên hệ', false],
        ['service', 'Loại dịch vụ', false],
        ['location', 'Tỉnh / Thành phố', false],
        ['status', 'Trạng thái', false],
        ['action', 'Thao tác', true],
    ];
@endphp

<div class="page-banner">
    <div class="banner-content">
        <h1>Quản lý nhà cung cấp</h1>
        <p>Quản lý đối tác cung cấp dịch vụ và thông tin liên hệ.</p>
    </div>

    {{-- TAB DỊCH VỤ --}}
    <div class="service-tabs">
        <a href="{{ route('admin.nha-cung-cap.index', array_diff_key($keepQuery, ['service' => 1])) }}"
           class="service-tab {{ !request('service') ? 'selected' : '' }}">
            <x-icon name="grid" :size="16" /> Tất cả
        </a>

        @foreach($serviceNames as $key => $name)
            <a href="{{ route('admin.nha-cung-cap.index', array_merge($keepQuery, ['service' => $key])) }}"
               class="service-tab {{ request('service') == $key ? 'selected' : '' }}">
                <x-icon :name="$tabIcons[$key] ?? 'grid'" :size="16" /> {{ $name }}
            </a>
        @endforeach
    </div>
</div>

<div class="page-container">

    {{-- THỐNG KÊ --}}
    <div class="stats-grid">
        <a href="{{ route('admin.nha-cung-cap.index', array_diff_key($keepQuery, ['status' => 1])) }}"
           class="stat-card stat-all {{ !$hasStatus ? 'is-selected' : '' }}">
            <span class="stat-icon"><x-icon name="grid" :size="16" /></span>
            <span>Tất cả</span>
            <strong>{{ $total }}</strong>
        </a>

        <a href="{{ route('admin.nha-cung-cap.index', array_merge($keepQuery, ['status' => 1])) }}"
           class="stat-card stat-active {{ $hasStatus && $statusFilter == '1' ? 'is-selected' : '' }}">
            <span class="stat-icon"><x-icon name="check-circle" :size="16" /></span>
            <span>Đang hoạt động</span>
            <strong>{{ $active }}</strong>
        </a>

        <a href="{{ route('admin.nha-cung-cap.index', array_merge($keepQuery, ['status' => 0])) }}"
           class="stat-card stat-inactive {{ $hasStatus && $statusFilter == '0' ? 'is-selected' : '' }}">
            <span class="stat-icon"><x-icon name="pause-circle" :size="16" /></span>
            <span>Tạm ngưng</span>
            <strong>{{ $inactive }}</strong>
        </a>

        <button type="button" class="btn-primary add-button" onclick="openAddModal()">
            <x-icon name="plus" :size="14" /> Thêm nhà cung cấp
        </button>
    </div>

    {{-- TÌM KIẾM VÀ LỌC --}}
    <form method="GET" action="{{ route('admin.nha-cung-cap.index') }}" class="filter-panel">
        @if($hasStatus)
            <input type="hidden" name="status" value="{{ $statusFilter }}">
        @endif

        <div class="filter-field">
            <label for="filterSearch">Tìm nhà cung cấp</label>
            <div class="input-icon">
                <x-icon name="search" :size="14" />
                <input type="text" id="filterSearch" name="search" value="{{ request('search') }}" placeholder="Mã, tên...">
            </div>
        </div>

        <div class="filter-field">
            <label for="filterService">Loại dịch vụ</label>
            <select name="service" id="filterService">
                <option value="">Tất cả</option>
                @foreach($serviceNames as $key => $name)
                    <option value="{{ $key }}" @selected(request('service') == $key)>{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="filter-field">
            <label for="filterLocation">Tỉnh / Thành phố</label>
            <select name="location" id="filterLocation">
                <option value="">Tất cả</option>
                @foreach($locations as $location)
                    <option value="{{ $location->MaDiaPhuong }}" @selected(request('location') == $location->MaDiaPhuong)>
                        {{ $location->TenDiaPhuong }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-field filter-buttons">
            <button class="btn-primary" type="submit"><x-icon name="filter" :size="13" /> Lọc</button>
            <a href="{{ route('admin.nha-cung-cap.index') }}" class="btn-light"><x-icon name="reset" :size="13" /> Đặt lại</a>
        </div>
    </form>

    {{-- BẢNG --}}
    <section class="table-panel">

        <div class="table-heading">
            <strong>{{ $suppliers->total() }} nhà cung cấp phù hợp</strong>

            <div class="table-tools">
                <div class="popover-wrapper"><button type="button" class="btn-light" data-import-open><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 15V3m-4 4 4-4 4 4M4 15v5h16v-5"/></svg> Nhập từ Excel</button></div>

                {{-- XUẤT DANH SÁCH --}}
                <div class="popover-wrapper">
                    <button type="button" class="btn-light" onclick="toggleMenuPanel('exportPanel')">
                        <x-icon name="download" :size="13" /> Xuất danh sách
                    </button>

                    <div class="popover popover-export" id="exportPanel"
                         data-url="{{ route('admin.nha-cung-cap.export') }}">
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

                        <p class="popover-hint">Chỉ có thể ẩn hoặc hiện cột thứ hai.</p>
                    </div>
                </div>

            </div>
        </div>

        <div class="table-responsive">
            <table class="supplier-table" id="supplierTable">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll" aria-label="Chọn tất cả"></th>
                        <th data-column="code">Mã NCC</th>
                        <th data-column="name">Tên nhà cung cấp</th>
                        <th data-column="phone">Liên hệ</th>
                        <th data-column="service">Loại dịch vụ</th>
                        <th data-column="location">Tỉnh / Thành phố</th>
                        <th data-column="status">Trạng thái</th>
                        <th data-column="action">Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($suppliers as $supplier)
                        <tr data-id="{{ $supplier->MaNhaCungCap }}"
                            data-code="{{ $supplier->KyHieuNhaCungCap }}"
                            data-name="{{ $supplier->TenNhaCungCap }}"
                            data-phone="{{ $supplier->SoDienThoai }}"
                            data-location="{{ $supplier->TenDiaPhuong ?? '' }}"
                            data-location-id="{{ $supplier->MaDiaPhuong }}"
                            data-services="{{ implode(',', $supplier->services) }}"
                            data-status="{{ $supplier->HoatDong }}">

                            <td><input type="checkbox" class="row-checkbox" value="{{ $supplier->MaNhaCungCap }}"></td>

                            <td data-column="code"><a href="#" class="supplier-code" onclick="openDetailModal(this); return false;">{{ $supplier->KyHieuNhaCungCap }}</a></td>
                            <td data-column="name">{{ $supplier->TenNhaCungCap }}</td>
                            <td data-column="phone">{{ $supplier->SoDienThoai }}</td>
                            <td data-column="service">
                                {{ collect($supplier->services)->map(fn ($s) => $serviceNames[$s] ?? $s)->implode(', ') ?: '—' }}
                            </td>
                            <td data-column="location">{{ $supplier->TenDiaPhuong ?? '—' }}</td>
                            <td data-column="status">
                                @if($supplier->HoatDong)
                                    <span class="status-badge active-badge">Đang hoạt động</span>
                                @else
                                    <span class="status-badge inactive-badge">Tạm ngưng</span>
                                @endif
                            </td>

                            <td data-column="action">
                                <div class="action-buttons">
                                    <button type="button" class="icon-button" title="Xem chi tiết" onclick="openDetailModal(this)">
                                        <x-icon name="eye" :size="14" />
                                    </button>

                                    <button type="button" class="icon-button" title="Chỉnh sửa" onclick="openEditModal(this)">
                                        <x-icon name="pencil" :size="13" />
                                    </button>

                                    <div class="more-wrapper">
                                        <button type="button" class="icon-button" title="Thao tác khác" onclick="toggleMore(this)">
                                            <x-icon name="more" :size="14" />
                                        </button>

                                        <div class="more-menu">
                                            <button type="button" onclick="openStatusModal(this)">
                                                {{ $supplier->HoatDong ? 'Tạm ngưng nhà cung cấp' : 'Kích hoạt lại nhà cung cấp' }}
                                            </button>
                                            <button type="button" class="more-menu-danger" onclick="openDeleteModal(this)">
                                                Xóa nhà cung cấp
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-row">Không tìm thấy nhà cung cấp phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PHÂN TRANG --}}
        <div class="table-footer">
            <span>Hiển thị {{ $suppliers->firstItem() ?? 0 }}–{{ $suppliers->lastItem() ?? 0 }} / {{ $suppliers->total() }} nhà cung cấp</span>

            <div class="pagination">
                @if($suppliers->onFirstPage())
                    <span class="page-btn disabled"><x-icon name="chevron-left" :size="13" /></span>
                @else
                    <a href="{{ $suppliers->previousPageUrl() }}" class="page-btn"><x-icon name="chevron-left" :size="13" /></a>
                @endif

                @foreach($suppliers->getUrlRange(1, $suppliers->lastPage()) as $page => $url)
                    <a href="{{ $url }}" class="page-btn {{ $suppliers->currentPage() == $page ? 'current' : '' }}">{{ $page }}</a>
                @endforeach

                @if($suppliers->hasMorePages())
                    <a href="{{ $suppliers->nextPageUrl() }}" class="page-btn"><x-icon name="chevron-right" :size="13" /></a>
                @else
                    <span class="page-btn disabled"><x-icon name="chevron-right" :size="13" /></span>
                @endif
            </div>
        </div>
    </section>

    <div class="bottom-warning">
        <x-icon name="info" :size="12" /> Nhà cung cấp tạm ngưng sẽ không được mở bán dịch vụ mới.
    </div>
</div>


{{-- POPUP THÊM / SỬA --}}
<div class="modal-backdrop" id="supplierModal" role="dialog" aria-modal="true" aria-labelledby="supplierModalTitle">
    <div class="modal-box supplier-modal" id="supplierModalBox" data-mode="create">

        <div class="modal-header">
            <div>
                <div class="modal-title-row">
                    <span class="modal-title-icon create-only"><x-icon name="building" :size="18" /></span>
                    <h2 id="supplierModalTitle">Thêm nhà cung cấp</h2>
                </div>
                <p class="create-only" id="supplierModalSubtitle">
                    Tạo mới nhà cung cấp dịch vụ. Thông tin có dấu <span class="req">*</span> là bắt buộc.
                </p>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('supplierModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <form id="supplierForm" method="POST"
              data-base-url="{{ url('/admin/nha-cung-cap') }}"
              data-next-code="{{ $nextCode }}">
            @csrf
            <input type="hidden" id="formMethod" name="_method" value="POST">
            <input type="hidden" id="formMode" name="_form_mode" value="create">
            <input type="hidden" id="formEditId" name="_edit_id" value="">
            <input type="hidden" id="formEditCode" name="_edit_code" value="">

            <div class="modal-body">
                <div class="supplier-grid">

                    <div class="form-section-title create-only">Thông tin nhà cung cấp</div>

                    <div class="form-group f-code create-only">
                        <label for="formCode">Mã NCC</label>
                        <input type="text" id="formCode" readonly tabindex="-1">
                    </div>

                    <div class="form-group f-name">
                        <label for="formName">Tên nhà cung cấp <span class="req">*</span></label>
                        <input type="text" name="TenNhaCungCap" id="formName" required maxlength="150" placeholder="Nhập tên nhà cung cấp">
                        @error('TenNhaCungCap')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-section-title create-only">Liên hệ</div>

                    <div class="form-group f-phone">
                        <label for="formPhone"><span id="phoneLabelText">Liên hệ</span> <span class="req">*</span></label>
                        <input type="text" name="SoDienThoai" id="formPhone" required maxlength="16" placeholder="Nhập số điện thoại liên hệ">
                        @error('SoDienThoai')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-section-title create-only">Dịch vụ &amp; khu vực hoạt động</div>

                    <div class="form-group f-service">
                        <label>Loại dịch vụ <span class="req">*</span></label>

                        <div class="multi-select" id="serviceSelect">
                            <button type="button" class="multi-trigger" onclick="toggleServicePanel()">
                                <span id="serviceSummary" class="placeholder">Chọn loại dịch vụ</span>
                                <x-icon name="chevron-down" :size="14" />
                            </button>

                            <div class="multi-panel">
                                @foreach($serviceNames as $key => $name)
                                    <label>
                                        <input type="checkbox" name="services[]" value="{{ $key }}">
                                        <span>{{ $name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <small class="field-error" id="servicesError" style="display:none;"></small>
                        @error('services')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group f-location">
                        <label for="formLocation"><span id="locationLabelText">Khu vực</span> <span class="req">*</span></label>
                        <select name="MaDiaPhuong" id="formLocation" required>
                            <option value="">Chọn tỉnh/thành phố</option>
                            @foreach($locations as $location)
                                <option value="{{ $location->MaDiaPhuong }}">{{ $location->TenDiaPhuong }}</option>
                            @endforeach
                        </select>
                        @error('MaDiaPhuong')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group f-status edit-only" id="editStatusGroup">
                        <label for="formStatus">Trạng thái</label>
                        <select name="HoatDong" id="formStatus">
                            <option value="1">Đang hoạt động</option>
                            <option value="0">Tạm ngưng</option>
                        </select>
                    </div>

                    <div class="form-note f-full create-only">
                        <strong>Lưu ý</strong>
                        <span id="supplierModalNote">Kiểm tra thông tin nhà cung cấp trước khi tạo mới.</span>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-light" onclick="closeModal('supplierModal')">Hủy</button>
                <button type="submit" class="btn-primary" id="submitSupplier">Tạo mới</button>
            </div>
        </form>
    </div>
</div>


{{-- POPUP CHI TIẾT --}}
<div class="modal-backdrop" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="detailModalTitle">
    <div class="modal-box modal-detail">
        <div class="modal-header">
            <h2 id="detailModalTitle">Chi tiết nhà cung cấp <span id="detailCode"></span></h2>
            <button type="button" class="modal-close" onclick="closeModal('detailModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <div class="modal-body">
            <div class="detail-content">
                <div class="detail-row"><span>Tên nhà cung cấp</span><strong id="detailName"></strong></div>
                <div class="detail-row"><span>Liên hệ</span><strong id="detailPhone"></strong></div>
                <div class="detail-row"><span>Loại dịch vụ</span><div id="detailService" class="detail-badges"></div></div>
                <div class="detail-row"><span>Tỉnh / Thành phố</span><strong id="detailLocation"></strong></div>
                <div class="detail-row"><span>Trạng thái</span><div id="detailStatus"></div></div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-primary" onclick="editFromDetail()">Sửa</button>
        </div>
    </div>
</div>


{{-- POPUP XÁC NHẬN ĐỔI TRẠNG THÁI --}}
<div class="modal-backdrop" id="statusModal" role="dialog" aria-modal="true" aria-labelledby="statusModalTitle">
    <div class="modal-box modal-confirm">
        <div class="modal-header">
            <h2 id="statusModalTitle">Xác nhận đổi trạng thái</h2>
            <button type="button" class="modal-close" onclick="closeModal('statusModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <form id="statusForm" method="POST" data-base-url="{{ url('/admin/nha-cung-cap') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="toggle_status_only" value="1">
            <input type="hidden" name="HoatDong" id="statusFormValue">

            <div class="modal-body">
                <p class="confirm-text" id="statusModalMessage"></p>
                <div class="confirm-hint" id="statusModalHint"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-light" onclick="closeModal('statusModal')">Quay lại</button>
                <button type="submit" class="btn-primary" id="statusSubmitBtn">Xác nhận</button>
            </div>
        </form>
    </div>
</div>


{{-- POPUP XÓA --}}
<div class="modal-backdrop" id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="modal-box modal-confirm">
        <div class="modal-header">
            <h2 id="deleteModalTitle">Xác nhận xóa</h2>
            <button type="button" class="modal-close" onclick="closeModal('deleteModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <form id="deleteForm" method="POST" data-base-url="{{ url('/admin/nha-cung-cap') }}">
            @csrf
            @method('DELETE')

            <div class="modal-body">
                <p class="confirm-text">Bạn có chắc muốn xóa nhà cung cấp <span id="deleteCode"></span>?</p>
                <div class="confirm-hint">Thao tác này không thể hoàn tác.</div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-light" onclick="closeModal('deleteModal')">Quay lại</button>
                <button type="submit" class="btn-danger">Xóa</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    window.SERVICE_LABELS = @json($serviceNames);

    document.addEventListener('DOMContentLoaded', function () {
        const successMessage = @json(session('success'));
        const errorMessage = @json(session('error'));
        const validationError = @json($errors->first());
        const hasErrors = @json($errors->any());
        const oldSupplierForm = @json($oldSupplierForm);

        if (successMessage) showToast(successMessage);
        if (errorMessage) showToast(errorMessage, 'error');
        if (validationError) showToast(validationError, 'error');
        if (hasErrors) reopenSupplierModalFromOld(oldSupplierForm);
    });
</script>
@endpush

@include('partials.import', ['module' => 'admin.nha-cung-cap', 'noun' => 'nhà cung cấp'])
@endsection
