(() => {
    'use strict';
    if (window.TravelDates) return;
    const controls = new Map();
    let current = null, serial = 0;
    const pad = n => String(n).padStart(2, '0');
    const iso = d => `${String(d.getFullYear()).padStart(4, '0')}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    const today = () => window.TravelCalendarToday || new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Ho_Chi_Minh' }).format(new Date());
    function parse(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return null;
        const [y,m,d] = value.split('-').map(Number), date = new Date(0);
        date.setFullYear(y, m - 1, d); date.setHours(0,0,0,0);
        return iso(date) === value ? date : null;
    }
    const display = value => parse(value) ? value.split('-').reverse().join('/') : '';
    function limits(source) {
        let min = source.min || '0001-01-01', max = source.max || '9999-12-31';
        const after = {return:'depart',dateVe:'dateDi','ct-arrival-date':'ct-date','db-date-to':'db-date-from'}[source.id];
        const first = after && document.getElementById(after)?.value;
        if (first && first > min) min = first;
        return {min,max};
    }
    function close(focus = false) {
        if (!current) return;
        const item = current; current = null;
        if (item.popup.matches(':popover-open')) item.popup.hidePopover();
        item.popup.hidden = true;
        item.input.setAttribute('aria-expanded','false');
        item.spacer?.remove(); item.spacer = null;
        if (focus) item.input.focus({preventScroll:true});
    }
    function enhance(source) {
        if (controls.has(source) || source.dataset.nativeDate !== undefined) return;
        const wrapper = document.createElement('span'); wrapper.className = 'tb-date';
        const input = document.createElement('input');
        input.type = 'text'; input.className = 'tb-date-input'; input.placeholder = 'dd/mm/yyyy';
        input.inputMode = 'numeric'; input.autocomplete = 'off'; input.maxLength = 10;
        input.setAttribute('role','combobox'); input.setAttribute('aria-haspopup','dialog'); input.setAttribute('aria-expanded','false');
        input.setAttribute('aria-label', source.getAttribute('aria-label') || source.labels?.[0]?.textContent.trim() || 'Chọn ngày');
        const arrow = document.createElement('button'); arrow.type = 'button'; arrow.className = 'tb-date-arrow';
        arrow.setAttribute('aria-label','Mở lịch'); arrow.tabIndex = -1; arrow.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>';
        const error = document.createElement('span'); error.className = 'tb-date-error'; error.hidden = true;
        error.id = 'tb-date-error-'+(++serial); error.setAttribute('role','alert');
        input.setAttribute('aria-describedby', [source.getAttribute('aria-describedby'), error.id].filter(Boolean).join(' '));
        const style = getComputedStyle(source);
        for (const key of ['fontFamily','fontSize','fontWeight']) input.style[key] = style[key];

        if (parseFloat(style.height)>20) input.style.minHeight = style.height;
        source.before(wrapper); wrapper.append(source,input,arrow,error); source.classList.add('tb-date-source'); source.tabIndex=-1;
        source.setAttribute('aria-hidden','true');
        const popup = document.createElement('div'); popup.className='tb-calendar'; popup.hidden=true;
        popup.id='tb-calendar-'+serial; popup.setAttribute('role','dialog'); popup.setAttribute('aria-label','Lịch chọn ngày');
        input.setAttribute('aria-controls',popup.id);
        if ('showPopover' in popup) popup.setAttribute('popover','manual');
        popup.innerHTML = `<header><button type="button" data-prev aria-label="Tháng trước">‹</button><strong aria-live="polite"></strong><button type="button" data-next aria-label="Tháng sau">›</button></header>
            <div class="tb-calendar-jump"><label>Tháng <input type="number" min="1" max="12" aria-label="Tháng"></label><label>Năm <input type="number" min="1" max="9999" aria-label="Năm"></label></div>
            <div class="tb-calendar-week">${['T2','T3','T4','T5','T6','T7','CN'].map(v=>'<span>'+v+'</span>').join('')}</div><div class="tb-calendar-days"></div>
            <footer><button type="button" data-clear>Xóa</button><button type="button" data-today>Hôm nay</button><button type="button" data-close>Đóng</button></footer>`;
        (source.closest('dialog') || document.body).append(popup);
        const grid=popup.querySelector('.tb-calendar-days'), monthInput=popup.querySelector('[aria-label="Tháng"]'), yearInput=popup.querySelector('[aria-label="Năm"]');
        let view=parse(source.value)||parse(today()), draft=false;
        const item={source,input,popup,wrapper,sync,commit,signature:''}; controls.set(source,item);
        function report(message='') { error.textContent=message; error.hidden=!message; input.setCustomValidity(message); input.setAttribute('aria-invalid',String(!!message)); }
        function sync() {
            if (!draft) input.value=display(source.value);
            input.disabled=source.disabled; input.required=source.required; input.readOnly=source.readOnly;
            arrow.disabled=source.disabled||source.readOnly;
            item.signature=[source.value,source.disabled,source.required,source.min,source.max,source.readOnly].join('|');
            if (current===item) draw();
        }
        function position() {
            const r=input.getBoundingClientRect(),width=Math.min(310,innerWidth-16);
            const scale=popup.getBoundingClientRect().width/parseFloat(getComputedStyle(popup).width)||1;
            Object.assign(popup.style,{width:(width/scale)+'px',left:(Math.max(8,Math.min(r.left,innerWidth-width-8))/scale)+'px',top:((r.bottom+6)/scale)+'px',maxHeight:(Math.max(0,innerHeight-r.bottom-14)/scale)+'px'});
        }
        function draw() {
            const y=view.getFullYear(),m=view.getMonth(),{min,max}=limits(source);
            popup.querySelector('strong').textContent=`Tháng ${m+1}, ${y}`; monthInput.value=m+1;yearInput.value=y;
            grid.replaceChildren();
            const first=new Date(view);first.setDate(1);
            for(let n=0;n<(first.getDay()+6)%7;n++)grid.append(document.createElement('span'));
            const end=new Date(view);end.setMonth(m+1,0);
            for(let n=1;n<=end.getDate();n++){
                const d=new Date(view);d.setDate(n);const value=iso(d),button=document.createElement('button');
                button.type='button';button.textContent=n;button.dataset.date=value;
                button.disabled=value<min||value>max;button.classList.toggle('selected',source.value===value);button.classList.toggle('today',today()===value);
                button.setAttribute('aria-label',display(value));button.setAttribute('aria-pressed',String(source.value===value));button.addEventListener('click',()=>choose(value));grid.append(button);
            }
            popup.querySelector('[data-prev]').disabled=y===1&&m===0;popup.querySelector('[data-next]').disabled=y===9999&&m===11;
            popup.querySelector('[data-today]').disabled=today()<min||today()>max;
            popup.querySelector('[data-clear]').disabled=source.required;
        }
        function choose(value) {
            const {min,max}=limits(source);
            if(source.disabled||source.readOnly||(value&&(!parse(value)||value<min||value>max))||(!value&&source.required))return;
            const changed=source.value!==value;source.value=value;draft=false;report();sync();close(true);
            if(changed){source.dispatchEvent(new Event('input',{bubbles:true}));source.dispatchEvent(new Event('change',{bubbles:true}));}
        }
        function commit() {
            if(!draft)return true;
            const text=input.value.trim(), match=/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(text);
            const value=match?`${match[3]}-${pad(match[2])}-${pad(match[1])}`:'';
            const {min,max}=limits(source);
            if(text&&(!match||!parse(value))){report('Nhập ngày hợp lệ theo dd/mm/yyyy.');return false;}
            if(!text&&source.required){report('Vui lòng chọn ngày.');return false;}
            if(value&&(value<min||value>max)){report(value<min?'Ngày phải từ '+display(min)+'.':source.name.endsWith('[birth_date]') && source.closest('[data-passenger-form]') ? 'Hành khách phải đủ 14 tuổi vào ngày khởi hành lượt đi.' : 'Ngày không được sau '+display(max)+'.');return false;}
            choose(value);return true;
        }
        function open() {
            if(source.disabled||source.readOnly)return;
            if(current===item)return;
            close();window.TravelSelects?.close();
            const needed=Math.min(390,innerHeight-input.getBoundingClientRect().height-32);
            if(innerHeight-input.getBoundingClientRect().bottom<needed){
                input.scrollIntoView({block:'center',behavior:'instant'});
                if(innerHeight-input.getBoundingClientRect().bottom<needed){const spacer=document.createElement('div');spacer.style.height=needed+'px';spacer.setAttribute('aria-hidden','true');(source.closest('dialog')||document.body).append(spacer);item.spacer=spacer;input.scrollIntoView({block:'center',behavior:'instant'});}
            }
            view=parse(source.value)||parse(today());const {min,max}=limits(source);if(iso(view)<min)view=parse(min);if(iso(view)>max)view=parse(max);view.setDate(1);
            current=item;item.ignoreScrollUntil=performance.now()+150;input.setAttribute('aria-expanded','true');popup.hidden=false;draw();
            if(popup.hasAttribute('popover'))popup.showPopover();position();
        }
        input.addEventListener('click',open);arrow.addEventListener('pointerdown',e=>e.preventDefault());arrow.addEventListener('click',()=>current===item?close(true):open());
        input.addEventListener('input',e=>{e.stopPropagation();draft=true;report();});
        input.addEventListener('change',e=>{e.stopPropagation();commit();});
        input.addEventListener('blur',()=>{commit();});
        input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();commit();close();}else if(e.key==='Escape'){draft=false;report();sync();close(true);}else if(e.key==='ArrowDown'){e.preventDefault();open();(grid.querySelector('.selected:not(:disabled)')||grid.querySelector('button:not(:disabled)'))?.focus();}});
        popup.addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();e.stopPropagation();close(true);}else if(e.target.matches('[data-date]')&&['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End'].includes(e.key)){e.preventDefault();const choices=[...grid.querySelectorAll('[data-date]')],index=choices.indexOf(e.target),delta={ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7}[e.key];let next=e.key==='Home'?0:e.key==='End'?choices.length-1:index+delta;while(choices[next]?.disabled)next+=delta>0?1:-1;choices[next]?.focus();}});
        popup.querySelector('[data-prev]').onclick=()=>{view.setMonth(view.getMonth()-1);draw();};popup.querySelector('[data-next]').onclick=()=>{view.setMonth(view.getMonth()+1);draw();};
        for(const field of [monthInput,yearInput])field.addEventListener('change',()=>{const m=Number(monthInput.value),y=Number(yearInput.value);if(m>=1&&m<=12&&y>=1&&y<=9999){view.setFullYear(y,m-1,1);draw();}});
        popup.querySelector('[data-clear]').onclick=()=>choose('');popup.querySelector('[data-today]').onclick=()=>choose(today());popup.querySelector('[data-close]').onclick=()=>close(true);
        source.addEventListener('input',()=>{draft=false;report();sync();});source.addEventListener('change',()=>{draft=false;report();sync();});
        source.addEventListener('click',e=>{e.preventDefault();input.focus();open();});
        source.addEventListener('invalid',e=>{e.preventDefault();report(source.validationMessage);input.focus();});source.addEventListener('focus',()=>input.focus());
        source.addEventListener('customer-date-commit', commit);
        source.form?.addEventListener('submit',e=>{if(e.submitter?.formNoValidate || source.disabled || source.form.matches('[data-passenger-form]')) return; if(!commit()){e.preventDefault();e.stopImmediatePropagation();input.focus();}},true);
        source.form?.addEventListener('reset',()=>setTimeout(()=>{draft=false;report();sync();close();},0));
        sync();
    }
    function refresh(root=document){if(root.matches?.('input[type="date"]'))enhance(root);root.querySelectorAll?.('input[type="date"]').forEach(enhance);}
    function start(){
        refresh();new MutationObserver(records=>{for(const r of records)for(const n of r.addedNodes)if(n.nodeType===1)refresh(n);}).observe(document.body,{subtree:true,childList:true});
        setInterval(()=>{if(document.hidden)return;for(const [source,item]of controls){if(!source.isConnected){if(current===item)close();item.popup.remove();controls.delete(source);}else if(item.signature!==[source.value,source.disabled,source.required,source.min,source.max,source.readOnly].join('|'))item.sync();}},250);
        document.addEventListener('pointerdown',e=>{if(current&&!current.wrapper.contains(e.target)&&!current.popup.contains(e.target)){current.commit();close();}});
        document.addEventListener('focusin',e=>{if(current&&!current.wrapper.contains(e.target)&&!current.popup.contains(e.target))close();});
        document.addEventListener('scroll',e=>{if(current&&performance.now()>current.ignoreScrollUntil&&!current.popup.contains(e.target))close();},true);
        window.addEventListener('resize',()=>close());
    }
    window.TravelDates={refresh,close};if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
