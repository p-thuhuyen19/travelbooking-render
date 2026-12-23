(() => {
    'use strict';
    function start() {
        const cfg = JSON.parse(document.getElementById('cg-config').textContent);
        const $ = id => document.getElementById(id);
        const all = selector => [...document.querySelectorAll(selector)];
        const key = 'travelbooking.seats.v2:' + cfg.ma;
        const train = cfg.loai === 'tau-hoa', plane = cfg.loai === 'may-bay';
        const initialCoach = String(cfg.soDo.toaMacDinh);
        let state = cfg.luot.map(() => ({ vue: initialCoach, choix: null }));
        let timer, focusBefore;

        function validSeat(coach, seat) {
            const blocked = cfg.soDo.toa[coach];
            if (!Array.isArray(blocked) || blocked.includes(seat)) return false;
            if (plane) return /^(?:[1-9]|1[0-2])[A-F]$/.test(seat);
            const number = Number(seat);
            return /^\d{2}$/.test(seat) && number >= 1 && number <= cfg.soDo.soGhe;
        }
        function normalize(raw) {
            if (!Array.isArray(raw) || raw.length !== state.length) return null;
            return raw.map(value => {
                const vue = train && /^[1-6]$/.test(String(value?.vue)) ? String(value.vue) : initialCoach;
                const choice = value?.choix;
                return {
                    vue,
                    choix: choice && validSeat(String(choice.toa), String(choice.ghe))
                        ? { toa: String(choice.toa), ghe: String(choice.ghe) } : null
                };
            });
        }
        function notify(message) {
            clearTimeout(timer);
            $('cg-toast').textContent = message;
            $('cg-toast').hidden = false;
            timer = setTimeout(() => $('cg-toast').hidden = true, 4000);
        }
        cfg.chonCu.forEach((choice, i) => {
            if (state[i] && validSeat(String(choice.toa), String(choice.ghe))) {
                state[i] = { vue: String(choice.toa), choix: { toa: String(choice.toa), ghe: String(choice.ghe) } };
            }
        });
        try {
            const saved = localStorage.getItem(key);
            const stored = saved ? JSON.parse(saved) : null;
            const restored = stored?.ma === cfg.ma ? normalize(stored.state) : null;
            if (restored) state = restored;
        } catch { notify('Chưa đọc được lựa chọn đã lưu trên trình duyệt.'); }

        function image(file, className = '') {
            const img = document.createElement('img');
            img.src = cfg.taiNguyen + '/' + file;
            img.alt = '';
            img.className = className;
            return img;
        }
        function kind(seat) {
            return Object.keys(cfg.soDo.phiChonGhe).find(key => parseInt(seat,10) <= cfg.soDo.phiChonGhe[key].denHang);
        }
        const money = value => new Intl.NumberFormat('vi-VN').format(value) + ' đ';
        const seatPrice = seat => cfg.soDo.phiChonGhe[kind(seat)];
        function art(seat, status) {
            return plane ? 'ghe-bay-' + (status === 'trong' ? kind(seat) : status) + '.svg'
                : 'ghe-' + (train ? 'tau' : 'xe') + '-' + status + '.svg';
        }
        function seatButton(i, seat, x, y) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'cg-seat' + (plane ? ' cg-air-seat' : train ? ' cg-train-seat' : '');
            button.dataset.seat = seat;
            button.dataset.leg = i;
            button.dataset.coach = state[i].vue;
            button.style.left = x + 'px';
            button.style.top = y + 'px';
            button.disabled = !validSeat(state[i].vue, seat);
            button.append(image(art(seat, button.disabled ? 'da-dat' : 'trong'), 'cg-seat-art'));
            const label = document.createElement('span');
            label.className = plane ? 'cg-sr' : 'cg-seat-number';
            label.textContent = seat;
            button.append(label);
            if (!plane) button.append(image(button.disabled ? 'dau-da-dat.svg' : 'dau-chon.svg', 'cg-seat-mark'));
            return button;
        }
        function label(stage, text, x, y, className) {
            const span = document.createElement('span');
            span.className = className;
            span.textContent = text;
            span.style.left = x + 'px';
            span.style.top = y + 'px';
            stage.append(span);
        }
        function drawBoard(i) {
            const stage = document.querySelector('[data-map-stage="' + i + '"]');
            stage.replaceChildren();
            stage.className = 'cg-map-stage ' + (plane ? 'cg-plane-stage' : train ? 'cg-train-stage' : 'cg-bus-stage');
            stage.dataset.width = plane ? 1048 : train ? 888 : 624;
            stage.dataset.height = plane ? 298 : train ? 326 : 783;
            if (plane) {
                stage.append(image('than-may-bay.png', 'cg-plane-body'));
                label(stage, 'WC', 129, 195, 'cg-facility-label');
                label(stage, 'WC', 880, 191, 'cg-facility-label');
                const xs = [786, 731, 675, 620, 564, 509, 453, 398, 342, 287, 231, 176];
                const ys = [49, 73, 98, 167, 191, 216];
                for (let row = 1; row <= 12; row++) {
                    label(stage, row, xs[row - 1], 137, 'cg-row-label');
                    'ABCDEF'.split('').forEach((letter, j) => stage.append(seatButton(i, row + letter, xs[row - 1], ys[j])));
                }
                'ABCDEF'.split('').forEach((letter, j) => label(stage, letter, 830, ys[j], 'cg-letter-label'));
            } else if (train) {
                const aisle = document.createElement('span');
                aisle.className = 'cg-train-aisle';
                aisle.textContent = 'Lối đi';
                stage.append(aisle);
                for (let column = 0; column < 8; column++) {
                    const first = 29 - column * 4;
                    [24, 87, 186, 249].forEach((y, j) => {
                        stage.append(seatButton(i, String(first + j).padStart(2, '0'), 44 + column * 104, y));
                    });
                }
                document.querySelector('[data-coach-label="' + i + '"]').textContent = 'Toa ' + state[i].vue + ' · 32 chỗ';
            } else {
                const aisle = document.createElement('span');
                aisle.className = 'cg-bus-aisle';
                stage.append(aisle, image('vo-lang.svg', 'cg-wheel'));
                for (let number = 1; number <= 45; number++) {
                    const last = number >= 41, column = last ? number - 41 : (number - 1) % 4;
                    const x = (last ? [39, 152, 264, 376, 489] : [39, 152, 376, 489])[column];
                    const y = last ? 696 : 86 + Math.floor((number - 1) / 4) * 61;
                    stage.append(seatButton(i, String(number).padStart(2, '0'), x, y));
                }
            }
        }
        function update(persist = false) {
            state.forEach((value, i) => {
                const text = value.choix ? (train ? 'Toa ' + value.choix.toa + ' · ' : '') + 'Ghế ' + value.choix.ghe + (plane ? ' · ' + seatPrice(value.choix.ghe).ten + ' · +' + money(seatPrice(value.choix.ghe).gia) : '') : 'Chưa chọn ghế';
                document.querySelector('[data-choice="' + i + '"]').textContent = train && value.choix ? 'Đã chọn ' + text.toLowerCase() : text;
                const viewing = document.querySelector('[data-viewing-coach="' + i + '"]');
                if (viewing) viewing.textContent = 'Đang xem toa ' + value.vue;
                const selectedCoach = document.querySelector('[data-selected-coach="' + i + '"]');
                if (selectedCoach) selectedCoach.textContent = value.choix
                    ? 'Đã chọn toa ' + value.choix.toa + ' · Ghế ' + value.choix.ghe : 'Chưa chọn ghế';
                const caption = document.querySelector('[data-seat-caption="' + i + '"]');
                if (caption) caption.textContent = text;
                document.querySelector('[data-input-seat="' + i + '"]').value = value.choix?.ghe || '';
                document.querySelector('[data-input-coach="' + i + '"]').value = value.choix?.toa || (train ? value.vue : '0');
            });
            if (plane) {
                let total = cfg.luot.reduce((sum,leg) => sum + leg.gia + leg.thue + leg.phi,0);
                state.forEach((value,i) => {
                    const price = value.choix ? seatPrice(value.choix.ghe).gia : 0;
                    total += price;
                    const row = document.querySelector('[data-seat-fee="' + i + '"]');
                    row.querySelector('span').textContent = 'Phí chọn ghế' + (value.choix ? ' ' + value.choix.ghe : '') + (cfg.khuHoi ? ' · ' + cfg.luot[i].nhan.toLowerCase() : '');
                    row.querySelector('strong').textContent = value.choix ? money(price) : 'Chưa chọn';
                });
                document.querySelector('.cg-total b').textContent = money(total);
            }
            all('[data-seat]').forEach(button => {
                const chosen = state[Number(button.dataset.leg)].choix;
                const active = !!chosen && chosen.toa === button.dataset.coach && chosen.ghe === button.dataset.seat;
                const status = button.disabled ? 'da-dat' : active ? 'dang-chon' : 'trong';
                button.classList.toggle('selected', active);
                button.setAttribute('aria-pressed', String(active));
                button.setAttribute('aria-label', (train ? 'Toa ' + button.dataset.coach + ', ' : '') + 'Ghế '
                    + button.dataset.seat + ', ' + (button.disabled ? 'đã đặt' : active ? 'đang chọn' : 'còn trống'));
                button.title = button.getAttribute('aria-label');
                if (plane && !button.disabled) {
                    const description = ', ' + seatPrice(button.dataset.seat).ten + ', phí chọn chỗ ' + money(seatPrice(button.dataset.seat).gia);
                    button.setAttribute('aria-label', button.getAttribute('aria-label') + description);
                    button.title = button.getAttribute('aria-label');
                }
                const src = cfg.taiNguyen + '/' + art(button.dataset.seat, status);
                if (button.firstChild.getAttribute('src') !== src) button.firstChild.src = src;
            });
            all('[data-select-coach]').forEach(button => {
                const active = button.dataset.selectCoach === state[Number(button.dataset.leg)].vue;
                button.setAttribute('aria-pressed', String(active));
                button.classList.toggle('selected', active);
                button.firstChild.src = cfg.taiNguyen + '/toa-' + (button.disabled ? 'het-cho' : active ? 'dang-xem' : 'con-cho') + '.svg';
            });
            const complete = state.every(value => value.choix && validSeat(value.choix.toa, value.choix.ghe));
            $('cg-continue').disabled = !complete;
            $('cg-continue').title = complete ? 'Tiếp tục điền thông tin'
                : cfg.khuHoi ? 'Chọn ghế cả hai lượt để tiếp tục' : 'Chọn ghế để tiếp tục';
            if (persist) {
                try { localStorage.setItem(key, JSON.stringify({ ma: cfg.ma, state })); }
                catch { notify('Lựa chọn chưa lưu được trên trình duyệt. Bạn vẫn có thể tiếp tục.'); }
            }
            scale();
        }
        let scaleFrame = 0;
        function scale() {
            if (scaleFrame) return;
            scaleFrame = requestAnimationFrame(() => { scaleFrame = 0; fitMaps(); });
        }
        function fitMaps() {
            all('[data-map-viewport]').forEach(viewport => {
                const available = viewport.clientWidth;
                if (!available) return;
                const stage = viewport.querySelector('.cg-map-stage');
                const width = Number(stage.dataset.width), height = Number(stage.dataset.height);
                let sizer = stage.parentElement;
                if (sizer === viewport) {
                    sizer = document.createElement('div');
                    sizer.className = 'cg-map-sizer';
                    viewport.append(sizer);
                    sizer.append(stage);
                }
                let ratio = Math.min(1, available / width);
                if (window.matchMedia('(max-width:600px)').matches) {
                    const seat = stage.querySelector('[data-seat]');
                    if (seat) ratio = Math.max(ratio, 44 / Math.min(seat.offsetWidth, seat.offsetHeight));
                }
                let hint = viewport.previousElementSibling;
                if (!hint?.classList.contains('cg-scroll-hint')) {
                    hint = document.createElement('p');
                    hint.className = 'cg-scroll-hint cg-muted';
                    hint.textContent = 'Kéo ngang để xem và chọn ghế. Có thể dùng phím mũi tên khi chọn khung sơ đồ.';
                    viewport.before(hint);
                    viewport.tabIndex = 0;
                    viewport.setAttribute('role', 'region');
                    viewport.setAttribute('aria-label', 'Sơ đồ ghế ' + cfg.luot[Number(viewport.dataset.mapViewport)].nhan);
                }
                // Round down the scale, then reserve whole pixels for the rendered box.
                // Subpixel errors must never switch scrollbars on and off.
                ratio = Math.floor(ratio * 1000000) / 1000000;
                const renderedWidth = Math.ceil(width * ratio);
                const renderedHeight = Math.ceil(height * ratio);
                const scrollable = renderedWidth > available + 1;
                hint.hidden = !scrollable;
                const style = (element, property, value) => { if (element.style[property] !== value) element.style[property] = value; };
                style(sizer, 'width', renderedWidth + 'px');
                style(sizer, 'height', renderedHeight + 'px');
                style(stage, 'width', width + 'px');
                style(stage, 'height', height + 'px');
                style(stage, 'transform', 'scale(' + ratio + ')');
                style(viewport, 'overflowX', scrollable ? 'auto' : 'hidden');
                style(viewport, 'overflowY', 'hidden');
                const layoutKey = available + ':' + ratio;
                if (viewport.dataset.scrollLayout !== layoutKey) {
                    viewport.dataset.scrollLayout = layoutKey;
                    const selectedSeat = stage.querySelector('[data-seat].selected') || (plane ? stage.querySelector('[data-seat="1A"]') : null);
                    viewport.scrollLeft = selectedSeat && scrollable
                        ? selectedSeat.offsetLeft * ratio - available / 2 + selectedSeat.offsetWidth * ratio / 2 : 0;
                }
                style(viewport, 'height', (renderedHeight + (scrollable ? 18 : 0)) + 'px');
            });
        }

        cfg.luot.forEach((_, i) => {
            if (train) {
                const coaches = document.querySelector('[data-carriages="' + i + '"]');
                for (let n = 7; n >= 1; n--) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'cg-coach';
                    button.dataset.selectCoach = n;
                    button.dataset.leg = i;
                    button.disabled = n === 7;
                    button.setAttribute('aria-label', 'Toa ' + n + (n === 7 ? ', hết chỗ' : ''));
                    const text = document.createElement('span');
                    text.textContent = n;
                    button.append(image('toa-con-cho.svg'), text);
                    coaches.append(button);
                }
                const engine = document.createElement('span');
                engine.className = 'cg-engine';
                engine.append(image('dau-tau.svg'), document.createTextNode('SE8'));
                coaches.append(engine);
            }
            drawBoard(i);
        });
        document.querySelector('.cg-layout').addEventListener('click', event => {
            const coach = event.target.closest('button[data-select-coach]');
            if (coach && !coach.disabled) {
                const i = Number(coach.dataset.leg);
                state[i].vue = coach.dataset.selectCoach;
                drawBoard(i);
                update(true);
                return;
            }
            const seat = event.target.closest('button[data-seat]');
            if (!seat || seat.disabled) return;
            const i = Number(seat.dataset.leg), previous = state[i].choix;
            state[i].choix = previous?.ghe === seat.dataset.seat && previous?.toa === seat.dataset.coach
                ? null : { toa: seat.dataset.coach, ghe: seat.dataset.seat };
            update(true);
        });
        const observedWidths = new WeakMap();
        const observer = new ResizeObserver(entries => {
            let changed = false;
            entries.forEach(entry => {
                const width = entry.target.clientWidth;
                if (observedWidths.get(entry.target) !== width) {
                    observedWidths.set(entry.target, width);
                    changed = true;
                }
            });
            if (changed) scale();
        });
        all('[data-map-viewport]').forEach(element => observer.observe(element));
        window.addEventListener('resize', scale);
        window.addEventListener('pageshow', scale);
        window.addEventListener('pagehide', () => { cancelAnimationFrame(scaleFrame); scaleFrame = 0; });
        $('cg-continue-form').addEventListener('submit', event => {
            if (!state.every(value => value.choix && validSeat(value.choix.toa, value.choix.ghe))) {
                event.preventDefault();
                notify('Vui lòng chọn đủ ghế trước khi tiếp tục.');
            }
        });

        function open(id) {
            focusBefore = document.activeElement;
            all('dialog[open]').forEach(dialog => dialog.close());
            $(id).showModal();
        }
        all('[data-open-policy]').forEach(button => button.addEventListener('click', () => open('cg-policy')));
        all('[data-open-chat]').forEach(button => button.addEventListener('click', () => window.location.assign('/trung-tam-ho-tro')));
        all('.cg-dialog').forEach(dialog => {
            dialog.addEventListener('click', event => {
                if (event.target.closest('[data-close]')) dialog.close();
                else if (event.target === dialog) {
                    const r = dialog.getBoundingClientRect();
                    if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
                }
            });
            dialog.addEventListener('close', () => {
                if (!document.querySelector('dialog[open]')) focusBefore?.focus();
            });
        });

        const fee = $('cg-fee-button'), tip = $('cg-fee-tip'), wrapper = fee.closest('.cg-fee-wrap');
        let feePinned = false;
        function showFee(value) { tip.hidden = !value; fee.setAttribute('aria-expanded', String(value)); }
        wrapper.addEventListener('mouseenter', () => showFee(true));
        wrapper.addEventListener('mouseleave', () => { if (!feePinned) showFee(false); });
        wrapper.addEventListener('focusin', () => showFee(true));
        wrapper.addEventListener('focusout', event => {
            if (!feePinned && !wrapper.contains(event.relatedTarget)) showFee(false);
        });
        fee.addEventListener('click', () => { feePinned = !feePinned; showFee(feePinned); });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') { feePinned = false; showFee(false); }
        });
        document.addEventListener('click', event => {
            if (!wrapper.contains(event.target)) { feePinned = false; showFee(false); }
        });

        function chat(text) {
            const body = $('cg-chat-body'), user = document.createElement('p'), reply = document.createElement('p');
            user.className = 'cg-message user';
            user.textContent = text;
            reply.className = 'cg-message';
            reply.textContent = /đổi|hủy|vé/i.test(text)
                ? 'Trả lời mẫu: Bạn có thể xem điều kiện đổi/hủy trong phần Chính sách của chuyến.'
                : /thanh toán/i.test(text)
                ? 'Trả lời mẫu: Kiểm tra tổng tiền và thông tin hành trình trước khi thanh toán.'
                : 'Trả lời mẫu: Đây là khung hỗ trợ mô phỏng. Tin nhắn chưa được gửi tới nhân viên.';
            body.append(user, reply);
            body.scrollTop = body.scrollHeight;
        }
        all('[data-chat-topic]').forEach(button => button.addEventListener('click', () => chat(button.textContent.trim())));
        $('cg-chat-form').addEventListener('submit', event => {
            event.preventDefault();
            const text = $('cg-chat-input').value.trim();
            if (!text) return;
            chat(text);
            $('cg-chat-input').value = '';
        });
        window.addEventListener('storage', event => {
            if (event.key !== key) return;
            try {
                const data = event.newValue ? JSON.parse(event.newValue) : null;
                const incoming = data?.ma === cfg.ma ? normalize(data.state) : null;
                if (!incoming) return;
                state = incoming;
                cfg.luot.forEach((_, i) => drawBoard(i));
                update();
            } catch {}
        });
        update();
        document.body.dataset.cgReady = 'true';
    }
    function boot() {
        try { start(); }
        catch (error) {
            console.error('Chọn ghế:', error);
            const box = document.getElementById('cg-toast');
            if (box) {
                box.hidden = false;
                box.textContent = 'Chưa khởi tạo được sơ đồ ghế. Vui lòng kiểm tra file chon-ghe.js.';
            }
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true });
    else boot();
})();
