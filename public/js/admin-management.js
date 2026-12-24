let currentSupplier = null;
let backdropMouseDownTarget = null;

const DEFAULT_SERVICE_LABELS = {
    Bus: 'Xe khách',
    Train: 'Tàu hỏa',
    Flight: 'Máy bay',
};

const COLUMN_LABELS = {
    code: 'Mã NCC',
    name: 'Tên nhà cung cấp',
    phone: 'Liên hệ',
    service: 'Loại dịch vụ',
    location: 'Tỉnh / Thành phố',
    status: 'Trạng thái'
};

const COLUMN_KEYS = Object.keys(COLUMN_LABELS);

const ICON_CHECK = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
const ICON_ALERT = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>';
const ICON_CLOSE = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';

function serviceLabel(key) {
    return (window.SERVICE_LABELS && window.SERVICE_LABELS[key]) || DEFAULT_SERVICE_LABELS[key] || key;
}

function getRowData(button) {
    const row = button.closest('tr');
    return row ? row.dataset : {};
}

// ===== QUẢN LÝ MODAL =====

function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;

    closeAllMenus();
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;

    modal.classList.remove('show');
    closeServicePanel();

    if (!document.querySelector('.modal-backdrop.show')) {
        document.body.style.overflow = '';
    }
}

document.addEventListener('mousedown', function (event) {
    backdropMouseDownTarget = event.target;
});

document.querySelectorAll('.modal-backdrop').forEach(modal => {
    modal.addEventListener('click', function (event) {
        if (event.target === modal && backdropMouseDownTarget === modal) {
            closeModal(modal.id);
        }
    });
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        closeAllMenus();
        closeServicePanel();
        document.querySelectorAll('.modal-backdrop.show').forEach(modal => closeModal(modal.id));
    }
});

// ===== THÊM / SỬA NHÀ CUNG CẤP =====

function clearSupplierFormErrors() {
    const servicesError = document.getElementById('servicesError');
    if (servicesError) {
        servicesError.textContent = '';
        servicesError.style.display = 'none';
    }
}

function updateServiceSummary() {
    const form = document.getElementById('supplierForm');
    const summary = document.getElementById('serviceSummary');
    if (!form || !summary) return;

    const checked = [...form.querySelectorAll('input[name="services[]"]:checked')];
    const text = checked.map(input => serviceLabel(input.value)).join(', ');

    summary.textContent = text || 'Chọn loại dịch vụ';
    summary.classList.toggle('placeholder', !text);
}

function toggleServicePanel() {
    document.getElementById('serviceSelect').classList.toggle('open');
}

function closeServicePanel() {
    const select = document.getElementById('serviceSelect');
    if (select) select.classList.remove('open');
}

function populateSupplierForm({
    mode = 'create',
    id = '',
    code = '',
    name = '',
    phone = '',
    locationId = '',
    status = '1',
    services = []
}) {
    const form = document.getElementById('supplierForm');
    if (!form) return;

    const baseUrl = form.dataset.baseUrl || '/admin/nha-cung-cap';
    const isEdit = mode === 'edit' && id;

    form.reset();
    clearSupplierFormErrors();
    closeServicePanel();

    document.getElementById('supplierModalBox').dataset.mode = isEdit ? 'edit' : 'create';

    form.action = isEdit ? `${baseUrl}/${id}` : baseUrl;

    document.getElementById('formMethod').value = isEdit ? 'PUT' : 'POST';
    document.getElementById('formMode').value = isEdit ? 'edit' : 'create';
    document.getElementById('formEditId').value = isEdit ? id : '';
    document.getElementById('formEditCode').value = isEdit ? code : '';

    document.getElementById('formCode').value = isEdit ? code : (form.dataset.nextCode || 'Tự động tạo');
    document.getElementById('formName').value = name || '';
    document.getElementById('formPhone').value = phone || '';
    document.getElementById('formLocation').value = locationId || '';
    document.getElementById('formStatus').value = String(status ?? '1');
    document.getElementById('formStatus').disabled = !isEdit;

    document.getElementById('phoneLabelText').textContent = isEdit ? 'Số điện thoại' : 'Liên hệ';
    document.getElementById('locationLabelText').textContent = isEdit ? 'Tỉnh / Thành phố' : 'Khu vực';

    const selectedServices = Array.isArray(services)
        ? services
        : String(services || '').split(',').filter(Boolean);

    document.querySelectorAll('#supplierForm input[name="services[]"]').forEach(input => {
        input.checked = selectedServices.includes(input.value);
    });
    updateServiceSummary();

    document.getElementById('supplierModalTitle').textContent = isEdit
        ? `Sửa nhà cung cấp ${code}`
        : 'Thêm nhà cung cấp';

    document.getElementById('supplierModalNote').textContent =
        'Kiểm tra thông tin nhà cung cấp trước khi tạo mới.';

    const submitBtn = document.getElementById('submitSupplier');
    submitBtn.disabled = false;
    submitBtn.textContent = isEdit ? 'Lưu thay đổi' : 'Tạo mới';
}

