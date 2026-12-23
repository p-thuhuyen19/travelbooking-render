(() => {
    const form = document.querySelector('[data-real-seats]');
    if (!form) return;
    const legs = [...form.querySelectorAll('[data-leg]')];
    const count = Number(form.dataset.count);
    const money = n => new Intl.NumberFormat('vi-VN').format(n) + ' đ';
    const total = form.querySelector('[data-seat-total]');
    const next = form.querySelector('button[type=submit]');

    const price = (leg,input) => Number(leg.dataset.fare) + Number(input.dataset.extra);
    const tooltip = document.createElement('div');
    tooltip.className = 'seat-quote';
    tooltip.hidden = true;
    document.body.append(tooltip);
    function quote(label) {
        const input = label.querySelector('input');
        const leg = label.closest('[data-leg]');
        return input.dataset.description + (label.classList.contains('is-unavailable') ? ' · Không khả dụng' :
            '\nGiá vé: ' + money(leg.dataset.fare) + '\nPhụ thu: ' + money(input.dataset.extra) +
            '\nGiá ghế: ' + money(price(leg,input)));
    }
    function showQuote(event) {
        const label = event.target.closest('[data-seat]');
        if (!label) return;
        tooltip.textContent = quote(label);
        tooltip.hidden = false;
        const box = label.getBoundingClientRect();
        tooltip.style.left = Math.max(6,Math.min(innerWidth-tooltip.offsetWidth-6,box.left+(box.width-tooltip.offsetWidth)/2))+'px';
        tooltip.style.top = (box.top>tooltip.offsetHeight+12?box.top-tooltip.offsetHeight-8:box.bottom+8)+'px';
    }
    const hide = () => { tooltip.hidden = true; };
    form.addEventListener('mouseover',showQuote);
    form.addEventListener('focusin',showQuote);
    for (const name of ['mouseout','focusout','change','click']) form.addEventListener(name,hide);
    window.addEventListener('scroll',hide,true);
    window.addEventListener('resize',hide);
    function updateSeatLabels(leg) {
        for (const label of leg.querySelectorAll('[data-seat]')) {
            label.removeAttribute('title');
            label.querySelector('input').setAttribute('aria-label', quote(label));
        }
    }
    legs.forEach(updateSeatLabels);
    const unit = leg => leg.querySelector('[data-bus="Sleeper"]') ? 'giường' : 'ghế';
    function sync() {
        let amount = 0;
        let complete = true;
        for (const leg of legs) {
            for (const tab of leg.querySelectorAll('[data-coach-target]')) {
                const panel = leg.querySelector('[data-coach-panel="'+tab.dataset.coachTarget+'"]');
                const free = panel.querySelectorAll('.flow-seat:not(.is-unavailable)').length;
                tab.querySelector('[data-free]').textContent = free+' chỗ trống';
                tab.title = free+' chỗ trống';
                tab.classList.toggle('sold', !free);
            }
            const inputs = [...leg.querySelectorAll('.flow-seat input')];
            const chosen = inputs.filter(input => input.checked);
            if (chosen.length !== count) complete = false;
            for (const input of inputs) {
                input.disabled = input.closest('.flow-seat').classList.contains('is-unavailable')
                    || (!input.checked && chosen.length >= count);
            }
            const description = chosen.map(input => input.dataset.label).join(', ') || 'Chưa chọn ghế';
            const selection = form.querySelector('[data-selection-for="'+leg.dataset.leg+'"]');
            const rows = chosen.map(input => {
                const row = document.createElement('span');
                const cost = document.createElement('b');
                cost.textContent = money(price(leg,input));
                row.append(input.dataset.label,cost);
                return row;
            });
            selection.replaceChildren(...(rows.length ? rows : ['Chưa chọn ghế']));
            const choice = leg.querySelector('[data-choice]');
            if (choice) choice.textContent = description;
            const subtotal = chosen.reduce((sum,input) => sum + price(leg,input),0);
            form.querySelector('[data-count-for="'+leg.dataset.leg+'"]').textContent = chosen.length+'/'+count+' '+unit(leg);
            form.querySelector('[data-subtotal="'+leg.dataset.leg+'"]').textContent = money(subtotal);
            amount += subtotal;
        }
        total.textContent = money(amount);
        next.disabled = !complete;
    }

    form.addEventListener('click', event => {
        const button = event.target.closest('[data-coach-target]');
        if (!button) return;
        const leg = button.closest('[data-leg]');
        leg.querySelectorAll('[data-coach-target]').forEach(tab => tab.setAttribute('aria-pressed',String(tab===button)));
        leg.querySelectorAll('[data-coach-panel]').forEach(panel => panel.hidden=panel.dataset.coachPanel!==button.dataset.coachTarget);
    });
    form.addEventListener('change', event => {
        const leg = event.target.closest('[data-leg]');
        if (!leg) return;
        holdSeat(leg, event.target);
        const selected = leg.querySelectorAll('input:checked').length;
        leg.querySelector('[data-seat-message]').textContent = 'Đã chọn '+selected+'/'+count+' '+unit(leg)+'. Bấm lại để bỏ chọn.';
        sync();
    });
    form.addEventListener('submit',event => {
        sync();
        if (next.disabled) event.preventDefault();
    });

    // Bấm chọn là khóa ghế trên máy chủ ngay; bỏ chọn là nhả ghế.
    let pending = 0;
    async function holdSeat(leg, input) {
        const on = input.checked;
        const message = leg.querySelector('[data-seat-message]');
        pending++;
        try {
            const response = await fetch(form.dataset.holdUrl, {method:'POST', headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':form.elements._token.value},
                body:JSON.stringify({flow_key:form.elements.flow_key.value, trip:leg.dataset.trip, seat:input.value, on})});
            if ([409,419].includes(response.status)) { location.reload(); return; }
            const data = await response.json();
            if (response.ok) window.seatHold(data.remaining);
            else if (on) {
                input.checked = false;
                if (response.status === 422) input.closest('[data-seat]').classList.add('is-unavailable');
                message.textContent = data.errors?.booking?.[0] || 'Chưa giữ được ghế. Vui lòng bấm lại.';
            }
        } catch {
            if (on) input.checked = false;
            message.textContent = 'Mất kết nối, chưa giữ được ghế. Vui lòng bấm lại.';
        } finally {
            pending--;
            sync();
        }
    }
    document.addEventListener('seat-hold-ended', () => refresh());

    let busy = false;
    async function refresh() {
        if (document.hidden || busy || pending) return;
        busy = true;
        try {
            for (const leg of legs) {
                const response = await fetch(leg.dataset.seatEndpoint,{headers:{Accept:'application/json'},cache:'no-store'});
                if (!response.ok) throw Error();
                const data = await response.json();
                if (pending) return;
                const mine = data.mine && new Set(data.mine.map(String));
                if (mine) window.seatHold(data.remaining);
                const rows = new Map(data.seats.map(row => [String(row.MaGhe), row]));
                const message = leg.querySelector('[data-seat-message]');
                let lost = false, changed = Number(leg.dataset.fare) !== Number(data.trip.GiaVe);
                leg.dataset.fare = data.trip.GiaVe;
                let updateRates = changed;
                for (const label of leg.querySelectorAll('[data-seat]')) {
                    const row = rows.get(label.dataset.seat);
                    const input = label.querySelector('input');
                    const unavailable = !row || !Number(row.MoBan) || !!Number(row.occupied);
                    if (mine?.has(label.dataset.seat)) input.checked = true;
                    if (input.checked && (unavailable || (mine && !mine.has(label.dataset.seat)))) {
                        input.checked = false;
                        lost = true;
                    }
                    if (row && Number(input.dataset.extra) !== Number(row.PhuThu)) {
                        if (input.checked) changed = true;
                        updateRates = true;
                        input.dataset.extra = row.PhuThu;
                    }
                    const wasUnavailable = label.classList.contains('is-unavailable');
                    label.classList.toggle('is-unavailable', unavailable);
                    if (unavailable !== wasUnavailable) input.setAttribute('aria-label',quote(label));
                }
                if (updateRates) { hide(); updateSeatLabels(leg); }
                if (lost) message.textContent = 'Ghế bạn chọn đã hết giờ giữ hoặc hết chỗ. Vui lòng chọn lại.';
                else if (changed) message.textContent = 'Giá vé hoặc phụ thu vừa thay đổi. Vui lòng kiểm tra lại tổng tiền.';
                sync();
            }
        } catch {
            for (const leg of legs) leg.querySelector('[data-seat-message]').textContent='Chưa cập nhật được ghế. Hệ thống sẽ kiểm tra lại khi tiếp tục.';
        } finally { busy = false; }
    }
    sync();
    window.addEventListener('pageshow', () => { sync(); refresh(); });
    // Ghế người khác vừa giữ phải xám đi gần như ngay.
    setInterval(refresh,2000);
    document.addEventListener('visibilitychange', refresh);
})();
