(() => {
    function switcher(root, items, labels, name) {
        if (items.length < 2) return;
        const bar = document.createElement('div');
        bar.className = 'compact-switch';
        bar.setAttribute('role','group');
        bar.setAttribute('aria-label',name);
        items.forEach((item, i) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = labels[i];
            button.onclick = () => items.forEach((section, j) => {
                section.hidden = i !== j;
                bar.children[j].setAttribute('aria-pressed', String(i === j));
            });
            bar.append(button);
        });
        root.prepend(bar);
        bar.firstChild.click();
    }
    function prepare(root) {
        const legs = [...root.querySelectorAll('[data-leg-name]')];
        switcher(root, legs, legs.map(el => el.dataset.legName), 'Chọn lượt');
        legs.forEach(leg => {
            const rows = [...leg.querySelectorAll('.dd-pax tbody tr, .lk-row')];
            const step = leg.querySelector('[data-ticket]') ? 1 : 2;
            if (rows.length <= step) return;
            const bar = document.createElement('div');
            bar.className = 'compact-switch';
            bar.innerHTML = '<button type="button" aria-label="Trang trước">‹</button><span aria-live="polite"></span><button type="button" aria-label="Trang sau">›</button>';
            const [prev, label, next] = bar.children;
            function page(start) {
                rows.forEach((row,i) => row.hidden = i < start || i >= start + step);
                label.textContent = (start+1)+'–'+Math.min(start+step,rows.length)+' / '+rows.length+' hành khách';
                prev.disabled = !start;
                next.disabled = start+step >= rows.length;
                prev.onclick = () => page(start-step);
                next.onclick = () => page(start+step);
            }
            leg.append(bar);
            page(0);
        });
    }
    document.addEventListener('order-summary-ready', e => prepare(e.target));
    const lookup = document.querySelector('#detail .compact-legs');
    if (lookup) prepare(lookup);
})();