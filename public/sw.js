const CACHE_NAME = 'absensi-selfie-geo-v8';
// Face-detection model files (~15 MB) change rarely: cache-first in their own
// cache. Bump the version when public/mediapipe is updated.
const MEDIAPIPE_CACHE = 'absensi-mediapipe-v1';

// Assets to cache on install
// Only public pages: logged-in HTML carries personal data and a CSRF token.
const STATIC_ASSETS = [
    '/',
    '/offline'
];

// Install event - cache static assets
self.addEventListener('install', (event) => {
    console.log('[SW] Installing Service Worker...');
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            console.log('[SW] Caching static assets');
            return cache.addAll(STATIC_ASSETS);
        })
    );
    // No auto skipWaiting: new SW stays "waiting" so the app can prompt
    // the user to update. skipWaiting is triggered by the SKIP_WAITING message.
});

// Activate event - clean up old caches
self.addEventListener('activate', (event) => {
    console.log('[SW] Activating Service Worker...');
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME && cacheName !== MEDIAPIPE_CACHE) {
                        console.log('[SW] Deleting old cache:', cacheName);
                        return caches.delete(cacheName);
                    }
                })
            );
        })
    );
    self.clients.claim();
});

// Fetch event - serve from cache, fetch from network
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // Skip non-GET requests
    if (request.method !== 'GET') {
        return;
    }

    // Skip external requests
    if (url.origin !== location.origin) {
        return;
    }

    if (url.pathname.startsWith('/mediapipe/')) {
        event.respondWith(
            caches.open(MEDIAPIPE_CACHE).then((cache) =>
                cache.match(request).then((cached) => cached || fetch(request).then((response) => {
                    if (response.ok) {
                        cache.put(request, response.clone());
                    }
                    return response;
                }))
            )
        );
        return;
    }

    // For CSS, JS, and other static assets - Cache First strategy
    if (request.destination === 'style' || 
        request.destination === 'script' || 
        request.destination === 'font' ||
        request.destination === 'image' ||
        url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    // Return cached version and update cache in background
                    event.waitUntil(
                        fetch(request).then((response) => {
                            if (response.ok) {
                                caches.open(CACHE_NAME).then((cache) => {
                                    cache.put(request, response.clone());
                                });
                            }
                        }).catch(() => {})
                    );
                    return cachedResponse;
                }

                // Not in cache, fetch and cache
                return fetch(request).then((response) => {
                    if (response.ok) {
                        const responseClone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, responseClone);
                        });
                    }
                    return response;
                }).catch(() => {
                    // Return offline fallback for images
                    if (request.destination === 'image') {
                        return new Response(
                            '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect fill="#f3f4f6" width="100" height="100"/><text x="50" y="50" text-anchor="middle" dy="0.35em" fill="#9ca3af">Offline</text></svg>',
                            { headers: { 'Content-Type': 'image/svg+xml' } }
                        );
                    }
                });
            })
        );
        return;
    }

    // HTML pages - network only, never cached (pages behind login hold personal
    // data and a CSRF token; a stale copy would also show outdated attendance).
    // Offline falls back to the cached public page or /offline.
    if (request.headers.get('accept')?.includes('text/html')) {
        event.respondWith(
            fetch(request).catch(() =>
                caches.match(request).then((cachedResponse) => cachedResponse || caches.match('/offline'))
            )
        );
        return;
    }

    // Everything else (JSON endpoints, etc.) goes straight to the network and
    // is not cached.
});

// Listen for messages from the main thread
self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

// Web push: the server sends {title, body, icon, tag, data: {url}}.
self.addEventListener('push', (event) => {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    } catch (e) {
        payload = { body: event.data ? event.data.text() : '' };
    }

    // Always show something: iOS revokes the permission of a PWA whose pushes
    // stay silent.
    event.waitUntil(
        self.registration.showNotification(payload.title || 'Absensi', {
            body: payload.body || '',
            icon: payload.icon || '/images/icons/icon-192.png?v=2',
            badge: '/images/icons/icon-192.png?v=2',
            tag: payload.tag,
            data: payload.data || {},
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    // Only ever open our own pages, whatever the payload says. /dashboard
    // forwards each role to its own beranda.
    let target = new URL('/dashboard', self.location.origin);
    try {
        const wanted = new URL(event.notification.data?.url || '', self.location.origin);
        if (wanted.origin === self.location.origin) {
            target = wanted;
        }
    } catch (e) {}

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
            const open = windows.find((client) => 'navigate' in client);

            if (!open) {
                return self.clients.openWindow(target.href);
            }

            // Focus first, while the click still counts as a user gesture.
            // navigate() rejects for a window this worker does not control:
            // fall back to a new one instead of doing nothing.
            return open.focus()
                .then((client) => (client || open).navigate(target.href))
                .catch(() => self.clients.openWindow(target.href));
        })
    );
});
