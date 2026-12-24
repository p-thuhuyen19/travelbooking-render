// Tên cột lấy từ đầu bảng nên file xuất luôn khớp với bảng đang xem.
window.TABLE_CONFIG = {
    tableId: 'orderTable',
    columnLabels: Object.fromEntries([...document.querySelectorAll('#orderTable th[data-column]')].map(th => [th.dataset.column, th.textContent.trim()])),
    exportFileName: 'danh-sach-don-dat-ve.xlsx', exportSheetName: 'Đơn đặt vé', exportTitle: 'Danh sách đơn đặt vé', exportUnit: 'đơn đặt vé', exportSuccessText: 'Đã xuất danh sách đơn đặt vé.'
};

document.getElementById('orderTable').addEventListener('click', event => {
    const button = event.target.closest('[data-detail],[data-actions]');
    if (!button) return;
    const dialog = document.getElementById('detail-' + (button.dataset.detail || button.dataset.actions));
    dialog.querySelector('.order-actions').hidden = !button.dataset.actions;
    dialog.showModal();
});

document.querySelectorAll('.order-actions form').forEach(form => {
    form.addEventListener('submit', event => {
        const message = event.submitter?.value === 'confirm' ? 'Xác nhận đơn đặt vé này?' : 'Hủy đơn và nhả ghế?';
        if (!window.confirm(message)) event.preventDefault();
    });
});
