(() => {
  const header=document.querySelector('#travel-nav[data-nav-auto]');
  if(!header) return;
  const mobile=header.querySelector('#mobileMenuBtn');
  const links=header.querySelector('#navbarContent');
  const account=header.querySelector('#accountBtn');
  const dropdown=header.querySelector('#accountDropdown');
  function menu(open){
    links.classList.toggle('open',open);
    mobile.setAttribute('aria-expanded',String(open));
    if(!open) profile(false);
  }
  function profile(open){
    if(!dropdown) return;
    dropdown.hidden=!open;
    account.setAttribute('aria-expanded',String(open));
  }
  mobile.addEventListener('click',()=>menu(!links.classList.contains('open')));
  account?.addEventListener('click',()=>profile(dropdown.hidden));
  function dismiss(e){
    if(!header.contains(e.target)) menu(false);
    else if(!e.target.closest('.account-menu')) profile(false);
  }
  document.addEventListener('click',dismiss);
  document.addEventListener('focusin',dismiss);
  document.addEventListener('keydown',e=>{
    if(e.key!=='Escape') return;
    if(dropdown && !dropdown.hidden){profile(false);account.focus();}
    else if(links.classList.contains('open')){menu(false);mobile.focus();}
  });
  window.addEventListener('pageshow',event=>{ if(event.persisted) menu(false); });
})();
