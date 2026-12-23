// Trang Quản lý khách hàng.
// Dùng lại các hàm chung của admin.js: openModal, closeModal, getRowData, showToast...

let currentCustomer = null;

function fillText(id, value, fallback = '—') {
    const el = document.getElementById(id);
    if (el) el.textContent = value || fallback;
}

function ensureSelectOption(select, value) {
    if (!value) return;
    const exists = [...select.options].some(option => option.value === value);
    if (!exists) select.appendChild(new Option(value, value));
}

function statusBadge(isActive) {
    const badge = document.createElement('span');
    badge.className = 'status-badge ' + (isActive ? 'active-badge' : 'danger-badge');
    badge.textContent = isActive ? 'Đang hoạt động' : 'Đã khóa';
    return badge;
}

// ===== POPUP SỬA =====

function populateCustomerForm({
    id = '',
    code = '',
    name = '',
    phone = '',
    email = '',
    birth = '',
    gender = '',
    nationality = '',
    status = 'Active'
}) {
    const form = document.getElementById('customerForm');
    if (!form) return;

    const baseUrl = form.dataset.baseUrl || '/admin/khach-hang';

    form.reset();
    form.action = `${baseUrl}/${id}`;

    document.getElementById('customerEditId').value = id;
    document.getElementById('customerEditCode').value = code;

    document.getElementById('customerName').value = name || '';
    document.getElementById('customerPhone').value = phone || '';
    document.getElementById('customerEmail').value = email || '';
    document.getElementById('customerBirth').value = birth || '';

    const genderSelect = document.getElementById('customerGender');
    ensureSelectOption(genderSelect, gender);
    genderSelect.value = gender || '';

    document.getElementById('customerNationality').value = nationality || '';
    document.getElementById('customerStatus').value = status || 'Active';

    document.getElementById('customerModalTitle').textContent = `Sửa khách hàng ${code}`;

    const submitBtn = document.getElementById('customerSubmitBtn');
    submitBtn.disabled = false;
    submitBtn.textContent = 'Lưu thay đổi';
}

function customerFromRow(data) {
    return {
        id: data.id,
        code: data.code,
        name: data.name,
        phone: data.phone,
        email: data.email,
        birth: data.birth,
        gender: data.gender,
        nationality: data.nationality,
        status: data.status
    };
}

function openCustomerEdit(button) {
    const data = getRowData(button);
    currentCustomer = { ...data };

    populateCustomerForm(customerFromRow(data));
    openModal('customerModal');
}

function reopenCustomerModalFromOld(oldData) {
    populateCustomerForm(oldData);
    openModal('customerModal');
}

const customerForm = document.getElementById('customerForm');
if (customerForm) {
    customerForm.addEventListener('submit', function (event) {
        const phone = document.getElementById('customerPhone').value.trim();
        const email = document.getElementById('customerEmail').value.trim();

        if (!phone && !email) {
            event.preventDefault();
            showToast('Vui lòng nhập số điện thoại hoặc email.', 'error');
            return;
        }

        const submitBtn = document.getElementById('customerSubmitBtn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Đang lưu...';
    });
}

// ===== POPUP CHI TIẾT =====

function openCustomerDetail(button) {
    const data = getRowData(button);
    currentCustomer = { ...data };

    fillText('cdCode', data.code, '');
    fillText('cdName', data.name);
    fillText('cdPhone', data.phone);
    fillText('cdEmail', data.email);
    fillText('cdBirth', data.birthText, 'Chưa cập nhật');
    fillText('cdGender', data.gender, 'Chưa cập nhật');
    fillText('cdNationality', data.nationality, 'Chưa cập nhật');
    fillText('cdCreated', data.created);
    fillText('cdOrders', data.orders, '0');

    const statusContainer = document.getElementById('cdStatus');
    statusContainer.innerHTML = '';
    statusContainer.appendChild(statusBadge(data.status === 'Active'));

    openModal('customerDetailModal');
}

function editCustomerFromDetail() {
    if (!currentCustomer) return;

    closeModal('customerDetailModal');
    populateCustomerForm(customerFromRow(currentCustomer));
    openModal('customerModal');
}

// ===== POPUP KHÓA / MỞ KHÓA =====

function openCustomerStatusModal(button) {
    const data = getRowData(button);
    const isActive = data.status === 'Active';

    const form = document.getElementById('customerStatusForm');
    const baseUrl = form.dataset.baseUrl || '/admin/khach-hang';
    form.action = `${baseUrl}/${data.id}`;

    document.getElementById('customerStatusValue').value = isActive ? 'Suspended' : 'Active';

    document.getElementById('customerStatusTitle').textContent = isActive
        ? 'Khóa tài khoản'
        : 'Mở khóa tài khoản';

    document.getElementById('customerStatusMessage').textContent =
        (isActive ? 'Bạn có chắc muốn khóa tài khoản ' : 'Bạn có chắc muốn mở khóa tài khoản ') + `${data.code}?`;

    document.getElementById('customerStatusHint').textContent = isActive
        ? 'Khách hàng bị khóa sẽ không thể sử dụng tài khoản cho đến khi được mở khóa.'
        : 'Khách hàng sau khi mở khóa có thể sử dụng tài khoản trở lại.';

    const submitBtn = document.getElementById('customerStatusSubmit');
    submitBtn.className = isActive ? 'btn-danger' : 'btn-primary';
    submitBtn.textContent = isActive ? 'Khóa tài khoản' : 'Mở khóa';

    openModal('customerStatusModal');
}

// ===== POPUP XÓA =====

function openCustomerDeleteModal(button) {
    const data = getRowData(button);
    const form = document.getElementById('customerDeleteForm');
    const baseUrl = form.dataset.baseUrl || '/admin/khach-hang';

    document.getElementById('customerDeleteCode').textContent = data.code || '';
    form.action = `${baseUrl}/${data.id}`;

    openModal('customerDeleteModal');
}

