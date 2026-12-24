(() => {
    'use strict';
    const $ = id => document.getElementById(id);
    const all = selector => [...document.querySelectorAll(selector)];
    const contactForm = document.querySelector('[data-contact-journey]');
    if (contactForm) {
        const draftKey = 'travelbooking.contact:' + contactForm.dataset.contactJourney;
        const fields = ['ho_ten', 'email', 'dien_thoai'];
        try {
            const draft = JSON.parse(sessionStorage.getItem(draftKey) || 'null');
            if (draft && contactForm.dataset.contactErrors !== 'true') fields.forEach(name => {
                if (typeof draft[name] === 'string') contactForm.elements[name].value = draft[name];
            });
            sessionStorage.removeItem(draftKey);
        } catch { /* Server values remain available if tab storage is unavailable. */ }
        contactForm.addEventListener('input', () => {
            try { sessionStorage.setItem(draftKey, JSON.stringify(Object.fromEntries(fields.map(name => [name, contactForm.elements[name].value])))); } catch {}
        });
        contactForm.addEventListener('submit', () => { try { sessionStorage.removeItem(draftKey); } catch {} });
    }
    const form = $('payment-form'), payButton = $('pay-button'), method = $('payment-method');
    let timer, resendTimer, expiryTimer, toastTimer, submitting = false, confirmed = false, returnFocus;
    const defaultPayText = payButton?.textContent.trim();
    const toast = message => {
        if (!$('payment-toast')) return;
        clearTimeout(toastTimer);
        $('payment-toast').textContent = message;
        $('payment-toast').hidden = false;
        toastTimer = setTimeout(() => $('payment-toast').hidden = true, 3500);
    };
    function openDialog(id) {
        const dialog = $(id);
        if (!dialog || dialog.open) return;
        returnFocus = document.activeElement;
        dialog.showModal();
    }
    function resetPayment() {
        clearInterval(timer);
        timer = null;
        confirmed = false;
        if (!submitting && payButton) {
            payButton.disabled = expired();
            payButton.textContent = defaultPayText;
        }
    }
    all('[data-open-dialog]').forEach(button => button.addEventListener('click', () => openDialog(button.dataset.openDialog)));
    all('[data-close-dialog]').forEach(button => button.addEventListener('click', () => button.closest('dialog')?.close()));
    all('.tt-dialog').forEach(dialog => {
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const r = dialog.getBoundingClientRect();
            if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
        });
        dialog.addEventListener('close', () => {
            if (dialog.id === 'qr-dialog' || dialog.id === 'otp-dialog') resetPayment();
            if (!document.querySelector('dialog[open]')) returnFocus?.focus();
        });
    });
    all('[data-back]').forEach(button => button.addEventListener('click', () => {
        // Về đúng bước trước, tránh quay lại POST hoặc trang kết quả đã hoàn tất.
        location.href = button.dataset.fallback || '/';
    }));
    function error(input, message) {
        const target = $(input.id + '-error');
        if (target) { target.textContent = message; target.hidden = !message; }
        input.setAttribute('aria-invalid', String(Boolean(message)));
        input.closest('.tt-input-wrap')?.classList.toggle('invalid', Boolean(message));
        return !message;
    }
    function selectMethod(value) {
        if (!['card', 'wallet', 'bank'].includes(value)) value = 'card';
        method.value = value;
        $('otp-value').value = '';
        all('[data-method]').forEach(button => {
            const active = button.dataset.method === value;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
        });
        all('[data-panel]').forEach(panel => {
            const active = panel.dataset.panel === value;
            panel.hidden = !active;
            panel.querySelectorAll('input').forEach(input => input.disabled = !active);
        });
    }
    function expired() {
        return form && Date.now() >= Number(form.dataset.expires) * 1000;
    }
    function validate() {
        let valid = true;
        if (expired()) { toast('Phiên thanh toán đã hết hạn. Tải lại trang để kiểm tra lại đơn.'); return false; }
        if (method.value === 'card' && $('card-number')) {
            const number = $('card-number').value.replace(/\s/g, '');
            valid = error($('card-number'), number === '4242424242424242' ? '' : 'Sử dụng số thẻ thử nghiệm 4242 4242 4242 4242.') && valid;
            valid = error($('card-name'), $('card-name').value.trim() ? '' : 'Vui lòng nhập tên chủ thẻ thử nghiệm.') && valid;
            valid = error($('card-expiry'), /^12\s*\/\s*35$/.test($('card-expiry').value.trim()) ? '' : 'Sử dụng ngày hết hạn thử nghiệm 12 / 35.') && valid;
            valid = error($('card-cvv'), $('card-cvv').value === '123' ? '' : 'Sử dụng mã CVV thử nghiệm 123.') && valid;
        }
        const agreed = $('agree').checked;
        $('agreement-error').textContent = 'Vui lòng đồng ý với điều kiện đặt vé và chính sách bảo mật.';
        $('agreement-error').hidden = agreed;
        $('agree').setAttribute('aria-invalid', String(!agreed));
        valid = agreed && valid;
        if (!valid) document.querySelector('[aria-invalid="true"]:not(:disabled)')?.focus();
        return valid;
    }
    function finalize() {
        if (submitting || !validate()) return;
        confirmed = true;
        // requestSubmit giữ CSRF và validation server; không gửi các ô thẻ vì không có name.
        form.requestSubmit();
    }
    if (form) {
        selectMethod(method.value);
        all('[data-method]').forEach(button => button.addEventListener('click', () => { if (!submitting) selectMethod(button.dataset.method); }));
        all('[id^="card-"]').filter(input => input.tagName === 'INPUT').forEach(input => input.addEventListener('input', () => error(input, '')));
        $('card-number')?.addEventListener('input', event => {
            event.target.value = event.target.value.replace(/\D/g, '').slice(0, 16).replace(/(.{4})/g, '$1 ').trim();
        });
        $('agree').addEventListener('change', () => { if ($('agree').checked) $('agreement-error').hidden = true; });
        // Nút Quay lại ở đầu trang cũng đưa về trang điền thông tin.
        const editInfo = document.querySelector('[form=edit-order][value=info]');
        if (editInfo) document.querySelector('.booking-back')?.addEventListener('click', event => { event.preventDefault(); editInfo.click(); });
        form.addEventListener('submit', event => {
            if (submitting) { event.preventDefault(); return; }
            if (!validate()) { event.preventDefault(); return; }
            // Cổng thật: gửi thẳng lên server, không mở QR mô phỏng.
            const real = (method.value === 'card' && form.dataset.vnpay === '1') || (method.value === 'bank' && form.dataset.bank === '1') || (method.value === 'wallet'
                && form.dataset[form.querySelector('[name="vi_demo"]:checked')?.value] === '1');
            if (confirmed || real) {
                submitting = true;
                clearInterval(timer);
                payButton.disabled = true;
                payButton.classList.add('processing');
                payButton.textContent = 'Đang xử lý...';
                all('[data-method]').forEach(button => button.disabled = true);
                return;
            }
            event.preventDefault();
            if (method.value === 'card') {
                all('[data-otp]').forEach(input => input.value = '');
                $('otp-error').hidden = true;
                $('confirm-otp').disabled = true;
                openDialog('otp-dialog');
                all('[data-otp]')[0].focus();
            } else {
                const bank = method.value === 'bank';
                const wallet = form.querySelector('[name="vi_demo"]:checked');
                const labels = {momo:'MoMo', zalopay:'ZaloPay', vnpay:'VNPay'};
                const label = labels[wallet?.value] || 'MoMo';
                $('qr-title').textContent = bank ? 'Chuyển khoản qua VietQR' : 'Thanh toán qua ví ' + label;
                $('qr-instruction').textContent = bank ? 'Dùng ứng dụng ngân hàng để quét mã' : 'Quét mã bằng ứng dụng ' + label;
                all('[data-qr]').forEach(img => img.hidden = img.dataset.qr !== (bank ? 'bank' : 'wallet'));
                openDialog('qr-dialog');
                let seconds = 5;
                $('qr-status').textContent = 'QR mô phỏng · Tự chuyển sau 5 giây · Không trừ tiền';
                clearInterval(timer);
                timer = setInterval(() => {
                    seconds--;
                    $('qr-status').textContent = 'QR mô phỏng · Tự chuyển sau ' + seconds + ' giây · Không trừ tiền';
                    if (seconds <= 0) { clearInterval(timer); finalize(); }
                }, 1000);
            }
        });
        const digits = all('[data-otp]');
        const syncOtp = () => { $('confirm-otp').disabled = expired() || !/^\d{6}$/.test(digits.map(i=>i.value).join('')); $('otp-error').hidden = true; };
        digits.forEach((input, i) => {
            input.addEventListener('input', () => { input.value = input.value.replace(/\D/g, '').slice(-1); syncOtp(); if(input.value) digits[i+1]?.focus(); });
            input.addEventListener('keydown', event => { if(event.key === 'Backspace' && !input.value) digits[i-1]?.focus(); if(event.key === 'Enter'){ event.preventDefault(); if(!$('confirm-otp').disabled) $('confirm-otp').click(); } });
            input.addEventListener('paste', event => { event.preventDefault(); const pasted=event.clipboardData.getData('text').replace(/\D/g,'').slice(0,6); [...pasted].forEach((v,j)=>{if(digits[i+j])digits[i+j].value=v;}); syncOtp(); digits[Math.min(5,i+pasted.length)]?.focus(); });
        });
        $('confirm-otp').addEventListener('click', () => {
            const code=digits.map(i=>i.value).join('');
            if(code !== '123456'){ $('otp-error').textContent='Mã mô phỏng chưa đúng. Sử dụng 123456.'; $('otp-error').hidden=false; return; }
            $('otp-value').value=code;
            finalize();
        });
        $('resend-otp').addEventListener('click', () => {
            digits.forEach(input => input.value=''); syncOtp(); digits[0].focus();
            $('otp-help').textContent='Mã OTP mô phỏng: 123456 · Không gửi SMS';
            let seconds=15; $('resend-otp').disabled=true;
            clearInterval(resendTimer);
            resendTimer=setInterval(()=>{seconds--; $('resend-otp').textContent=seconds>0?'Gửi lại sau '+seconds+'s':'Gửi lại mã'; if(seconds<=0){clearInterval(resendTimer); $('resend-otp').disabled=false;}},1000);
        });
        window.addEventListener('pageshow', () => {
            submitting=false; confirmed=false;
            clearInterval(resendTimer);
            $('resend-otp').disabled=false; $('resend-otp').textContent='Gửi lại mã';
            payButton.disabled=false; payButton.classList.remove('processing'); payButton.textContent=defaultPayText;
            all('[data-method]').forEach(button=>button.disabled=false);
            all('.tt-auth-dialog[open]').forEach(dialog=>dialog.close());
            clearInterval(expiryTimer);
            const refreshExpiry = () => {
                const remaining = Math.max(0, Math.ceil((Number(form.dataset.expires) * 1000 - Date.now()) / 1000));
                $('payment-expiry').textContent = remaining ? 'Giữ ghế cho bạn còn ' + Math.floor(remaining / 60) + ':' + String(remaining % 60).padStart(2, '0') : 'Phiên đã hết hạn. Tải lại trang để kiểm tra và tiếp tục.';
                $('payment-renew').hidden = remaining > 0;
                if (remaining === 60) window.seatWarn?.('Còn 1 phút giữ ghế. Bấm thanh toán ngay để ghế được giữ thêm.');
                if (!remaining) {
                    clearInterval(timer); clearInterval(resendTimer);
                    all('.tt-auth-dialog[open]').forEach(dialog => dialog.close());
                    payButton.disabled = true; $('confirm-otp').disabled = true; $('resend-otp').disabled = true;
                }
            };
            refreshExpiry(); expiryTimer = setInterval(refreshExpiry, 1000);
        });
        window.addEventListener('pagehide', () => { clearInterval(timer); clearInterval(resendTimer); clearInterval(expiryTimer); });
    }
    if ($('copy-code')) $('copy-code').addEventListener('click', async () => {
        const code=$('copy-code').dataset.copy;
        try {
            await navigator.clipboard.writeText(code);
            toast('Đã sao chép mã đặt chỗ.');
        } catch {
            const range=document.createRange(); range.selectNodeContents($('booking-code'));
            const selection=getSelection(); selection.removeAllRanges(); selection.addRange(range);
            toast('Đã chọn mã đặt chỗ. Bạn có thể sao chép thủ công.');
        }
    });
    document.body.dataset.ttReady = 'true';
})();
