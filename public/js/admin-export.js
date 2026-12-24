// Khung "Xuất danh sách" cho các trang quản lý tự vẽ bảng bằng JavaScript (tuyến, chuyến, nhân viên, đánh giá).
// Giao diện và cách dùng giống trang Quản lý nhà cung cấp: chọn phạm vi, định dạng rồi mới tải.
(() => {
    const LIBRARY = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';
    const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    function loadLibrary() {
        if (window.XLSX) return Promise.resolve();
        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = LIBRARY;
            script.onload = resolve;
            script.onerror = () => { script.remove(); reject(new Error('Không tải được thư viện xuất Excel. Vui lòng kiểm tra kết nối mạng.')); };
            document.head.append(script);
        });
    }

    async function saveExcel(table, options) {
        await loadLibrary();
        const sheet = XLSX.utils.aoa_to_sheet(table);
        sheet['!cols'] = table[0].map((_, i) => ({wch: Math.min(60, Math.max(...table.map(line => String(line[i]).length)) + 2)}));
        const book = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(book, sheet, options.sheet);
        XLSX.writeFile(book, options.file + '.xlsx');
    }

    // Mở bản in ở cửa sổ mới, chọn "Lưu dưới dạng PDF" trong hộp thoại in.
    function savePdf(win, table, options) {
        const line = (cells, tag) => '<tr>' + cells.map(cell => `<${tag}>${escape(cell)}</${tag}>`).join('') + '</tr>';
        win.document.open();
        win.document.write(`<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>${escape(options.title)}</title>
<style>
body{font-family:Arial,sans-serif;font-size:12px;color:#1f3347;margin:24px}
h1{font-size:18px;margin-bottom:4px}
p{color:#71808c;margin-bottom:14px}
table{width:100%;border-collapse:collapse}
th{background:#e8f2f6;text-align:left}
th,td{border:1px solid #d5e0e5;padding:6px 8px}
</style></head><body>
<h1>${escape(options.title)}</h1>
<p>Xuất ngày ${escape(new Date().toLocaleDateString('vi-VN'))} · ${table.length - 1} ${escape(options.unit)}</p>
<table><thead>${line(table[0], 'th')}</thead><tbody>${table.slice(1).map(cells => line(cells, 'td')).join('')}</tbody></table>
<script>window.onload=function(){window.print();}<\/script>
</body></html>`);
        win.document.close();
    }

    /**
     * options: title, unit, sheet, file; columns {khóa: tên cột}; visible(khóa); cell(dòng, khóa);
     * filtered() các dòng theo bộ lọc; selected() các dòng đã tích; notify(câu báo, có lỗi không).
     */
    window.adminExport = (button, options) => {
        const panel = document.createElement('div');
        panel.className = 'ax-panel';
        panel.id = 'adminExportPanel';
        panel.hidden = true;
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-label', 'Xuất danh sách');
        panel.innerHTML = `
            <div class="ax-title"><strong>Xuất danh sách</strong><button type="button" class="ax-close" aria-label="Đóng">×</button></div>
            <div class="ax-label">Phạm vi</div>
            <label class="ax-option"><input type="radio" name="axScope" value="filter" checked><span>Theo bộ lọc hiện tại</span></label>
            <label class="ax-option"><input type="radio" name="axScope" value="selected"><span>Các dòng đã chọn</span><em></em></label>
            <hr>
            <div class="ax-label">Định dạng</div>
            <label class="ax-option"><input type="radio" name="axFormat" value="xlsx" checked><span>Excel (.xlsx)</span></label>
            <label class="ax-option"><input type="radio" name="axFormat" value="pdf"><span>PDF</span></label>
            <hr>
            <label class="ax-option"><input type="checkbox" class="ax-visible"><span>Chỉ xuất các cột đang hiển thị</span></label>
            <button type="button" class="ax-submit">Xuất danh sách</button>`;
        document.body.append(panel);
        button.setAttribute('aria-haspopup', 'dialog');
        button.setAttribute('aria-expanded', 'false');
        const submit = panel.querySelector('.ax-submit');
        const picked = name => panel.querySelector(`input[name="${name}"]:checked`).value;

        function place() {
            const box = button.getBoundingClientRect();
            const top = box.bottom + 8;
            panel.style.left = Math.max(8, box.right - panel.offsetWidth) + 'px';
            panel.style.top = Math.max(8, Math.min(top, innerHeight - panel.offsetHeight - 8)) + 'px';
        }
        function toggle(show) {
            panel.hidden = !show;
            button.setAttribute('aria-expanded', String(show));
            if (!show) return;
            panel.querySelector('em').textContent = options.selected().length + ' dòng';
            place();
        }

        button.addEventListener('click', () => toggle(panel.hidden));
        panel.querySelector('.ax-close').addEventListener('click', () => toggle(false));
        document.addEventListener('click', event => {
            if (!panel.hidden && !panel.contains(event.target) && !button.contains(event.target)) toggle(false);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !panel.hidden) { toggle(false); button.focus(); }
        });
        for (const type of ['scroll', 'resize']) addEventListener(type, () => { if (!panel.hidden) place(); }, true);

        submit.addEventListener('click', async () => {
            const onlySelected = picked('axScope') === 'selected';
            const rows = onlySelected ? options.selected() : options.filtered();
            if (!rows.length) return options.notify(onlySelected ? 'Chưa chọn dòng nào để xuất.' : 'Không có dữ liệu phù hợp để xuất.', true);
            const onlyVisible = panel.querySelector('.ax-visible').checked;
            const keys = Object.keys(options.columns).filter(key => !onlyVisible || options.visible(key));
            const table = [keys.map(key => options.columns[key]), ...rows.map(row => keys.map(key => { const value = options.cell(row, key) ?? ''; return typeof value === 'number' ? value : String(value); }))];
            const pdf = picked('axFormat') === 'pdf';
            const win = pdf ? window.open('', '_blank') : null;
            submit.disabled = true;
            try {
                if (pdf && !win) throw new Error('Trình duyệt đang chặn cửa sổ mới. Vui lòng cho phép popup.');
                if (pdf) savePdf(win, table, options);
                else await saveExcel(table, options);
                toggle(false);
                options.notify(`Đã xuất ${rows.length} ${options.unit}.`, false);
            } catch (error) {
                win?.close();
                options.notify(error.message || 'Không thể xuất danh sách.', true);
            } finally {
                submit.disabled = false;
            }
        });
    };
})();
