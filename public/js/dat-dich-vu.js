window.TABLE_CONFIG = {tableId: 'orderTable'};

document.getElementById('orderExport').addEventListener('click', event => {
    const url = new URL(event.currentTarget.dataset.url);
    document.querySelectorAll('#orderTable .row-checkbox:checked').forEach(box => {
        url.searchParams.append('ids[]', box.value);
    });
    window.location.assign(url);
});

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
