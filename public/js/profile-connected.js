document.addEventListener('DOMContentLoaded',()=>{
 const email=document.querySelector('#email');if(email){email.readOnly=false;email.closest('.input-box')?.querySelector('button')?.setAttribute('hidden','')}
 const form=document.querySelector('#passwordForm');if(form)form.addEventListener('submit',async event=>{
  event.preventDefault();event.stopImmediatePropagation();
  const submit=form.querySelector('[type=submit]');if(submit)submit.disabled=true;
  const errors={current_password:'#currentPasswordError',password:'#newPasswordError',password_confirmation:'#confirmPasswordError'};
  Object.values(errors).forEach(selector=>document.querySelector(selector).textContent='');
  try{const response=await fetch(form.dataset.endpoint,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({current_password:document.querySelector('#currentPassword').value,password:document.querySelector('#newPassword').value,password_confirmation:document.querySelector('#confirmPassword').value})});
   if(!response.ok){const data=await response.json();Object.entries(data.errors||{password:['Không đổi được mật khẩu. Vui lòng thử lại.']}).forEach(([key,messages])=>{document.querySelector(errors[key]||errors.password).textContent=messages[0]});return}
   document.querySelector('#passwordModal').close();form.reset();document.querySelector('#passwordNote').textContent='Đã cập nhật mật khẩu trong hệ thống.';
  }catch{document.querySelector('#passwordNote').textContent='Chưa kết nối được máy chủ. Mật khẩu chưa được cập nhật.'}finally{if(submit)submit.disabled=false}
 },true);
 // Device lists from the prototype are not a real session management feature.
 const devices=document.querySelector('#deviceList');if(devices){devices.replaceChildren();const note=document.createElement('p');note.textContent='Quản lý thiết bị đăng nhập chưa được triển khai.';devices.append(note)}
 document.querySelector('#logoutAllDevices')?.setAttribute('disabled','');
});
