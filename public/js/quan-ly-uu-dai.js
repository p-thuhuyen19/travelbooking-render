// Tên cột lấy từ đầu bảng nên file xuất luôn khớp với bảng đang xem.
window.TABLE_CONFIG = {
    tableId: 'offerTable',
    columnLabels: Object.fromEntries([...document.querySelectorAll('#offerTable th[data-column]')].map(th => [th.dataset.column, th.textContent.trim()])),
    exportFileName: 'danh-sach-uu-dai.xlsx', exportSheetName: 'Ưu đãi', exportTitle: 'Danh sách ưu đãi', exportUnit: 'ưu đãi', exportSuccessText: 'Đã xuất danh sách ưu đãi.'
};
(() => {
    const byId = id => document.getElementById(id);
    const dialog = byId('offerDialog');
    const form = byId('offerForm');
    const url = form.action;
    const fields = form.elements;
    const toggle = byId('offerToggle');

    function setDiscountType() {
        const percent = fields.LoaiGiamGia.value === 'Percentage';
        fields.GiaTriGiam.min = fields.GiaTriGiam.step = percent ? '0.01' : '1';
        fields.GiaTriGiam.max = percent ? '100' : '9999999999999';
        fields.GiamToiDa.disabled = !percent;
        fields.GiamToiDa.closest('label').hidden = !percent;
        byId('offerValueLabel').textContent = percent ? 'Mức giảm (%) *' : 'Mức giảm (đ) *';
        showMoney();
    }

    const money = value => new Intl.NumberFormat('vi-VN').format(value) + ' đ';
    function showMoney() {
        form.querySelectorAll('[data-money]').forEach(hint => {
            const input = fields[hint.dataset.money], percent = input === fields.GiaTriGiam && fields.LoaiGiamGia.value === 'Percentage';
            hint.textContent = !percent && Number(input.value) > 0 ? money(Number(input.value)) : '';
        });
    }
    function showError(message) {
        byId('offerError').textContent = message;
        byId('offerError').hidden = !message;
        if (message) byId('offerError').scrollIntoView({ block: 'nearest' });
    }
    const localDay = days => {
        const date = new Date(Date.now() + days * 86400000);
        return [date.getFullYear(), date.getMonth() + 1, date.getDate()].map(part => String(part).padStart(2, '0')).join('-');
    };

    function edit(row) {
        byId('offerTitle').textContent = row ? 'Chỉnh sửa ưu đãi' : 'Thêm ưu đãi';
        byId('offerDetails').hidden = true;
        form.hidden = false;
        form.reset();
        form.action = row ? url + '/' + row.MaUuDai : url;
        if (row) {
            for (const field of form.querySelectorAll('.offer-fields [name]')) {
                field.value = row[field.name] ?? '';
            }
        }
        else {
            // Gợi ý sẵn: từ hôm nay, kéo dài 30 ngày. Người nhập đổi lại được.
            fields.NgayBatDau.value = localDay(0) + 'T00:00';
            fields.NgayKetThuc.value = localDay(30) + 'T23:55';
        }
        form.querySelectorAll('.offer-fields [name]').forEach(field => field.dispatchEvent(new Event('input', { bubbles: true })));
        showError('');
        setDiscountType();
        dialog.showModal();
        fields.MaApDung.focus();
    }

    function details(row, actions) {
        byId('offerTitle').textContent = row.MaApDung + ' · ' + row.TenUuDai;
        form.hidden = true;
        byId('offerDetails').hidden = false;
        const rows = byId('offerRows');
        rows.replaceChildren();
        const time = value => new Date(value).toLocaleString('vi-VN');
        const values = {...row.cells, period: time(row.NgayBatDau) + ' – ' + time(row.NgayKetThuc),
            'Tổng lượt dùng': row.GioiHanLuotDung ?? 'Không giới hạn',
            'Lượt mỗi khách': row.GioiHanMoiKhach ?? 'Không giới hạn'};
        for (const [key,value] of Object.entries(values)) {
            const line = document.createElement('div');
            line.className = 'detail-row';
            const label = document.createElement('span');
            label.textContent = window.offerColumns[key] ?? key;
            const text = document.createElement('strong');
            text.textContent = value;
            line.append(label,text);
            rows.append(line);
        }
        toggle.hidden = !actions || row.state === 'expired';
        toggle.action = url + '/' + row.MaUuDai;
        toggle.elements.HoatDong.value = Number(row.HoatDong) ? '0' : '1';
        toggle.querySelector('button').textContent = Number(row.HoatDong) ? 'Tạm dừng' : 'Kích hoạt lại';
        dialog.showModal();
    }

    fields.LoaiGiamGia.addEventListener('change',setDiscountType);
    form.addEventListener('input', event => {
        if (event.target === fields.MaApDung) {
            const clean = event.target.value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'D').toUpperCase().replace(/[^A-Z0-9_-]/g, '');
            if (clean !== event.target.value) event.target.value = clean;
        }
        showMoney();
    });
    byId('offerCode').addEventListener('click', () => {
        const letters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        fields.MaApDung.value = 'TB' + [...crypto.getRandomValues(new Uint32Array(6))].map(value => letters[value % letters.length]).join('');
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (fields.NgayKetThuc.value <= fields.NgayBatDau.value) return showError('Thời điểm kết thúc phải sau thời điểm bắt đầu.');
        const button = form.querySelector('[type=submit]');
        button.disabled = true;
        showError('');
        try {
            // Lỗi hiện ngay trong khung, thông tin đã nhập vẫn còn.
            const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(form), redirect: 'manual' });
            if (response.type === 'opaqueredirect') return location.reload();
            const data = await response.json().catch(() => ({}));
            throw new Error(Object.values(data.errors || {}).flat()[0] || (response.status === 403 ? 'Tài khoản chưa có quyền thực hiện thao tác này.' : 'Không lưu được ưu đãi. Tải lại trang rồi thử lại.'));
        } catch (error) {
            showError(error instanceof TypeError ? 'Mất kết nối. Ưu đãi chưa được lưu.' : error.message);
        }
        button.disabled = false;
    });
    byId('newOffer').addEventListener('click', () => edit(null));
    byId('offerTable').addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const row = window.offerRowsData.find(item => String(item.MaUuDai) === button.closest('tr').dataset.id);
        if (button.dataset.edit) edit(row);
        else details(row, button.dataset.actions);
    });
})();
