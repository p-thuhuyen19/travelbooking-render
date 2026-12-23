(() => {
  const fixed = {
    routes: ['code','journey','status'],
    trips: ['code','routeName','date','status'],
    orders: ['code','name','amount','status'],
    tickets: ['code','order','passenger','status'],
    suppliers: ['code','name','status'],
    customers: ['code','name','status'],
    payments: ['0','1','5','7'],
    offers: ['code','name','discount','status'],
    reviews: ['0','1','3','6'],
    staff: ['id','name','role','status']
  };

  window.adminColumns = (page, trigger, fields, hidden, redraw) => {
    const account = document.body.dataset.columnAccount;
    const key = 'travelbooking:columns:v1:' + account + ':' + page;
    const dialog = document.createElement('dialog');
    dialog.id = 'adminColumnDialog';
    dialog.setAttribute('aria-labelledby','adminColumnTitle');
    dialog.innerHTML = `
      <div class="ac-heading"><h2 id="adminColumnTitle">Cột hiển thị</h2>
        <button type="button" aria-label="Đóng" class="ac-close">×</button></div>
      <div class="ac-list"></div>
      <div class="ac-actions"><button type="button" class="ac-reset">Đặt lại</button>
        <button type="button" class="ac-apply">Xong</button></div>`;
    const list = dialog.querySelector('.ac-list');
    const options = Object.entries(fields).map(([id, text]) => {
      const row = document.createElement('label');
      const box = document.createElement('input');
      box.type = 'checkbox';
      box.value = id;
      box.disabled = fixed[page].includes(id);
      row.append(box, document.createTextNode(text));
      if (box.disabled) {
        const badge = document.createElement('small');
        badge.textContent = 'Cố định';
        row.append(badge);
      }
      list.append(row);
      return box;
    });
    document.body.append(dialog);
    trigger.setAttribute('aria-haspopup','dialog');
    trigger.setAttribute('aria-controls',dialog.id);
    function apply(ids) {
      hidden.clear();
      for (const box of options) {
        if (!box.disabled && ids.includes(box.value)) hidden.add(box.value);
      }
      redraw();
    }
    trigger.addEventListener('click', event => {
      event.preventDefault();
      options.forEach(box => box.checked = !hidden.has(box.value));
      dialog.showModal();
    });
    dialog.querySelector('.ac-close').onclick = () => dialog.close();
    dialog.querySelector('.ac-reset').onclick = () => options.forEach(box => box.checked = true);
    dialog.querySelector('.ac-apply').onclick = () => {
      apply(options.filter(box => !box.checked).map(box => box.value));
      try {
        if (account) localStorage.setItem(key, JSON.stringify([...hidden]));
      } catch { /* Preferences remain available for this page. */ }
      dialog.close();
    };
    let saved;
    try { if (account) saved = JSON.parse(localStorage.getItem(key)); } catch {}
    if (Array.isArray(saved)) queueMicrotask(() => apply(saved));
  };

  document.addEventListener('DOMContentLoaded', () => {
    const trigger = document.querySelector('[data-column-page]');
    if (!trigger) return;
    const boxes = [...document.querySelectorAll('#columnMenu input[data-column]')];
    const fields = {};
    for (const box of boxes) {
      const id = box.dataset.column;
      if (id === 'action') continue;
      fields[id] = document.querySelector('th[data-column="' + id + '"]').textContent.trim();
    }
    const hidden = new Set();
    window.adminColumns(trigger.dataset.columnPage, trigger, fields, hidden, () => {
      for (const box of boxes) {
        box.checked = !hidden.has(box.dataset.column);
        document.querySelectorAll('table [data-column="' + box.dataset.column + '"]').forEach(cell => {
          cell.style.display = box.checked ? '' : 'none';
        });
      }
      if (typeof updateColumnSummary === 'function') updateColumnSummary();
    });
  });
})();