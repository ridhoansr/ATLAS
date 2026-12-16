const CACHE_NAME = 'atlas-home-static-v1';
const HOME_SCOPE = new URL('./', self.registration.scope);
const ASET_STATIS = [
  '../assets/adminlte/css/adminlte.min.css',
  '../assets/bootstrap-icons/bootstrap-icons.min.css',
  '../assets/css/atlas-home-pwa.css',
  '../assets/css/atlas-home-mobile.css',
  '../assets/css/saku-baiman.css',
  '../assets/img/logo.png'
].map(path => new URL(path, HOME_SCOPE).href);
self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(ASET_STATIS)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key.startsWith('atlas-home-') && key !== CACHE_NAME).map(key => caches.delete(key)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', event => {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== 'GET' || url.origin !== self.location.origin) return;
  // Jangan cache halaman HTML, API, saldo, transaksi, laporan, atau respons pribadi.
  if (url.pathname.startsWith(HOME_SCOPE.pathname) && (/\/data(?:\/|$)/.test(url.pathname) || /\/transaksi(?:\/|$)/.test(url.pathname) || /\/laporan(?:\/|$)/.test(url.pathname) || /\/pwa(?:\/|$)/.test(url.pathname))) return;
  const asetTercache = ASET_STATIS.find(asset => new URL(asset).pathname === url.pathname);
  if (asetTercache) {
    event.respondWith(caches.match(asetTercache).then(cached => cached || fetch(request).then(response => {
      if (response.ok) { const copy = response.clone(); caches.open(CACHE_NAME).then(cache => cache.put(request, copy)); }
      return response;
    })));
  }
});
