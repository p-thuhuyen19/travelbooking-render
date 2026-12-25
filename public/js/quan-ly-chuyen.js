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
        supplier: 'Nhà cung cấp', date: 'Ngày khởi hành', times: 'Giờ đi – Giờ đến', price: 'Giá vé', status: 'Trạng thái'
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
            const fields = ['code', 'service', 'supplier', 'plate', 'date', 'depart', 'arrive', 'status'];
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
    /* Chuyến sắp chạy đứng trước theo giờ đi, chuyến đã qua xếp sau. */
    function sortTrips() {
        const now = Date.now(), at = new Map(trips.map(row => [row, interval(row)[0]]));
        trips.sort((a, b) => {
            const x = at.get(a), y = at.get(b);
            if ((x >= now) !== (y >= now)) return x >= now ? -1 : 1;
            return x >= now ? x - y : y - x;
        });
    }
    sortTrips();
    let routeOf = new Map();
    function loadRoutes(){catalog=boot.routes.map(row=>({...row}));routeOf=new Map(catalog.map(row=>[row.code,row]));}
    const journey = row => row.origin + ' → ' + row.destination;
    const tripJourney = row => { const route = routeOf.get(row.routeCode); return route ? journey(route) : row.routeName; };
    const money = value => new Intl.NumberFormat('vi-VN').format(value) + ' đ';
    async function save(next,message,onError=notify){
        if(!valid(next))return onError('Dữ liệu không hợp lệ.'),false;
        try{
            const previousRows=new Map(trips.map(row=>[row.code,row])),nextKeys=new Set(next.map(row=>row.code));
            const response=await fetch(boot.url,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({version,changes:next.filter(row=>{const previous=previousRows.get(row.code);return !previous||JSON.stringify(previous)!==JSON.stringify(row)}),removed:trips.filter(row=>!nextKeys.has(row.code)).map(row=>String(row.code))})});
            const data=await response.json();if(!response.ok)throw Error(Object.values(data.errors||{}).flat()[0]||'Không lưu được dữ liệu.');
            trips=data.rows;sortTrips();boot.routes=data.routes;version=data.version;selected.clear();loadRoutes();refresh();render();notify(message);return true;
        }catch(error){onError(error.message||'Mất kết nối. Thay đổi chưa được lưu.');return false}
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
        // Đang xem phương tiện nào thì ô lọc chỉ có tuyến, nhà cung cấp của phương tiện đó.
        const shown = trips.filter(row => service === 'all' || row.service === service);
        options($('ct-route-filter'), shown.map(tripJourney));
        options($('ct-supplier-filter'), shown.map(row => row.supplier));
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
            && (!filters.route || tripJourney(row) === filters.route)
            && (!filters.date || row.date === filters.date)
            && (!filters.supplier || row.supplier === filters.supplier)
            && normalize([row.code, row.routeName, tripJourney(row), row.plate, row.supplier].join(' ')).includes(normalize(filters.search)));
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
                    : column === 'date' ? dateLabel(row.date) : column === 'times' ? times(row) : column === 'price' ? money(row.price) : column === 'routeName' ? tripJourney(row).replaceAll('Thành phố Hồ Chí Minh', 'TP. Hồ Chí Minh') : row[column];
                const td = cell(value, column);
                const route = column === 'routeName' && routeOf.get(row.routeCode);
                if (route) {
                    const line = document.createElement('small');
                    line.className = 'rt-cell-sub';
                    line.textContent = line.title = route.pickup + ' → ' + route.dropoff;
                    td.append(line);
                }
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
            td.colSpan = 11 - hidden.size;
            td.className = 'rt-empty';
            td.textContent = 'Không có chuyến phù hợp. Hãy điều chỉnh bộ lọc.';
            tr.append(td);
            $('ct-body').append(tr);
        }
        root.querySelectorAll('th[data-col]').forEach(th => th.hidden = hidden.has(th.dataset.col));
        [...root.querySelectorAll('col')].forEach((col, i) => col.hidden = i > 0 && i < 10 && hidden.has(Object.keys(columns)[i - 1]));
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

    /* ---------- Form thêm / sửa: mọi ô đều chọn từ danh mục có sẵn ---------- */
    const stopNames = { Bus: 'bến xe', Train: 'ga tàu', Flight: 'sân bay' };
    const pad = value => String(value).padStart(2, '0');
    const isoDate = date => date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    const clock = date => pad(date.getHours()) + ':' + pad(date.getMinutes());
    const shortTime = value => { const date = new Date(value); return clock(date) + ' ' + pad(date.getDate()) + '/' + pad(date.getMonth() + 1); };
    const setTime = (id, value) => { $(id).value = value; $(id).dispatchEvent(new Event('input')); };
    let arrivalTouched = false;

    function setOptions(id, items, wanted) {
        const select = $(id);
        select.replaceChildren(...items.map(([text, value, disabled]) => {
            const option = new Option(text, value);
            option.disabled = Boolean(disabled);
            return option;
        }));
        const usable = items.filter(item => !item[2]).map(item => item[1]);
        select.value = usable.includes(wanted) ? wanted : '';
        if (select.selectedIndex < 0) select.selectedIndex = 0;
        select.dispatchEvent(new Event('input'));
    }
    const chosenJourney = () => {
        const [origin, destination] = $('ct-route').value.split('|');
        return destination ? { origin, destination } : null;
    };
    const pointsIn = (city, mode) => boot.points.filter(point => point.city === city && point.service === mode).map(point => point.name);
    const sameJourney = (route, trip) => route.origin === trip.origin && route.destination === trip.destination;

    /* Đã chọn phương tiện thì chỉ còn các tuyến mà hai đầu có bến, ga hoặc sân bay tương ứng. */
    function fillRoutes(wanted = $('ct-route').value) {
        const mode = $('ct-service').value;
        const journeys = [...new Map(catalog.filter(route => route.status === 'Active' && (!mode || [route.origin, route.destination].every(city => pointsIn(city, mode).length)))
            .map(route => [route.origin + '|' + route.destination, journey(route)]))].sort((a, b) => a[1].localeCompare(b[1], 'vi'));
        setOptions('ct-route', [['Chọn tuyến có sẵn', ''], ...journeys.map(([value, text]) => [text, value])], wanted);
    }
    function fillServices(wanted) {
        const trip = chosenJourney();
        const items = Object.entries(services).map(([mode, name]) => {
            const missing = trip && [trip.origin, trip.destination].find(city => !pointsIn(city, mode).length);
            if (missing) return [name + ' (' + missing + ' chưa có ' + stopNames[mode] + ')', mode, true];
            if (!boot.vehicles.some(vehicle => vehicle.service === mode)) return [name + ' (chưa có xe hoạt động)', mode, true];
            return [name, mode];
        });
        setOptions('ct-service', [['Chọn phương tiện', ''], ...items], wanted);
    }
    function fillSuppliers(wanted = $('ct-supplier').value) {
        const names = [...new Set(boot.vehicles.filter(vehicle => vehicle.service === $('ct-service').value).map(vehicle => vehicle.supplier))];
        setOptions('ct-supplier', [['Tất cả', ''], ...names.map(name => [name, name])], wanted);
    }
    /* Giờ đến = giờ đi + thời gian dự kiến của tuyến, cho tới khi người nhập tự sửa giờ đến. */
    function suggestArrival() {
        const trip = chosenJourney(), start = new Date($('ct-date').value + 'T' + $('ct-depart').value);
        const minutes = trip && catalog.filter(route => sameJourney(route, trip) && route.service === $('ct-service').value).map(route => route.duration).sort((a, b) => a - b)[0]
            || trip && boot.estimates[$('ct-service').value]?.[trip.origin + '|' + trip.destination]?.[1];
        if (!arrivalTouched && minutes && !Number.isNaN(start.getTime())) {
            const end = new Date(start.getTime() + minutes * 60000);
            $('ct-arrival-date').value = isoDate(end);
            setTime('ct-arrive', clock(end));
        }
        $('ct-arrival-date').min = $('ct-date').value;
        const [from, to] = schedule(), length = (to - from) / 60000;
        $('ct-time-hint').textContent = !Number.isFinite(length)
            ? (minutes ? 'Nhập giờ đi, giờ đến được điền theo thời gian dự kiến của tuyến và vẫn sửa được.' : 'Nhập giờ đi và giờ đến.')
            : length <= 0 ? 'Giờ đến phải sau giờ đi. Chuyến chạy qua đêm thì chọn ngày đến là hôm sau.'
                : 'Thời gian chạy: ' + [Math.floor(length / 60) && Math.floor(length / 60) + ' giờ', length % 60 && length % 60 + ' phút'].filter(Boolean).join(' ') + '.';
    }
    const schedule = () => interval({ date: $('ct-date').value, depart: $('ct-depart').value, arrivalDate: $('ct-arrival-date').value || $('ct-date').value, arrive: $('ct-arrive').value });
    /* Chỉ hiện xe đúng phương tiện và không vướng chuyến khác trong khung giờ đã nhập. */
    function fillPlates() {
        const mode = $('ct-service').value, supplier = $('ct-supplier').value, [start, end] = schedule();
        const timed = Number.isFinite(start) && end > start, busy = new Set();
        if (timed) trips.forEach(other => {
            if (other.status === 'Cancelled') return;
            const [a, b] = interval(other);
            if (start < b && end > a) busy.add(other.supplier + '|' + other.plate);
        });
        const fleet = boot.vehicles.filter(vehicle => vehicle.service === mode && (!supplier || vehicle.supplier === supplier));
        const free = fleet.filter(vehicle => !busy.has(vehicle.supplier + '|' + vehicle.plate));
        const before = $('ct-plate').value;
        setOptions('ct-plate', [[!mode ? 'Chọn phương tiện trước' : free.length ? 'Chọn biển số / số hiệu' : 'Không còn xe trống', ''],
            ...free.map(vehicle => [vehicle.plate + ' · ' + vehicle.supplier + ' · ' + vehicle.type, String(vehicle.id)])], before);
        const lost = before && !$('ct-plate').value && fleet.find(vehicle => String(vehicle.id) === before);
        $('ct-plate-hint').textContent = !mode ? '' : lost ? 'Xe ' + lost.plate + ' đã có chuyến trong khung giờ mới. Chọn xe khác.'
            : timed ? free.length + ' xe trống từ ' + shortTime(start) + ' đến ' + shortTime(end) + (busy.size && fleet.length > free.length ? ', ' + (fleet.length - free.length) + ' xe đang bận đã được ẩn.' : '.')
                : fleet.length + ' xe đang hoạt động. Nhập giờ đi và giờ đến để lọc xe còn trống.';
        fillStops();
    }
    const chosenVehicle = () => boot.vehicles.find(vehicle => String(vehicle.id) === $('ct-plate').value);
    function fillStops(reset = false) {
        const trip = chosenJourney(), mode = $('ct-service').value, vehicle = chosenVehicle();
        const known = trip && catalog.filter(route => sameJourney(route, trip) && route.service === mode && route.status === 'Active');
        const usual = known && (known.find(route => route.supplier === vehicle?.supplier) || known[0]);
        [['ct-pickup', trip?.origin, usual?.pickup], ['ct-dropoff', trip?.destination, usual?.dropoff]].forEach(([id, city, common]) => {
            const names = trip && mode ? pointsIn(city, mode) : [];
            const current = !reset && names.includes($(id).value) ? $(id).value : names.includes(common) ? common : names[0];
            setOptions(id, names.length ? names.map(name => [name, name]) : [['Chọn tuyến và phương tiện trước', '']], current);
        });
        routeHint();
    }
    function matchedRoute() {
        const trip = chosenJourney(), vehicle = chosenVehicle();
        const same = trip && vehicle ? catalog.filter(route => sameJourney(route, trip) && route.service === vehicle.service && route.supplier === vehicle.supplier
            && route.pickup === $('ct-pickup').value && route.dropoff === $('ct-dropoff').value) : [];
        return same.find(route => route.status === 'Active') || same[0];
    }
    function routeHint() {
        const vehicle = chosenVehicle(), route = matchedRoute();
        $('ct-route-hint').textContent = !vehicle || editing ? '' : !route
            ? vehicle.supplier + ' chưa có tuyến với điểm đón, trả này. Khi lưu, hệ thống thêm luôn tuyến đó vào Quản lý tuyến.'
            : route.status === 'Active' ? 'Chuyến thuộc tuyến ' + route.code + ' của ' + route.supplier + '.'
                : 'Tuyến ' + route.code + ' của ' + route.supplier + ' đang tạm ngưng. Chọn xe khác hoặc kích hoạt lại tuyến.';
    }
    function edit(code = null) {
        loadRoutes();
        editing = code;
        const row = trips.find(item => item.code === code), today = isoDate(new Date());
        $('ct-form').reset();
        $('ct-error').hidden = true;
        arrivalTouched = Boolean(row);
        $('ct-price').value = row?.price || '';
        $('ct-date').value = row?.date || '';
        ['depart', 'arrive'].forEach(name => setTime('ct-' + name, row?.[name] || ''));
        $('ct-arrival-date').value = row?.arrivalDate || row?.date || '';
        $('ct-date').min = row && row.date < today ? row.date : today;
        if (!row) $('ct-date').value = today;
        const steps = { Scheduled: ['Scheduled', 'Departed', 'Cancelled'], Departed: ['Departed', 'Completed', 'Cancelled'] };
        const allowed = row ? steps[row.status] || [row.status] : ['Scheduled'];
        setOptions('ct-status', allowed.map(value => [statuses[value], value]), row?.status || 'Scheduled');
        $('ct-status').disabled = allowed.length === 1;

        const fixed = ['ct-route', 'ct-service', 'ct-supplier', 'ct-plate', 'ct-pickup', 'ct-dropoff'];
        fixed.forEach(id => $(id).disabled = Boolean(row));
        if (row) {
            const route = routeOf.get(row.routeCode);
            [tripJourney(row), services[row.service], row.supplier, row.plate, route?.pickup || '—', route?.dropoff || '—']
                .forEach((text, i) => setOptions(fixed[i], [[text, text]], text));
            $('ct-plate-hint').textContent = $('ct-route-hint').textContent = '';
        } else {
            setOptions('ct-route', [['Chọn tuyến có sẵn', '']], '');
            fillServices(service === 'all' ? '' : service);
            fillRoutes('');
            fillSuppliers('');
            $('ct-plate').value = '';
            fillPlates();
        }
        const booked = Boolean(row && boot.booked.includes(row.id));
        $('ct-locked').hidden = !row;
        $('ct-locked').textContent = booked ? 'Chuyến đã có khách giữ hoặc đặt ghế nên chưa sửa được. Xử lý các đơn liên quan trước.'
            : 'Tuyến và xe của chuyến đã tạo được giữ nguyên vì sơ đồ ghế gắn với xe. Cần đổi thì thêm chuyến mới.';
        $('ct-save').disabled = booked;
        suggestArrival();
        $('ct-editor-title').textContent = row ? 'Sửa chuyến ' + row.code : 'Thêm chuyến';
        show('ct-editor');
    }
    const onNew = action => () => { if (!editing) action(); };
    $('ct-route').addEventListener('change', onNew(() => { fillServices($('ct-service').value); fillSuppliers(); suggestArrival(); fillPlates(); fillStops(true); }));
    $('ct-service').addEventListener('change', onNew(() => { fillRoutes(); fillSuppliers(''); suggestArrival(); fillPlates(); fillStops(true); }));
    $('ct-supplier').addEventListener('change', onNew(fillPlates));
    $('ct-plate').addEventListener('change', onNew(() => fillStops(true)));
    ['ct-pickup', 'ct-dropoff'].forEach(id => $(id).addEventListener('change', onNew(routeHint)));
    ['ct-date', 'ct-depart', 'ct-arrival-date', 'ct-arrive'].forEach(id => $(id).addEventListener('change', () => {
        if (id.startsWith('ct-arriv')) arrivalTouched = Boolean($(id).value);
        else if ($('ct-arrival-date').value && $('ct-arrival-date').value < $('ct-date').value) $('ct-arrival-date').value = $('ct-date').value;
        suggestArrival();
        if (!editing) fillPlates();
    }));
    $('ct-add').addEventListener('click', () => edit());
    $('ct-form').addEventListener('submit', async event => {
        event.preventDefault();
        const previous = trips.find(row => row.code === editing), vehicle = chosenVehicle(), route = previous ? null : matchedRoute();
        const fail = message => {
            $('ct-error').textContent = message;
            $('ct-error').hidden = false;
            $('ct-error').scrollIntoView({ block: 'nearest' });
        };
        if (!previous && !vehicle) return fail('Chọn biển số / số hiệu của xe chạy chuyến.');
        if (route && route.status !== 'Active') return fail('Tuyến ' + route.code + ' đang tạm ngưng. Chọn xe khác hoặc kích hoạt lại tuyến.');
        const number = Math.max(0, ...trips.map(row => Number(row.code.match(/^CH-(\d+)$/)?.[1] || 0))) + 1;
        const arrivalDate = $('ct-arrival-date').value || $('ct-date').value;
        const row = {
            ...(previous || {
                code: 'CH-' + String(number).padStart(3, '0'), routeCode: route?.code || '', routeName: '', ...chosenJourney(),
                service: vehicle.service, supplier: vehicle.supplier, plate: vehicle.plate, pickup: $('ct-pickup').value, dropoff: $('ct-dropoff').value
            }),
            price: Number($('ct-price').value), date: $('ct-date').value, depart: $('ct-depart').value, arrive: $('ct-arrive').value,
            arrivalDate, nextDay: arrivalDate > $('ct-date').value, status: previous ? $('ct-status').value : 'Scheduled'
        };
        const [start, end] = interval(row);
        if (!(end > start)) return fail('Giờ đến phải sau giờ đi. Chuyến chạy qua đêm thì chọn ngày đến là hôm sau.');
        if ((!previous || interval(previous)[0] !== start) && start <= Date.now()) return fail('Giờ khởi hành ' + shortTime(start) + ' đã qua. Chọn thời điểm trong tương lai.');
        const collision = row.status !== 'Cancelled' && trips.find(other => {
            const [a, b] = interval(other);
            return other.code !== editing && other.status !== 'Cancelled' && other.supplier === row.supplier
                && normalize(other.plate) === normalize(row.plate) && start < b && end > a;
        });
        if (collision) return fail('Xe ' + row.plate + ' đang chạy chuyến ' + collision.code + ' từ ' + shortTime(interval(collision)[0]) + ' đến ' + shortTime(interval(collision)[1]) + '. Chọn giờ khác.');
        $('ct-error').hidden = true;
        $('ct-save').disabled = true;
        const next = previous ? trips.map(item => item.code === editing ? row : item) : [...trips, row];
        const saved = await save(next, previous ? 'Đã lưu chuyến ' + row.code + '.' : 'Đã thêm chuyến ' + row.code + '.', fail);
        $('ct-save').disabled = false;
        if (!saved) return;
        $('ct-editor').close();
        if (!previous) {
            page = Math.floor(Math.max(0, filtered.findIndex(item => item.code === row.code)) / pageSize) + 1;
            render();
        }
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
            ['Tuyến', tripJourney(row) + ' (' + row.routeCode + ')'],
            ['Điểm đón / trả', routeOf.has(row.routeCode) ? routeOf.get(row.routeCode).pickup + ' → ' + routeOf.get(row.routeCode).dropoff : '—'], ['Phương tiện', services[row.service]], ['Biển số / Số hiệu', row.plate],
            ['Nhà cung cấp', row.supplier], ['Ngày khởi hành', dateLabel(row.date)],
            ['Giờ đi – Giờ đến', times(row)], ['Giá vé', money(row.price)], ['Trạng thái', statuses[row.status]]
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
        refresh();
        filters.route = $('ct-route-filter').value;
        filters.supplier = $('ct-supplier-filter').value;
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
        refresh();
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

    window.adminColumns('trips', $('ct-columns'), columns, hidden, render);
    window.adminExport($('ct-export'), {
        title: 'Danh sách chuyến', unit: 'chuyến', sheet: 'Chuyến', file: 'danh-sach-chuyen', columns,
        visible: key => !hidden.has(key),
        cell: (row, key) => ({service: services[row.service], date: dateLabel(row.date), times: times(row), routeName: tripJourney(row), status: statuses[row.status]})[key] ?? row[key],
        filtered: () => filtered,
        selected: () => filtered.filter(row => selected.has(row.code)),
        notify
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
