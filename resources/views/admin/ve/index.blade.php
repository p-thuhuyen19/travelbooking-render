@extends('layouts.admin-management')
@section('title', 'Quản lý vé')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/quan-ly-ve.css') }}?v={{ filemtime(public_path('css/quan-ly-ve.css')) }}">
@endpush

@section('content')
@php
    $keep = request()->except('page');
    $link = fn ($key, $value = null) => route('admin.ve.index', $value === null
        ? array_diff_key($keep, [$key => 1]) : array_merge($keep, [$key => $value]));
    $tabIcons = ['Bus' => 'bus', 'Train' => 'train', 'Flight' => 'plane'];
    $cards = ['pending' => ['stat-inactive', 'clock'], 'issued' => ['stat-issued', 'ticket'],
              'used' => ['stat-active', 'check-circle'], 'cancelled' => ['stat-danger', 'x-circle']];
    $badges = ['pending' => 'inactive-badge', 'issued' => 'issued-badge', 'used' => 'active-badge', 'cancelled' => 'danger-badge'];
    $columns = ['code' => 'Mã vé', 'order' => 'Mã đơn', 'passenger' => 'Hành khách', 'service' => 'Dịch vụ',
                'trip' => 'Hành trình', 'seat' => 'Ghế', 'time' => 'Khởi hành', 'status' => 'Trạng thái'];
@endphp

<div class="page-banner page-banner-ve">
    <div class="banner-content">
        <h1>Quản lý vé</h1>
        <p>Tra cứu vé và theo dõi trạng thái sử dụng vé của hành khách.</p>
    </div>
    <div class="service-tabs">
        <a href="{{ $link('service') }}" class="service-tab {{ !request('service') ? 'selected' : '' }}"><x-icon name="grid" :size="16" /> Tất cả</a>
        @foreach($services as $key => $name)
            <a href="{{ $link('service', $key) }}" class="service-tab {{ request('service') === $key ? 'selected' : '' }}"><x-icon :name="$tabIcons[$key]" :size="16" /> {{ $name }}</a>
        @endforeach
    </div>
</div>

