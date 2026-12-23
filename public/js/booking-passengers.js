(() => {
 const form=document.querySelector('[data-passenger-form]');if(!form)return;
 const back=document.querySelector('.booking-back');
 if(back)back.addEventListener('click',event=>{event.preventDefault();form.requestSubmit(form.querySelector('[name=intent]'))});
 form.addEventListener('submit',event=>{if(event.submitter?.name==='intent'||!form.checkValidity())return;const submit=form.querySelector('.tt-pay-button');if(submit){submit.disabled=true;submit.textContent='Đang tạo đơn…'}});
})();