function openAddModal() {
    populateSupplierForm({ mode: 'create' });
    openModal('supplierModal');
}

function openEditModal(button) {
    const data = getRowData(button);
    currentSupplier = { ...data };

    populateSupplierForm({
        mode: 'edit',
        id: data.id,
        code: data.code,
        name: data.name,
        phone: data.phone,
        locationId: data.locationId,
        status: data.status,
        services: data.services
    });

    openModal('supplierModal');
}

function reopenSupplierModalFromOld(oldData) {
    populateSupplierForm(oldData);
    openModal('supplierModal');
}

const supplierForm = document.getElementById('supplierForm');
if (supplierForm) {
    supplierForm.addEventListener('submit', function (event) {
        const checkedServices = supplierForm.querySelectorAll('input[name="services[]"]:checked');
        const servicesError = document.getElementById('servicesError');

        if (checkedServices.length === 0) {
            event.preventDefault();
            if (servicesError) {
                servicesError.textContent = 'Vui lòng chọn ít nhất một loại dịch vụ.';
                servicesError.style.display = 'block';
            }
            showToast('Vui lòng chọn ít nhất một loại dịch vụ.', 'error');
            return;
        }

        clearSupplierFormErrors();
        const submitBtn = document.getElementById('submitSupplier');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Đang lưu...';
        }
    });

    supplierForm.querySelectorAll('input[name="services[]"]').forEach(cb => {
        cb.addEventListener('change', function () {
            clearSupplierFormErrors();
            updateServiceSummary();
        });
    });
}

// ===== POPUP CHI TIẾT =====

function openDetailModal(button) {
    const data = getRowData(button);
    currentSupplier = { ...data };

    document.getElementById('detailCode').textContent = data.code || '';
    document.getElementById('detailName').textContent = data.name || '—';
    document.getElementById('detailPhone').textContent = data.phone || '—';
    document.getElementById('detailLocation').textContent = data.location || 'Chưa cập nhật';

    const serviceContainer = document.getElementById('detailService');
    serviceContainer.textContent = (data.services || '')
        .split(',')
        .filter(Boolean)
        .map(serviceLabel)
        .join(', ') || 'Chưa có dịch vụ';

    const statusContainer = document.getElementById('detailStatus');
    statusContainer.innerHTML = '';
    const isActive = String(data.status) === '1';
    const badge = document.createElement('span');
    badge.className = 'status-badge ' + (isActive ? 'active-badge' : 'inactive-badge');
    badge.textContent = isActive ? 'Đang hoạt động' : 'Tạm ngưng';
    statusContainer.appendChild(badge);

    openModal('detailModal');
}

function editFromDetail() {
    if (!currentSupplier) return;

    closeModal('detailModal');

    populateSupplierForm({
        mode: 'edit',
        id: currentSupplier.id,
        code: currentSupplier.code,
        name: currentSupplier.name,
        phone: currentSupplier.phone,
        locationId: currentSupplier.locationId,
        status: currentSupplier.status,
        services: currentSupplier.services
    });

    openModal('supplierModal');
}

// ===== POPUP XÁC NHẬN ĐỔI TRẠNG THÁI =====

