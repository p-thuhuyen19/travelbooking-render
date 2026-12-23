(() => {
    'use strict';
    const dialog = document.getElementById('xl-dialog');
    if (!dialog) return;
    const $ = id => document.getElementById(id);
    const noun = dialog.dataset.noun;
    let file = null, busy = false, saved = false;

    function reset() {
        file = null;
        $('xl-file').value = '';
        $('xl-choose').hidden = false;
        $('xl-result').hidden = $('xl-again').hidden = $('xl-save').hidden = $('xl-error').hidden = true;
    }
    function table(title, headings, rows, wrap) {
        const box = document.createElement('div'), h = document.createElement('h3'), scroll = document.createElement('div'), t = document.createElement('table');
        h.textContent = title;
        scroll.className = 'xl-table';
        const head = t.createTHead().insertRow();
        headings.forEach(text => { const th = document.createElement('th'); th.textContent = text; head.append(th); });
        const body = t.createTBody();
        rows.forEach(cells => {
            const row = body.insertRow();
            cells.forEach((text, i) => { const td = row.insertCell(); td.textContent = text; if (wrap && i === cells.length - 1) td.className = 'wrap'; });
        });
        scroll.append(t);
        box.append(h, scroll);
        return box;
    }
    async function send(commit) {
        if (busy || !file) return;
        busy = true;
        $('xl-error').hidden = true;
        $('xl-save').disabled = true;
        const label = $('xl-save').textContent;
        if (commit) $('xl-save').textContent = 'Đang lưu…';
        else $('xl-drop').querySelector('strong').textContent = 'Đang đọc file…';
        try {
            const data = new FormData();
            data.append('file', file);
            data.append('commit', commit ? 1 : 0);
            const response = await fetch(dialog.dataset.url, {method: 'POST', body: data, headers: {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}});
            const result = await response.json().catch(() => ({}));
            if (response.status === 403) throw Error('Tài khoản của bạn không có quyền thêm ' + noun + '.');
            if (response.status === 413) throw Error('File quá lớn.');
            if (response.status === 419) throw Error('Phiên làm việc đã hết. Hãy tải lại trang.');
            if (!response.ok) throw Error(Object.values(result.errors || {}).flat()[0] || (response.status === 422 && result.message) || 'Máy chủ chưa xử lý được file. Vui lòng thử lại.');
            show(result, commit);
        } catch (error) {
            $('xl-error').textContent = error instanceof TypeError ? 'Không đọc được file hoặc mất kết nối. Nếu file đang mở trong Excel, hãy lưu, đóng lại rồi chọn lại.' : error.message;
            $('xl-error').hidden = false;
            if (commit) $('xl-save').textContent = label;
            else $('xl-file').value = '';
        } finally {
            busy = false;
            $('xl-save').disabled = false;
            $('xl-drop').querySelector('strong').textContent = 'Chọn file';
        }
    }
    function show(result, commit) {
        $('xl-choose').hidden = true;
        $('xl-result').hidden = $('xl-again').hidden = false;
        $('xl-name').textContent = commit ? 'Đã thêm ' + result.added + ' ' + noun + '.' : 'File ' + file.name + ' có ' + result.total + ' dòng. Chưa có gì được lưu, hãy kiểm tra rồi bấm Thêm.';
        $('xl-ok').textContent = result.added;
        $('xl-skip').textContent = result.skipped.length;
        $('xl-bad').textContent = result.errors.length;
        const lines = [...result.errors, ...result.skipped].map(r => [r.row, r.name, r.message]);
        $('xl-problems').replaceChildren(...(lines.length ? [table('Các dòng không được thêm', ['Dòng', 'Tên / Mã', 'Lý do'], lines, true)] : []));
        $('xl-preview').replaceChildren(...(result.preview.length && !commit ? [table('Xem trước' + (result.added > result.preview.length ? ' ' + result.preview.length + ' dòng đầu' : ''), ['Dòng', ...result.columns], result.preview.map(r => [r.row, ...r.cells]))] : []));
        $('xl-save').hidden = commit || !result.added;
        $('xl-save').textContent = 'Thêm ' + result.added + ' ' + noun;
        saved = saved || (commit && result.added > 0);
    }
    function choose(chosen) {
        if (!chosen) return;
        file = chosen;
        send(false);
    }

    document.addEventListener('click', event => {
        if (event.target.closest('[data-import-open]')) { reset(); dialog.showModal(); }
        if (event.target.closest('[data-xl-close]')) dialog.close();
    });
    // Có dữ liệu mới thì tải lại để danh sách và số liệu đúng.
    dialog.addEventListener('close', () => { if (saved) location.reload(); });
    $('xl-file').addEventListener('change', event => choose(event.target.files[0]));
    $('xl-again').addEventListener('click', reset);
    $('xl-save').addEventListener('click', () => send(true));
    ['dragover', 'dragleave', 'drop'].forEach(name => $('xl-drop').addEventListener(name, event => {
        event.preventDefault();
        $('xl-drop').classList.toggle('over', name === 'dragover');
        if (name === 'drop') choose(event.dataTransfer.files[0]);
    }));
})();
