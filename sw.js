const CACHE_PREFIX = 'symbio-prod-market-';
const CACHE_NAME = `${CACHE_PREFIX}demo-onboarding-index-CA6fMggq`;
const SHELL = '/index.html';
const STATIC_ASSETS = [
  '/assets/index-CA6fMggq.js',
  '/assets/index-fSBpf0EZ.css',
  '/manifest.json',
  '/symbio-market.webp',
  '/favicon-sbo.png',
  '/cookinup-ai-logo.png',
];

self.addEventListener('install', event => {
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE_NAME);
    await cache.addAll([SHELL, ...STATIC_ASSETS].map(path => new Request(path, { cache: 'reload' })));
    await self.skipWaiting();
  })());
});

self.addEventListener('activate', event => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys.filter(key => key.startsWith(CACHE_PREFIX) && key !== CACHE_NAME).map(key => caches.delete(key)));
    await self.clients.claim();
  })());
});

self.addEventListener('fetch', event => {
  const { request } = event;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin || request.method !== 'GET' || url.pathname === '/api' || url.pathname.startsWith('/api/')) return;

  if (request.mode === 'navigate') {
    event.respondWith(fetch(request, { cache: 'no-store' }).catch(async () => {
      const cache = await caches.open(CACHE_NAME);
      return (await cache.match(SHELL)) || Response.error();
    }));
    return;
  }

  if (!url.search && STATIC_ASSETS.includes(url.pathname)) {
    event.respondWith((async () => {
      const cache = await caches.open(CACHE_NAME);
      return (await cache.match(request)) || fetch(request);
    })());
  }
});
