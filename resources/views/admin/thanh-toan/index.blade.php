@extends('layouts.admin-supplier')

@section('title', 'Quản lý thanh toán')

@section('content')

@php
    $group = in_array(request('group'), ['pending', 'success', 'failed'], true) ? request('group') : null;
    $tabIcons = ['Bus' => 'bus', 'Train' => 'train', 'Flight' => 'plane'];
    $keepQuery = request()->except('page');

    $columnOptions = [
        ['code', 'Mã giao dịch', true],
        ['booking', 'Mã đặt vé', false],
        ['customer', 'Khách hàng', false],
        ['service', 'Dịch vụ', false],
        ['method', 'Phương thức', false],
        ['amount', 'Số tiền', false],
        ['paid', 'Thời gian thanh toán', false],
        ['status', 'Trạng thái', false],
        ['action', 'Thao tác', true],
    ];
@endphp

<div class="page-banner">
    <div class="banner-content">
        <h1>Quản lý thanh toán</h1>
        <p>Theo dõi giao dịch và trạng thái thanh toán của khách hàng.</p>
    </div>

    {{-- TAB DỊCH VỤ --}}
    <div class="service-tabs">
        <a href="{{ route('admin.thanh-toan.index', array_diff_key($keepQuery, ['service' => 1])) }}"
           class="service-tab {{ !request('service') ? 'selected' : '' }}">
            <x-icon name="grid" :size="16" /> Tất cả
        </a>

        @foreach($serviceNames as $key => $name)
            <a href="{{ route('admin.thanh-toan.index', array_merge($keepQuery, ['service' => $key])) }}"
               class="service-tab {{ request('service') == $key ? 'selected' : '' }}">
                <x-icon :name="$tabIcons[$key] ?? 'grid'" :size="16" /> {{ $name }}
            </a>
        @endforeach
    </div>
</div>

