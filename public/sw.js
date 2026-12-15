const CACHE_NAME = 'notbooklm-exam-offline-v1';
const CORE_URLS = [
    '/glossary',
    '/manifest.json',
    '/icons/icon.svg',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            await cache.addAll(CORE_URLS).catch(() => {});

            try {
                const manifestRes = await fetch('/build/manifest.json');
                if (manifestRes.ok) {
                    const manifest = await manifestRes.json();
                    const assetUrls = Object.values(manifest)
                        .map((entry) => entry && entry.file ? `/build/${entry.file}` : null)
                        .filter(Boolean);
                    await cache.addAll(assetUrls).catch(() => {});
                }
            } catch (e) {
                // Ignore if build manifest is unreachable during offline install
            }
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Cache-first for compiled CSS/JS assets and icons
    if (url.pathname.startsWith('/build/assets/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(request).then((response) => {
                    if (response && response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    // Network-first with offline cache fallback for /glossary
    if (url.pathname === '/glossary') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(() => caches.match('/glossary'))
        );
    }
});
