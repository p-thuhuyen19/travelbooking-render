(() => {
    document.querySelectorAll('[data-passenger-card] .pax-toggle').forEach((toggle, index) => {
        const fields = document.getElementById(toggle.getAttribute('aria-controls'));
        const expand = open => {
            fields.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', (open ? 'Thu gọn' : 'Mở rộng') + ' hành khách ' + (index + 1));
        };
        toggle.addEventListener('click', () => expand(fields.hidden));
        window.addEventListener('invalid', event => {
            if (fields.contains(event.target)) expand(true);
        }, true);
    });

    document.querySelectorAll('[data-policy]').forEach(button => {
        const modal = document.getElementById('policy-' + button.dataset.policy);
        button.addEventListener('click', () => modal.showModal());
        modal.querySelector('[data-close-policy]').addEventListener('click', () => modal.close());
        modal.addEventListener('click', event => {
            if (event.target !== modal) return;
            const rect = modal.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom) modal.close();
        });
    });
    window.addEventListener('pageshow', () => {
        const button = document.querySelector('.continue-btn');
        button.disabled = false;
        button.textContent = 'Tiếp tục thanh toán';
    });
})();
