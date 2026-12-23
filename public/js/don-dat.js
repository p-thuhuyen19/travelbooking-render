// Trang "Đơn đặt của tôi": xem chi tiết, đánh giá dịch vụ.
(function () {
    const D = window.DD || { orders: {}, loaiOf: {}, icons: {}, nouns: {} };
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

    const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, c => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));

    function ico(name, size) {
        const holder = $('#icoBank [data-ico="' + name + '"]');
        if (!holder) return '';
        const html = holder.innerHTML;
        return size ? html.replace(/width="\d+"/, 'width="' + size + '"').replace(/height="\d+"/, 'height="' + size + '"') : html;
    }

    // ---- Nút "Quay lại" ----
    const back = $('#ddBack');
    if (back) {
        back.addEventListener('click', event => {
            const ref = document.referrer;
            if (ref && ref.startsWith(location.origin) && history.length > 1) {
                event.preventDefault();
                history.back();
            }
        });
    }

    // ---- Mở / đóng popup ----
    let lastFocus = null;

    function openModal(modal) {
        lastFocus = document.activeElement;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        const focusable = modal.querySelector('button:not([disabled]), textarea');
        if (focusable) focusable.focus();
    }

    function closeModal(modal) {
        modal.hidden = true;
        if (!$$('.pub-modal').some(m => !m.hidden)) document.body.style.overflow = '';
        if (lastFocus && document.contains(lastFocus)) lastFocus.focus();
    }

    $$('.pub-modal').forEach(modal => {
        modal.addEventListener('mousedown', event => {
            if (event.target === modal) closeModal(modal);
        });
        $$('[data-close]', modal).forEach(btn => btn.addEventListener('click', () => closeModal(modal)));
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const open = $$('.pub-modal').filter(m => !m.hidden).pop();
        if (open) closeModal(open);
    });

    // ---- Chi tiết đơn ----
    const detailModal = $('#detailModal');
    const detailBody = $('#detailBody');

    function row(label, value) {
        return '<div class="dd-row"><span>' + esc(label) + '</span><b>' + value + '</b></div>';
    }

    function renderLegStars(sao) {
        let out = '';
        for (let i = 1; i <= 5; i++) out += '<span class="dd-mini-star' + (i <= sao ? ' on' : '') + '">' + ico('star', 14) + '</span>';
        return '<span class="dd-mini-stars" aria-label="' + sao + ' sao">' + out + '</span>';
    }

    function renderDetail(ma) {
        const o = D.orders[ma];
        if (!o) return;

        $('#ddOrderLink').href = o.url;
        $('#detailTitle').textContent = 'Đơn ' + o.ma;

        let html = '<div class="dd-d-head">' +
            '<span class="dd-tag">' + esc(o.loai_label) + '</span>' +
            '<span class="dd-tag dd-tag-soft">' + esc(o.kieu) + '</span>' +
            '<span class="dd-status ' + esc(o.tt_class) + '">' + esc(o.tt_label) + '</span>' +
            '</div>';

        if (o.ly_do_huy) html += '<div class="dd-note-bad">Lý do hủy: ' + esc(o.ly_do_huy) + '</div>';

        html += '<div class="compact-legs">';
        o.chang.forEach(leg => {
            html += '<section class="dd-leg" data-leg-name="' + esc(leg.chieu) + '">' +
                '<div class="dd-leg-top"><b>' + esc(leg.chieu) + '</b><span>' + esc(leg.ngay) + '</span></div>' +
                '<div class="dd-leg-route">' +
                    '<div><strong>' + esc(leg.gio_di) + '</strong><small>' + esc(leg.diem_di) + '</small></div>' +
                    '<div class="dd-leg-mid"><small>' + esc(leg.thoi_luong) + '</small><i></i></div>' +
                    '<div class="r"><strong>' + esc(leg.gio_den) + (leg.qua_ngay ? '<sup>+' + Number(leg.qua_ngay) + '</sup>' : '') + '</strong><small>' + esc(leg.diem_den) + '</small></div>' +
                '</div>' +
                '<div class="dd-leg-info">' + esc(leg.ncc) + ' · ' + esc(leg.chuyen) + (leg.kieu ? ' · ' + esc(leg.kieu) : '') + '</div>';

            if (leg.khach.length) {
                html += '<table class="dd-pax"><thead><tr><th>Hành khách</th><th>Ghế</th><th>Mã vé</th></tr></thead><tbody>' +
                    leg.khach.map(k =>
                        '<tr><td>' + esc(k.ten) + '<small>' + esc(k.loai) + '</small></td>' +
                        '<td>' + (k.hang ? (o.loai_label.includes('Tàu') ? 'Toa ' : 'Khoang ') + esc(k.hang) + ' · ' : '') + esc(k.ghe) + '</td>' +
                        '<td>' + (k.ve ? esc(k.ve) : '<span class="muted">Chưa xuất vé</span>') + '</td></tr>'
                    ).join('') + '</tbody></table>';
            }

            if (leg.danh_gia) {
                html += '<div class="dd-leg-review">' + renderLegStars(leg.danh_gia.sao) +
                    '<span>Bạn đã đánh giá ngày ' + esc(leg.danh_gia.ngay) + '</span>' +
                    (leg.danh_gia.noi_dung ? '<p>' + esc(leg.danh_gia.noi_dung) + '</p>' : '') + '</div>';
            }
            html += '</section>';
        });

        html += '</div><section class="dd-box"><h4>Liên hệ</h4>' +
            row('Họ tên', esc(o.lien_he.ten)) + row('Email', esc(o.lien_he.email)) + row('Điện thoại', esc(o.lien_he.sdt)) +
            row('Ngày đặt', esc(o.ngay_dat)) + '</section>';

        html += '<section class="dd-box"><h4>Thanh toán</h4>' +
            o.gia.filter(g => /[1-9]/.test(g[1])).map(g => row(g[0], esc(g[1]))).join('');
        if (o.thanh_toan) {
            const methods = {Card:'Thẻ ngân hàng',BankTransfer:'Chuyển khoản ngân hàng',EWallet:'Ví điện tử'};
            html += row('Phương thức', esc(methods[o.thanh_toan.phuong_thuc] || o.thanh_toan.phuong_thuc)) +
                row('Trạng thái', esc(o.thanh_toan.trang_thai === 'Expired' ? 'Hết hạn' : o.thanh_toan.trang_thai)) +
                (o.thanh_toan.ngay ? row('Thanh toán lúc', esc(o.thanh_toan.ngay)) : '');
        } else {
            html += row('Trạng thái', 'Chưa có giao dịch');
        }
        html += '</section>';

        $('#ddTotal').textContent = o.tong;
        detailBody.innerHTML = html;
        detailBody.querySelector('.compact-legs').dispatchEvent(new Event('order-summary-ready', {bubbles:true}));
        detailBody.scrollTop = 0;
        openModal(detailModal);
    }

    // ---- Đánh giá ----
    const rvModal = $('#reviewModal');
    const stars = $$('#rvStars .dd-star');
    const starText = $('#rvStarText');
    const rvText = $('#rvText');
    const rvCount = $('#rvCount');
    const rvSend = $('#rvSend');
    const LABELS = ['Chọn số sao', 'Rất tệ', 'Chưa tốt', 'Bình thường', 'Hài lòng', 'Tuyệt vời'];

    let current = null; // { ma, ht, btn }
    let rating = 0;
    let sending = false;

    function paintStars(value) {
        stars.forEach(s => {
            const on = Number(s.dataset.v) <= value;
            s.classList.toggle('on', on);
            s.setAttribute('aria-checked', Number(s.dataset.v) === rating ? 'true' : 'false');
        });
    }

    function setRating(v) {
        rating = v;
        paintStars(v);
        starText.textContent = LABELS[v] || LABELS[0];
        starText.classList.toggle('picked', v > 0);
        rvSend.disabled = v === 0 || sending;
    }

    stars.forEach(s => {
        s.addEventListener('click', () => setRating(Number(s.dataset.v)));
        s.addEventListener('mouseenter', () => paintStars(Number(s.dataset.v)));
        s.addEventListener('focus', () => paintStars(Number(s.dataset.v)));
    });
    $('#rvStars').addEventListener('mouseleave', () => paintStars(rating));
    $('#rvStars').addEventListener('focusout', () => paintStars(rating));

    rvText.addEventListener('input', () => { rvCount.textContent = rvText.value.length; });

    function openReview(ma, ht, btn) {
        const o = D.orders[ma];
        if (!o) return;
        const leg = o.chang.find(l => String(l.id) === String(ht));
        if (!leg) return;

        current = { ma, ht, btn };
        const loai = D.loaiOf[ma];
        const noun = D.nouns[loai] || 'dịch vụ';

        $('#rvIcon').innerHTML = ico(D.icons[loai] || 'plane', 22);
        $('#rvSub').textContent = 'Chia sẻ trải nghiệm về ' + noun + ' của bạn.';
        rvText.placeholder = 'Chia sẻ trải nghiệm của bạn về ' + noun + ', chất lượng dịch vụ…';

        $('#rvTrip').innerHTML =
            '<div class="dd-rv-trip-top"><span class="dd-rv-ic">' + ico(D.icons[loai] || 'plane', 16) + '</span><b>' +
            esc(leg.ncc) + ' · ' + esc(leg.chuyen) + '</b></div>' +
            '<div class="dd-leg-route">' +
                '<div><strong>' + esc(leg.gio_di) + '</strong><small>' + esc(leg.tinh_di) + '</small></div>' +
                '<div class="dd-leg-mid"><small>' + esc(leg.thoi_luong) + '</small><i></i></div>' +
                '<div class="r"><strong>' + esc(leg.gio_den) + '</strong><small>' + esc(leg.tinh_den) + '</small></div>' +
            '</div>' +
            '<div class="dd-rv-trip-foot"><span>' + ico('calendar', 15) + ' ' + esc(leg.ngay) + '</span><span>Mã đơn: ' + esc(ma) + '</span></div>';

        sending = false;
        rvText.value = '';
        rvCount.textContent = '0';
        setRating(0);
        openModal(rvModal);
    }

    function removeReviewButton(ma, ht) {
        $$('.dd-card[data-ma="' + ma + '"] [data-act="review"][data-ht="' + ht + '"]').forEach(b => b.remove());
    }

    rvSend.addEventListener('click', async () => {
        if (!current || rating < 1 || sending) return;
        sending = true;
        rvSend.disabled = true;
        rvSend.textContent = 'Đang gửi…';

        const token = document.querySelector('meta[name="csrf-token"]');
        try {
            const res = await fetch(D.reviewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token ? token.content : ''
                },
                body: JSON.stringify({ journey: Number(current.ht), stars: rating, comment: rvText.value.trim() })
            });
            const data = await res.json().catch(() => ({}));

            if (res.ok && data.ok) {
                const leg = D.orders[current.ma].chang.find(l => String(l.id) === String(current.ht));
                if (leg) { leg.danh_gia = data.review; leg.can_review = false; }
                removeReviewButton(current.ma, current.ht);
                closeModal(rvModal);
                showToast(data.message || 'Cảm ơn bạn đã gửi đánh giá!', 'success');
            } else if (res.status === 401) {
                location.href = '/dang-nhap';
                return;
            } else {
                if (data.da_danh_gia) removeReviewButton(current.ma, current.ht);
                const firstErr = data.errors ? Object.values(data.errors)[0][0] : null;
                showToast(firstErr || data.message || 'Không thể gửi đánh giá. Vui lòng thử lại.', 'error');
                if (data.da_danh_gia) closeModal(rvModal);
            }
        } catch (e) {
            showToast('Mất kết nối. Vui lòng thử lại.', 'error');
        } finally {
            sending = false;
            rvSend.textContent = 'Gửi đánh giá';
            rvSend.disabled = rating < 1;
        }
    });

    // ---- Nút trên thẻ đơn ----
    document.addEventListener('click', event => {
        const btn = event.target.closest('[data-act]');
        if (!btn) return;
        if (btn.dataset.act === 'detail') renderDetail(btn.dataset.ma);
        if (btn.dataset.act === 'review') openReview(btn.dataset.ma, btn.dataset.ht, btn);
    });
})();