<div class="page-container ticket-management">
    <div class="stats-grid stats-grid-5">
        <a href="{{ $link('status') }}" class="stat-card stat-all {{ !request('status') ? 'is-selected' : '' }}">
            <span class="stat-icon"><x-icon name="grid" :size="16" /></span><span>Tất cả</span><strong>{{ $counts->sum() }}</strong>
        </a>
        @foreach($cards as $key => [$class, $icon])
            <a href="{{ $link('status', $key) }}" class="stat-card {{ $class }} {{ request('status') === $key ? 'is-selected' : '' }}">
                <span class="stat-icon"><x-icon :name="$icon" :size="16" /></span><span>{{ $statuses[$key] }}</span><strong>{{ $counts[$key] ?? 0 }}</strong>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.ve.index') }}" class="filter-panel filter-panel-ve">
        @foreach(['status', 'service'] as $hidden)
            @if(request($hidden))<input type="hidden" name="{{ $hidden }}" value="{{ request($hidden) }}">@endif
        @endforeach
        <div class="filter-field">
            <label for="fSearch">Tìm vé</label>
            <div class="input-icon"><x-icon name="search" :size="14" />
                <input type="text" id="fSearch" name="search" value="{{ request('search') }}" placeholder="Mã vé, mã đơn, tên hành khách...">
            </div>
        </div>
        <div class="filter-field">
            <label for="fTrip">Hành trình</label>
            <select id="fTrip" name="trip">
                <option value="">Tất cả</option>
                @foreach($trips as $trip)
                    <option value="{{ $trip->f }}-{{ $trip->t }}" @selected(request('trip') === "{$trip->f}-{$trip->t}")>{{ $trip->fn }} → {{ $trip->tn }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label for="fDate">Ngày khởi hành</label>
            <input type="{{ request('date') ? 'date' : 'text' }}" id="fDate" class="date-input" name="date" value="{{ request('date') }}" placeholder="Chọn ngày"
                onfocus="this.type='date'" onclick="try { this.showPicker() } catch (e) {}" onblur="if (!this.value) this.type='text'">
        </div>
        <div class="filter-field">
            <label for="fSupplier">Nhà cung cấp</label>
            <select id="fSupplier" name="supplier">
                <option value="">Tất cả</option>
                @foreach($suppliers as $s)
                    <option value="{{ $s->MaNhaCungCap }}" @selected(request('supplier') == $s->MaNhaCungCap)>{{ $s->TenNhaCungCap }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field filter-buttons">
            <button class="btn-primary" type="submit"><x-icon name="filter" :size="13" /> Lọc</button>
            <a href="{{ route('admin.ve.index') }}" class="btn-light"><x-icon name="reset" :size="13" /> Đặt lại</a>
        </div>
    </form>

    <section class="table-panel">
        <div class="table-heading">
            <strong>Danh sách vé</strong>
            <div class="table-tools">
                <a href="{{ route('admin.ve.scanner') }}" class="btn-primary ticket-scan"><x-icon name="grid" :size="13" /> Soát vé</a>
                <div class="popover-wrapper">
                    <button type="button" class="btn-light" onclick="toggleMenuPanel('exportPanel')"><x-icon name="download" :size="13" /> Xuất danh sách</button>
                    <div class="popover popover-export" id="exportPanel" data-url="{{ route('admin.ve.export') }}">
                        <div class="popover-label">Phạm vi</div>
                        <label class="popover-option"><input type="radio" name="exportScope" value="filter" checked><span>Theo bộ lọc hiện tại</span></label>
                        <label class="popover-option"><input type="radio" name="exportScope" value="selected"><span>Các dòng đã chọn</span><em id="exportSelectedCount">0 dòng</em></label>
                        <hr class="popover-divider">
                        <div class="popover-label">Định dạng</div>
                        <label class="popover-option"><input type="radio" name="exportFormat" value="xlsx" checked><span>Excel (.xlsx)</span></label>
                        <label class="popover-option"><input type="radio" name="exportFormat" value="pdf"><span>PDF</span></label>
                        <hr class="popover-divider">
                        <label class="popover-option"><input type="checkbox" id="exportVisibleOnly"><span>Chỉ xuất các cột đang hiển thị</span></label>
                        <button type="button" class="btn-primary" id="exportSubmitBtn" onclick="submitExport()">Xuất danh sách</button>
                    </div>
                </div>
                <div class="popover-wrapper">
                    <button type="button" class="btn-light" onclick="toggleMenuPanel('columnMenu')"><x-icon name="columns" :size="13" /> Cột hiển thị</button>
                    <div class="popover popover-columns" id="columnMenu">
                        <div class="popover-summary"><span id="columnSummary">Hiển thị 8 /8 cột</span><button type="button" class="link-button" onclick="resetColumns()">Khôi phục mặc định</button></div>
                        @foreach($columns as $key => $label)
                            <label class="popover-option"><input type="checkbox" checked data-column="{{ $key }}" onchange="toggleColumn(this)" @disabled($key === 'code')><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="supplier-table" id="ticketTable">
                <thead><tr>
                    <th><input type="checkbox" id="selectAll" aria-label="Chọn tất cả"></th>
                    @foreach($columns as $key => $label)<th data-column="{{ $key }}">{{ $label }}</th>@endforeach
                    <th>Thao tác</th>
                </tr></thead>
                <tbody>
                @forelse($tickets as $t)
                    <tr data-ticket="{{ json_encode($t) }}">
                        <td><input type="checkbox" class="row-checkbox" value="{{ $t['id'] }}"></td>
                        @foreach($columns as $key => $label)
                            <td data-column="{{ $key }}">
                                @if($key === 'code' || $key === 'order')
                                    <a href="#" class="supplier-code" onclick="openTicket(this); return false;">{{ $t[$key] }}</a>
                                @elseif($key === 'status')
                                    <span class="status-badge {{ $badges[$t['statusKey']] }}">{{ $t['status'] }}</span>
                                @else
                                    {{ $t[$key] }}
                                @endif
                            </td>
                        @endforeach
                        <td>
                            <div class="action-buttons">
                                <button type="button" class="icon-button" title="Xem chi tiết" onclick="openTicket(this)"><x-icon name="eye" :size="14" /></button>
                                <div class="more-wrapper">
                                    <button type="button" class="icon-button" title="Thao tác khác" onclick="toggleMore(this)"><x-icon name="more" :size="14" /></button>
                                    <div class="more-menu">
                                        @if($t['statusKey'] === 'pending')
                                            <button type="button" onclick="confirmAction(this, 'phat-hanh', 'Phát hành vé')">Phát hành vé</button>
                                        @elseif($t['statusKey'] === 'issued')
                                            <button type="button" onclick="confirmAction(this, 'gui-email', 'Gửi lại vé qua email')">Gửi lại vé qua email</button>
                                            <button type="button" class="more-menu-danger" onclick="confirmAction(this, 'huy', 'Hủy vé')">Hủy vé</button>
                                        @endif
                                        <button type="button" onclick="printTicket(this)">In thông tin vé</button>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty-row">Không tìm thấy vé phù hợp.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>{{ $tickets->total() }} vé phù hợp</span>
            @if($tickets->hasPages())
                <div class="pagination">
                    @if($tickets->onFirstPage())<span class="page-btn disabled"><x-icon name="chevron-left" :size="13" /></span>
                    @else<a href="{{ $tickets->previousPageUrl() }}" class="page-btn"><x-icon name="chevron-left" :size="13" /></a>@endif
                    @foreach($tickets->getUrlRange(1, $tickets->lastPage()) as $page => $url)
                        <a href="{{ $url }}" class="page-btn {{ $tickets->currentPage() == $page ? 'current' : '' }}">{{ $page }}</a>
                    @endforeach
                    @if($tickets->hasMorePages())<a href="{{ $tickets->nextPageUrl() }}" class="page-btn"><x-icon name="chevron-right" :size="13" /></a>
                    @else<span class="page-btn disabled"><x-icon name="chevron-right" :size="13" /></span>@endif
                </div>
            @endif
        </div>
    </section>

    <div class="bottom-warning"><x-icon name="info" :size="12" /> Chỉ có thể gửi lại vé đã phát hành đến email của người đặt.</div>
</div>

<div class="modal-backdrop" id="ticketModal" role="dialog" aria-modal="true">
    <div class="modal-box modal-detail">
        <div class="modal-header">
            <h2>Chi tiết vé</h2>
            <button type="button" class="modal-close" onclick="closeModal('ticketModal')" aria-label="Đóng"><x-icon name="x" :size="14" /></button>
        </div>
        <div class="modal-body"><div class="detail-content">
            @foreach($columns + ['supplier' => 'Nhà cung cấp', 'email' => 'Email người đặt', 'phone' => 'Số điện thoại', 'scanned' => 'Soát vé lúc'] as $key => $label)
                <div class="detail-row"><span>{{ $label }}</span><strong data-field="{{ $key }}"></strong></div>
            @endforeach
        </div></div>
        <div class="modal-footer"><button type="button" class="btn-primary" onclick="closeModal('ticketModal')">Đóng</button></div>
    </div>
</div>

<div class="modal-backdrop" id="actionModal" role="dialog" aria-modal="true">
    <div class="modal-box modal-confirm">
        <div class="modal-header">
            <h2 id="actionTitle"></h2>
            <button type="button" class="modal-close" onclick="closeModal('actionModal')" aria-label="Đóng"><x-icon name="x" :size="14" /></button>
        </div>
        <form id="actionForm" method="POST">
            @csrf
            <div class="modal-body"><p class="confirm-text" id="actionText"></p></div>
            <div class="modal-footer">
                <button type="button" class="btn-light" onclick="closeModal('actionModal')">Quay lại</button>
                <button type="submit" class="btn-primary">Xác nhận</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    window.TABLE_CONFIG = {
        tableId: 'ticketTable',
        columnLabels: @json($columns),
        exportFileName: 'danh-sach-ve.xlsx',
        exportSheetName: 'Vé',
        exportTitle: 'Danh sách vé',
        exportUnit: 'vé',
        exportSuccessText: 'Đã xuất danh sách vé.'
    };

    const ticketOf = el => JSON.parse(el.closest('tr').dataset.ticket);

    function openTicket(el) {
        const ticket = ticketOf(el);
        document.querySelectorAll('#ticketModal [data-field]').forEach(f => f.textContent = ticket[f.dataset.field] || '—');
        openModal('ticketModal');
    }

    function confirmAction(el, action, title) {
        const t = ticketOf(el);
        document.getElementById('actionForm').action = `{{ url('/admin/ve') }}/${t.id}/${action}`;
        document.getElementById('actionTitle').textContent = title;
        document.getElementById('actionText').textContent = `${title} của hành khách ${t.passenger} (đơn ${t.order})?`;
        openModal('actionModal');
    }

    function printTicket(el) {
        const win = window.open('', '_blank');
        closeAllMenus();
        if (!win) return showToast('Trình duyệt đang chặn cửa sổ mới. Vui lòng cho phép popup.', 'error');
        const ticket = ticketOf(el);
        exportPdf(win, Object.keys(window.TABLE_CONFIG.columnLabels), [ticket]);
    }

    // Tự cập nhật khi có vé vừa quét ở cổng, trừ lúc đang mở menu, hộp thoại hoặc đang chọn dòng.
    setInterval(async () => {
        if (document.hidden || document.querySelector('.show, .row-checkbox:checked')) return;
        try {
            const r = await fetch(location.href);
            if (!r.ok || r.redirected) return;
            const next = new DOMParser().parseFromString(await r.text(), 'text/html');
            if (document.querySelector('.show, .row-checkbox:checked')) return;
            const before = new Map([...document.querySelectorAll('#ticketTable tr[data-ticket]')].map(row => { const t = JSON.parse(row.dataset.ticket); return [t.id, t.statusKey]; }));
            let changed = false;
            ['.stats-grid', '.table-footer', '#ticketTable tbody'].forEach(selector => {
                const from = next.querySelector(selector), to = document.querySelector(selector);
                if (from && to && from.innerHTML !== lastHtml[selector]) { changed = lastHtml[selector] !== undefined; lastHtml[selector] = from.innerHTML; if (changed) to.innerHTML = from.innerHTML; }
            });
            if (!changed) return;
            document.querySelectorAll('#columnMenu input[data-column]').forEach(box => { if (!box.checked) toggleColumn(box); });
            document.querySelectorAll('#ticketTable tr[data-ticket]').forEach(row => {
                const t = JSON.parse(row.dataset.ticket);
                if (t.statusKey === 'used' && before.get(t.id) === 'issued') { row.classList.add('just-used'); showToast(`${t.passenger} vừa qua cổng soát vé (${t.code}).`); }
            });
        } catch {}
    }, 4000);
    const lastHtml = {};

    document.addEventListener('DOMContentLoaded', () => {
        ['.stats-grid', '.table-footer', '#ticketTable tbody'].forEach(selector => { lastHtml[selector] = document.querySelector(selector)?.innerHTML; });
        const ok = @json(session('success')), fail = @json(session('error'));
        if (ok) showToast(ok);
        if (fail) showToast(fail, 'error');
    });
</script>
@endpush
@endsection
