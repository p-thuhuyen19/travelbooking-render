(() => {
    'use strict';

    const screen = document.querySelector('.db-screen');
    if (!screen) return;

    const $ = id => document.getElementById(id);
    const overlay = $('db-overlay');
    const popups = new Map([...screen.querySelectorAll('.db-pop')].map(element => [element.id, element]));
    document.body.append(overlay, ...popups.values());

    const inputs = {
        from: $('db-date-from'),
        to: $('db-date-to'),
        compare: $('db-compare-input'),
        service: $('db-service-input')
    };

    const today = screen.dataset.today;
    const dirty = $('db-filter-dirty');
    let active = null;
    let trigger = null;
    let returnFocus = null;
    let dateField = null;
    let calendarMonth = null;

    function date(value) {
        const [year, month, day] = value.split('-').map(Number);
        const result = new Date(0);
        result.setUTCFullYear(year, month - 1, day);
        result.setUTCHours(0, 0, 0, 0);
        return result;
    }

    const iso = value => value.toISOString().slice(0, 10);
    const dateLabel = value => value.split('-').reverse().join('/');

    function monthStart(value) {
        const result = new Date(value);
        result.setUTCDate(1);
        return result;
    }

    function dateTrigger(key) {
        return screen.querySelector('[data-date-field="' + key + '"]');
    }

    function markDirty() {
        dirty.hidden = Object.values(inputs).every(input => input.value === input.defaultValue);
    }

    function position() {
        if (!active || !trigger) return;

        const padding = 12;
        const gap = 7;
        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = window.innerHeight;

        active.style.maxHeight = Math.max(80, viewportHeight - padding * 2) + 'px';
        active.style.left = padding + 'px';
        active.style.top = padding + 'px';

        const bounds = trigger.getBoundingClientRect();
        const width = active.offsetWidth;
        const height = active.offsetHeight;

        let left = bounds.left;
        let top = bounds.bottom + gap;

        if (active.id === 'db-export') {
            left = bounds.right - width;
        }

        if (active.id === 'db-logout-confirm') {
            left = (viewportWidth - width) / 2;
            top = (viewportHeight - height) / 2;
        } else if (top + height > viewportHeight - padding && bounds.top - height - gap >= padding) {
            top = bounds.top - height - gap;
        }

        active.style.left = Math.max(padding, Math.min(left, viewportWidth - width - padding)) + 'px';
        active.style.top = Math.max(padding, Math.min(top, viewportHeight - height - padding)) + 'px';
    }

    function close(restore = true) {
        if (!active) return;

        active.hidden = true;
        overlay.hidden = true;
        trigger?.setAttribute('aria-expanded', 'false');

        const previous = returnFocus || trigger;
        active = null;
        trigger = null;
        returnFocus = null;
        dateField = null;
        calendarMonth = null;

        if (restore && previous?.isConnected) {
            previous.focus({ preventScroll: true });
        }
    }

    function open(element) {
        const panel = popups.get(element.dataset.dbPopup);
        if (!panel) return;

        if (trigger === element && active) {
            close();
            return;
        }

        const previousFocus = returnFocus || element;
        if (active) close(false);

        trigger = element;
        returnFocus = previousFocus;
        active = panel;

        if (panel.id === 'db-calendar') {
            dateField = element.dataset.dateField;
            if (!inputs[dateField]) {
                close();
                return;
            }

            calendarMonth = monthStart(date(inputs[dateField].value));
            $('db-cal-label').textContent = dateField === 'from' ? 'Từ ngày' : 'Đến ngày';
            panel.setAttribute('aria-label', 'Chọn ' + $('db-cal-label').textContent.toLowerCase());
            renderCalendar();
        }

        overlay.classList.toggle('db-clear', panel.id !== 'db-logout-confirm');
        overlay.hidden = false;
        panel.hidden = false;
        element.setAttribute('aria-expanded', 'true');
        position();

        const first = panel.querySelector('.selected:not(:disabled), input:checked')
            || panel.querySelector('button:not(:disabled), a[href]');

        first?.focus({ preventScroll: true });
    }

    function renderCalendar() {
        if (!calendarMonth || !dateField) return;

        const year = calendarMonth.getUTCFullYear();
        const month = calendarMonth.getUTCMonth();
        const start = monthStart(calendarMonth);
        const firstWeekday = (start.getUTCDay() + 6) % 7;
        const last = new Date(start);
        last.setUTCMonth(month + 1);
        last.setUTCDate(0);

        const numDays = last.getUTCDate();
        const totalCells = Math.ceil((firstWeekday + numDays) / 7) * 7;
        const minimumDate = dateField === 'to' ? inputs.from.value : '1900-01-01';
        const displayedMonth = iso(calendarMonth).slice(0, 7);

        $('db-cal-month').textContent = 'Tháng ' + (month + 1) + ', ' + year;
        $('db-cal-prev').disabled = displayedMonth <= minimumDate.slice(0, 7);
        $('db-cal-next').disabled = displayedMonth >= today.slice(0, 7);

        const grid = $('db-cal-days');
        grid.replaceChildren();

        for (let index = 0; index < totalCells; index++) {
            const day = index - firstWeekday + 1;

            if (day < 1 || day > numDays) {
                const placeholder = document.createElement('span');
                placeholder.className = 'db-cal-placeholder';
                placeholder.setAttribute('aria-hidden', 'true');
                grid.append(placeholder);
                continue;
            }

            const dayDate = new Date(start);
            dayDate.setUTCDate(day);

            const value = iso(dayDate);
            const disabled = value < minimumDate || value > today;
            const selected = value === inputs[dateField].value;
            const button = document.createElement('button');

            button.type = 'button';
            button.textContent = String(day);
            button.dataset.day = value;
            button.disabled = disabled;
            button.classList.toggle('selected', selected && !disabled);
            button.classList.toggle('today', value === today);
            button.classList.toggle('disabled', disabled);
            button.setAttribute('aria-label', dateLabel(value));
            button.setAttribute('aria-pressed', String(selected && !disabled));
            button.setAttribute('aria-disabled', String(disabled));

            if (value === today) {
                button.setAttribute('aria-current', 'date');
            }

            if (value < minimumDate) {
                button.title = 'Đến ngày phải bằng hoặc sau ' + dateLabel(minimumDate);
            } else if (value > today) {
                button.title = 'Không thể chọn ngày sau hôm nay';
            }

            grid.append(button);
        }
    }

    function setDate(key, value) {
        if (!['from', 'to'].includes(key)) return;
        if (value < '1900-01-01' || value > today) return;
        if (key === 'to' && value < inputs.from.value) return;

        inputs[key].value = value;

        if (key === 'from' && inputs.to.value < value) {
            inputs.to.value = value;
        }

        for (const name of ['from', 'to']) {
            const label = dateTrigger(name)?.querySelector('.db-value');
            if (label) label.textContent = dateLabel(inputs[name].value);
        }

        markDirty();
    }

    document.addEventListener('click', event => {
        const element = event.target.closest('[data-db-popup]');

        if (element && (screen.contains(element) || active?.contains(element))) {
            event.preventDefault();
            open(element);
            return;
        }

        if (!active) return;

        if (event.target === overlay || event.target.closest('[data-db-close]')) {
            close();
            return;
        }

        const option = event.target.closest('[data-select]');

        if (option && active.contains(option)) {
            const key = option.dataset.select;
            if (!inputs[key]) return;

            inputs[key].value = option.dataset.value;
            const label = trigger.querySelector('.db-value');
            if (label) label.textContent = option.dataset.label;

            active.querySelectorAll('[data-select]').forEach(button => {
                const selected = button === option;
                button.classList.toggle('selected', selected);
                button.setAttribute('aria-pressed', String(selected));
            });

            markDirty();
            close();
            return;
        }

        if (active.id !== 'db-calendar') return;

        if (event.target.closest('#db-cal-prev') && !$('db-cal-prev').disabled) {
            calendarMonth.setUTCMonth(calendarMonth.getUTCMonth() - 1);
            renderCalendar();
            position();
            return;
        }

        if (event.target.closest('#db-cal-next') && !$('db-cal-next').disabled) {
            calendarMonth.setUTCMonth(calendarMonth.getUTCMonth() + 1);
            renderCalendar();
            position();
            return;
        }

        const day = event.target.closest('[data-day]');
        if (day && !day.disabled) {
            setDate(dateField, day.dataset.day);
            close();
        }
    });

    document.addEventListener('keydown', event => {


        if (!active) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }

        if (event.key !== 'Tab') return;

        const list = [...active.querySelectorAll('button:not(:disabled), a[href], input:not(:disabled)')]
            .filter(element => element.getClientRects().length);

        if (!list.length) {
            event.preventDefault();
            return;
        }

        const first = list[0];
        const last = list[list.length - 1];

        if (event.shiftKey && (document.activeElement === first || !active.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey
            && (document.activeElement === last || !active.contains(document.activeElement))) {
            event.preventDefault();
            first.focus();
        }
    });

    window.addEventListener('resize', position);
    window.addEventListener('scroll', position, { passive: true, capture: true });

    const report = $('db-report-form');

    report.addEventListener('change', () => {
        const selected = report.querySelector('[name="export"]:checked')?.value;
        $('db-export-note').hidden = selected !== 'pdf';
        position();
    });

    report.addEventListener('submit', () => {
        const selected = report.querySelector('[name="export"]:checked')?.value;
        report.target = selected === 'pdf' ? '_blank' : '_self';
        setTimeout(() => close(), 0);
    });

    /* Tooltip biểu đồ */
    const points = [...screen.querySelectorAll('[data-chart-point]')];
    if (!points.length) return;

    const tooltip = document.createElement('div');
    tooltip.className = 'db-chart-tooltip';
    tooltip.id = 'db-chart-tooltip';
    tooltip.setAttribute('role', 'tooltip');
    tooltip.hidden = true;

    const heading = document.createElement('strong');
    const currentRow = document.createElement('span');
    const previousRow = document.createElement('span');
    const changeRow = document.createElement('span');

    tooltip.append(heading, currentRow, previousRow, changeRow);
    document.body.append(tooltip);

    const formatter = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1 });
    let activePoint = null;

    function formatValue(value, metric) {
        return formatter.format(value) + (metric === 'payments' ? ' đ' : ' đơn');
    }

    function hideTooltip() {
        tooltip.hidden = true;
        activePoint?.removeAttribute('aria-describedby');
        activePoint = null;
    }

    function showTooltip(point) {
        const current = Number(point.dataset.current);
        const previous = Number(point.dataset.previous);
        const compare = point.dataset.comparison === 'true';
        const metric = point.dataset.metric;
        if (!Number.isFinite(current) || !Number.isFinite(previous)) return;

        activePoint?.removeAttribute('aria-describedby');
        activePoint = point;
        point.setAttribute('aria-describedby', tooltip.id);
        heading.textContent = point.dataset.label;
        currentRow.textContent = 'Kỳ hiện tại · ' + formatValue(current, metric);
        previousRow.textContent = 'Kỳ so sánh · ' + formatValue(previous, metric);
        previousRow.hidden = !compare;
        changeRow.hidden = !compare;

        if (previous === 0) {
            changeRow.textContent = current === 0 ? 'Không thay đổi' : 'Phát sinh mới trong kỳ';
        } else {
            const difference = (current - previous) / previous * 100;
            changeRow.textContent = difference === 0
                ? 'Không thay đổi'
                : (difference > 0 ? 'Tăng ' : 'Giảm ') + formatter.format(Math.abs(difference)) + '%';
        }

        tooltip.hidden = false;

        const bounds = point.getBoundingClientRect();
        const padding = 12;
        const width = tooltip.offsetWidth;
        const height = tooltip.offsetHeight;
        const viewportWidth = document.documentElement.clientWidth;
        let top = bounds.top - height - 12;

        if (top < padding) top = bounds.bottom + 12;

        tooltip.style.left = Math.max(padding, Math.min(
            bounds.left - width / 2, viewportWidth - width - padding
        )) + 'px';
        tooltip.style.top = Math.max(padding, Math.min(
            top, window.innerHeight - height - padding
        )) + 'px';
    }

    points.forEach(point => {
        point.setAttribute('aria-label',
            point.dataset.label + ', kỳ hiện tại ' + formatValue(Number(point.dataset.current), point.dataset.metric)
        );
        point.addEventListener('pointerenter', () => showTooltip(point));
        point.addEventListener('pointerleave', () => {
            if (document.activeElement !== point) hideTooltip();
        });
        point.addEventListener('focus', () => showTooltip(point));
        point.addEventListener('blur', hideTooltip);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') hideTooltip();
    });

    window.addEventListener('resize', hideTooltip);
    window.addEventListener('scroll', hideTooltip, { passive: true, capture: true });
})();
/* Dropdown bộ lọc: giữ select gốc để dùng lại logic lọc hiện có. */
(() => {
    const root = document.getElementById('rt-screen');
    if (!root) return;
    const controls = [];

    function closeAll(except) {
        controls.forEach(item => {
            if (item !== except) {
                item.list.hidden = true;
                item.button.setAttribute('aria-expanded', 'false');
            }
        });
    }

    root.querySelectorAll('.rt-filters select').forEach((select, index) => {
        const label = select.closest('label');
        const caption = label?.childNodes[0]?.textContent.trim() || 'Bộ lọc';
        const wrapper = document.createElement('span');
        const button = document.createElement('button');
        const list = document.createElement('span');

        wrapper.className = 'rt-dropdown';
        button.type = 'button';
        button.className = 'rt-dropdown-trigger';
        button.setAttribute('aria-haspopup', 'listbox');
        button.setAttribute('aria-expanded', 'false');
        button.setAttribute('aria-controls', 'rt-options-' + index);
        list.id = 'rt-options-' + index;
        list.className = 'rt-dropdown-options';
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-label', caption);
        list.hidden = true;
        select.after(wrapper);
        wrapper.append(button, list);
        select.hidden = true;

        const item = { button, list };
        controls.push(item);

        function sync() {
            const selected = select.selectedOptions[0];
            button.textContent = selected?.textContent || 'Tất cả';
            button.setAttribute('aria-label', caption + ': ' + button.textContent);
            button.disabled = select.disabled;
            list.replaceChildren();

            [...select.options].forEach(option => {
                const choice = document.createElement('span');
                choice.className = 'rt-dropdown-option';
                choice.textContent = option.textContent;
                choice.tabIndex = -1;
                choice.setAttribute('role', 'option');
                choice.setAttribute('aria-selected', String(option.selected));
                choice.setAttribute('aria-disabled', String(option.disabled));
                choice.addEventListener('click', () => {
                    if (option.disabled) return;
                    select.value = option.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    sync();
                    closeAll();
                    button.focus();
                });
                list.append(choice);
            });
        }

        function open(last = false) {
            closeAll(item);
            list.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            const options = [...list.querySelectorAll('[role="option"]:not([aria-disabled="true"])')];
            const target = last ? options.at(-1) : options.find(option => option.getAttribute('aria-selected') === 'true') || options[0];
            target?.focus();
        }

        button.addEventListener('click', () => list.hidden ? open() : closeAll());
        button.addEventListener('keydown', event => {
            if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
                event.preventDefault();
                open(event.key === 'ArrowUp');
            }
        });

        list.addEventListener('keydown', event => {
            const options = [...list.querySelectorAll('[role="option"]:not([aria-disabled="true"])')];
            const current = options.indexOf(document.activeElement);
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                closeAll();
                button.focus();
            } else if (event.key === 'Tab') {
                closeAll();
            } else if (['Enter', ' '].includes(event.key)) {
                event.preventDefault();
                document.activeElement?.click();
            } else if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
                event.preventDefault();
                const next = event.key === 'Home' ? 0 : event.key === 'End' ? options.length - 1
                    : Math.max(0, Math.min(options.length - 1, current + (event.key === 'ArrowDown' ? 1 : -1)));
                options[next]?.focus();
            }
        });

        select.addEventListener('change', sync);
        select.form?.addEventListener('reset', () => {
            closeAll();
            setTimeout(sync, 0);
        });
        new MutationObserver(sync).observe(select, {
            childList: true, subtree: true, attributes: true, characterData: true
        });
        sync();
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('.rt-dropdown')) closeAll();
    });
    document.addEventListener('focusin', event => {
        if (!event.target.closest('.rt-dropdown')) closeAll();
    });
})();