const CACHE_NAME = 'notbooklm-exam-offline-v2';
const CORE_URLS = [
    '/learn',
    '/glossary',
    '/profile',
    '/stories',
    '/match-madness',
    '/roleplay',
    '/adventures',
    '/radio',
    '/manifest.json',
    '/icons/icon.svg',
    '/js/offline-sync.js',
    '/images/diagrams/three-tier-architecture.svg',
    '/images/diagrams/primary-foreign-key.svg',
];

const APP_PAGES = ['/learn', '/glossary', '/profile', '/stories', '/match-madness', '/roleplay', '/adventures', '/radio'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            await Promise.allSettled(
                CORE_URLS.map((url) =>
                    fetch(url, { credentials: 'same-origin' })
                        .then((res) => (res && res.ok ? cache.put(url, res) : null))
                        .catch(() => null)
                )
            );

            try {
                const manifestRes = await fetch('/build/manifest.json');
                if (manifestRes.ok) {
                    const manifest = await manifestRes.json();
                    const assetUrls = Object.values(manifest)
                        .map((entry) => (entry && entry.file ? `/build/${entry.file}` : null))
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

    // Cache-first for compiled CSS/JS assets, offline script, icons, and diagrams
    if (
        url.pathname.startsWith('/build/assets/')
        || url.pathname.startsWith('/icons/')
        || url.pathname.startsWith('/images/')
        || url.pathname === '/js/offline-sync.js'
    ) {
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

    // Network-first with offline cache fallback for core app pages and visited lessons
    if (APP_PAGES.includes(url.pathname) || url.pathname.startsWith('/lesson/')) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    if (cached) {
                        return cached;
                    }
                    return caches.match('/learn');
                })
        );
    }
});
