(() => {
 const help=document.querySelector('#trip-help');
 document.querySelector('[data-help]').onclick=()=>help.showModal();
 help.querySelector('[data-close-policy]').onclick=()=>help.close();
 const cards=[...document.querySelectorAll('[data-service]')];
 const total=document.querySelector('[data-base-fare]');
 const money=n=>n.toLocaleString('vi-VN')+' đ';
 let discount=0;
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
   total.textContent=money(sum-discount);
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
 // Mã khuyến mãi: hỏi máy chủ số tiền giảm rồi cập nhật tổng. Lúc tạo đơn máy chủ vẫn kiểm tra lại.
 const code=document.getElementById('coupon'),apply=document.getElementById('coupon-apply'),note=document.getElementById('coupon-message'),line=document.getElementById('price-discount');
 function show(amount,message,ok){
   discount=amount;
   line.hidden=!amount;
   line.querySelector('strong').textContent='-'+money(amount);
   note.hidden=!message;
   note.textContent=message;
   note.classList.toggle('success',ok);
   refresh();
 }
 async function check(){
   const value=code.value.trim();
   if(!value)return show(0,'Vui lòng nhập mã ưu đãi.',false);
   apply.disabled=true;
   try{
     const body=new FormData(code.form),data=new FormData();
     for(const name of ['_token','flow_key'])data.set(name,body.get(name));
     data.set('coupon',value);
     const response=await fetch(apply.dataset.url,{method:'POST',body:data,headers:{Accept:'application/json'}});
     const result=await response.json().catch(()=>({}));
     if(code.value.trim()!==value)return;
     if(response.ok)show(result.discount,result.message,true);
     else show(0,response.status===422?result.message:'Chưa kiểm tra được mã. Vui lòng thử lại.',false);
   }catch{show(0,'Chưa kiểm tra được mã. Vui lòng thử lại.',false)}
   finally{apply.disabled=false}
 }
 apply.onclick=check;
 code.addEventListener('input',()=>show(0,'',false));
 code.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();check()}});
 if(code.value.trim())check();
 refresh();
})();
