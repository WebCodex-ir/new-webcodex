'use strict';
const locale=document.documentElement.lang==='en'?'en-US':'fa-IR';
const side=document.querySelector('.side'),menuButton=document.querySelector('.nav7');
function showMenu(open){
  side.classList.toggle('open',open);
  menuButton.setAttribute('aria-expanded',String(open));
}
document.addEventListener('click',event=>{
  const go=event.target.closest('[data-href]');
  if(go){location.assign(go.dataset.href);return}
  if(!side)return;
  if(menuButton.contains(event.target))showMenu(!side.classList.contains('open'));
  else if(!side.contains(event.target))showMenu(false);
});
document.addEventListener('keydown',event=>{
  if(side&&event.key==='Escape'&&side.classList.contains('open')){showMenu(false);menuButton.focus()}
});
document.querySelector('.top select')?.addEventListener('change',event=>{
  if(event.target.value==='logout')document.querySelector('#logout button').click();
  else location.assign(event.target.value);
});
document.addEventListener('submit',event=>{
  const message=event.target.dataset.confirm;
  if(message&&!confirm(message))event.preventDefault();
});
const dateOptions={timeZone:'Asia/Tehran',year:'numeric',month:'long',day:'numeric'};
const dates=new Intl.DateTimeFormat(locale,dateOptions);
const full=new Intl.DateTimeFormat(locale,{...dateOptions,weekday:'long'});
const clocks=new Intl.DateTimeFormat(locale,{...dateOptions,hour:'2-digit',minute:'2-digit'});
for(const node of document.querySelectorAll('[data-time]')){
  const format=node.hasAttribute('data-clock')?clocks:node.matches('.date7')?full:dates;
  node.textContent=format.format(Number(node.dataset.time)*1000);
}
if(Intl.DisplayNames){
  const countries=new Intl.DisplayNames([locale],{type:'region'});
  for(const node of document.querySelectorAll('[data-country]'))node.textContent=countries.of(node.dataset.country);
}
window.addEventListener('pageshow',event=>{if(event.persisted)location.reload()});
