/* global jQuery */
jQuery(function ($) {
    'use strict';
    const main = document.querySelector('[data-catalog-endpoint]');
    if (!main) return;
    const order = document.querySelector('[data-live-endpoint]');
    const url = order ? order.dataset.liveEndpoint : main.dataset.catalogEndpoint + location.search;
    const last = new Map();
    let running = false, citySignature = JSON.stringify($('#portal-booking').data('cities') || {});

    async function get(url) {
        const response = await fetch(url, {headers:{Accept:'application/json'}, cache:'no-store', signal:AbortSignal.timeout(15000)});
        if (!response.ok) throw new Error(String(response.status));
        return response.json();
    }
    async function refresh() {
        if (running || document.hidden || document.querySelector('dialog[open]')) return;
        running = true;
        try {
            if (document.querySelector('[data-live-region]') || document.getElementById('portal-booking')) {
                const data = await get(url);
                Object.entries(data.regions || {}).forEach(([key, html]) => {
                    const region = document.querySelector('[data-live-region="' + key + '"]');
                    if (!region || last.get(key) === html || region.contains(document.activeElement)) return;
                    const checked = [...region.querySelectorAll('input:checked')].map(i=>[i.name,i.value]);
                    region.innerHTML = html;
                    checked.forEach(([name,value])=>region.querySelectorAll('input').forEach(i=>{if(i.name===name&&i.value===value)i.checked=true;}));
                    last.set(key, html);
                });
                if (data.cities && JSON.stringify(data.cities) !== citySignature) {
                    citySignature = JSON.stringify(data.cities);
                    $(document).trigger('catalog:cities',[data.cities]);
                }
                $(document).trigger('catalog:updated');
                $('[data-live-status]').text('Đã đồng bộ lúc ' + new Date().toLocaleTimeString('vi-VN') + ' · Tự kiểm tra mỗi 5 giây.');
            }
            const selects = [...document.querySelectorAll('[data-trip-seats]')];
            for (const trip of new Set(selects.map(s=>s.dataset.tripSeats))) {
                const data = await get('/chuyen/' + encodeURIComponent(trip) + '/ghe');
                selects.filter(s=>s.dataset.tripSeats===trip).forEach(select=>{
                    const previous = select.value;
                    const current = new Map(data.seats.map(s=>[String(s.MaGhe),s]));
                    for (const option of select.options) {
                        if (!option.value) continue;
                        const seat = current.get(option.value);
                        option.disabled = !seat || !seat.MoBan || Boolean(seat.occupied) || data.trip.TrangThai!=='Scheduled';
                    }
                    if (previous && select.selectedOptions[0]?.disabled) {
                        select.value='';
                        $('[data-seat-status]').text('Ghế bạn chọn vừa thay đổi. Vui lòng chọn ghế còn trống trước khi tạo đơn.');
                    }
                });
            }
        } catch (_) {
            $('[data-live-status], [data-seat-status]').text('Chưa đồng bộ được dữ liệu mới. Đang thử lại; server sẽ kiểm tra lại khi bạn đặt vé.');
        } finally { running = false; }
    }
    window.setInterval(refresh,5000);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});
});
