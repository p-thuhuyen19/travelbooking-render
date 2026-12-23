(() => {
    'use strict';
    const page = document.querySelector('[data-booking-detail]');
    if (!page) return;
    const code = page.dataset.code;
    const dialog = page.querySelector('#bd-qr-dialog');
    const toast = page.querySelector('[data-bd-toast]');
    let toastTimer;
    let qrTrigger;

    function notify(title, message) {
        clearTimeout(toastTimer);
        toast.querySelector('[data-bd-toast-title]').textContent = title;
        toast.querySelector('[data-bd-toast-message]').textContent = message;
        toast.hidden = false;
        toastTimer = setTimeout(() => { toast.hidden = true; }, 6000);
    }

    async function copyCode() {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(code);
                notify('Đã sao chép mã đơn', code);
                return;
            } catch (_) { /* fallback for local HTTP */ }
        }
        const node = document.createElement('textarea');
        node.value = code;
        node.setAttribute('readonly', '');
        node.style.cssText = 'position:fixed;left:-9999px;top:0;';
        document.body.appendChild(node);
        node.select();
        let copied = false;
        try { copied = document.execCommand('copy'); } catch (_) { /* handle denial */ }
        node.remove();
        if (copied) notify('Đã sao chép mã đơn', code);
        else notify('Không thể sao chép tự động', 'Vui lòng sao chép mã: ' + code);
    }

    page.addEventListener('click', event => {
        const target = event.target.closest('button, a');
        if (!target) return;
        if (target.hasAttribute('data-bd-qr')) {
            if (!dialog.open) {
                qrTrigger = target;
                // Trang đơn thật có thể có nhiều vé: đưa đúng mã vừa bấm vào khung phóng to.
                const slot = dialog.querySelector('[data-bd-dialog-qr]');
                if (slot) {
                    slot.innerHTML = target.querySelector('svg')?.outerHTML || '';
                    dialog.querySelector('[data-bd-dialog-code]').textContent = target.dataset.code;
                    dialog.querySelector('[data-bd-dialog-name]').textContent = target.dataset.name;
                }
                dialog.showModal();
            }
        } else if (target.hasAttribute('data-bd-copy')) {
            copyCode();
        } else if (target.hasAttribute('data-bd-toast-close')) {
            clearTimeout(toastTimer);
            toast.hidden = true;
        } else if (target.hasAttribute('data-bd-back') && document.referrer) {
            // Nếu không có màn hình trước của cùng website, trở về trang chủ.
            try {
                const previous = new URL(document.referrer);
                if (previous.origin === location.origin && previous.pathname !== location.pathname && history.length > 1) {
                    event.preventDefault();
                    history.back();
                }
            } catch (_) { /* keep ordinary home link */ }
        }
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
    });
    dialog.addEventListener('close', () => { if (qrTrigger) qrTrigger.focus(); });
})();
