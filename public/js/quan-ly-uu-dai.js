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
    }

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
    byId('newOffer').addEventListener('click', () => edit(null));
    byId('offerTable').addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const row = window.offerRowsData.find(item => String(item.MaUuDai) === button.closest('tr').dataset.id);
        if (button.dataset.edit) edit(row);
        else details(row, button.dataset.actions);
    });
})();
