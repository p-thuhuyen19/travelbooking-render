(() => {
    'use strict';

    const screen = document.getElementById('rt-screen');
    if (!screen) return;

    const $ = id => document.getElementById(id);
    const storageKey = 'travelbooking.route-prototype.v1';
    const serviceNames = { Bus: 'Xe khách', Train: 'Tàu hỏa', Flight: 'Máy bay' };
    const statusNames = { Active: 'Đang hoạt động', Paused: 'Tạm ngưng' };

    const columnNames = {
        code: 'Mã tuyến', journey: 'Hành trình', service: 'Phương tiện',
        supplier: 'Nhà cung cấp', stops: 'Điểm đón / trả', status: 'Trạng thái'
    };

    const initialRoutes = [];

    const limits = {
        id: 100, code: 24, name: 150, origin: 100, destination: 100,
        service: 20, supplier: 100, pickup: 150, dropoff: 150, status: 20, note: 1000
    };

    let routes = initialRoutes.map(row => ({ ...row }));
    let storageAvailable = true;
    let service = 'all';
    let status = 'all';
    let filters = { search: '', origin: '', destination: '', supplier: '' };
    let page = 1;
    let currentRows = [];
    let currentPageRows = [];
    let editingId = null;
    let activeId = null;
    let returnFocus = null;
    let toastTimer;

    const pageSize = 7;
    const selected = new Set();
    const hiddenColumns = new Set();
    const form = $('rt-editor-form');

    function normalize(value) {
        return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase().trim();
    }

    /* Menu đang chọn được xác định trong layout Blade. */
    const sidebar = document.querySelector('.sidebar');
    const profileName = sidebar?.querySelector('.profile-copy strong');
    if (profileName) {
        const fullName = profileName.title || profileName.textContent.trim();
        profileName.title = fullName;
        profileName.textContent = fullName.split(/\s+/).slice(-2).join(' ');
    }

    if (profileName) {
        const fullName = profileName.title || profileName.textContent.trim();
        profileName.title = fullName;
        profileName.textContent = fullName.split(/\s+/).slice(-2).join(' ');
    }

    /* Mọi trạng thái lọc dùng chung chiều cao của một hàng. */
    const tableArea = screen.querySelector('.rt-table-wrap');
    const tableHead = screen.querySelector('.rt-table thead');

    function syncTableRows() {
        const desktop = window.matchMedia('(min-width: 1100px) and (min-height: 650px)').matches;
        const availableHeight = tableArea.clientHeight - tableHead.getBoundingClientRect().height - 2;
        const rowHeight = desktop
            ? Math.max(24, Math.min(56, Math.floor(availableHeight / pageSize)))
            : 46;
        const value = rowHeight + 'px';

        if (screen.style.getPropertyValue('--rt-row-height') !== value) {
            screen.style.setProperty('--rt-row-height', value);
        }
    }

    const tableObserver = new ResizeObserver(syncTableRows);
    tableObserver.observe(tableArea);
    tableObserver.observe(tableHead);

    window.addEventListener('resize', syncTableRows);
    document.fonts.ready.then(syncTableRows);

    function notify(message) {
        clearTimeout(toastTimer);
        $('rt-toast').textContent = message;
        $('rt-toast').hidden = false;
        toastTimer = setTimeout(() => {
            $('rt-toast').hidden = true;
        }, 4500);
    }

    function validRoutes(value) {
        if (!Array.isArray(value)) return false;

        const ids = new Set();
        const codes = new Set();

        return value.every(row => {
            if (!row || !Object.entries(limits).every(([key, limit]) =>
                typeof row[key] === 'string' && row[key].length <= limit
                && (key === 'note' || row[key].trim().length > 0))) return false;

            if (!Object.hasOwn(serviceNames, row.service) || !Object.hasOwn(statusNames, row.status)) return false;
            if (!/^[A-Za-z0-9_-]+$/.test(row.code)) return false;
            if (!Number.isFinite(row.distance) || row.distance < 0 || row.distance > 100000) return false;
            if (!Number.isInteger(row.duration) || row.duration < 1 || row.duration > 100000) return false;
            if (normalize(row.origin) === normalize(row.destination)) return false;

            const code = row.code.toUpperCase();
            if (ids.has(row.id) || codes.has(code)) return false;

            ids.add(row.id);
            codes.add(code);
            return true;
        });
    }

    const boot=window.transportBoot;
    let version=boot.version;
    routes=boot.rows;
    async function save(next,message){
        try{
            const previousRows=new Map(routes.map(row=>[row.id,row])),nextKeys=new Set(next.map(row=>row.id));
            const response=await fetch(boot.url,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({version,changes:next.filter(row=>{const previous=previousRows.get(row.id);return !previous||JSON.stringify(previous)!==JSON.stringify(row)}),removed:routes.filter(row=>!nextKeys.has(row.id)).map(row=>String(row.id))})});
            const data=await response.json();if(!response.ok)throw Error(Object.values(data.errors||{}).flat()[0]||'Không lưu được dữ liệu.');
            routes=data.rows;version=data.version;refreshOptions();render();notify(message);return true;
        }catch(error){notify(error.message||'Mất kết nối. Thay đổi chưa được lưu.');return false}
    }

    const journey = row => row.origin + ' → ' + row.destination;

    function fillOptions(select, values) {
        const previous = select.value;
        const options = [...new Set([...values, previous])]
            .filter(Boolean).sort((a, b) => a.localeCompare(b, 'vi'));

        select.replaceChildren(new Option('Tất cả', ''));
        options.forEach(value => select.add(new Option(value, value)));
        select.value = previous;
    }

    function refreshOptions() {
        fillOptions($('rt-origin'), routes.map(row => row.origin));
        fillOptions($('rt-destination'), routes.map(row => row.destination));
        fillOptions($('rt-supplier'), routes.map(row => row.supplier));

        const locations = [...new Set(routes.flatMap(row => [row.origin, row.destination]))];
        const suppliers = [...new Set(routes.map(row => row.supplier))];

        for (const [id, values] of [['rt-location-list', locations], ['rt-supplier-list', suppliers]]) {
            $(id).replaceChildren();

            values.forEach(value => {
                const option = document.createElement('option');
                option.value = value;
                $(id).append(option);
            });
        }
    }

    function textCell(value, column, className = '') {
        const cell = document.createElement('td');
        const span = document.createElement('span');

        cell.dataset.col = column;
        span.className = 'rt-cell-text ' + className;
        span.textContent = value;
        span.title = value;
        cell.append(span);

        return cell;
    }

    function actionButton(action, row) {
        const labels = { detail: 'Xem chi tiết', edit: 'Sửa tuyến', more: 'Thao tác khác' };
        const drawings = {
            detail: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
            edit: '<path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15l-1 6Z"/>',
            more: '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>'
        };

        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.action = action;
        button.dataset.id = row.id;
        button.title = labels[action];
        button.setAttribute('aria-label', labels[action] + ' ' + row.code);
        button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true">' + drawings[action] + '</svg>';

        return button;
    }

    function updateSelection() {
        const checked = currentPageRows.filter(row => selected.has(row.id)).length;

        $('rt-selected-count').textContent = selected.size ? 'Đã chọn ' + selected.size : '';
        $('rt-clear-selection').hidden = selected.size === 0;
        $('rt-select-page').checked = currentPageRows.length > 0 && checked === currentPageRows.length;
        $('rt-select-page').indeterminate = checked > 0 && checked < currentPageRows.length;
        $('rt-select-page').disabled = currentPageRows.length === 0;

        $('rt-export-label').textContent = selected.size
            ? 'Xuất đã chọn (' + selected.size + ')'
            : 'Xuất danh sách';
    }

    function render() {
        const base = routes.filter(row => service === 'all' || row.service === service);

        $('rt-count-all').textContent = base.length;
        $('rt-count-active').textContent = base.filter(row => row.status === 'Active').length;
        $('rt-count-paused').textContent = base.filter(row => row.status === 'Paused').length;

        currentRows = base.filter(row => {
            const haystack = normalize(row.code + ' ' + row.name + ' ' + journey(row));

            return (status === 'all' || row.status === status)
                && (!filters.search || haystack.includes(normalize(filters.search)))
                && (!filters.origin || row.origin === filters.origin)
                && (!filters.destination || row.destination === filters.destination)
                && (!filters.supplier || row.supplier === filters.supplier);
        });

        const pages = Math.max(1, Math.ceil(currentRows.length / pageSize));
        page = Math.max(1, Math.min(page, pages));

        const offset = (page - 1) * pageSize;
        currentPageRows = currentRows.slice(offset, offset + pageSize);

        const allowedIds = new Set(currentRows.map(row => row.id));
        [...selected].forEach(id => {
            if (!allowedIds.has(id)) selected.delete(id);
        });

        const tbody = $('rt-table-body');
        tbody.replaceChildren();

        currentPageRows.forEach(row => {
            const tr = document.createElement('tr');
            const selectCell = document.createElement('td');
            const checkbox = document.createElement('input');

            checkbox.type = 'checkbox';
            checkbox.checked = selected.has(row.id);
            checkbox.dataset.selectId = row.id;
            checkbox.setAttribute('aria-label', 'Chọn tuyến ' + row.code);
            selectCell.append(checkbox);

            tr.append(
                selectCell,
                textCell(row.code, 'code', 'rt-code'),
                textCell(journey(row), 'journey'),
                textCell(serviceNames[row.service], 'service'),
                textCell(row.supplier, 'supplier'),
                textCell(row.pickup + ' → ' + row.dropoff, 'stops')
            );

            const badgeCell = document.createElement('td');
            const badge = document.createElement('span');

            badgeCell.dataset.col = 'status';
            badge.className = 'rt-badge' + (row.status === 'Paused' ? ' paused' : '');
            badge.textContent = statusNames[row.status];
            badgeCell.append(badge);

            const actionsCell = document.createElement('td');
            const actions = document.createElement('div');

            actions.className = 'rt-row-actions';
            actions.append(actionButton('detail', row), actionButton('edit', row), actionButton('more', row));
            actionsCell.append(actions);

            tr.append(badgeCell, actionsCell);
            tbody.append(tr);
        });

        if (!currentPageRows.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');

            td.colSpan = 8 - hiddenColumns.size;
            td.className = 'rt-empty';
            td.textContent = 'Không có tuyến phù hợp. Hãy điều chỉnh bộ lọc hoặc thêm tuyến mới.';
            tr.append(td);
            tbody.append(tr);
        }

        $('rt-result-count').textContent = currentRows.length + ' tuyến phù hợp';
        $('rt-page-description').textContent = currentRows.length
            ? 'Hiển thị ' + (offset + 1) + '–' + (offset + currentPageRows.length) + ' / ' + currentRows.length + ' tuyến'
            : 'Hiển thị 0 tuyến';
        window.AdminPagination.render($('rt-page-number'),page,pages,next=>{page=next;render();});
        $('rt-page-number').title = 'Trang ' + page + ' / ' + pages;
        $('rt-page-number').setAttribute('aria-label', 'Trang ' + page + ' trên ' + pages);
        $('rt-prev').disabled = page <= 1;
        $('rt-next').disabled = page >= pages;

        for (const [attribute, value] of [['service', service], ['status', status]]) {
            screen.querySelectorAll('[data-' + attribute + ']').forEach(button => {
                const active = button.dataset[attribute] === value;
                button.classList.toggle('selected', active);
                button.setAttribute('aria-pressed', String(active));
            });
        }

        screen.querySelectorAll('[data-col]').forEach(element => {
            element.hidden = hiddenColumns.has(element.dataset.col);
        });

        updateSelection();
        syncTableRows();
    }

    function openDialog(id) {
        const previous = document.activeElement;
        if (!previous.closest('.rt-dialog')) returnFocus = previous;

        document.querySelectorAll('.rt-dialog[open]').forEach(dialog => dialog.close());
        $(id).showModal();
    }

    document.querySelectorAll('.rt-dialog').forEach(dialog => {
        dialog.addEventListener('click', event => {
            if (event.target.closest('[data-close]')) dialog.close();
            if (event.target !== dialog) return;

            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right
                || event.clientY < bounds.top || event.clientY > bounds.bottom) {
                dialog.close();
            }
        });

        dialog.addEventListener('close', () => {
            if (!document.querySelector('.rt-dialog[open]')) {
                (returnFocus?.isConnected ? returnFocus : $('rt-add')).focus({ preventScroll: true });
            }
        });
    });

    function openEditor(id = null) {
        const row = id ? routes.find(item => item.id === id) : null;
        if (id && !row) return;

        editingId = id;
        form.reset();
        $('rt-form-error').hidden = true;

        const numbers = routes.map(item => /^TX-(\d+)$/i.exec(item.code))
            .filter(Boolean).map(match => Number(match[1]));
        const nextCode = 'TX-' + String(Math.max(0, ...numbers) + 1).padStart(3, '0');

        const values = row || {
            code: nextCode, name: '', service: service === 'all' ? 'Bus' : service,
            supplier: '', origin: '', destination: '', pickup: '', dropoff: '',
            distance: '', duration: '', status: 'Active', note: ''
        };

        Object.entries(values).forEach(([key, value]) => {
            const input = form.elements.namedItem(key);
            if (input) input.value = value;
        });

        $('rt-editor-title').textContent = row ? 'Sửa tuyến ' + row.code : 'Thêm tuyến mới';
        $('rt-save').textContent = row ? 'Lưu thay đổi' : 'Lưu tuyến';
        openDialog('rt-editor');
    }

    function showDetail(id) {
        const row = routes.find(item => item.id === id);
        if (!row) return;

        activeId = id;
        $('rt-detail-title').textContent = 'Chi tiết tuyến ' + row.code;

        const list = $('rt-detail-list');
        list.replaceChildren();

        const values = [
            ['Tên tuyến', row.name],
            ['Hành trình', journey(row)],
            ['Phương tiện', serviceNames[row.service]],
            ['Nhà cung cấp', row.supplier],
            ['Điểm đón / trả', row.pickup + ' → ' + row.dropoff],
            ['Khoảng cách', new Intl.NumberFormat('vi-VN').format(row.distance) + ' km'],
            ['Thời gian dự kiến', row.duration + ' phút'],
            ['Trạng thái', statusNames[row.status]],
            ['Ghi chú', row.note || '—']
        ];

        values.forEach(([label, value]) => {
            const container = document.createElement('div');
            const term = document.createElement('dt');
            const description = document.createElement('dd');

            container.className = 'rt-detail-row';
            term.textContent = label;
            description.textContent = value;
            container.append(term, description);
            list.append(container);
        });

        openDialog('rt-detail');
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!form.reportValidity()) return;

        const input = new FormData(form);
        const row = { id: editingId || crypto.randomUUID() };

        for (const key of Object.keys(limits)) {
            if (key !== 'id') row[key] = String(input.get(key) ?? '').trim();
        }

        row.code = row.code.toUpperCase();
        row.distance = Number(input.get('distance') || 0);
        row.duration = Number(input.get('duration'));

        let error = '';

        if (!validRoutes([row])) {
            error = 'Vui lòng kiểm tra dữ liệu. Điểm đi và điểm đến phải khác nhau.';
        }

        if (routes.some(item => item.id !== editingId && item.code.toUpperCase() === row.code)) {
            error = 'Mã tuyến đã tồn tại.';
        }

        if (error) {
            $('rt-form-error').textContent = error;
            $('rt-form-error').hidden = false;
            return;
        }

        const edited = Boolean(editingId);
        const next = edited
            ? routes.map(item => item.id === editingId ? row : item)
            : [...routes, row];

        if(await save(next, edited ? 'Đã cập nhật tuyến.' : 'Đã thêm tuyến mới.')) $('rt-editor').close();
    });

    $('rt-add').addEventListener('click', () => openEditor());
    $('rt-detail-edit').addEventListener('click', () => openEditor(activeId));

    screen.addEventListener('click', event => {
        const serviceButton = event.target.closest('[data-service]');
        const statusButton = event.target.closest('[data-status]');

        if (serviceButton || statusButton) {
            if (serviceButton) {
                service = serviceButton.dataset.service;
                status = 'all';
            } else {
                status = statusButton.dataset.status;
            }

            page = 1;
            selected.clear();
            render();
            return;
        }

        const button = event.target.closest('[data-action]');
        if (!button) return;

        const row = routes.find(item => item.id === button.dataset.id);
        if (!row) return;

        activeId = row.id;

        if (button.dataset.action === 'detail') showDetail(row.id);
        if (button.dataset.action === 'edit') openEditor(row.id);

        if (button.dataset.action === 'more') {
            $('rt-action-title').textContent = 'Tuyến ' + row.code;
            $('rt-toggle-status').textContent = row.status === 'Active' ? 'Tạm ngưng tuyến' : 'Kích hoạt tuyến';
            openDialog('rt-action-dialog');
        }
    });

    $('rt-filter-form').addEventListener('submit', event => {
        event.preventDefault();

        filters = {
            search: $('rt-search').value.trim(),
            origin: $('rt-origin').value,
            destination: $('rt-destination').value,
            supplier: $('rt-supplier').value
        };

        page = 1;
        selected.clear();
        render();
    });

    $('rt-reset').addEventListener('click', () => {
        $('rt-filter-form').reset();
        filters = { search: '', origin: '', destination: '', supplier: '' };
        service = 'all';
        status = 'all';
        page = 1;
        selected.clear();
        render();
    });

    $('rt-table-body').addEventListener('change', event => {
        const checkbox = event.target.closest('[data-select-id]');
        if (!checkbox) return;

        if (checkbox.checked) selected.add(checkbox.dataset.selectId);
        else selected.delete(checkbox.dataset.selectId);

        updateSelection();
    });

    $('rt-select-page').addEventListener('change', event => {
        currentPageRows.forEach(row => {
            if (event.target.checked) selected.add(row.id);
            else selected.delete(row.id);
        });

        render();
    });

    $('rt-clear-selection').addEventListener('click', () => {
        selected.clear();
        render();
    });

    $('rt-prev').addEventListener('click', () => {
        page--;
        render();
    });

    $('rt-next').addEventListener('click', () => {
        page++;
        render();
    });

    $('rt-toggle-status').addEventListener('click', async () => {
        const row = routes.find(item => item.id === activeId);
        if (!row) return;

        const nextStatus = row.status === 'Active' ? 'Paused' : 'Active';
        const next = routes.map(item => item.id === activeId ? { ...item, status: nextStatus } : item);

        if(await save(next, 'Đã cập nhật trạng thái tuyến.')) $('rt-action-dialog').close();
    });

    $('rt-open-delete').addEventListener('click', () => {
        const row = routes.find(item => item.id === activeId);
        if (!row) return;

        $('rt-confirm-message').textContent = 'Bạn có chắc muốn xóa tuyến ' + row.code + '?';
        openDialog('rt-confirm');
    });

    $('rt-confirm-delete').addEventListener('click', async () => {
        if(await save(routes.filter(row => row.id !== activeId), 'Đã xóa tuyến khỏi dữ liệu hệ thống.')) $('rt-confirm').close();
    });

    Object.entries(columnNames).forEach(([key, label]) => {
        const wrapper = document.createElement('label');
        const input = document.createElement('input');

        input.type = 'checkbox';
        input.checked = true;
        input.value = key;

        input.addEventListener('change', () => {
            if (!input.checked && hiddenColumns.size === Object.keys(columnNames).length - 1) {
                input.checked = true;
                notify('Cần hiển thị ít nhất một cột dữ liệu.');
                return;
            }

            if (input.checked) hiddenColumns.delete(key);
            else hiddenColumns.add(key);

            render();
        });

        wrapper.append(input, document.createTextNode(label));
        $('rt-column-options').append(wrapper);
    });

    $('rt-columns').addEventListener('click', () => openDialog('rt-column-dialog'));

    $('rt-export').addEventListener('click', () => {
        const rows = selected.size ? currentRows.filter(row => selected.has(row.id)) : currentRows;

        if (!rows.length) {
            notify('Không có dữ liệu để xuất.');
            return;
        }

        const headings = [
            'Mã tuyến', 'Tên tuyến', 'Điểm đi', 'Điểm đến', 'Phương tiện', 'Nhà cung cấp',
            'Điểm đón', 'Điểm trả', 'Khoảng cách (km)', 'Thời gian (phút)', 'Trạng thái'
        ];

        function csvCell(value) {
            let text = String(value);
            if (/^\s*[=+@-]/u.test(text)) text = "'" + text;
            return '"' + text.replace(/"/g, '""') + '"';
        }

        const data = rows.map(row => [
            row.code, row.name, row.origin, row.destination, serviceNames[row.service],
            row.supplier, row.pickup, row.dropoff, row.distance, row.duration, statusNames[row.status]
        ]);

        const csv = '\uFEFF' + [headings, ...data].map(row => row.map(csvCell).join(',')).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        const link = document.createElement('a');

        link.href = url;
        link.download = 'danh-sach-tuyen.csv';
        document.body.append(link);
        link.click();
        link.remove();

        setTimeout(() => URL.revokeObjectURL(url), 1000);
        notify('Đã tạo CSV gồm ' + rows.length + ' tuyến.');
    });


    refreshOptions();
    render();
})();