<div class="page-container">

    {{-- THỐNG KÊ --}}
    <div class="stats-grid stats-grid-4">
        <a href="{{ route('admin.thanh-toan.index', array_diff_key($keepQuery, ['group' => 1])) }}"
           class="stat-card stat-all {{ !$group ? 'is-selected' : '' }}">
            <span class="stat-icon"><x-icon name="grid" :size="16" /></span>
            <span>Tất cả</span>
            <strong>{{ $counts['all'] }}</strong>
        </a>

        <a href="{{ route('admin.thanh-toan.index', array_merge($keepQuery, ['group' => 'pending'])) }}"
           class="stat-card stat-inactive {{ $group === 'pending' ? 'is-selected' : '' }}">
            <span class="stat-icon"><x-icon name="clock" :size="16" /></span>
            <span>Chờ thanh toán</span>
            <strong>{{ $counts['pending'] }}</strong>
        </a>

        <a href="{{ route('admin.thanh-toan.index', array_merge($keepQuery, ['group' => 'success'])) }}"
           class="stat-card stat-active {{ $group === 'success' ? 'is-selected' : '' }}">
            <span class="stat-icon"><x-icon name="check-circle" :size="16" /></span>
            <span>Thành công</span>
            <strong>{{ $counts['success'] }}</strong>
        </a>

        <a href="{{ route('admin.thanh-toan.index', array_merge($keepQuery, ['group' => 'failed'])) }}"
           class="stat-card stat-danger {{ $group === 'failed' ? 'is-selected' : '' }}">
            <span class="stat-icon"><x-icon name="x-circle" :size="16" /></span>
            <span>Thất bại / Đã hủy</span>
            <strong>{{ $counts['failed'] }}</strong>
        </a>
    </div>

    {{-- TÌM KIẾM VÀ LỌC --}}
    <form method="GET" action="{{ route('admin.thanh-toan.index') }}" class="filter-panel filter-panel-4">
        @if($group)
            <input type="hidden" name="group" value="{{ $group }}">
        @endif

        <div class="filter-field">
            <label for="filterSearch">Tìm giao dịch</label>
            <div class="input-icon">
                <x-icon name="search" :size="14" />
                <input type="text" id="filterSearch" name="search" value="{{ request('search') }}" placeholder="Mã giao dịch, mã đặt vé, tên khách...">
            </div>
        </div>

        <div class="filter-field">
            <label for="filterService">Dịch vụ</label>
            <select name="service" id="filterService">
                <option value="">Tất cả</option>
                @foreach($serviceNames as $key => $name)
                    <option value="{{ $key }}" @selected(request('service') == $key)>{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="filter-field">
            <label for="filterDate">Ngày thanh toán</label>
            <input type="date" id="filterDate" name="date" value="{{ request('date') }}">
        </div>

        <div class="filter-field">
            <label for="filterMethod">Phương thức</label>
            <select name="method" id="filterMethod">
                <option value="">Tất cả</option>
                @foreach($methodNames as $key => $name)
                    <option value="{{ $key }}" @selected(request('method') == $key)>{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="filter-field filter-buttons">
            <button class="btn-primary" type="submit"><x-icon name="filter" :size="13" /> Lọc</button>
            <a href="{{ route('admin.thanh-toan.index') }}" class="btn-light"><x-icon name="reset" :size="13" /> Đặt lại</a>
        </div>
    </form>

    {{-- BẢNG --}}
    <section class="table-panel">

        <div class="table-heading">
            <strong>{{ $payments->total() }} giao dịch</strong>

            <div class="table-tools">

                {{-- XUẤT DANH SÁCH --}}
                <div class="popover-wrapper">
                    <button type="button" class="btn-light" onclick="toggleMenuPanel('exportPanel')">
                        <x-icon name="download" :size="13" /> Xuất danh sách
                    </button>

                    <div class="popover popover-export" id="exportPanel"
                         data-url="{{ route('admin.thanh-toan.export') }}">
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
                            <span id="columnSummary">Hiển thị 8 /8 cột</span>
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

                        <p class="popover-hint">Cột Mã giao dịch và Thao tác luôn hiển thị.</p>
                    </div>
                </div>

            </div>
        </div>

        <div class="table-responsive">
            <table class="supplier-table" id="paymentTable">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll" aria-label="Chọn tất cả"></th>
                        <th data-column="code">Mã giao dịch</th>
                        <th data-column="booking">Mã đặt vé</th>
                        <th data-column="customer">Khách hàng</th>
                        <th data-column="service">Dịch vụ</th>
                        <th data-column="method">Phương thức</th>
                        <th data-column="amount" class="col-amount">Số tiền</th>
                        <th data-column="paid">Thời gian thanh toán</th>
                        <th data-column="status">Trạng thái</th>
                        <th data-column="action">Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($payments as $payment)
                        <tr data-id="{{ $payment->MaThanhToan }}"
                            data-code="{{ $payment->code }}"
                            data-booking="{{ $payment->booking }}"
                            data-lookup="{{ $payment->MaTraCuu }}"
                            data-customer="{{ $payment->TenLienHe }}"
                            data-email="{{ $payment->EmailLienHe }}"
                            data-phone="{{ $payment->DienThoaiLienHe }}"
                            data-service="{{ $payment->serviceLabel }}"
                            data-method="{{ $payment->methodName }}"
                            data-gateway="{{ $payment->CongThanhToan }}"
                            data-txn="{{ $payment->MaGiaoDich }}"
                            data-amount="{{ $payment->amountText }}"
                            data-created="{{ $payment->createdAt }}"
                            data-paid="{{ $payment->paidAt }}"
                            data-refunded="{{ $payment->refundedAt }}"
                            data-refund-txn="{{ $payment->MaGiaoDichHoanTien }}"
                            data-status="{{ $payment->TrangThai }}"
                            data-status-label="{{ $payment->statusLabel }}"
                            data-badge="{{ $payment->badge }}"
                            data-order-status="{{ $payment->orderStatusLabel }}">

                            <td><input type="checkbox" class="row-checkbox" value="{{ $payment->MaThanhToan }}"></td>

                            <td data-column="code"><a href="#" class="supplier-code" onclick="openPaymentDetail(this); return false;">{{ $payment->code }}</a></td>
                            <td data-column="booking"><strong>{{ $payment->booking }}</strong></td>
                            <td data-column="customer">{{ $payment->TenLienHe }}</td>
                            <td data-column="service">{{ $payment->serviceLabel }}</td>
                            <td data-column="method">{{ $payment->methodLabel }}</td>
                            <td data-column="amount" class="amount-cell">{{ $payment->amountText }}</td>
                            <td data-column="paid">{{ $payment->paidAt }}</td>
                            <td data-column="status">
                                <span class="status-badge {{ $payment->badge }}">{{ $payment->statusLabel }}</span>
                            </td>

                            <td data-column="action">
                                <div class="action-buttons">
                                    <button type="button" class="icon-button" title="Xem chi tiết" onclick="openPaymentDetail(this)">
                                        <x-icon name="eye" :size="14" />
                                    </button>

                                    @if(count($payment->actions))
                                        <div class="more-wrapper">
                                            <button type="button" class="icon-button" title="Thao tác khác" onclick="toggleMore(this)">
                                                <x-icon name="more" :size="14" />
                                            </button>

                                            <div class="more-menu">
                                                @foreach($payment->actions as $actionKey)
                                                    <button type="button"
                                                            class="{{ in_array($actionKey, ['fail', 'expire'], true) ? 'more-menu-danger' : '' }}"
                                                            onclick="openPaymentAction(this, '{{ $actionKey }}')">
                                                        {{ $actionLabels[$actionKey] }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="empty-row">Không tìm thấy giao dịch phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PHÂN TRANG --}}
        <div class="table-footer">
            <span>Hiển thị {{ $payments->firstItem() ?? 0 }}–{{ $payments->lastItem() ?? 0 }} / {{ $payments->total() }} giao dịch</span>

            <div class="pagination">
                @if($payments->onFirstPage())
                    <span class="page-btn disabled"><x-icon name="chevron-left" :size="13" /></span>
                @else
                    <a href="{{ $payments->previousPageUrl() }}" class="page-btn"><x-icon name="chevron-left" :size="13" /></a>
                @endif

                @foreach($payments->getUrlRange(1, $payments->lastPage()) as $page => $url)
                    <a href="{{ $url }}" class="page-btn {{ $payments->currentPage() == $page ? 'current' : '' }}">{{ $page }}</a>
                @endforeach

                @if($payments->hasMorePages())
                    <a href="{{ $payments->nextPageUrl() }}" class="page-btn"><x-icon name="chevron-right" :size="13" /></a>
                @else
                    <span class="page-btn disabled"><x-icon name="chevron-right" :size="13" /></span>
                @endif
            </div>
        </div>
    </section>

    <div class="bottom-warning">
        <x-icon name="info" :size="12" /> Giao dịch hiển thị theo thời gian đặt vé và được cập nhật trạng thái tự động.
    </div>
</div>


{{-- POPUP CHI TIẾT --}}
<div class="modal-backdrop" id="paymentDetailModal" role="dialog" aria-modal="true" aria-labelledby="paymentDetailTitle">
    <div class="modal-box modal-detail">
        <div class="modal-header">
            <h2 id="paymentDetailTitle">Chi tiết giao dịch <span id="pdCode"></span></h2>
            <button type="button" class="modal-close" onclick="closeModal('paymentDetailModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <div class="modal-body">
            <div class="detail-content">
                <div class="detail-row"><span>Mã đặt vé</span><strong id="pdBooking"></strong></div>
                <div class="detail-row"><span>Mã tra cứu</span><strong id="pdLookup"></strong></div>
                <div class="detail-row"><span>Khách hàng</span><strong id="pdCustomer"></strong></div>
                <div class="detail-row"><span>Số điện thoại</span><strong id="pdPhone"></strong></div>
                <div class="detail-row"><span>Email</span><strong id="pdEmail"></strong></div>
                <div class="detail-row"><span>Dịch vụ</span><strong id="pdService"></strong></div>
                <div class="detail-row"><span>Phương thức</span><strong id="pdMethod"></strong></div>
                <div class="detail-row"><span>Cổng thanh toán</span><strong id="pdGateway"></strong></div>
                <div class="detail-row"><span>Mã giao dịch cổng</span><strong id="pdTxn"></strong></div>
                <div class="detail-row"><span>Số tiền</span><strong id="pdAmount"></strong></div>
                <div class="detail-row"><span>Thời gian tạo</span><strong id="pdCreated"></strong></div>
                <div class="detail-row"><span>Thời gian thanh toán</span><strong id="pdPaid"></strong></div>
                <div class="detail-row" data-refund-row><span>Thời gian hoàn tiền</span><strong id="pdRefunded"></strong></div>
                <div class="detail-row" data-refund-row><span>Mã giao dịch hoàn tiền</span><strong id="pdRefundTxn"></strong></div>
                <div class="detail-row"><span>Trạng thái giao dịch</span><div id="pdStatus"></div></div>
                <div class="detail-row"><span>Trạng thái đơn đặt</span><strong id="pdOrderStatus"></strong></div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-light" onclick="closeModal('paymentDetailModal')">Đóng</button>
        </div>
    </div>
</div>


{{-- POPUP XÁC NHẬN THAO TÁC --}}
<div class="modal-backdrop" id="paymentActionModal" role="dialog" aria-modal="true" aria-labelledby="paymentActionTitle">
    <div class="modal-box modal-confirm">
        <div class="modal-header">
            <h2 id="paymentActionTitle">Xác nhận thao tác</h2>
            <button type="button" class="modal-close" onclick="closeModal('paymentActionModal')" aria-label="Đóng">
                <x-icon name="x" :size="14" />
            </button>
        </div>

        <form id="paymentActionForm" method="POST" data-base-url="{{ url('/admin/thanh-toan') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="action" id="paymentActionValue">

            <div class="modal-body">
                <p class="confirm-text" id="paymentActionMessage"></p>

                <div class="form-group" id="refundCodeGroup" style="display:none;">
                    <label for="refundCode">Mã giao dịch hoàn tiền (không bắt buộc)</label>
                    <input type="text" name="MaGiaoDichHoanTien" id="refundCode" maxlength="100" placeholder="Nhập mã từ cổng thanh toán">
                </div>

                <div class="confirm-hint" id="paymentActionHint"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-light" onclick="closeModal('paymentActionModal')">Quay lại</button>
                <button type="submit" class="btn-primary" id="paymentActionSubmit">Xác nhận</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    window.TABLE_CONFIG = {
        tableId: 'paymentTable',
        columnLabels: {
            code: 'Mã giao dịch',
            booking: 'Mã đặt vé',
            customer: 'Khách hàng',
            service: 'Dịch vụ',
            method: 'Phương thức',
            amount: 'Số tiền',
            paid: 'Thời gian thanh toán',
            status: 'Trạng thái'
        },
        exportFileName: 'danh-sach-thanh-toan.xlsx',
        exportSheetName: 'Thanh toán',
        exportTitle: 'Danh sách giao dịch thanh toán',
        exportUnit: 'giao dịch',
        exportSuccessText: 'Đã thực hiện: Xuất danh sách thanh toán.'
    };
</script>
<script src="{{ asset('js/admin-thanh-toan.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const successMessage = @json(session('success'));
        const errorMessage = @json(session('error'));
        const validationError = @json($errors->first());

        if (successMessage) showToast(successMessage);
        if (errorMessage) showToast(errorMessage, 'error');
        if (validationError) showToast(validationError, 'error');
    });
</script>
@endpush

@endsection