function openStatusModal(button) {
    const data = getRowData(button);
    const isCurrentlyActive = String(data.status) === '1';

    const form = document.getElementById('statusForm');
    const baseUrl = form.dataset.baseUrl || '/admin/nha-cung-cap';
    form.action = `${baseUrl}/${data.id}`;

    document.getElementById('statusFormValue').value = isCurrentlyActive ? '0' : '1';

    document.getElementById('statusModalTitle').textContent = isCurrentlyActive
        ? 'Tạm ngưng nhà cung cấp'
        : 'Kích hoạt lại nhà cung cấp';

    const messageEl = document.getElementById('statusModalMessage');
    messageEl.textContent = (isCurrentlyActive
        ? 'Bạn có chắc muốn tạm ngưng nhà cung cấp '
        : 'Bạn có chắc muốn kích hoạt lại nhà cung cấp ') + `${data.code}?`;

    document.getElementById('statusModalHint').textContent = isCurrentlyActive
        ? 'Nhà cung cấp tạm ngưng sẽ không được mở bán dịch vụ mới.'
        : 'Nhà cung cấp sau khi kích hoạt có thể tiếp tục mở bán dịch vụ.';

    const submitBtn = document.getElementById('statusSubmitBtn');
    submitBtn.className = isCurrentlyActive ? 'btn-danger' : 'btn-primary';
    submitBtn.textContent = isCurrentlyActive ? 'Tạm ngưng' : 'Kích hoạt lại';

    openModal('statusModal');
}

// ===== POPUP XÓA =====

function openDeleteModal(button) {
    const data = getRowData(button);
    const form = document.getElementById('deleteForm');
    const baseUrl = form.dataset.baseUrl || '/admin/nha-cung-cap';

    document.getElementById('deleteCode').textContent = data.code || '';
    form.action = `${baseUrl}/${data.id}`;

    openModal('deleteModal');
}

// ===== MENU BA CHẤM (KHÔNG BỊ CẮT BỞI BẢNG) =====

function toggleMore(button) {
    const menu = button.nextElementSibling;
    const isAlreadyOpen = menu.classList.contains('show');

    closeAllMenus();
    if (isAlreadyOpen) return;

    menu.classList.add('show');
    setScrim(true);

    const btnRect = button.getBoundingClientRect();
    const menuRect = menu.getBoundingClientRect();
    const gap = 6;

    let top = btnRect.bottom + gap;
    if (top + menuRect.height > window.innerHeight - 10) {
        top = btnRect.top - menuRect.height - gap;
    }

    let left = btnRect.right - menuRect.width;
    if (left < 8) left = 8;

    menu.style.top = `${top}px`;
    menu.style.left = `${left}px`;
}

function closeAllMenus() {
    document.querySelectorAll('.more-menu, .popover, .user-menu').forEach(menu => menu.classList.remove('show'));
    setScrim(false);
}

function setScrim(visible) {
    const scrim = document.getElementById('menuScrim');
    if (scrim) scrim.classList.toggle('show', visible);
}

function toggleUserMenu() {
    const menu = document.getElementById('userMenu');
    const isAlreadyOpen = menu.classList.contains('show');

    closeAllMenus();
    if (!isAlreadyOpen) {
        menu.classList.add('show');
        setScrim(true);
    }
}

function toggleMenuPanel(id) {
    const panel = document.getElementById(id);
    const isAlreadyOpen = panel.classList.contains('show');

    closeAllMenus();
    if (!isAlreadyOpen) {
        panel.classList.add('show');
        if (id === 'exportPanel') updateSelectedCount();
    }
}

document.addEventListener('click', function (event) {
    if (!event.target.closest('.more-wrapper') && !event.target.closest('.popover-wrapper') &&
        !event.target.closest('.sidebar-user') && !event.target.closest('.user-menu')) {
        closeAllMenus();
    }
    if (!event.target.closest('.multi-select')) {
        closeServicePanel();
    }
});

window.addEventListener('scroll', function (event) {
    // Chỉ đóng menu ba chấm khi cuộn; giữ nguyên các popover cố định theo nút.
    if (document.querySelector('.more-menu.show')) closeAllMenus();
}, true);
window.addEventListener('resize', closeAllMenus);

