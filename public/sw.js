/* Application installable : page de secours hors connexion et notifications */
const C='warqa-1';
self.addEventListener('install',e=>e.waitUntil(caches.open(C).then(c=>c.add('/hors-ligne.html')).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==C).map(x=>caches.delete(x)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{if(e.request.mode==='navigate')e.respondWith(fetch(e.request).catch(()=>caches.match('/hors-ligne.html')))});
self.addEventListener('notificationclick',e=>{e.notification.close();const u=e.notification.data?.url||'/';e.waitUntil(self.clients.matchAll({type:'window'}).then(l=>{const w=l.find(x=>x.url===u);return w?w.focus():self.clients.openWindow(u)}))});
