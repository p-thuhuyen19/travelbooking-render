window.AdminPagination={
 numbers(current,total){
  return total<=3 ? Array.from({length:total},(_,i)=>i+1) : [1, Math.max(2,Math.min(current,total-1)), total];
 },
 buttons(current,total,makeButton){
  return window.AdminPagination.numbers(current,total).map((n,i,nums)=>
   (i && n-nums[i-1]>1 ? '<span aria-hidden="true">…</span>' : '')+makeButton('page',n,n,n===current)
  ).join('');
 },
 render(container,current,total,onSelect){
 container.classList.add('au-page-numbers');
 container.replaceChildren();
 const pages=window.AdminPagination.numbers(current,total);
 let previous=0;
 for(const page of pages){
  if(previous&&page-previous>1){const gap=document.createElement('span');gap.textContent='…';gap.setAttribute('aria-hidden','true');container.append(gap);}
  const button=document.createElement('button');button.type='button';button.className='rt-page-button';button.dataset.adminPage=String(page);button.textContent=String(page);button.setAttribute('aria-label','Trang '+page);
  if(page===current)button.setAttribute('aria-current','page');
  button.addEventListener('click',()=>{if(page!==current)onSelect(page);});container.append(button);previous=page;
 }
}};
document.addEventListener('DOMContentLoaded',()=>{
 // Only these four list actions share the canonical route-management dimensions.
 document.querySelectorAll('.rt-filters>.rt-button,.rt-tools>.rt-button,.filter-buttons>button,.filter-buttons>a,.table-tools>.popover-wrapper>button,.payments #filters>button,.payments .tools>#export,.payments .tools>[data-open="columns"]').forEach(button=>button.classList.add('au-management-action'));
 const account=document.getElementById('accountBtn'),menu=document.getElementById('accountMenu');
 const logout=document.getElementById('adminLogout');
 if(account && menu && logout){
  const place=()=>{
   const box=account.getBoundingClientRect();
   menu.style.width=Math.min(box.width-24,innerWidth-24)+'px';
   menu.style.left=Math.max(8,box.left+12)+'px';
   menu.style.top=Math.max(8,box.top-menu.offsetHeight-8)+'px';
  };
  account.addEventListener('click',()=>{
   menu.showModal();
   place();
   account.setAttribute('aria-expanded','true');
  });
  menu.addEventListener('close',()=>account.setAttribute('aria-expanded','false'));
  menu.addEventListener('click',event=>{
   const r=menu.getBoundingClientRect();
   if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom) menu.close();
  });
  window.addEventListener('resize',()=>{if(menu.open)place()});
  document.getElementById('adminLogoutPrompt').addEventListener('click',()=>{
   menu.close();
   logout.showModal();
  });
  document.getElementById('adminLogoutClose').addEventListener('click',()=>logout.close());
 }
 function decorate(){
  const icons={'Tất cả':'grid','Xe khách':'bus','Tàu hỏa':'train','Máy bay':'plane'};
  document.querySelectorAll('#tabs button').forEach(button=>{
   if(button.querySelector('svg'))return;
   const template=document.querySelector('template[data-admin-icon="'+icons[button.textContent.trim()]+'"]');
   if(template)button.prepend(template.content.cloneNode(true));
  });
  document.querySelectorAll('#stats>button').forEach((button,index)=>{
   if(button.querySelector('svg'))return;
   const template=document.querySelector('template[data-admin-icon="'+['grid','clock','check-circle','pause-circle'][index]+'"]');
   if(template)button.prepend(template.content.cloneNode(true));
  });
 }
 document.querySelectorAll('#tabs,#stats').forEach(container=>new MutationObserver(decorate).observe(container,{childList:true}));
 decorate();
 for(const header of document.querySelectorAll('.page-banner,.admin-banner')){
  if(!header.querySelector('.rt-plane')&&document.body.dataset.plane){const image=document.createElement('img');image.src=document.body.dataset.plane;image.alt='';image.className='rt-plane';header.append(image);}
 }
 const dashboardTable=document.querySelector('.db-table');
 function createPager(container, items, label) {
  if (!container || !items.length) return () => {};
  const pager = document.createElement('nav');
  pager.className = 'au-dash-pages';
  pager.setAttribute('aria-label', 'Phân trang ' + label);
  container.after(pager);
  let page = 0, size;
  function render(capacity) {
   size = capacity;
   const pages = Math.ceil(items.length / size);
   page = Math.min(page, pages - 1);
   const start = page * size;
   items.forEach((row,i) => row.hidden = i < start || i >= start + size);
   pager.hidden = pages < 2 && label === 'nhóm';
   const info = document.createElement('span'), buttons = document.createElement('div');
   info.textContent = (start+1) + '–' + Math.min(start+size,items.length) + ' / ' + items.length + ' ' + label;
   function add(text, target) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = text;
    btn.disabled = target < 0 || target >= pages;
    btn.setAttribute('aria-label', text === '‹' ? 'Trang trước' : text === '›' ? 'Trang sau' : 'Trang ' + text);
    if (target === page) btn.setAttribute('aria-current','page');
    btn.onclick = () => {page = target; render(size); pager.querySelector('[aria-current]')?.focus({preventScroll:true});};
    buttons.append(btn);
   }
   add('‹',page-1);
   for(let i=0;i<pages;i++) add(i+1,i);
   add('›',page+1);
   pager.replaceChildren(info,buttons);
  }
  return render;
 }
 const wrap = dashboardTable?.parentElement;
 const orders = createPager(wrap, [...(dashboardTable?.tBodies[0].rows || [])].filter(row=>!row.querySelector('.db-empty')), 'đơn gần đây');
 const tasks = document.querySelector('.db-action-list');
 createPager(tasks, [...document.querySelectorAll('.db-action-row')], 'nhóm')(3);
 let lastCapacity;
 function dashboardFit(){
  if(!wrap) return;

  const available = wrap.clientHeight - dashboardTable.tHead.offsetHeight - 2;
  const capacity = available >= 152 ? 4 : 3;
  const height = Math.min(62, Math.max(34, Math.floor(available / capacity)));
  wrap.style.setProperty('--order-height',height+'px');
  if(lastCapacity !== capacity){orders(capacity);lastCapacity = capacity;}
 }
 let frame;
 function fit(){cancelAnimationFrame(frame);frame=requestAnimationFrame(()=>{dashboardFit();
  document.querySelectorAll('.rt-list,.table-panel,.payments>.panel').forEach(panel=>{
   const table=panel.querySelector('table'),tbody=table?.tBodies[0];
   if(!tbody)return;
   const rows=[...tbody.rows].filter(r=>!r.querySelector('td[colspan]'));
   let tail=4;
   for(let current=tbody;current&&current!==document.body;current=current.parentElement){
    const parent=current.parentElement;if(!parent)break;const style=getComputedStyle(parent);
    tail+=(parseFloat(style.paddingBottom)||0)+(parseFloat(style.borderBottomWidth)||0);
    for(let next=current.nextElementSibling;next;next=next.nextElementSibling){const css=getComputedStyle(next);if(css.display==='none'||['absolute','fixed'].includes(css.position)||['SCRIPT','TEMPLATE'].includes(next.tagName))continue;tail+=next.getBoundingClientRect().height+(parseFloat(css.marginTop)||0)+(parseFloat(css.marginBottom)||0);if(/flex|grid/.test(style.display))tail+=parseFloat(style.rowGap)||0;}
   }
   const height=innerWidth>=1100?Math.max(32,Math.min(110,(innerHeight-tbody.getBoundingClientRect().top-scrollY-tail)/7)):42;
   panel.style.setProperty('--au-fit-row',height+'px');panel.style.flex='0 0 auto';rows.forEach(row=>{row.style.height=height+'px';});
   // Keep seven slots of space without adding fake records or stretching short pages.
   const headerHeight=table.tHead?.getBoundingClientRect().height||0;
   table.parentElement.style.setProperty('min-height',(headerHeight+height*7)+'px','important');
  });
 });}
 document.querySelectorAll('.rt-list,.table-panel,.payments>.panel').forEach(panel=>new MutationObserver(fit).observe(panel,{childList:true,subtree:true}));
 addEventListener('resize',fit);document.fonts.ready.then(fit);fit();
});

window.addEventListener('load', () => {
 const params = new URLSearchParams(location.search);
 const id = params.get('focus');
 if (!id || !/^[1-9][0-9]*$/.test(id)) return;
 const group = params.get('dashboard');
 if (group === 'orders') {
  document.querySelector('[data-detail="'+id+'"]')?.click();
 } else if (group === 'reviews' || group === 'payment') {
  const code = (group === 'reviews' ? 'DG-' : 'TT-') + id.padStart(3,'0');
  document.querySelector('tr[data-id="'+code+'"] [data-eye]')?.click();
 }
});

document.addEventListener('DOMContentLoaded', () => {
 for(const row of document.querySelectorAll('.rt-summary,.ct-summary,.page-container>.stats-grid,.payments #stats')){
  const sizeCounts = () => {
   for(const count of row.querySelectorAll('.rt-stat strong,.ct-stat strong,.stat-card strong,button b')){
    const length=count.textContent.replace(/[^0-9]/g,'').length;
    count.style.setProperty('--admin-count-size',(length>=5?16:length===4?18:length===3?20:22)+'px');
   }
  };
  sizeCounts();
  new MutationObserver(sizeCounts).observe(row,{childList:true,subtree:true,characterData:true});
 }
});
