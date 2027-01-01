const CACHE_NAME = 'auliya-ppg-offline-v2';
const APP_BASE_URL = new URL('.', self.registration.scope);
const PPG_PATHS = [
    new URL('ppg.php', APP_BASE_URL).pathname,
    new URL('ppg_admin.php', APP_BASE_URL).pathname,
    new URL('ppg_pengajar.php', APP_BASE_URL).pathname,
    new URL('ppg_bk.php', APP_BASE_URL).pathname
];
const OFFLINE_URL = new URL('ppg-offline.html', APP_BASE_URL).href;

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
                .filter(key => key.startsWith('auliya-ppg-offline-') && key !== CACHE_NAME)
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
        !PPG_PATHS.includes(requestUrl.pathname)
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