// ===== CẤU HÌNH DÙNG CHUNG CHO BẢNG & XUẤT FILE =====

function getTableConfig() {
    return Object.assign({
        tableId: 'supplierTable',
        columnLabels: {
            code: 'Mã NCC',
            name: 'Tên nhà cung cấp',
            phone: 'Liên hệ',
            service: 'Loại dịch vụ',
            location: 'Tỉnh / Thành phố',
            status: 'Trạng thái'
        },
        exportFileName: 'danh-sach-nha-cung-cap.xlsx',
        exportSheetName: 'Nhà cung cấp',
        exportTitle: 'Danh sách nhà cung cấp',
        exportUnit: 'nhà cung cấp',
        exportSuccessText: 'Đã thực hiện: Xuất danh sách nhà cung cấp.'
    }, window.TABLE_CONFIG || {});
}

// ===== CỘT HIỂN THỊ (DÙNG CHUNG) =====

function applyColumn(checkbox) {
    const { tableId } = getTableConfig();
    const column = checkbox.dataset.column;
    document.querySelectorAll(`#${tableId} [data-column="${column}"]`).forEach(cell => {
        cell.style.display = checkbox.checked ? '' : 'none';
    });
}

function updateColumnSummary() {
    const boxes = [...document.querySelectorAll('#columnMenu input[data-column]')]
        .filter(box => box.dataset.column !== 'action');
    const visible = boxes.filter(box => box.checked).length;
    const summaryEl = document.getElementById('columnSummary');

    if (summaryEl) {
        summaryEl.textContent = `Hiển thị ${visible} /${boxes.length} cột`;
    }
}

function toggleColumn(checkbox) {
    applyColumn(checkbox);
    updateColumnSummary();
}

function resetColumns() {
    document.querySelectorAll('#columnMenu input[data-column]').forEach(box => {
        box.checked = true;
        applyColumn(box);
    });
    updateColumnSummary();
}

function isColumnVisible(key) {
    const box = document.querySelector(`#columnMenu input[data-column="${key}"]`);
    return !box || box.checked;
}

// ===== CHỌN DÒNG =====

function updateSelectedCount() {
    const count = document.querySelectorAll('.row-checkbox:checked').length;
    const label = document.getElementById('exportSelectedCount');
    if (label) label.textContent = `${count} dòng`;
}

const selectAll = document.getElementById('selectAll');
if (selectAll) {
    selectAll.addEventListener('change', function () {
        document.querySelectorAll('.row-checkbox').forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateSelectedCount();
    });
}

document.querySelectorAll('.row-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function () {
        const all = document.querySelectorAll('.row-checkbox');
        const checked = document.querySelectorAll('.row-checkbox:checked');
        if (selectAll) {
            selectAll.checked = all.length > 0 && all.length === checked.length;
            selectAll.indeterminate = checked.length > 0 && checked.length < all.length;
        }
        updateSelectedCount();
    });
});

// ===== XUẤT DANH SÁCH XLSX / PDF (DÙNG CHUNG) =====

function rowFromDom(row) {
    const { columnLabels } = getTableConfig();
    const keys = Object.keys(columnLabels);

    const text = key => {
        const cell = row.querySelector(`td[data-column="${key}"]`);
        return cell ? cell.textContent.replace(/\s+/g, ' ').trim() : '';
    };

    return Object.fromEntries(keys.map(key => [key, text(key)]));
}

function exportXlsx(keys, rows) {
    if (!window.XLSX) {
        throw new Error('Không tải được thư viện xuất Excel. Vui lòng kiểm tra kết nối mạng.');
    }

    const cfg = getTableConfig();
    const aoa = [
        keys.map(key => cfg.columnLabels[key]),
        ...rows.map(row => keys.map(key => row[key] ?? ''))
    ];

    const sheet = XLSX.utils.aoa_to_sheet(aoa);
    sheet['!cols'] = keys.map((key, index) => ({
        wch: Math.max(...aoa.map(line => String(line[index] ?? '').length)) + 2
    }));

    const book = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(book, sheet, cfg.exportSheetName);
    XLSX.writeFile(book, cfg.exportFileName);
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
}

