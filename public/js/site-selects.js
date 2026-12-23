(() => {
    'use strict';
    if (window.TravelSelects) return;
    const controls = new Map();
    let current = null;
    let serial = 0;
    const normalize = text => text.toLocaleLowerCase('vi').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
    const enabled = option => !option.disabled && !option.closest('optgroup')?.disabled && !option.hidden;

    function close(restore = false) {
        if (!current) return;
        const item = current;
        current = null;
        if (item.popup.matches(':popover-open')) item.popup.hidePopover();
        item.popup.hidden = true;
        item.button.value = item.select.selectedOptions[0]?.textContent.trim() || '';
        item.button.setAttribute('aria-expanded', 'false');
        item.button.removeAttribute('aria-activedescendant');
        item.button.classList.remove('tb-select-open');
        if (item.spacer) { item.spacer.remove(); item.spacer = null; }
        if (restore && item.button.isConnected) item.button.focus({ preventScroll: true });
    }

    function position(item) {
        const rect = item.button.getBoundingClientRect();
        const height = window.innerHeight;
        const width = Math.min(Math.max(rect.width, 180), window.innerWidth - 16);
        const below = height - rect.bottom - 14;
        const available = Math.min(330, Math.max(0, below));
        Object.assign(item.popup.style, {
            width: width + 'px', maxHeight: available + 'px',
            left: Math.max(8, Math.min(rect.left, window.innerWidth - width - 8)) + 'px',
            top: (rect.bottom + 6) + 'px'
        });
    }

    function makeRoom(item) {
        const rect = item.button.getBoundingClientRect();
        const needed = Math.min(240, innerHeight - rect.height - 32);
        if (innerHeight - rect.bottom - 14 >= needed) return;
        item.button.scrollIntoView({ block: 'center', behavior: 'instant' });
        // A field at the very bottom needs temporary scroll space, including dialogs.
        const container = item.select.closest('dialog') || document.body;
        if (innerHeight - item.button.getBoundingClientRect().bottom - 14 < needed) {
            const spacer = document.createElement('div');
            spacer.className = 'tb-select-scroll-space';
            spacer.style.height = needed + 'px';
            spacer.setAttribute('aria-hidden', 'true');
            container.append(spacer);
            item.spacer = spacer;
            item.button.scrollIntoView({ block: 'center', behavior: 'instant' });
        }
    }

    function enhance(select) {
        if (controls.has(select) || select.multiple || select.size > 1 || select.hidden ||
            select.closest('[data-native-select]') || select.nextElementSibling?.classList.contains('rt-dropdown')) return;
        const style = getComputedStyle(select);
        if (style.display === 'none') return;
        const id = 'tb-select-' + (++serial);
        const wrapper = document.createElement('span');
        wrapper.className = 'tb-select';
        const button = document.createElement('input');
        button.className = 'tb-select-trigger';
        button.type = 'text';
        button.autocomplete = 'off';
        button.setAttribute('aria-autocomplete', 'list');
        button.id = id;
        button.setAttribute('role', 'combobox');
        button.setAttribute('aria-haspopup', 'listbox');
        button.setAttribute('aria-expanded', 'false');
        button.setAttribute('aria-controls', id + '-options');
        const label = button;
        const arrow = document.createElement('button');
        arrow.type = 'button'; arrow.className = 'tb-select-arrow';
        arrow.tabIndex = -1; arrow.setAttribute('aria-label', 'Mở danh sách');
        // Preserve the surrounding page's control sizing, while sharing the menu design.
        for (const key of ['fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'borderRadius', 'borderColor']) button.style[key] = style[key];
        button.style.minHeight = Math.max(36, parseFloat(style.height) || 40) + 'px';
        button.style.paddingLeft = Math.max(10, parseFloat(style.paddingLeft) || 12) + 'px';
        wrapper.style.flex = style.flex;
        const parent = select.parentElement;
        select.before(wrapper);
        wrapper.append(select, button, arrow);
        select.classList.add('tb-select-source');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        parent.classList.add('tb-select-host');
        const popup = document.createElement('div');
        popup.className = 'tb-select-popup';
        popup.hidden = true;
        if ('showPopover' in popup) popup.setAttribute('popover', 'manual');
        const search = button;
        const list = document.createElement('div');
        list.id = id + '-options';
        list.className = 'tb-select-options';
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-labelledby', id);
        const error = document.createElement('span');
        error.className = 'tb-select-error';
        error.id = id + '-error';
        error.hidden = true;
        error.setAttribute('role', 'alert');
        wrapper.append(error);
        popup.append(list);
        (select.closest('dialog') || document.body).append(popup);
        let active = -1;
        let visible = [];
        const item = { select, wrapper, button, popup, search, list, sync, signature: '' };
        controls.set(select, item);

        function caption() {
            if (select.getAttribute('aria-label')) return select.getAttribute('aria-label');
            const labelled = select.getAttribute('aria-labelledby');
            if (labelled) return labelled.split(/\s+/).map(key => document.getElementById(key)?.textContent || '').join(' ').trim();
            const source = select.labels?.[0];
            if (!source) return select.name || 'Lựa chọn';
            const clone = source.cloneNode(true);
            clone.querySelectorAll('select,.tb-select,.rt-dropdown').forEach(node => node.remove());
            return clone.textContent.trim() || 'Lựa chọn';
        }

        function sync() {
            // Some older page scripts enhance filters after this shared script runs.
            // Hand the original select back to that control instead of rendering twice.
            const legacy = select.nextElementSibling;
            if (legacy?.classList.contains('rt-dropdown')) {
                if (current === item) close();
                item.observer?.disconnect();
                controls.delete(select);
                select.classList.remove('tb-select-source');
                select.removeAttribute('aria-hidden');
                wrapper.before(select, legacy);
                wrapper.remove();
                popup.remove();
                if (!parent.querySelector('.tb-select')) parent.classList.remove('tb-select-host');
                return;
            }
            const selected = select.selectedOptions[0];
            label.value = selected?.textContent.trim() || select.getAttribute('data-placeholder') || 'Chọn';
            button.disabled = select.matches(':disabled');
            button.setAttribute('aria-label', caption() + ': ' + label.value);
            button.setAttribute('aria-required', String(select.required));
            if (select.getAttribute('aria-describedby')) button.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
            item.signature = select.selectedIndex + '|' + button.disabled + '|' + select.required;
            if (!select.validity.valueMissing) {
                button.removeAttribute('aria-invalid');
                error.hidden = true;
            }
            if (current === item) {
                if (button.disabled || !button.getClientRects().length) close();
                else { position(item); }
            }
        }

        function activate(index) {
            active = Math.max(0, Math.min(visible.length - 1, index));
            [...list.querySelectorAll('[role="option"]')].forEach(node => node.classList.toggle('tb-select-active', Number(node.dataset.index) === active));
            const node = list.querySelector('[data-index="' + active + '"]');
            if (node) {
                button.setAttribute('aria-activedescendant', node.id);
                search.setAttribute('aria-activedescendant', node.id);
                node.scrollIntoView({ block: 'nearest' });
            }
        }

        function render(filterText = '') {
            const filter = normalize(filterText.trim());
            list.replaceChildren();
            visible = [];
            [...select.options].filter(option => !option.hidden && (!filter || normalize(option.textContent).includes(filter))).forEach(option => {
                const node = document.createElement('div');
                node.className = 'tb-select-option';
                node.textContent = option.textContent;
                node.setAttribute('role', 'option');
                node.setAttribute('aria-selected', String(option.selected));
                node.setAttribute('aria-disabled', String(!enabled(option)));
                if (enabled(option)) {
                    const index = visible.length;
                    visible.push(option);
                    node.dataset.index = index;
                    node.id = id + '-option-' + index;
                    node.addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); choose(index); });
                }
                list.append(node);
            });
            if (!list.children.length) {
                const empty = document.createElement('div');
                empty.className = 'tb-select-empty';
                empty.textContent = 'Không có lựa chọn phù hợp';
                list.append(empty);
            }
            active = visible.findIndex(option => option.selected);
        }

        function choose(index) {
            const option = visible[index];
            if (!option || !enabled(option) || select.matches(':disabled')) return;
            const changed = select.selectedIndex !== option.index;
            select.selectedIndex = option.index;
            close(true);
            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            sync();
        }

        function open(last = false) {
            if (select.matches(':disabled')) return;
            close();
            sync();
            current = item;
            current = null; makeRoom(item); current = item;
            item.openingUntil = performance.now() + 120;
            popup.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            button.classList.add('tb-select-open');
            render();
            if (popup.hasAttribute('popover')) popup.showPopover();
            position(item);
            if (last || active < 0) active = last ? visible.length - 1 : 0;
            activate(active);
            button.focus({ preventScroll: true });
        }

        function keydown(event) {
            const isOpen = current === item;
            if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
                event.preventDefault();
                if (!isOpen) return open(event.key === 'ArrowUp' || event.key === 'End');
                activate(event.key === 'Home' ? 0 : event.key === 'End' ? visible.length - 1 : active + (event.key === 'ArrowDown' ? 1 : -1));
            } else if (event.key === 'Escape' && isOpen) {
                event.preventDefault(); event.stopPropagation(); close(true);
            } else if (event.key === 'Tab') {
                if (event.target === search) button.focus({ preventScroll: true });
                commit();
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (isOpen) choose(active); else open();

            }
        }
        button.addEventListener('focus', () => { if (current !== item) { open(); button.select(); } });
        button.addEventListener('click', () => { if (current !== item) open(); });
        arrow.addEventListener('pointerdown', event => event.preventDefault());
        arrow.addEventListener('click', () => current === item ? close(true) : open());
        button.addEventListener('keydown', keydown);
        button.addEventListener('input', event => {
            event.stopPropagation();
            const text = button.value;
            if (current !== item) open();
            button.value = text;
            render(text); active = visible.length ? 0 : -1; activate(active); position(item);
        });
        function commit() {
            if (current !== item) return;
            const text = normalize(button.value.trim());
            const match = [...select.options].find(option => enabled(option) &&
                (normalize(option.textContent.trim()) === text || normalize(option.value) === text));
            if (match) {
                const changed = select.selectedIndex !== match.index;
                select.selectedIndex = match.index;
                close();
                if (changed) { select.dispatchEvent(new Event('input', { bubbles: true })); select.dispatchEvent(new Event('change', { bubbles: true })); }
                sync();
            } else {
                close();
                if (text) { error.textContent = 'Chưa chọn giá trị hợp lệ. Đã giữ lựa chọn trước đó.'; error.hidden = false; }
            }
        }
        item.commit = commit;
        button.addEventListener('blur', commit);
        select.form?.addEventListener('submit', commit, true);
        list.addEventListener('pointerdown', event => event.preventDefault());
        select.addEventListener('change', sync);
        select.addEventListener('input', sync);
        button.addEventListener('change', event => event.stopPropagation());
        select.addEventListener('focus', () => button.focus());
        select.addEventListener('invalid', event => {
            event.preventDefault();
            button.setAttribute('aria-invalid', 'true');
            button.setAttribute('aria-describedby', error.id);
            error.textContent = select.validationMessage;
            error.hidden = false;
            if (!document.querySelector('.tb-select-trigger[aria-invalid="true"]:focus')) button.focus();
        });
        select.form?.addEventListener('reset', () => { close(); setTimeout(sync, 0); });
        const observer = new MutationObserver(sync);
        observer.observe(select, { subtree: true, childList: true, characterData: true, attributes: true });
        item.observer = observer;
        sync();
    }

    function refresh(root = document) {
        if (root.matches?.('select')) enhance(root);
        root.querySelectorAll?.('select').forEach(enhance);
    }
    function start() {
        refresh();
        new MutationObserver(records => {
            for (const record of records) for (const node of record.addedNodes) if (node.nodeType === 1) refresh(node);
        }).observe(document.body, { subtree: true, childList: true });
        setInterval(() => {
            if (document.hidden) return;
            for (const [select, item] of controls) {
                if (!select.isConnected) {
                    if (current === item) close();
                    item.observer.disconnect(); item.popup.remove(); controls.delete(select);
                } else if (item.signature !== select.selectedIndex + '|' + select.matches(':disabled') + '|' + select.required) item.sync();
            }
        }, 250);
        document.addEventListener('pointerdown', event => {
            if (current && !current.wrapper.contains(event.target) && !current.popup.contains(event.target)) current.commit();
        });
        document.addEventListener('focusin', event => {
            if (current && !current.wrapper.contains(event.target) && !current.popup.contains(event.target)) current.commit();
        });
        document.addEventListener('scroll', event => {
            if (current && performance.now() > current.openingUntil && !current.popup.contains(event.target)) current.commit();
        }, true);
        window.addEventListener('resize', () => close());
    }
    window.TravelSelects = { refresh, close };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
})();
