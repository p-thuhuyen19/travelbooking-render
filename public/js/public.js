// Tiện ích dùng chung cho các trang khách hàng.

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast ' + type;

    const text = document.createElement('span');
    text.className = 'toast-message';
    text.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast-close';
    close.setAttribute('aria-label', 'Đóng');
    close.textContent = '×';
    close.addEventListener('click', () => toast.remove());

    toast.append(text, close);
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}

// Liên kết chưa có trang: báo cho người dùng thay vì không phản hồi.
document.addEventListener('click', function (event) {
    const el = event.target.closest('[data-soon]');
    if (!el) return;

    event.preventDefault();
    showToast(el.dataset.soon || 'Tính năng đang được phát triển.', 'info');
});
