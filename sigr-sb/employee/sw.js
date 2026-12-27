const CACHE = 'sigr-v3';
const FILES = ['offline.html', 'manifest.json', '../assets/css/style.css', '../assets/css/staff.css', '../assets/img/hero.jpg'];

self.addEventListener('install', e => {
  self.skipWaiting();
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(FILES)));
});
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));

self.addEventListener('fetch', e => {
  if (e.request.method !== 'GET') return;
  if (e.request.mode === 'navigate') {
    // أي صفحة للموظف لا تفتح: نعرض صفحة دون اتصال
    e.respondWith(fetch(e.request).then(r => {
      if (r.ok && e.request.url.includes('offline.html')) {
        const copy = r.clone();
        caches.open(CACHE).then(c => c.put('offline.html', copy));
      }
      return r;
    }).catch(() => caches.match('offline.html')));
  } else if (!e.request.url.includes('.php')) {
    e.respondWith(fetch(e.request).catch(() => caches.match(e.request)));
  }
});