'use strict';
(()=>{
 const button=document.querySelector('#install-app');
 const help=document.querySelector('#install-help');
 const status=document.querySelector('#connection-status');
 let pending=null;
 const standalone=()=>window.matchMedia('(display-mode: standalone)').matches||window.navigator.standalone===true;
 function display(){if(button)button.hidden=standalone();}
 function connectivity(){if(status){status.hidden=navigator.onLine;status.textContent='Offline · reconnect before submitting or calculating.';}}
 window.addEventListener('online',connectivity);window.addEventListener('offline',connectivity);connectivity();display();
 window.addEventListener('beforeinstallprompt',event=>{event.preventDefault();pending=event;display();});
 window.addEventListener('appinstalled',()=>{pending=null;if(button)button.hidden=true;if(help)help.hidden=true;});
 if(button)button.addEventListener('click',async()=>{
  if(pending){try{await pending.prompt();await pending.userChoice;}catch(_){}finally{pending=null;}return;}
  if(help)help.hidden=!help.hidden;
 });
 if('serviceWorker' in navigator&&window.isSecureContext){navigator.serviceWorker.register('sw.js',{scope:'./'}).catch(()=>{if(help)help.textContent='Mobile installation is unavailable. Check HTTPS and server configuration.';});}
 const menu=document.querySelector('#mobile-more');
 if(menu){document.addEventListener('keydown',e=>{if(e.key==='Escape')menu.open=false;});}
 // Allow horizontal scrolling of large charts without compressing their labels.
 document.querySelectorAll('.chart').forEach(node=>{node.tabIndex=0;node.setAttribute('aria-label','Engineering chart; scroll horizontally on small screens');});
})();
