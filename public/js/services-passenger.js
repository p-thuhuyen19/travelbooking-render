(() => {
 const help=document.querySelector('#trip-help');
 document.querySelector('[data-help]').onclick=()=>help.showModal();
 help.querySelector('[data-close-policy]').onclick=()=>help.close();
 const cards=[...document.querySelectorAll('[data-service]')];
 const total=document.querySelector('[data-base-fare]');
 const money=n=>n.toLocaleString('vi-VN')+' đ';
 function refresh(){
   let sum=Number(total.dataset.baseFare);
   for(const card of cards){
     const selected=[...card.querySelectorAll('input:checked')];
     const cost=selected.reduce((n,i)=>n+Number(i.dataset.cost),0);
     const row=document.getElementById('price-'+card.dataset.service);
     row.hidden=!cost;
     row.querySelector('strong').textContent=money(cost);
     card.querySelector('[data-remove-service]').hidden=!cost;
     card.querySelector('[data-open-service]').textContent=cost?'Sửa ('+selected.length+')':'+ Thêm';
     sum+=cost;
   }
   total.textContent=money(sum);
 }
 for(const card of cards){
   const panel=card.querySelector('dialog');
   const inputs=[...panel.querySelectorAll('input')];
   let previous=[];
   function subtotal(){
      panel.querySelector('[data-service-cost]').textContent=money(inputs.reduce((n,i)=>n+(i.checked?Number(i.dataset.cost):0),0));
   }
   card.querySelector('[data-open-service]').onclick=()=>{
      previous=inputs.map(i=>i.checked);
      subtotal();
      panel.showModal();
   };
   panel.onchange=subtotal;
   panel.onclose=()=>{
      if(panel.returnValue!=='ok') inputs.forEach((i,k)=>i.checked=previous[k]);
      panel.returnValue='';
      refresh();
   };
   panel.querySelector('[data-confirm]').onclick=()=>panel.close('ok');
   panel.querySelectorAll('[data-cancel],[data-close-policy]').forEach(b=>b.onclick=()=>panel.close('cancel'));
   card.querySelector('[data-remove-service]').onclick=()=>{inputs.forEach(i=>i.checked=false);refresh()};
 }
 window.addEventListener('pageshow',refresh);
 refresh();
})();
