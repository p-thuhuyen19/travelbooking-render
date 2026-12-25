/* Ô chọn giờ dùng chung cho các form quản lý: chọn giờ, phút từ danh sách 24 giờ thay cho gõ tay.
   <input type="hidden" data-time-field>      giá trị "HH:mm"
   <input type="hidden" data-datetime-field>  giá trị "YYYY-MM-DDTHH:mm" (thêm ô lịch chọn ngày)
   Khi đổi giá trị bằng JS, phát sự kiện "input" để các ô chọn hiện đúng. */
(() => {
    'use strict';
    const pad = value => String(value).padStart(2, '0');
    const partOfDay = hour => hour < 6 ? 'rạng sáng' : hour < 12 ? 'sáng' : hour < 18 ? 'chiều' : 'tối';

    function picker(label, placeholder, items) {
        const select = document.createElement('select');
        select.setAttribute('aria-label', label);
        select.append(new Option(placeholder, ''), ...items.map(([text, value]) => new Option(text, value)));
        return select;
    }
    function build(source) {
        if (source.dataset.fieldReady) return;
        source.dataset.fieldReady = '1';
        const withDate = source.hasAttribute('data-datetime-field'), name = source.dataset.label || 'Thời gian';
        const box = document.createElement('span');
        box.className = 'tf-time' + (withDate ? ' tf-datetime' : '');
        const hour = picker(name + ', giờ', 'Giờ', Array.from({ length: 24 }, (_, i) => [pad(i) + ' giờ ' + partOfDay(i), pad(i)]));
        const minute = picker(name + ', phút', 'Phút', Array.from({ length: 12 }, (_, i) => [pad(i * 5) + ' phút', pad(i * 5)]));
        const date = withDate ? document.createElement('input') : null;
        if (date) {
            date.type = 'date';
            date.setAttribute('aria-label', name + ', ngày');
            date.required = source.hasAttribute('data-required');
            box.append(date);
        }
        hour.required = minute.required = source.hasAttribute('data-required');
        box.append(hour, minute);
        source.after(box);
        let seconds = '';

        function show() {
            const [day, clock = ''] = withDate ? source.value.split('T') : ['', source.value];
            const [h = '', m = '', s = ''] = clock.split(':');
            seconds = s;
            if (m && ![...minute.options].some(option => option.value === m)) minute.add(new Option(m + ' phút', m));
            hour.value = h;
            minute.value = m;
            if (date) date.value = day;
            [hour, minute].forEach(select => select.dispatchEvent(new Event('input')));
        }
        function store(event) {
            event.stopPropagation();
            if (event.target === hour && hour.value && !minute.value) {
                minute.value = '00';
                minute.dispatchEvent(new Event('input'));
            }
            // Giữ số giây cũ (ví dụ 23:59:59) khi chỉ đổi ngày.
            if (event.target !== date) seconds = '';
            const clock = hour.value && minute.value ? hour.value + ':' + minute.value + (seconds ? ':' + seconds : '') : '';
            source.value = withDate ? (date.value && clock ? date.value + 'T' + clock : '') : clock;
            source.dispatchEvent(new Event('change', { bubbles: true }));
        }
        [hour, minute, date].filter(Boolean).forEach(control => control.addEventListener('change', store));
        source.addEventListener('input', show);
        source.form?.addEventListener('reset', () => { source.value = ''; show(); });
        show();
    }
    const start = () => document.querySelectorAll('[data-time-field], [data-datetime-field]').forEach(build);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();

    /* Số điện thoại: tự bỏ khoảng trắng, dấu chấm, dấu gạch khi gõ hoặc dán. */
    document.addEventListener('input', event => {
        if (!event.target.matches?.('[data-phone]')) return;
        const clean = event.target.value.replace(/(?!^\+)[^0-9]/g, '');
        if (clean !== event.target.value) event.target.value = clean;
    });
})();
