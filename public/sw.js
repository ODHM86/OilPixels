'use strict';
// Only public, non-user-specific assets. Never cache PHP, API, downloads, or POSTs.
const CACHE='oilpixels-mobile-0.1.2-mobile-alpha-static-v1';
const ASSETS=['offline.html','manifest.webmanifest','assets/style.css','assets/mobile.css','assets/app.js','assets/mobile.js','assets/icons/icon-192.png','assets/icons/icon-512.png','assets/icons/maskable-512.png','assets/icons/apple-touch-icon.png'];
const scope=new URL(self.registration.scope);
const allowed=new Set(ASSETS.map(path=>new URL(path,scope).href));
self.addEventListener('install',event=>event.waitUntil(caches.open(CACHE).then(c=>c.addAll([...allowed])).then(()=>self.skipWaiting())));
self.addEventListener('activate',event=>event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('oilpixels-mobile-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',event=>{
 const r=event.request;
 if(r.method!=='GET'||!r.url.startsWith(scope.href))return;
 if(r.mode==='navigate'){
  event.respondWith(fetch(r,{cache:'no-store'}).catch(()=>caches.match(new URL('offline.html',scope).href)));
  return;
 }
 if(allowed.has(r.url))event.respondWith(caches.open(CACHE).then(c=>c.match(r).then(hit=>hit||fetch(r))));
});
