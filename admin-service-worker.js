const CACHE_NAME = 'auliya-admin-offline-v1';
const APP_BASE_URL = new URL('.', self.registration.scope);
const ADMIN_PATH = new URL('admin2021.php', APP_BASE_URL).pathname;
const OFFLINE_URL = new URL('admin-offline.html', APP_BASE_URL).href;

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.add(OFFLINE_URL))
    );
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys => Promise.all(
            keys
                .filter(key => key.startsWith('auliya-admin-offline-') && key !== CACHE_NAME)
                .map(key => caches.delete(key))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    const requestUrl = new URL(event.request.url);
    if (
        event.request.method !== 'GET' ||
        event.request.mode !== 'navigate' ||
        requestUrl.origin !== self.location.origin ||
        requestUrl.pathname !== ADMIN_PATH
    ) {
        return;
    }

    event.respondWith(
        fetch(event.request).catch(async () => {
            const offlinePage = await caches.match(OFFLINE_URL);
            return offlinePage || Response.error();
        })
    );
});
