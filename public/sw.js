const scope = self.registration.scope;
const cachePrefix = 'dapur-tempayan:' + scope + ':';
const staticCache = cachePrefix + 'v2';
const offlinePage = new URL('offline.html', scope).href;
const staticAssets = new Set([
    offlinePage,
    ...[
        'css/account.css',
        'fonts/plus-jakarta-sans-latin.woff2',
        'manifest.json',
        'pwa.js',
        'icons/dapur-192.png',
        'icons/dapur-512.png',
        'icons/dapur-maskable-512.png',
    ].map((path) => new URL(path, scope).href),
]);

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(staticCache);
        await cache.addAll([...staticAssets].map((url) => new Request(url, {cache: 'reload'})));
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(names
            .filter((name) => name.startsWith(cachePrefix) && name !== staticCache)
            .map((name) => caches.delete(name)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET' || !request.url.startsWith(scope)) {
        return;
    }
    if (request.mode === 'navigate') {
        event.respondWith((async () => {
            try {
                return await fetch(request, {cache: 'no-store'});
            } catch {
                const cache = await caches.open(staticCache);
                return await cache.match(offlinePage) ?? Response.error();
            }
        })());
    } else if (staticAssets.has(request.url)) {
        event.respondWith((async () => {
            const cache = await caches.open(staticCache);
            return await cache.match(request) ?? fetch(request);
        })());
    }
});
