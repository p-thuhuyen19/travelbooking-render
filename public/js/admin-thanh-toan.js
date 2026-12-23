// Trang Quản lý thanh toán.
// Dùng lại các hàm chung của admin.js: openModal, closeModal, getRowData, showToast...

function fillText(id, value, fallback = '—') {
    const el = document.getElementById(id);
    if (el) el.textContent = value || fallback;
}

// ===== POPUP CHI TIẾT =====

function openPaymentDetail(button) {
    const data = getRowData(button);

    fillText('pdCode', data.code, '');
    fillText('pdBooking', data.booking);
    fillText('pdLookup', data.lookup);
    fillText('pdCustomer', data.customer);
    fillText('pdPhone', data.phone);
    fillText('pdEmail', data.email);
    fillText('pdService', data.service);
    fillText('pdMethod', data.method);
    fillText('pdGateway', data.gateway);
    fillText('pdTxn', data.txn);
    fillText('pdAmount', data.amount);
    fillText('pdCreated', data.created);
    fillText('pdPaid', data.paid);
    fillText('pdRefunded', data.refunded);
    fillText('pdRefundTxn', data.refundTxn);
    fillText('pdOrderStatus', data.orderStatus);

    // Chỉ hiện thông tin hoàn tiền khi giao dịch đã vào luồng hoàn tiền
    const hasRefund = data.status === 'RefundPending' || data.status === 'Refunded';
    document.querySelectorAll('#paymentDetailModal [data-refund-row]').forEach(row => {
        row.style.display = hasRefund ? '' : 'none';
    });

    const statusContainer = document.getElementById('pdStatus');
    statusContainer.innerHTML = '';
    const badge = document.createElement('span');
    badge.className = 'status-badge ' + (data.badge || '');
    badge.textContent = data.statusLabel || '';
    statusContainer.appendChild(badge);

    openModal('paymentDetailModal');
}

// ===== POPUP XÁC NHẬN THAO TÁC =====

const PAYMENT_ACTIONS = {
    fail: {
        title: 'Đánh dấu thất bại',
        message: code => `Bạn có chắc muốn đánh dấu giao dịch ${code} là thất bại?`,
        hint: 'Trạng thái giao dịch không thể quay lại sau khi thay đổi.',
        button: 'Đánh dấu thất bại',
        danger: true
    },
    expire: {
        title: 'Đánh dấu hết hạn',
        message: code => `Bạn có chắc muốn đánh dấu giao dịch ${code} là hết hạn?`,
        hint: 'Trạng thái giao dịch không thể quay lại sau khi thay đổi.',
        button: 'Đánh dấu hết hạn',
        danger: true
    },
    refund_request: {
        title: 'Yêu cầu hoàn tiền',
        message: code => `Bạn có chắc muốn tạo yêu cầu hoàn tiền cho giao dịch ${code}?`,
        hint: 'Giao dịch sẽ chuyển sang trạng thái Chờ hoàn tiền.',
        button: 'Yêu cầu hoàn tiền',
        danger: false
    },
    refund_done: {
        title: 'Xác nhận đã hoàn tiền',
        message: code => `Xác nhận đã hoàn tiền cho giao dịch ${code}?`,
        hint: 'Thời điểm hoàn tiền được ghi nhận là lúc xác nhận và không thể sửa sau đó.',
        button: 'Xác nhận',
        danger: false,
        refundCode: true
    }
};

function openPaymentAction(button, action) {
    const config = PAYMENT_ACTIONS[action];
    if (!config) return;

    const data = getRowData(button);
    const form = document.getElementById('paymentActionForm');
    const baseUrl = form.dataset.baseUrl || '/admin/thanh-toan';

    form.reset();
    form.action = `${baseUrl}/${data.id}`;
    document.getElementById('paymentActionValue').value = action;

    document.getElementById('paymentActionTitle').textContent = config.title;
    document.getElementById('paymentActionMessage').textContent = config.message(data.code);
    document.getElementById('paymentActionHint').textContent = config.hint;
    document.getElementById('refundCodeGroup').style.display = config.refundCode ? '' : 'none';

    const submitBtn = document.getElementById('paymentActionSubmit');
    submitBtn.className = config.danger ? 'btn-danger' : 'btn-primary';
    submitBtn.textContent = config.button;
    submitBtn.disabled = false;

    openModal('paymentActionModal');
}

const paymentActionForm = document.getElementById('paymentActionForm');
if (paymentActionForm) {
    paymentActionForm.addEventListener('submit', function () {
        const submitBtn = document.getElementById('paymentActionSubmit');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Đang xử lý...';
    });
}
