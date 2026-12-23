// Trang chọn chuyến (máy bay / xe khách / tàu hỏa), một chiều và khứ hồi.
// Dữ liệu lấy từ API JSON của TimChuyenController::data().
(function () {
    'use strict';

    const TC = window.TC;
    if (!TC) return;
    const classLabel = code => TC.classLabels?.[code] || code;

    // ------------------------------------------------------------------
    // Tiện ích
    // ------------------------------------------------------------------

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

    const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]
    ));

    const money = n => Number(n).toLocaleString('vi-VN') + ' đ';
    const pad = n => String(n).padStart(2, '0');

    const norm = text => String(text ?? '')
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd').replace(/Đ/g, 'D')
        .toLowerCase().trim();

    function addDays(dateStr, n) {
        const [y, m, d] = dateStr.split('-').map(Number);
        const dt = new Date(Date.UTC(y, m - 1, d + n));
        return `${dt.getUTCFullYear()}-${pad(dt.getUTCMonth() + 1)}-${pad(dt.getUTCDate())}`;
    }

    function dmy(dateStr) {
        const [y, m, d] = dateStr.split('-');
        return `${d}/${m}/${y}`;
    }

    function debounce(fn, ms) {
        let timer;
        const run=(...args)=>{clearTimeout(timer);timer=setTimeout(()=>fn(...args),ms);};
        run.cancel=()=>clearTimeout(timer);return run;
    }

    const toast = (message, type = 'error') => window.showToast && window.showToast(message, type);

    const ICONS = {
        plane: '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
        bus: '<path d="M8 6v6M15 6v6M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><path d="M9 18h5"/><circle cx="16" cy="18" r="2"/>',
        train: '<path d="M8 3.1V7a4 4 0 0 0 8 0V3.1"/><path d="m9 15-1-1M15 15l1-1"/><path d="M9 19c-2.8 0-5-2.2-5-5v-4a8 8 0 0 1 16 0v4c0 2.8-2.2 5-5 5Z"/><path d="m8 19-2 3M16 19l2 3"/>',
        'map-pin': '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        user: '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        armchair: '<path d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3"/><path d="M3 16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v1.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V11a2 2 0 0 0-4 0z"/><path d="M5 18v2M19 18v2"/>',
        bag: '<rect width="16" height="12" x="4" y="8" rx="2"/><path d="M9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>',
        star: '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        calendar: '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'chevron-down': '<path d="m6 9 6 6 6-6"/>',
        'chevron-left': '<path d="m15 18-6-6 6-6"/>',
        'chevron-right': '<path d="m9 18 6-6-6-6"/>'
    };

    function icon(name, size = 16) {
        return `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="icon" aria-hidden="true">${ICONS[name] || ''}</svg>`;
    }

    // ------------------------------------------------------------------
    // Combobox: nhập để lọc hoặc bấm chọn trong danh sách
    // ------------------------------------------------------------------

    function makeCombo(host, { options, value = '', icon: iconName, placeholder = '', onChange }) {
        host.classList.add('combo');
        host.innerHTML =
            `<span class="combo-ico">${iconName ? icon(iconName, 16) : ''}</span>` +
            `<input type="text" class="combo-input" role="combobox" aria-expanded="false" placeholder="${esc(placeholder)}">` +
            `<span class="combo-caret">${icon('chevron-down', 14)}</span>` +
            '<ul class="combo-list" role="listbox"></ul>';

        const input = $('.combo-input', host);
        const list = $('.combo-list', host);
        let items = options;
        let current = String(value ?? '');
        let shown = [];
        let active = -1;

        const labelOf = v => (items.find(o => String(o.value) === String(v)) || {}).label || '';

        function render(filter) {
            shown = filter ? items.filter(o => norm(o.label).includes(norm(filter))) : items;
            list.innerHTML = shown.length
                ? shown.map((o, i) =>
                    `<li role="option" data-i="${i}" class="${String(o.value) === current ? 'sel' : ''}${i === active ? ' act' : ''}">${esc(o.label)}</li>`
                ).join('')
                : '<li class="empty">Không có kết quả</li>';
        }

        function open(filter) {
            if (!host.classList.contains('open') && innerHeight - input.getBoundingClientRect().bottom < 180) input.scrollIntoView({ block: 'center', behavior: 'instant' });
            list.style.maxHeight = Math.max(40, Math.min(240, innerHeight - input.getBoundingClientRect().bottom - 14)) + 'px';
            active = -1;
            render(filter);
            host.classList.add('open');
            input.setAttribute('aria-expanded', 'true');
        }

        function close() {
            host.classList.remove('open');
            input.setAttribute('aria-expanded', 'false');
        }

        function choose(option, silent) {
            const changed = String(option.value) !== current;
            current = String(option.value);
            input.value = option.label;
            close();
            if (changed && !silent && onChange) onChange(current, option);
        }

        // Gõ chữ khớp một mục thì chọn mục đó; không khớp thì trả về giá trị đang chọn.
        function commit() {
            const text = input.value;
            const exact = items.find(o => norm(o.label) === norm(text));
            const matches = text ? items.filter(o => norm(o.label).includes(norm(text)) || String(o.value) === text.trim()) : [];
            const found = exact || (matches.length === 1 ? matches[0] : null);

            if (found) choose(found);
            else {
                input.value = labelOf(current);
                close();
            }
        }

        input.value = labelOf(current);

        input.addEventListener('focus', () => { input.select(); open(''); });
        input.addEventListener('click', () => { if (!host.classList.contains('open')) open(''); });
        input.addEventListener('input', () => open(input.value));
        input.addEventListener('blur', commit);

        input.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!host.classList.contains('open')) open('');
                active = (active + (event.key === 'ArrowDown' ? 1 : -1) + shown.length) % Math.max(shown.length, 1);
                render(input.value === labelOf(current) ? '' : input.value);
                const act = $('li.act', list);
                if (act) act.scrollIntoView({ block: 'nearest' });
            } else if (event.key === 'Enter') {
                if (host.classList.contains('open')) {
                    event.preventDefault();
                    if (active >= 0 && shown[active]) choose(shown[active]);
                    else commit();
                }
            } else if (event.key === 'Escape') {
                input.value = labelOf(current);
                close();
            }
        });

        // mousedown để chọn trước khi ô nhập mất focus
        list.addEventListener('mousedown', event => {
            event.preventDefault();
            const li = event.target.closest('li[data-i]');
            if (li && shown[li.dataset.i]) choose(shown[li.dataset.i]);
        });

        return {
            get value() { return current; },
            set(v) { current = String(v ?? ''); input.value = labelOf(current); }
        };
    }

    // ------------------------------------------------------------------
    // Trạng thái
    // ------------------------------------------------------------------

    const S = {
        trip: TC.init.trip,
        khach: Number(TC.init.khach) || 1,
        hang: TC.init.hang || '',
        di: String(TC.init.di || ''),
        den: String(TC.init.den || ''),
        ngay: TC.init.ngay,
        ngayVe: TC.init.ngayVe,
        leg: 'di',
        chonDi: null,
        chonVe: null,
        q: '',
        sort: 'de-xuat',
        trang: 1,
        giaTu: '',
        giaDen: '',
        khoang: [],
        ncc: [],
        kieu: [],
        loaiCho: [],
        dung: [],
        gio: [],
        minCho: false,
        strip: { di: null, ve: null },
        data: null,
        seq: 0
    };

    const GROUP_KEY = { khoang: 'khoang', ncc: 'ncc', kieu: 'kieu', loai_cho: 'loaiCho', gio: 'gio', dung: 'dung' };

    const el = {
        form: $('#searchForm'),
        dateDi: $('#dateDi'),
        dateVe: $('#dateVe'),
        fieldVe: $('#fieldVe'),
        legBar: $('#legBar'),
        list: $('#tripList'),
        pager: $('#pager'),
        strip: $('#dateStrip'),
        count: $('#countTitle'),
        sort: $('#sortSel'),
        q: $('#qInput'),
        selBar: $('#selBar'),
        facetBox: $('#facetBox'),
        giaTu: $('#fGiaTu'),
        giaDen: $('#fGiaDen')
    };

    let comboDi, comboDen, comboKhach, comboHang;
    let formTrip=S.trip;
    function isFormDirty() {
        return !!comboDi && (String(comboDi.value)!==String(S.di)||String(comboDen.value)!==String(S.den)||Number(comboKhach.value)!==S.khach||comboHang.value!==S.hang||el.dateDi.value!==S.ngay||(formTrip==='khu-hoi'&&el.dateVe.value!==S.ngayVe)||formTrip!==S.trip);
    }
    const draftNotice=document.createElement('p');draftNotice.className='search-draft-notice';draftNotice.hidden=true;draftNotice.setAttribute('role','status');draftNotice.textContent='Thông tin hành trình đã thay đổi. Bấm Tìm kiếm để cập nhật kết quả.';el.form.append(draftNotice);
    function syncTabLinks() {
        document.querySelectorAll('.svc-tab[href]').forEach(tab=>{
            const url=new URL(tab.href,location.href);
            if(url.pathname===location.pathname||!url.pathname.startsWith('/tim-chuyen/'))return;
            url.search=new URLSearchParams({di:comboDi?.value||S.di,den:comboDen?.value||S.den,ngay:el.dateDi.value||S.ngay,ngay_ve:el.dateVe.value||S.ngayVe,chuyen:formTrip,khach:comboKhach?.value||String(S.khach)}).toString();tab.href=url;
        });
    }
    function updateDraftNotice() {
        const dirty=isFormDirty();
        draftNotice.hidden=!dirty;syncTabLinks();
        el.dateVe.min=dirty?(el.dateDi.value||TC.today):(S.chonDi?.ngay_den||S.ngay);
        if(isFormDirty()){
            el.selBar.hidden=true;document.body.classList.remove('has-selbar');document.body.style.removeProperty('--sb-reserve');
        }else renderSelBar();
    }
    function resetFilters() {
        Object.assign(S,{q:'',giaTu:'',giaDen:'',khoang:[],ncc:[],kieu:[],loaiCho:[],dung:[],gio:[],minCho:false,trang:1});
        el.q.value='';el.giaTu.value='';el.giaDen.value='';
        document.querySelectorAll('#filters input[type="checkbox"]').forEach(box=>{box.checked=false;});
    }



    function ctx() {
        return S.leg === 've'
            ? { di: S.den, den: S.di, ngay: S.ngayVe }
            : { di: S.di, den: S.den, ngay: S.ngay };
    }

    const placeLabel = text => String(text ?? '').replace(/(?:Thành phố|TP\.?)\s+Hồ Chí Minh/giu, 'TP Hồ Chí Minh');
    const locLabel = id => placeLabel(((TC.locations.find(l => String(l.value) === String(id))) || {}).label || '');

    function resetSelection() {
        S.chonDi = null;
        S.chonVe = null;
        S.leg = 'di';
        renderSelBar();
    }

    // ------------------------------------------------------------------
    // Gọi API
    // ------------------------------------------------------------------

    function buildParams() {
        const c = ctx();
        const p = new URLSearchParams();

        p.set('di', c.di);
        p.set('den', c.den);
        p.set('ngay', c.ngay);
        p.set('khach', S.khach);
        if (S.hang) p.set('loai_ghe', S.hang);
        if (S.leg === 've' && S.chonDi) p.set('chuyen_di', S.chonDi.id);

        const strip = S.strip[S.leg];
        if (strip) p.set('strip', strip);

        if (S.q) p.set('q', S.q);
        p.set('sort', S.sort);
        p.set('trang', S.trang);
        if (S.giaTu) p.set('gia_tu', S.giaTu);
        if (S.giaDen) p.set('gia_den', S.giaDen);
        if (S.minCho) p.set('min_cho', '1');

        S.khoang.forEach(v => p.append('khoang[]', v));
        S.ncc.forEach(v => p.append('ncc[]', v));
        S.kieu.forEach(v => p.append('kieu[]', v));
        S.loaiCho.forEach(v => p.append('loai_cho[]', v));
        S.gio.forEach(v => p.append('gio[]', v));
        S.dung.forEach(v => p.append('dung[]', v));

        return p;
    }

    let searchController = null;
    let lastFacetSignature = '';
    const status = document.createElement('div');
    status.className = 'search-update-status';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    el.count.closest('.list-head').after(status);
    status.addEventListener('click', event => { if (event.target.closest('[data-retry]')) load(); });
    function positionStatus() {
        const box = el.list.getBoundingClientRect();
        const top = Math.max(72, box.top);
        const bottom = Math.min(innerHeight, box.bottom);
        const y = bottom - top >= 60 ? (top + bottom) / 2 : innerHeight - 56;
        status.style.left = (box.left + box.width / 2) + 'px';
        status.style.top = y + 'px';
        status.style.maxWidth = box.width + 'px';
    }
    function loadingState(busy, error = '', label = 'Đang cập nhật kết quả…') {
        if (busy !== S.loading) {
            const listen = busy ? 'addEventListener' : 'removeEventListener';
            window[listen]('scroll', positionStatus, { passive: true });
            window[listen]('resize', positionStatus);
        }
        S.loading = busy; S.failed = !!error;
        el.list.classList.toggle('loading', busy);
        el.list.setAttribute('aria-busy', String(busy));
        el.list.querySelectorAll('[data-act="choose"]').forEach(button => { button.disabled = busy || !!error; });
        status.dataset.state = error ? 'error' : busy ? 'loading' : 'idle';
        status.replaceChildren();
        if (error) {
            const message=document.createElement('span');message.textContent=error;
            const retry=document.createElement('button');retry.type='button';retry.dataset.retry='';retry.textContent='Thử lại';
            status.append(message,retry);
        } else if (busy) {
            status.textContent = label;
            positionStatus();
        }
    }

    async function load(label) {
        debouncedLoad.cancel();
        const seq=++S.seq;
        searchController?.abort();
        const controller=new AbortController();searchController=controller;
        renderLegBar();syncUrl();
        if (!S.di || !S.den) {
            loadingState(false);
            el.count.textContent='Vui lòng chọn điểm đi và điểm đến';
            el.list.innerHTML='<div class="empty-box"><strong>Chưa có tuyến để hiển thị</strong>Chọn điểm đi, điểm đến và ngày rồi bấm Tìm kiếm.</div>';
            el.strip.innerHTML='';el.pager.innerHTML='';return;
        }
        if(S.giaTu&&S.giaDen&&Number(S.giaTu)>Number(S.giaDen)){loadingState(false,'Giá từ không được lớn hơn giá đến.');return;}
        loadingState(true, '', label);
        try {
            const response=await fetch(TC.urls.data+'?'+buildParams(),{signal:controller.signal,cache:'no-store',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            const data=await response.json().catch(()=>({}));
            if(seq!==S.seq)return;
            if(!response.ok){loadingState(false,data.message||'Không tải được kết quả mới.');return;}
            const pending=isFormDirty();
            S.data=data;
            if(S.leg==='ve'){
                S.ngayVe=data.ngay;
                if(!pending)el.dateVe.value=data.ngay;
                el.dateVe.min=data.min_ngay;
            }else{
                S.ngay=data.ngay;
                if(!pending)el.dateDi.value=data.ngay;
            }
            S.trang=data.trang;
            if(!S.strip[S.leg])S.strip[S.leg]=addDays(data.ngay,-2);
            loadingState(false);renderAll();syncUrl();updateDraftNotice();
        }catch(error){
            if(seq===S.seq&&error.name!=='AbortError')loadingState(false,'Không kết nối được máy chủ. Vui lòng thử lại.');
        }finally{
            if(seq===S.seq&&S.loading)loadingState(false);
        }
    }
    const debouncedLoad=debounce(() => load('Đang lọc kết quả…'),180);
    const scheduleLoad=()=>{++S.seq;searchController?.abort();loadingState(true, '', 'Đang lọc kết quả…');debouncedLoad();};
    document.querySelectorAll('.svc-tab.active').forEach(tab=>tab.addEventListener('click',event=>event.preventDefault()));


    // ------------------------------------------------------------------
    // Hiển thị
    // ------------------------------------------------------------------

    function renderAll() {
        renderLegBar();
        renderStrip();
        renderCount();
        renderFacets();
        el.facetBox.querySelectorAll('input[data-group]').forEach(box=>{box.checked=S[GROUP_KEY[box.dataset.group]].includes(String(box.value));});
        renderPriceHints();
        renderList();
        renderPager();
        renderSelBar();
    }

    function renderCount() {
        const total = S.data.tong;
        el.count.textContent = total
            ? TC.cfg.countText.replace('{n}', total)
            : 'Không tìm thấy ' + TC.cfg.unit + ' phù hợp';
    }

    function renderPriceHints() {
        const range = S.data.dai_gia || {};
        el.giaTu.placeholder = range.min != null ? money(range.min) : '0';
        el.giaDen.placeholder = range.max != null ? money(range.max) : 'Không giới hạn';
    }

    // --- Lượt đi / lượt về ---

    function legSummary(t) {
        return t ? `${esc(t.ma)} · ${t.gio_di} → ${t.gio_den} · ${money(t.gia)}` : '';
    }

    function renderLegBar() {
        if (S.trip !== 'khu-hoi') {
            el.legBar.hidden = true;
            el.legBar.innerHTML = '';
            return;
        }

        el.legBar.hidden = false;

        const route = (a, b) => `${esc(locLabel(a))} – ${esc(locLabel(b))}`;
        const dayVe = S.ngayVe ? dmy(S.ngayVe) : '';
        const canReturn = !!S.chonDi;

        el.legBar.innerHTML =
            `<button type="button" class="leg-box ${S.leg === 'di' ? 'active' : ''}" data-leg="di">` +
                `<span class="lb-main"><span class="lb-title">Lượt đi</span>` +
                `<span class="lb-route" style="display:block">${route(S.di, S.den)}</span>` +
                (S.chonDi ? `<span class="lb-picked">${legSummary(S.chonDi)}</span>` : '') +
                `</span><span class="lb-date">${icon('calendar', 15)} ${dmy(S.ngay)}</span></button>` +
            `<button type="button" class="leg-box ${S.leg === 've' ? 'active' : ''}" data-leg="ve" ${canReturn ? '' : 'disabled'} ` +
                `title="${canReturn ? '' : 'Hãy chọn chuyến lượt đi trước'}">` +
                `<span class="lb-main"><span class="lb-title">Lượt về</span>` +
                `<span class="lb-route" style="display:block">${route(S.den, S.di)}</span>` +
                (S.chonVe ? `<span class="lb-picked">${legSummary(S.chonVe)}</span>` : '') +
                `</span><span class="lb-date">${icon('calendar', 15)} ${dayVe}</span></button>`;
    }

    el.legBar.addEventListener('click', event => {
        const box = event.target.closest('.leg-box');
        if (!box || box.disabled) return;

        const leg = box.dataset.leg;
        if (leg === S.leg) return;

        S.leg = leg;
        resetFilters();
        S.trang = 1;
        load('Đang cập nhật chuyến…');
    });

    // --- Thanh ngày ---

    function renderStrip() {
        const days = S.data.ngay_thanh;
        const minDay = S.data.min_ngay;
        const start = days[0].ngay;

        const prevDisabled = start <= minDay;

        el.strip.innerHTML =
            `<button type="button" class="strip-arrow" data-shift="-5" aria-label="Các ngày trước" ${prevDisabled ? 'disabled' : ''}>${icon('chevron-left', 14)}</button>` +
            days.map(d => {
                const [wd, dm] = d.nhan.split(', ');
                const selected = d.ngay === S.data.ngay;
                return `<button type="button" class="strip-day ${selected ? 'sel' : ''}" data-date="${d.ngay}" ${d.khoa ? 'disabled' : ''}>` +
                    (d.homnay ? '<small>Hôm nay</small>' : '') +
                    `<span>${wd}, ${dm}</span>` +
                    (d.gia != null ? `<b>${money(d.gia)}</b>` : '<span class="none">—</span>') +
                    '</button>';
            }).join('') +
            `<button type="button" class="strip-arrow" data-shift="5" aria-label="Các ngày sau">${icon('chevron-right', 14)}</button>`;
    }

    el.strip.addEventListener('click', event => {
        const arrow = event.target.closest('.strip-arrow');
        const day = event.target.closest('.strip-day');

        if (arrow && !arrow.disabled) {
            const shift = Number(arrow.dataset.shift);
            const current = S.strip[S.leg] || addDays(S.data.ngay, -2);
            let next = addDays(current, shift);
            if (shift < 0 && next < S.data.min_ngay) next = S.data.min_ngay;
            S.strip[S.leg] = next;
            load('Đang cập nhật chuyến…');
            return;
        }

        if (day && !day.disabled) {
            if(day.dataset.date===(S.leg==='ve'?S.ngayVe:S.ngay))return;
            if (S.leg === 've') {
                S.chonVe=null;
                S.ngayVe = day.dataset.date;
                el.dateVe.value = S.ngayVe;
            } else {
                S.ngay = day.dataset.date;
                el.dateDi.value = S.ngay;
                if (S.trip === 'khu-hoi' && el.dateVe.value < S.ngay) {
                    S.ngayVe = S.ngay;
                    el.dateVe.value = S.ngay;
                }
                // đổi ngày đi thì các lựa chọn cũ không còn đúng
                S.chonDi = null;
                S.chonVe = null;
            }
            S.trang = 1;renderSelBar();
            load('Đang cập nhật chuyến…');
        }
    });

    // --- Bộ lọc bên trái ---

    function renderFacets() {
        const f = S.data.facets;
        const sections = {
            dung: { title: 'Điểm dừng', items: [{ value: '0', label: 'Bay thẳng' }, { value: '1', label: '1 điểm dừng' }, { value: '2', label: '2 điểm dừng trở lên' }] },
            loai_cho: { title: 'Loại chỗ', items: f.loai_cho.map(v => ({ value: v, label: classLabel(v) })) },
            kieu: { title: TC.cfg.kieuTitle, items: f.kieu.map(v => ({ value: v, label: v })) },
            ncc: { title: TC.cfg.nccTitle, items: f.ncc.map(v => ({ value: v.id, label: v.ten })) }
        };

        const signature=JSON.stringify(f);
        if(signature===lastFacetSignature)return;
        lastFacetSignature=signature;
        const closed=new Set([...el.facetBox.querySelectorAll('.f-sec.closed')].map(node=>node.dataset.facet));
        el.facetBox.innerHTML = TC.cfg.facets.map(key => {
            const sec = sections[key];
            if (!sec || !sec.items.length) return '';
            const selected = S[GROUP_KEY[key]].map(String);

            return `<div class="f-sec ${closed.has(key)?'closed':''}" data-facet="${key}">` +
                `<button type="button" class="f-head">${esc(sec.title)} ${icon('chevron-down', 14)}</button>` +
                '<div class="f-body">' +
                sec.items.map(item =>
                    `<label class="chk"><input type="checkbox" data-group="${key}" value="${esc(item.value)}" ${selected.includes(String(item.value)) ? 'checked' : ''}> <span>${esc(item.label)}</span></label>`
                ).join('') +
                '</div></div>';
        }).join('');
    }

    $('#filters').addEventListener('click', event => {
        const head = event.target.closest('.f-head');
        if (head) head.parentElement.classList.toggle('closed');
    });

    $('#filters').addEventListener('change', event => {
        const box = event.target.closest('input[type="checkbox"][data-group]');
        if (!box) return;

        const group = box.dataset.group;

        if (group === 'min_cho') {
            S.minCho = box.checked;
        } else {
            const key = GROUP_KEY[group];
            const value = box.value;
            S[key] = box.checked ? [...new Set([...S[key], value])] : S[key].filter(v => v !== value);
        }

        S.trang = 1;
        scheduleLoad();
    });

    function priceInput(input, key) {
        const apply = debounce(() => {
            S[key] = input.value.replace(/\D/g, '');
            S.trang = 1;
            load('Đang lọc kết quả…');
        }, 400);

        input.addEventListener('input', () => {
            const digits = input.value.replace(/\D/g, '');
            input.value = digits ? Number(digits).toLocaleString('vi-VN') : '';
            apply();
        });
    }

    priceInput(el.giaTu, 'giaTu');
    priceInput(el.giaDen, 'giaDen');

    $('#resetFilters').addEventListener('click', () => {
        Object.assign(S, { q: '', giaTu: '', giaDen: '', khoang: [], ncc: [], kieu: [], loaiCho: [], dung: [], gio: [], minCho: false, trang: 1 });
        el.q.value = '';
        el.giaTu.value = '';
        el.giaDen.value = '';
        $$('#filters input[type="checkbox"]').forEach(box => { box.checked = false; });
        load('Đang lọc kết quả…');
    });

    // --- Tìm kiếm trong danh sách, sắp xếp ---

    function runListSearch() {
        S.q = el.q.value.trim();
        S.trang = 1;
        load('Đang lọc kết quả…');
    }

    $('#qBtn').addEventListener('click', runListSearch);
    el.q.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            runListSearch();
        }
    });

    el.sort.addEventListener('change', () => {
        S.sort = el.sort.value;
        S.trang = 1;
        load('Đang sắp xếp kết quả…');
    });

    // --- Danh sách chuyến ---

    function hue(text) {
        let h = 0;
        for (const ch of String(text)) h = (h * 31 + ch.charCodeAt(0)) % 360;
        return h;
    }

    function initials(name) {
        const words = String(name).trim().split(/\s+/);
        return (words.length > 1 ? words[0][0] + words[words.length - 1][0] : String(name).slice(0, 2)).toUpperCase();
    }

    function isSelected(t) {
        const chosen = S.leg === 've' ? S.chonVe : S.chonDi;
        return !!chosen && chosen.id === t.id;
    }

    function leftBlock(t) {
        const type = TC.cfg.enum;
        const airline = /vietjet/i.test(t.ncc) ? 'VJ' : /bamboo/i.test(t.ncc) ? 'QH' : /vietnam airlines/i.test(t.ncc) ? 'VN' : null;
        const logo = type === 'Flight' && airline
            ? '<img class="tc-brand" src="/images/airline-' + airline + '.png" alt="">'
            : type === 'Flight'
            ? `<span class="tc-logo" style="background:hsl(${hue(t.ncc)},55%,92%);color:hsl(${hue(t.ncc)},55%,28%)">${esc(initials(t.ncc))}</span>`
            : `<span class="tc-ico">${icon(TC.cfg.icon, 22)}</span>`;

        let title;
        let sub;

        if (type === 'Train') {
            title = t.ten_hien_thi || t.ma;
            sub = t.kieu;
        } else if (type === 'Bus') {
            title = t.ncc;
            sub = t.kieu;
        } else {
            title = t.ncc;
            sub = `${t.ma}${t.hang.length ? ' · ' + (t.hang.length===1?t.hang[0].ten:t.hang.length+' hạng ghế') : ''}`;
        }

        return `<div class="tc-left">${logo}<div><div class="tc-title">${esc(title)}</div><div class="tc-sub">${esc(sub)}</div></div></div>`;
    }

    function metaBlock(t) {
        const type = TC.cfg.enum;

        if (type === 'Bus') {
            return t.danh_gia
                ? `<span class="tc-meta">${icon('star', 13)} ${String(t.danh_gia.diem).replace('.', ',')} · ${t.danh_gia.so.toLocaleString('vi-VN')} đánh giá</span>`
                : '<span class="tc-meta">Chưa có đánh giá</span>';
        }

        if (type === 'Train') {
            const parts = [];
            if (t.so_toa) parts.push(`${t.so_toa} toa`);
            if (t.hang.length) parts.push(t.hang.length===1?t.hang[0].ten:t.hang.length+' loại chỗ');
            return `<span class="tc-meta">${icon('armchair', 14)} ${esc(parts.join(' · ') || t.kieu)}</span>`;
        }

        const bag = t.hanh_ly.ky_gui
            ? `${t.hanh_ly.ky_gui} kg ký gửi`
            : (t.hanh_ly.xach_tay ? `${t.hanh_ly.xach_tay} kg xách tay` : 'Chưa có thông tin hành lý');

        return `<span class="tc-meta">${icon('bag', 14)} ${esc(bag.replace('.', ','))}</span>`;
    }

    function showTripDialog(t, trigger) {
        const dialog = document.createElement('dialog');
        dialog.className = 'journey-popup';
        dialog.setAttribute('aria-labelledby','journey-title');
        const vehicle = TC.cfg.enum === 'Flight' ? 'plane' : TC.cfg.icon;
        dialog.innerHTML = `
            <header><h2 id="journey-title">${esc(TC.cfg.detailBtn)}</h2><button type="button" aria-label="Đóng">×</button></header>
            <div class="jp-carrier">${icon(vehicle,22)}<div><strong>${esc(t.ncc)}</strong><small>${esc(t.ma)} · ${dmy(t.ngay_di)}</small></div></div>
            <div class="jp-route">
                <div><b>${esc(t.gio_di)}</b>${esc(placeLabel(t.diem_don))}</div>
                <div>${esc(t.thoi_luong)}<span>${icon(vehicle,18)}</span></div>
                <div><b>${esc(t.gio_den)}${t.qua_ngay ? '<sup>+'+Number(t.qua_ngay)+'</sup>' : ''}</b>${esc(placeLabel(t.diem_tra))}</div>
            </div>
            ${detailBlock(t)}
            <section><h3>Điều kiện vé</h3><p></p></section>
            <footer><div><strong>${t.gia_tu?'Từ ':''}${money(t.gia)}</strong><small>/ người · Đã gồm thuế, phí</small></div>
            <button type="button" class="jp-select">${esc(TC.cfg.chooseBtn)}</button></footer>`;
        dialog.querySelector('section p').textContent = t.chinh_sach || 'Nhà cung cấp chưa cập nhật chính sách.';
        dialog.querySelector('header button').onclick = () => dialog.close();
        dialog.querySelector('.jp-select').onclick = () => {
            const current = S.data.chuyen.find(item => item.id === t.id);
            dialog.close();
            if (current && current.gia === t.gia && !S.loading && !S.failed) choose(current);
            else toast('Thông tin chuyến đã thay đổi. Vui lòng chọn lại.', 'info');
        };
        dialog.addEventListener('close', () => { dialog.remove(); trigger.focus({preventScroll:true}); }, {once:true});
        dialog.onclick = event => {
            const r = dialog.getBoundingClientRect();
            if (event.target === dialog && (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom)) dialog.close();
        };
        document.body.append(dialog);
        dialog.showModal();
    }

    function detailBlock(t) {
        const bags = [];
        if (t.hanh_ly.xach_tay != null) bags.push(`Xách tay ${t.hanh_ly.xach_tay} kg`);
        if (t.hanh_ly.ky_gui != null) bags.push(`Ký gửi ${t.hanh_ly.ky_gui} kg`);

        return '<dl class="tc-details">' +
            `<div><dt>Mã chuyến</dt><dd>${esc(t.ma)}</dd></div>` +
            `<div><dt>Phương tiện</dt><dd>${esc(t.pt)} · ${esc(t.kieu)}</dd></div>` +
            `<div><dt>Nhà cung cấp</dt><dd>${esc(t.ncc)}</dd></div>` +
            `<div><dt>Khoảng cách</dt><dd>${t.km != null ? t.km.toLocaleString('vi-VN') + ' km' : '—'}</dd></div>` +
            `<div><dt>Điểm đi · ${dmy(t.ngay_di)} ${t.gio_di}</dt><dd>${esc(t.dia_chi_don)}</dd></div>` +
            `<div><dt>Điểm đến · ${dmy(t.ngay_den)} ${t.gio_den}</dt><dd>${esc(t.dia_chi_tra)}</dd></div>` +
            `<div class="full"><dt>Hành lý</dt><dd>${esc(bags.join(' · ') || 'Chưa có thông tin')}</dd></div>` +
            '<div class="full"><dt>Hạng / loại chỗ còn trống</dt>' +
            (t.hang.length
                ? '<table><thead><tr><th>Loại</th><th>Còn</th><th>Giá / người</th></tr></thead><tbody>' +
                  t.hang.map(h => `<tr><td>${esc(h.ten)}</td><td>${h.con} chỗ</td><td>${money(h.gia)}</td></tr>`).join('') +
                  '</tbody></table>'
                : '<dd>—</dd>') +
            '</div></dl>';
    }

    function renderCard(t) {
        const selected = isSelected(t);
        const arrow = TC.cfg.enum === 'Flight' ? 'plane' : TC.cfg.icon;

        return `<article class="trip-card result-trip-card ${selected ? 'is-selected' : ''}" data-id="${t.id}">` +
            '<div class="tc-main">' +
                leftBlock(t) +
                '<div class="tc-times">' +
                    `<div class="tc-t"><b>${t.gio_di}</b><small>${esc(placeLabel(t.diem_don))}</small></div>` +
                    `<div class="tc-mid"><span>${esc(t.thoi_luong)}</span><div class="tc-line">${icon(arrow, 16)}</div></div>` +
                    `<div class="tc-t"><b>${t.gio_den}${t.qua_ngay ? `<sup title="Đến ngày ${dmy(t.ngay_den)}">+${t.qua_ngay}</sup>` : ''}</b><small>${esc(placeLabel(t.diem_tra))}${t.qua_ngay?`<span class="tc-arrival-note">Đến ${dmy(t.ngay_den)}</span>`:''}</small></div>` +
                '</div>' +
                '<div class="tc-price">' +
                    `<b>${t.gia_tu?'<span class="tc-price-prefix">Từ </span>':''}${money(t.gia)}</b><small>/ người · Đã gồm thuế, phí</small>` +
                    `<button type="button" class="btn-choose ${selected ? 'chosen' : ''}" data-act="choose">${selected ? 'Đã chọn' : esc(TC.cfg.chooseBtn)}</button>` +
                '</div>' +
            '</div>' +
            '<div class="tc-foot">' +
                metaBlock(t) +
                '<button type="button" class="link-btn" data-act="policy">Chính sách</button>' +
                `<span class="seat-tag">Còn ${t.con_cho} chỗ</span>` +
                `<button type="button" class="detail-btn" data-act="detail" aria-haspopup="dialog">${esc(TC.cfg.detailBtn)} ${icon('chevron-down', 13)}</button>` +
            '</div>' +
        '</article>';
    }

    function renderList() {
        const trips = S.data.chuyen;

        if (!trips.length) {
            el.list.innerHTML = '<div class="empty-box"><strong>Không có chuyến phù hợp</strong>Hãy thử chọn ngày khác trên thanh ngày hoặc nới lỏng bộ lọc.</div>';
            return;
        }

        el.list.innerHTML = trips.map(renderCard).join('');
    }

    el.list.addEventListener('click', event => {
        const button = event.target.closest('[data-act]');
        if (!button) return;

        const card = button.closest('.trip-card');
        const trip = S.data.chuyen.find(t => t.id === Number(card.dataset.id));
        if (!trip) return;

        switch (button.dataset.act) {
            case 'choose':
                choose(trip);
                break;
            case 'detail':
                showTripDialog(trip, button);
                break;
            case 'policy':
                openPolicy(trip);
                break;
        }
    });

    // --- Phân trang ---

    function renderPager() {
        const total = S.data.so_trang;
        if (total <= 1) {
            el.pager.innerHTML = '';
            return;
        }

        const current = S.data.trang;
        let html = `<button type="button" class="page-btn" data-page="${current - 1}" ${current === 1 ? 'disabled' : ''} aria-label="Trang trước">${icon('chevron-left', 14)}</button>`;

        for (let i = 1; i <= total; i++) {
            html += `<button type="button" class="page-btn ${i === current ? 'current' : ''}" data-page="${i}">${i}</button>`;
        }

        html += `<button type="button" class="page-btn" data-page="${current + 1}" ${current === total ? 'disabled' : ''} aria-label="Trang sau">${icon('chevron-right', 14)}</button>`;
        el.pager.innerHTML = html;
    }

    el.pager.addEventListener('click', event => {
        const button = event.target.closest('.page-btn');
        if (!button || button.disabled) return;

        S.trang = Number(button.dataset.page);
        load('Đang tải trang kết quả…').then(() => el.count.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    });

    // ------------------------------------------------------------------
    // Chọn chuyến: một chiều / khứ hồi
    // ------------------------------------------------------------------

    function choose(trip) {
        if(isFormDirty())return toast('Bấm Tìm kiếm để áp dụng thông tin hành trình mới.','info');
        if(S.loading||S.failed)return;
        if (S.leg === 'di') {
            S.chonDi = trip;
            S.chonVe = null; // đổi lượt đi thì phải chọn lại lượt về

            if (S.trip === 'khu-hoi') {
                // Lượt về chỉ mở sau khi đã chọn lượt đi
                S.leg = 've';
                resetFilters();
                S.trang = 1;
                S.strip.ve = null;
                if (!S.ngayVe || S.ngayVe < trip.ngay_den) S.ngayVe = trip.ngay_den;
                el.dateVe.value = S.ngayVe;
                renderSelBar();
                load('Đang tìm chuyến về…');
                return;
            }
        } else {
            S.chonVe = trip;
        }

        const params = new URLSearchParams({outbound: S.chonDi.id, passengers: S.khach});
        if (S.chonVe) params.set('return_trip', S.chonVe.id);
        if (S.hang) params.set('seat', S.hang);
        loadingState(true, '', 'Đang chuyển đến bước chọn ghế…');
        window.addEventListener('pageshow', () => loadingState(false), { once: true });
        window.location.assign(TC.urls.seats + '?' + params);
    }

    // Selection is shown in the outbound/return tabs; no floating confirmation step.
    function renderSelBar() {
        el.selBar.hidden = true;
        el.selBar.replaceChildren();
        document.body.classList.remove('has-selbar');
        document.body.style.removeProperty('--sb-reserve');
    }

    // ------------------------------------------------------------------
    // Chính sách
    // ------------------------------------------------------------------

    const policyModal = $('#policyModal');

    function openPolicy(trip) {
        $('#policyTitle').textContent = 'Chính sách · ' + trip.ncc;
        const body = $('#policyBody');
        body.textContent = trip.chinh_sach || '';
        if (!trip.chinh_sach) body.innerHTML = '<span class="muted">Nhà cung cấp chưa cập nhật chính sách cho dịch vụ này.</span>';
        policyModal.hidden = false;
    }

    function closePolicy() { policyModal.hidden = true; }

    $('#policyClose').addEventListener('click', closePolicy);
    policyModal.addEventListener('click', event => { if (event.target === policyModal) closePolicy(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closePolicy(); });

    // ------------------------------------------------------------------
    // Form tìm kiếm phía trên
    // ------------------------------------------------------------------

    function applyTripMode() {
        const round = formTrip === 'khu-hoi';
        $$('.seg button').forEach(b => b.classList.toggle('on', b.dataset.trip === formTrip));
        el.fieldVe.hidden = !round;el.dateVe.disabled=!round;el.dateVe.required=round;
    }

    function syncUrl() {
        const p = new URLSearchParams({ di: S.di, den: S.den, ngay: S.ngay, khach: S.khach });
        if (S.trip === 'khu-hoi') {
            p.set('chuyen', 'khu-hoi');
            p.set('ngay_ve', S.ngayVe);
        }
        if (S.hang) p.set('hang', S.hang);
        if(S.leg==='di'){
            for(const key of ['q','sort','gia_tu','gia_den','min_cho','trang','khoang[]','ncc[]','kieu[]','loai_cho[]','gio[]','dung[]']){
                const values=buildParams().getAll(key);for(const value of values)p.append(key,value);
            }
        }
        try { history.replaceState(null, '', TC.urls.page + '?' + p); } catch (e) { /* bỏ qua */ }
    }

    function newSearch() {
        resetSelection();resetFilters();
        S.strip={di:null,ve:null};syncUrl();load('Đang tìm chuyến phù hợp…');
    }

    function initForm() {
        const locations = TC.locations.map(l => ({ value: String(l.value), label: placeLabel(l.label) }));

        comboDi = makeCombo($('#comboDi'), { options: locations, value: S.di, icon: 'map-pin', placeholder: 'Chọn hoặc nhập điểm đi', onChange:updateDraftNotice });
        comboDen = makeCombo($('#comboDen'), { options: locations, value: S.den, icon: 'map-pin', placeholder: 'Chọn hoặc nhập điểm đến', onChange:updateDraftNotice });

        const khachOptions = Array.from({ length: 9 }, (_, i) => ({ value: String(i + 1), label: `${i + 1} người lớn` }));
        comboKhach = makeCombo($('#comboKhach'), {
            options: khachOptions,
            value: String(S.khach),
            icon: 'user',
            placeholder: 'Số hành khách',
            onChange: updateDraftNotice
        });

        const classLabels=TC.classLabels||{};
        const hangOptions = [{ value: '', label: TC.cfg.seatAll }, ...TC.hangGhe.map(h => ({ value: h, label: classLabels[h]||h }))];
        comboHang = makeCombo($('#comboHang'), {
            options: hangOptions,
            value: S.hang,
            icon: 'armchair',
            placeholder: TC.cfg.seatAll,
            onChange: updateDraftNotice
        });

        el.dateDi.value = S.ngay;
        el.dateDi.min = TC.today;
        el.dateVe.value = S.ngayVe;
        el.dateVe.min = S.ngay;

        el.dateDi.addEventListener('change', () => {
            if (el.dateDi.value && el.dateVe.value < el.dateDi.value) el.dateVe.value = el.dateDi.value;
            el.dateVe.min = el.dateDi.value || TC.today;
        });

        $$('.seg button').forEach(button => button.addEventListener('click',()=>{
            if(button.dataset.trip===formTrip)return;
            formTrip=button.dataset.trip;
            if(formTrip==='khu-hoi'&&(!el.dateVe.value||el.dateVe.value<el.dateDi.value))el.dateVe.value=addDays(el.dateDi.value||S.ngay,3);
            applyTripMode();updateDraftNotice();
        }));
        el.form.addEventListener('input',updateDraftNotice);
        el.form.addEventListener('change',updateDraftNotice);

        $('#swapBtn').addEventListener('click', () => {
            const a = comboDi.value;
            comboDi.set(comboDen.value);
            comboDen.set(a);updateDraftNotice();
        });

        el.form.addEventListener('submit', event => {
            event.preventDefault();

            const di = comboDi.value;
            const den = comboDen.value;
            const ngay = el.dateDi.value;
            const ngayVe = el.dateVe.value;

            if (!di || !den) return toast('Vui lòng chọn điểm đi và điểm đến từ danh sách.');
            if (di === den) return toast('Điểm đi và điểm đến phải khác nhau.');
            if (!ngay) return toast('Vui lòng chọn ngày đi.');
            if (ngay < TC.today) return toast('Ngày đi không được ở quá khứ.');

            if (formTrip === 'khu-hoi') {
                if (!ngayVe) return toast('Vui lòng chọn ngày về.');
                if (ngayVe < ngay) return toast('Ngày về không được trước ngày đi.');
            }

            S.trip=formTrip;S.khach=Number(comboKhach.value);S.hang=comboHang.value;
            S.di = di;
            S.den = den;
            S.ngay = ngay;
            S.ngayVe = ngayVe || addDays(ngay, 2);

            newSearch();updateDraftNotice();
        });
    }

    // ------------------------------------------------------------------
    // Khởi động
    // ------------------------------------------------------------------

    initForm();
    applyTripMode();
    const initialFilters=new URLSearchParams(location.search);
    S.q=initialFilters.get('q')||'';el.q.value=S.q;
    S.sort=['de-xuat','gia','som','muon','nhanh'].includes(initialFilters.get('sort'))?initialFilters.get('sort'):'de-xuat';el.sort.value=S.sort;
    for(const [param,key] of [['gia_tu','giaTu'],['gia_den','giaDen']]){const value=initialFilters.get(param)||'';S[key]=/^\d+$/.test(value)?value:'';el[key].value=S[key]?Number(S[key]).toLocaleString('vi-VN'):'';}
    for(const [group,key]of Object.entries(GROUP_KEY))S[key]=initialFilters.getAll(group+'[]');
    S.minCho=initialFilters.get('min_cho')==='1';const minChoice=document.querySelector('[data-group="min_cho"]');if(minChoice)minChoice.checked=S.minCho;
    S.trang=Math.max(1,Number(initialFilters.get('trang'))||1);
    updateDraftNotice();load('Đang tìm chuyến phù hợp…');
})();