function exportPdf(win, keys, rows) {
    const cfg = getTableConfig();
    const head = keys.map(key => `<th>${escapeHtml(cfg.columnLabels[key])}</th>`).join('');
    const body = rows.map(row =>
        '<tr>' + keys.map(key => `<td>${escapeHtml(row[key])}</td>`).join('') + '</tr>'
    ).join('');

    win.document.open();
    win.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">
<title>${escapeHtml(cfg.exportTitle)}</title>
<style>
body{font-family:Arial,sans-serif;font-size:12px;color:#1f3347;margin:24px}
h1{font-size:18px;margin-bottom:4px}
p{color:#71808c;margin-bottom:14px}
table{width:100%;border-collapse:collapse}
th{background:#e8f2f6;text-align:left}
th,td{border:1px solid #d5e0e5;padding:6px 8px}
</style></head><body>
<h1>${escapeHtml(cfg.exportTitle)}</h1>
<p>Xuất ngày ${escapeHtml(new Date().toLocaleDateString('vi-VN'))} · ${rows.length} ${escapeHtml(cfg.exportUnit)}</p>
<table><thead><tr>${head}</tr></thead><tbody>${body}</tbody></table>
<script>window.onload=function(){window.print();}<\/script>
</body></html>`);
    win.document.close();
}

async function submitExport() {
    const cfg = getTableConfig();
    const allKeys = Object.keys(cfg.columnLabels);
    const scope = document.querySelector('input[name="exportScope"]:checked').value;
    const format = document.querySelector('input[name="exportFormat"]:checked').value;
    const onlyVisible = document.getElementById('exportVisibleOnly').checked;
    const keys = allKeys.filter(key => !onlyVisible || isColumnVisible(key));

    if (keys.length === 0) {
        showToast('Không có cột nào để xuất.', 'error');
        return;
    }

    const pdfWindow = format === 'pdf' ? window.open('', '_blank') : null;
    const button = document.getElementById('exportSubmitBtn');
    button.disabled = true;

    try {
        if(format==='xlsx'&&!window.XLSX){
            await new Promise((resolve,reject)=>{const script=document.createElement('script');script.src='https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';script.onload=resolve;script.onerror=()=>reject(new Error('Không tải được thư viện xuất Excel.'));document.head.append(script)});
        }
        let rows;

        if (scope === 'selected') {
            rows = [...document.querySelectorAll('.row-checkbox:checked')].map(cb => rowFromDom(cb.closest('tr')));
            if (rows.length === 0) throw new Error('Chưa chọn dòng nào để xuất.');
        } else {
            // Địa chỉ đã kèm sẵn bộ lọc thì dùng nguyên.
            const base = document.getElementById('exportPanel').dataset.url;
            const url = base.includes('?') ? base : base + window.location.search;
            const response = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) throw new Error('Không thể lấy dữ liệu để xuất.');
            rows = (await response.json()).data;
            if (rows.length === 0) throw new Error('Không có dữ liệu phù hợp để xuất.');
        }

        if (format === 'pdf') {
            if (!pdfWindow) throw new Error('Trình duyệt đang chặn cửa sổ mới. Vui lòng cho phép popup.');
            exportPdf(pdfWindow, keys, rows);
        } else {
            exportXlsx(keys, rows);
        }

        closeAllMenus();
        showToast(cfg.exportSuccessText);
    } catch (error) {
        if (pdfWindow) pdfWindow.close();
        showToast(error.message || 'Không thể xuất danh sách.', 'error');
    } finally {
        button.disabled = false;
    }
}

// ===== TOAST =====

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast' + (type === 'error' ? ' error' : '');
    toast.innerHTML =
        `<span class="toast-icon">${type === 'error' ? ICON_ALERT : ICON_CHECK}</span>` +
        '<span class="toast-message"></span>' +
        `<button type="button" class="toast-close" aria-label="Đóng">${ICON_CLOSE}</button>`;

    toast.querySelector('.toast-message').textContent = message;
    toast.querySelector('.toast-close').addEventListener('click', () => toast.remove());

    container.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}
