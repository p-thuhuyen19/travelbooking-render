window.khoiTaoQuanLyChuyen = function () {
    'use strict';
    const root = document.getElementById('ct-screen');
    if (!root) throw new Error('Không tìm thấy khung ct-screen.');
    if (root.dataset.ctReady === 'true') return;
    const $ = id => document.getElementById(id);
    const key = 'travelbooking.trip-prototype.v1';
    const services = { Bus: 'Xe khách', Train: 'Tàu hỏa', Flight: 'Máy bay' };
    const statuses = { Scheduled: 'Sắp khởi hành', Departed: 'Đã khởi hành', Completed: 'Đã hoàn thành', Cancelled: 'Đã hủy' };
    const columns = {
        code: 'Mã chuyến', routeName: 'Tuyến', service: 'Phương tiện', plate: 'Biển số / Số hiệu',
        supplier: 'Nhà cung cấp', date: 'Ngày khởi hành', times: 'Giờ đi – Giờ đến', status: 'Trạng thái'
    };
    const routeSeed = [];
    const seed = [];
    let trips = seed.map(row => ({ ...row })), catalog = [], page = 1, service = 'all', status = 'all';
    let filters = { search: '', route: '', date: '', supplier: '' }, filtered = [], visible = [];
    let editing = null, active = null, pending = null, writable = true, toastTimer, returnFocus;
    const selected = new Set(), hidden = new Set(), pageSize = 7;
    const normalize = value => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').toLowerCase().trim();
    const dateLabel = value => value.split('-').reverse().join('/');
    const times = row => row.depart + ' → ' + row.arrive + (row.nextDay ? ' (+' + Math.max(1,Math.round((Date.parse(row.arrivalDate||row.date)-Date.parse(row.date))/86400000)) + ' ngày)' : '');

    function notify(message) {
        clearTimeout(toastTimer);
        $('ct-toast').textContent = message;
        $('ct-toast').hidden = false;
        toastTimer = setTimeout(() => $('ct-toast').hidden = true, 4500);
    }
    function interval(row) {
        const start = new Date(row.date + 'T' + row.depart).getTime();
        const end = new Date((row.arrivalDate||row.date) + 'T' + row.arrive);
        if (!row.arrivalDate && row.nextDay) end.setDate(end.getDate() + 1);
        return [start, end.getTime()];
    }
    function valid(data) {
        if (!Array.isArray(data)) return false;
        const codes = new Set();
        return data.every(row => {
            const fields = ['code', 'routeCode', 'routeName', 'service', 'supplier', 'plate', 'date', 'depart', 'arrive', 'status'];
            if (!row || !fields.every(name => typeof row[name] === 'string' && row[name].trim() && row[name].length <= 200)) return false;
            const [start, end] = interval(row);
            if (!services[row.service] || !statuses[row.status] || typeof row.nextDay !== 'boolean') return false;
            if (!/^\d{4}-\d{2}-\d{2}$/.test(row.date) || !/^([01]\d|2[0-3]):[0-5]\d$/.test(row.depart) || !/^([01]\d|2[0-3]):[0-5]\d$/.test(row.arrive)) return false;
            if (!Number.isFinite(start) || end <= start || codes.has(row.code)) return false;
            codes.add(row.code);
            return true;
        });
    }
    const boot=window.transportBoot;
    let version=boot.version;
    trips=boot.rows;
    function loadRoutes(){catalog=boot.routes.map(row=>({...row}));}
    async function save(next,message){
        if(!valid(next))return notify('Dữ liệu không hợp lệ.'),false;
        try{
            const previousRows=new Map(trips.map(row=>[row.code,row])),nextKeys=new Set(next.map(row=>row.code));
            const response=await fetch(boot.url,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({version,changes:next.filter(row=>{const previous=previousRows.get(row.code);return !previous||JSON.stringify(previous)!==JSON.stringify(row)}),removed:trips.filter(row=>!nextKeys.has(row.code)).map(row=>String(row.code))})});
            const data=await response.json();if(!response.ok)throw Error(Object.values(data.errors||{}).flat()[0]||'Không lưu được dữ liệu.');
            trips=data.rows;boot.routes=data.routes;version=data.version;selected.clear();loadRoutes();refresh();render();notify(message);return true;
        }catch(error){notify(error.message||'Mất kết nối. Thay đổi chưa được lưu.');return false}
    }
    function show(id) {
        const target = $(id);
        if (!document.activeElement?.closest('dialog')) returnFocus = document.activeElement;
        document.querySelectorAll('dialog[open]').forEach(dialog => dialog.close());
        target.showModal();
    }
    document.querySelectorAll('dialog[id^="ct-"]').forEach(dialog => {
        dialog.addEventListener('click', event => {
            if (event.target.closest('[data-close]')) dialog.close();
            else if (event.target === dialog) {
                const r = dialog.getBoundingClientRect();
                if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
            }
        });
        dialog.addEventListener('close', () => {
            if (!document.querySelector('dialog[open]')) returnFocus?.focus();
        });
    });
    function options(select, values) {
        const previous = select.value;
        select.replaceChildren(new Option('Tất cả', ''));
        [...new Set(values)].sort((a, b) => a.localeCompare(b, 'vi')).forEach(value => select.add(new Option(value, value)));
        select.value = [...select.options].some(option => option.value === previous) ? previous : '';
        select.dispatchEvent(new Event('change'));
    }
    function refresh() {
        options($('ct-route-filter'), trips.map(row => row.routeName));
        options($('ct-supplier-filter'), trips.map(row => row.supplier));
    }
    function updateSelection() {
        const count = visible.filter(row => selected.has(row.code)).length;
        $('ct-selected').textContent = selected.size ? 'Đã chọn ' + selected.size : '';
        $('ct-clear').hidden = !selected.size;
        $('ct-select-page').checked = !!visible.length && count === visible.length;
        $('ct-select-page').indeterminate = count > 0 && count < visible.length;
        $('ct-select-page').disabled = !visible.length;
    }
    function cell(value, column) {
        const td = document.createElement('td'), span = document.createElement('span');
        td.dataset.col = column;
        td.hidden = hidden.has(column);
        span.className = 'rt-cell-text' + (column === 'code' ? ' rt-code' : '');
        span.textContent = value;
        span.title = value;
        td.append(span);
        return td;
    }
    const params = new URLSearchParams(location.search);
    const start24 = Number(params.get('next24')) * 1000;
    if (start24 && Object.hasOwn(services, params.get('service'))) service = params.get('service');
    function render() {
        const base = trips.filter(row => {
            if (service !== 'all' && row.service !== service) return false;
            if (!start24) return true;
            const time = Date.parse(row.date + 'T' + row.depart + '+07:00');
            return row.status === 'Scheduled' && time >= start24 && time < start24 + 86400000;
        });
        root.querySelectorAll('[data-status]').forEach(button => {
            button.classList.toggle('selected', button.dataset.status === status);
            button.setAttribute('aria-pressed', String(button.dataset.status === status));
        });
        root.querySelectorAll('[data-service]').forEach(button => {
            button.classList.toggle('selected', button.dataset.service === service);
            button.setAttribute('aria-pressed', String(button.dataset.service === service));
        });
        root.querySelectorAll('[data-count]').forEach(item => {
            item.textContent = item.dataset.count === 'all' ? base.length : base.filter(row => row.status === item.dataset.count).length;
        });
        filtered = base.filter(row => (status === 'all' || row.status === status)
            && (!filters.route || row.routeName === filters.route)
            && (!filters.date || row.date === filters.date)
            && (!filters.supplier || row.supplier === filters.supplier)
            && normalize([row.code, row.routeName, row.plate, row.supplier].join(' ')).includes(normalize(filters.search)));
        const allowed = new Set(filtered.map(row => row.code));
        selected.forEach(code => { if (!allowed.has(code)) selected.delete(code); });
        const pages = Math.max(1, Math.ceil(filtered.length / pageSize));
        page = Math.max(1, Math.min(page, pages));
        visible = filtered.slice((page - 1) * pageSize, page * pageSize);
        $('ct-body').replaceChildren();

        visible.forEach(row => {
            const tr = document.createElement('tr'), td = document.createElement('td'), checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.checked = selected.has(row.code);
            checkbox.dataset.code = row.code;
            checkbox.setAttribute('aria-label', 'Chọn chuyến ' + row.code);
            td.append(checkbox);
            tr.append(td);
            Object.keys(columns).forEach(column => {
                const value = column === 'service' ? services[row.service] : column === 'status' ? statuses[row.status]
                    : column === 'date' ? dateLabel(row.date) : column === 'times' ? times(row) : row[column];
                const td = cell(value, column);
                if (column === 'status') td.firstChild.className = 'rt-badge ' + row.status;
                tr.append(td);
            });
            const actions = document.createElement('td'), group = document.createElement('div');
            group.className = 'rt-row-actions';
            [['detail', 'eye', 'Xem chi tiết'], ['edit', 'edit', 'Sửa chuyến'], ['more', 'more', 'Thao tác khác']].forEach(([action, icon, label]) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.action = action;
                button.dataset.code = row.code;
                button.title = label;
                button.setAttribute('aria-label', label + ' ' + row.code);
                button.innerHTML = '<svg class="rt-ui-icon" aria-hidden="true"><use href="#ct-i-' + icon + '"></use></svg>';
                group.append(button);
            });
            actions.append(group);
            tr.append(actions);
            $('ct-body').append(tr);
        });
        if (!visible.length) {
            const tr = document.createElement('tr'), td = document.createElement('td');
            td.colSpan = 10 - hidden.size;
            td.className = 'rt-empty';
            td.textContent = 'Không có chuyến phù hợp. Hãy điều chỉnh bộ lọc.';
            tr.append(td);
            $('ct-body').append(tr);
        }
        root.querySelectorAll('th[data-col]').forEach(th => th.hidden = hidden.has(th.dataset.col));
        [...root.querySelectorAll('col')].forEach((col, i) => col.hidden = i > 0 && i < 9 && hidden.has(Object.keys(columns)[i - 1]));
        $('ct-result').textContent = filtered.length + ' chuyến phù hợp';
        $('ct-range').textContent = 'Hiển thị ' + (filtered.length ? (page - 1) * pageSize + 1 : 0)
            + '–' + Math.min(page * pageSize, filtered.length) + ' / ' + filtered.length + ' chuyến';
        window.AdminPagination.render($('ct-page'),page,pages,next=>{page=next;render();});
        $('ct-page').title = 'Trang ' + page + ' / ' + pages;
        $('ct-prev').disabled = page === 1;
        $('ct-next').disabled = page === pages;
        updateSelection();
        sizeRows();
    }
    function sizeRows() {
        const wrap = root.querySelector('.rt-table-wrap'), head = root.querySelector('thead');
        const desktop = matchMedia('(min-width:1100px) and (min-height:650px)').matches;
        const height = desktop ? Math.max(30, Math.min(58, Math.floor((wrap.clientHeight - head.offsetHeight - 2) / pageSize))) : 46;
        root.style.setProperty('--rt-row-height', height + 'px');
    }
    new ResizeObserver(sizeRows).observe(root.querySelector('.rt-table-wrap'));

    function routeInfo() {
        const route = catalog.find(row => row.code === $('ct-route').value);
        $('ct-service').value = route ? services[route.service] : '';
        $('ct-supplier').value = route?.supplier || '';
    }
    function edit(code = null) {
        loadRoutes();
        editing = code;
        const row = trips.find(item => item.code === code);
        $('ct-form').reset();
        $('ct-price').value=row?.price||'';
        $('ct-arrival-date').value=row?.arrivalDate||row?.date||'';
        $('ct-error').hidden = true;
        $('ct-route').replaceChildren(new Option('Chọn tuyến đang hoạt động', ''));
        catalog.filter(route => route.status === 'Active').forEach(route => {
            $('ct-route').add(new Option(route.name + ' · ' + route.code, route.code));
        });
        if (row && ![...$('ct-route').options].some(option => option.value === row.routeCode)) {
            $('ct-route').add(new Option(row.routeName + ' · Tuyến lịch sử', row.routeCode));
        }
        if (row) {
            $('ct-route').value = row.routeCode;
            ['plate', 'date', 'depart', 'arrive', 'status'].forEach(name => $('ct-' + name).value = row[name]);
            $('ct-next-day').checked = row.nextDay;
        } else {
            const now = new Date();
            $('ct-date').value = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
        }
        routeInfo();
        if (row && !catalog.some(route => route.code === row.routeCode)) {
            $('ct-service').value = services[row.service];
            $('ct-supplier').value = row.supplier;
        }
        $('ct-status').disabled = !row;
        $('ct-editor-title').textContent = row ? 'Sửa chuyến ' + row.code : 'Thêm chuyến';
        show('ct-editor');
    }
    $('ct-next-day').addEventListener('change',()=>{if(!$('ct-date').value)return;const date=new Date($('ct-date').value+'T12:00:00');date.setDate(date.getDate()+($('ct-next-day').checked?1:0));$('ct-arrival-date').value=[date.getFullYear(),String(date.getMonth()+1).padStart(2,'0'),String(date.getDate()).padStart(2,'0')].join('-')});
    $('ct-date').addEventListener('change',()=>{if(!$('ct-arrival-date').value||$('ct-arrival-date').value<$('ct-date').value)$('ct-arrival-date').value=$('ct-date').value});
    $('ct-arrival-date').addEventListener('change',()=>{$('ct-next-day').checked=$('ct-arrival-date').value>$('ct-date').value});
    $('ct-route').addEventListener('change', routeInfo);
    $('ct-add').addEventListener('click', () => edit());
    $('ct-form').addEventListener('submit', async event => {
        event.preventDefault();
        const previous = trips.find(row => row.code === editing);
        const route = catalog.find(row => row.code === $('ct-route').value);
        const fail = message => { $('ct-error').textContent = message; $('ct-error').hidden = false; };
        if ((!route || route.status !== 'Active') && (!previous || previous.routeCode !== $('ct-route').value)) {
            return fail('Chọn một tuyến đang hoạt động.');
        }
        const number = Math.max(0, ...trips.map(row => Number(row.code.match(/^CH-(\d+)$/)?.[1] || 0))) + 1;
        const row = {
            code: editing || 'CH-' + String(number).padStart(3, '0'),
            routeCode: route?.code || previous.routeCode, routeName: route?.name || previous.routeName,
            service: route?.service || previous.service, supplier: route?.supplier || previous.supplier,
            price: Number($('ct-price').value), plate: $('ct-plate').value.trim(), date: $('ct-date').value,
            depart: $('ct-depart').value, arrive: $('ct-arrive').value,
            arrivalDate: $('ct-arrival-date').value||$('ct-date').value, nextDay: ($('ct-arrival-date').value||$('ct-date').value)>$('ct-date').value, status: previous ? $('ct-status').value : 'Scheduled'
        };
        if (!valid([row])) {
            return fail('Kiểm tra thông tin. Giờ đến phải sau giờ đi; nếu qua đêm, chọn đến vào ngày hôm sau.');
        }
        const [start, end] = interval(row);
        const collision = trips.some(other => {
            const [a, b] = interval(other);
            return other.code !== editing && other.status !== 'Cancelled'
                && normalize(other.plate) === normalize(row.plate) && start < b && end > a;
        });
        if (row.status !== 'Cancelled' && collision) return fail('Phương tiện này đã có chuyến trùng lịch.');
        const next = previous ? trips.map(item => item.code === editing ? row : item) : [...trips, row];
        if (await save(next, 'Đã lưu chuyến.')) $('ct-editor').close();
    });
    $('ct-body').addEventListener('click', event => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;
        active = button.dataset.code;
        const row = trips.find(item => item.code === active);
        if (!row) return;
        if (button.dataset.action === 'edit') return edit(active);
        if (button.dataset.action === 'more') {
            $('ct-actions-title').textContent = 'Thao tác ' + active;
            $('ct-cancel').disabled = row.status !== 'Scheduled';
            return show('ct-actions');
        }
        $('ct-detail-title').textContent = 'Chi tiết chuyến ' + active;
        $('ct-details').replaceChildren();
        [
            ['Tuyến', row.routeName], ['Phương tiện', services[row.service]], ['Biển số / Số hiệu', row.plate],
            ['Nhà cung cấp', row.supplier], ['Ngày khởi hành', dateLabel(row.date)],
            ['Giờ đi – Giờ đến', times(row)], ['Trạng thái', statuses[row.status]]
        ].forEach(([label, value]) => {
            const div = document.createElement('div'), dt = document.createElement('dt'), dd = document.createElement('dd');
            div.className = 'rt-detail-row';
            dt.textContent = label;
            dd.textContent = value;
            div.append(dt, dd);
            $('ct-details').append(div);
        });
        show('ct-detail');
    });
    $('ct-detail-edit').addEventListener('click', () => edit(active));
    ['cancel', 'delete'].forEach(action => $('ct-' + action).addEventListener('click', () => {
        pending = { action, code: active };
        $('ct-confirm-title').textContent = action === 'cancel' ? 'Hủy chuyến?' : 'Xóa chuyến?';
        $('ct-confirm-text').textContent = action === 'cancel'
            ? 'Chuyến ' + active + ' sẽ chuyển sang Đã hủy và không còn mở bán.'
            : 'Xóa chuyến ' + active + ' khỏi dữ liệu hệ thống?';
        show('ct-confirm');
    }));
    $('ct-confirm-save').addEventListener('click', async () => {
        if (!pending) return;
        const row = trips.find(item => item.code === pending.code);
        if (!row) return;
        if (pending.action === 'cancel' && row.status !== 'Scheduled') return notify('Chỉ hủy chuyến đang Sắp khởi hành.');
        const next = pending.action === 'delete' ? trips.filter(item => item.code !== row.code)
            : trips.map(item => item.code === row.code ? { ...item, status: 'Cancelled' } : item);
        if (await save(next, pending.action === 'delete' ? 'Đã xóa chuyến.' : 'Đã hủy chuyến.')) {
            pending = null;
            $('ct-confirm').close();
        }
    });
    root.querySelectorAll('[data-service]').forEach(button => button.addEventListener('click', () => {
        service = button.dataset.service;
        status = 'all';
        page = 1;
        selected.clear();
        render();
    }));
    root.querySelectorAll('[data-status]').forEach(button => button.addEventListener('click', () => {
        status = button.dataset.status;
        page = 1;
        selected.clear();
        render();
    }));
    $('ct-filters').addEventListener('submit', event => {
        event.preventDefault();
        filters = {
            search: $('ct-search').value.trim(), route: $('ct-route-filter').value,
            date: $('ct-date-filter').value, supplier: $('ct-supplier-filter').value
        };
        page = 1;
        selected.clear();
        render();
    });
    $('ct-reset').addEventListener('click', () => {
        if (start24) return location.assign(location.pathname);
        $('ct-filters').reset();
        filters = { search: '', route: '', date: '', supplier: '' };
        service = status = 'all';
        page = 1;
        selected.clear();
        render();
    });
    $('ct-body').addEventListener('change', event => {
        const input = event.target.closest('input[data-code]');
        if (!input) return;
        if (input.checked) selected.add(input.dataset.code);
        else selected.delete(input.dataset.code);
        updateSelection();
    });
    $('ct-select-page').addEventListener('change', event => {
        visible.forEach(row => event.target.checked ? selected.add(row.code) : selected.delete(row.code));
        render();
    });
    $('ct-clear').addEventListener('click', () => { selected.clear(); render(); });
    $('ct-prev').addEventListener('click', () => { page--; render(); });
    $('ct-next').addEventListener('click', () => { page++; render(); });

    Object.entries(columns).forEach(([column, label]) => {
        const wrapper = document.createElement('label'), checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.checked = true;
        checkbox.addEventListener('change', () => {
            if (!checkbox.checked && hidden.size === Object.keys(columns).length - 1) {
                checkbox.checked = true;
                return notify('Giữ lại ít nhất một cột dữ liệu.');
            }
            if (checkbox.checked) hidden.delete(column);
            else hidden.add(column);
            render();
        });
        wrapper.append(checkbox, document.createTextNode(label));
        $('ct-column-options').append(wrapper);
    });
    $('ct-columns').addEventListener('click', () => show('ct-column-dialog'));
    $('ct-export').addEventListener('click', () => {
        const data = selected.size ? filtered.filter(row => selected.has(row.code)) : filtered;
        if (!data.length) return notify('Không có chuyến để xuất.');
        const escape = value => {
            let text = String(value);
            if (/^[\s]*[=+@-]/.test(text)) text = "'" + text;
            return '"' + text.replace(/"/g, '""') + '"';
        };
        const lines = [Object.values(columns), ...data.map(row => [
            row.code, row.routeName, services[row.service], row.plate,
            row.supplier, dateLabel(row.date), times(row), statuses[row.status]
        ])];
        const csv = '\uFEFF' + lines.map(line => line.map(escape).join(',')).join('\r\n');
        const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = 'danh-sach-chuyen.csv';
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        notify('Đã xuất danh sách CSV.');
    });

    loadRoutes();
    refresh();
    render();
    root.dataset.ctReady = 'true';
};

/* Dropdown bộ lọc, đồng bộ giao diện với Quản lý tuyến. */
window.TravelSelects?.refresh();

/* Lịch bộ lọc ngày khởi hành. */
window.TravelDates?.refresh();
