/* GAMEZONE service worker — offline-friendly static assets (v1).
   Strategy: cache-first for same-origin css/js/images/fonts; navigations
   always hit the network so content stays fresh. */
const CACHE = 'gamezone-static-v1';
const STATIC_EXT = /\.(?:css|js|png|jpg|jpeg|svg|webp|woff2?|ico)$/i;

self.addEventListener('install', (e) => {
  self.skipWaiting();
});

self.addEventListener('activate', (e) => {
  e.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;          // never touch third parties (GA/Adsterra)
  if (!STATIC_EXT.test(url.pathname)) return;               // HTML/API → network only

  event.respondWith(
    caches.open(CACHE).then(async (cache) => {
      const cached = await cache.match(req);
      const network = fetch(req).then((res) => {
        if (res && res.ok) cache.put(req, res.clone());
        return res;
      }).catch(() => cached);
      return cached || network;
    })
  );
});
