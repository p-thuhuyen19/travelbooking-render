const lookup = document.querySelector('.lk');
lookup?.querySelector('[data-back]')?.addEventListener('click', event => {
    if (document.referrer && new URL(document.referrer).origin === location.origin && new URL(document.referrer).pathname !== location.pathname) {
        event.preventDefault();
        history.back();
    }
});
lookup?.querySelector('[data-retry]')?.addEventListener('click', () => {
    lookup.querySelector('#result').hidden = true;
    lookup.querySelector('[name=ma]').select();
});
lookup?.querySelectorAll('[data-open]').forEach(button => button.addEventListener('click', () => {
    const modal = document.getElementById(button.dataset.open);
    modal.showModal();
    modal.querySelectorAll('[data-ticket]').forEach(ticket => {
        if (!window.qrcode || ticket.querySelector('svg')) return;
        const code = qrcode(0, 'M');
        code.addData(ticket.dataset.ticket);
        code.make();
        ticket.insertAdjacentHTML('afterbegin',code.createSvgTag(4,16));
    });
}));
lookup?.querySelectorAll('dialog').forEach(modal => modal.addEventListener('click', e => {
    if (e.target !== modal) return;
    const r = modal.getBoundingClientRect();
    if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) modal.close();
}));
lookup?.querySelector('#result')?.focus({preventScroll:true});
lookup?.querySelectorAll('.lk-stars input').forEach(input => input.addEventListener('change', () => {
    input.closest('.lk-stars').querySelectorAll('label').forEach((label,i) => label.classList.toggle('lit',i < input.value));
}));

const orderRegion = document.querySelector('[data-live-region="order"]');
if (orderRegion && window.qrcode) {
    function drawTickets() {
        orderRegion.querySelectorAll('[data-owner-ticket]').forEach(item => {
            if (item.querySelector('svg')) return;
            const qr = qrcode(0, 'M');
            qr.addData(item.dataset.ownerTicket);
            qr.make();
            item.insertAdjacentHTML('afterbegin',qr.createSvgTag(4,16));
        });
    }
    drawTickets();
    new MutationObserver(drawTickets).observe(orderRegion,{childList:true});
}

const searchForm = lookup?.querySelector('.lk-search');
if (searchForm) {
    const fields = [...searchForm.querySelectorAll('input[required]')];
    function validate(input) {
        const value = input.value.trim();
        let message = '';
        if (input.name === 'ma') {
            if (!value) message = 'Vui lòng nhập mã đặt chỗ hoặc mã đơn.';
            else if (!/^[a-z0-9-]+$/i.test(value)) message = 'Mã đặt chỗ hoặc mã đơn không hợp lệ.';
        } else if (!value) {
            message = 'Vui lòng nhập email hoặc số điện thoại.';
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)
            && !/^\+?\d{8,15}$/.test(value.replace(/[\s().-]/g, ''))) {
            message = 'Email hoặc số điện thoại không hợp lệ.';
        }
        input.setAttribute('aria-invalid', String(Boolean(message)));
        document.getElementById(input.getAttribute('aria-describedby')).textContent = message;
        return !message;
    }
    fields.forEach(input => input.addEventListener('input', () => {
        if (input.getAttribute('aria-invalid') === 'true') validate(input);
    }));
    searchForm.addEventListener('submit', event => {
        const invalid = fields.filter(input => !validate(input));
        if (invalid.length) {
            event.preventDefault();
            invalid[0].focus();
        }
    });
}