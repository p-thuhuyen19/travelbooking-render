/* global jQuery */
/* Popup ưu đãi độc lập. Không ghi đè portal.js hoặc sự kiện Chép mã của các thẻ cũ. */
jQuery(function ($) {
    'use strict';

    // Hai CTA trong Figma dẫn về màn hình đặt dịch vụ tương ứng.
    // Trang chủ Laravel dùng cùng một form; kích hoạt tab theo query.
    const service = new URLSearchParams(window.location.search).get('service');
    if (['flight', 'bus', 'train'].includes(service)) {
        const $booking = $('#portal-booking');
        if ($booking.length) {
            $booking.find('[data-service]').filter(function () {
                return this.getAttribute('data-service') === service;
            }).trigger('click');
        }
    }

    const dialogs = document.querySelectorAll('.offer-detail-dialog');


    const triggers = new WeakMap();
    $('#portal-offers').on('click', '.offer-popup-trigger', function () {
        const code = this.getAttribute('data-code');
        const dialog = document.getElementById('offer-popup-' + code);
        if (!dialog || dialog.open) return;
        triggers.set(dialog, this);
        dialog.showModal();
    });

    async function copyCode(code, dialog) {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(code);
                return;
            } catch (_) {
                // Nếu quyền Clipboard API bị từ chối, thử phương án chọn văn bản.
            }
        }
        const textarea = document.createElement('textarea');
        textarea.value = code;
        textarea.setAttribute('readonly', '');
        textarea.style.cssText = 'position:fixed;top:0;left:0;opacity:0;pointer-events:none;';
        dialog.appendChild(textarea);
        try {
            textarea.select();
            if (!document.execCommand('copy')) throw new Error('Clipboard unavailable');
        } finally {
            textarea.remove();
        }
    }

    function bindDialogs() { document.querySelectorAll('.offer-detail-dialog:not([data-copy-bound])').forEach(function (dialog) {
        dialog.dataset.copyBound = 'true';
        const copyButton = dialog.querySelector('.offer-popup-copy');
        const status = dialog.querySelector('.offer-popup-status');

        copyButton.addEventListener('click', async function () {
            if (copyButton.disabled) return;
            const code = copyButton.getAttribute('data-copy');
            copyButton.disabled = true;
            try {
                await copyCode(code, dialog);
                copyButton.textContent = 'Đã chép';
                copyButton.classList.add('is-copied');
                status.textContent = 'Đã chép mã ' + code + '.';
            } catch (_) {
                copyButton.disabled = false;
                status.textContent = 'Không chép tự động được. Bạn có thể chọn và sao chép mã ' + code + '.';
                copyButton.focus();
            }
        });

        // Bấm phần nền mờ (không phải vùng đệm bên trong hộp) để đóng.
        dialog.addEventListener('click', function (event) {
            if (event.target !== dialog) return;
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right ||
                event.clientY < bounds.top || event.clientY > bounds.bottom) {
                dialog.close();
            }
        });
        dialog.addEventListener('close', function () {
            const trigger = triggers.get(dialog);
            if (trigger && trigger.isConnected) trigger.focus({ preventScroll: true });
        });
    }); }
    bindDialogs();
    $(document).on('catalog:updated', bindDialogs);
});
