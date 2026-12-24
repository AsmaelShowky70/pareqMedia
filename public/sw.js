// Pariq ERP Progressive Web App (PWA) Service Worker v6
const CACHE_NAME = 'pariq-erp-v6';
const PUSH_META_CACHE = 'pariq-push-meta';
const STATIC_ASSETS = [
    '/manifest.json',
    '/images/icon-72.png?v=2',
    '/images/icon-192.png?v=2',
    '/images/icon-512.png?v=2'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(STATIC_ASSETS).catch(() => {});
        })
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME && key !== PUSH_META_CACHE) {
                        return caches.delete(key);
                    }
                })
            );
        })
    );
    self.clients.claim();
});

// Store pull_token sent from page so background push can fetch exact Arabic notification even when browser is closed
self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SAVE_PUSH_TOKEN' && event.data.token) {
        event.waitUntil(
            caches.open(PUSH_META_CACHE).then((cache) => {
                return cache.put('/__push_token', new Response(event.data.token));
            })
        );
    }
});

// Network-first fetch strategy (bypass API, auth, and dynamic ERP endpoints)
self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    const url = new URL(event.request.url);
    if (
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/logout') ||
        url.pathname.startsWith('/login') ||
        url.pathname.startsWith('/admin') ||
        url.pathname.startsWith('/dashboard') ||
        url.pathname.startsWith('/tasks') ||
        url.pathname.startsWith('/clients') ||
        url.pathname.startsWith('/projects') ||
        url.pathname.startsWith('/accounting') ||
        url.pathname.startsWith('/content-plans') ||
        url.pathname.startsWith('/cms') ||
        url.pathname.startsWith('/media/') ||
        url.pathname.startsWith('/uploads/') ||
        url.pathname.startsWith('/users/')
    ) {
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                if (response && response.status === 200 && response.type === 'basic') {
                    const responseClone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(event.request, responseClone);
                    });
                }
                return response;
            })
            .catch(() => caches.match(event.request))
    );
});

// Handle Background Web Push Notifications (Works even when browser/app is closed!)
self.addEventListener('push', (event) => {
    const fallbackData = {
        title: 'نظام بريق للتسويق الإلكتروني',
        body: 'لديك إشعار جديد في منصة بريق',
        url: '/dashboard'
    };

    const showNotif = (data) => {
        return self.registration.showNotification(data.title || fallbackData.title, {
            body: data.body || fallbackData.body,
            icon: '/images/icon-192.png?v=2',
            badge: '/images/icon-72.png?v=2',
            vibrate: [200, 100, 200],
            requireInteraction: true,
            dir: 'rtl',
            lang: 'ar',
            tag: 'pariq-notif-' + Date.now(),
            data: { url: data.url || '/dashboard' }
        });
    };

    if (event.data) {
        try {
            const parsed = event.data.json();
            event.waitUntil(showNotif(parsed));
            return;
        } catch (e) {}
    }

    // Zero-payload VAPID push: pull exact latest notification from server using stored pull_token
    event.waitUntil(
        caches.open(PUSH_META_CACHE)
            .then((cache) => cache.match('/__push_token'))
            .then((resp) => (resp ? resp.text() : ''))
            .then((token) => {
                const pullUrl = '/api/notifications/sw-latest' + (token ? '?token=' + encodeURIComponent(token) : '');
                return fetch(pullUrl, { credentials: 'include' })
                    .then((r) => (r.ok ? r.json() : fallbackData))
                    .catch(() => fallbackData);
            })
            .then((data) => showNotif(data))
            .catch(() => showNotif(fallbackData))
    );
});

// Notification Click -> Open or Focus the ERP System at the exact URL
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = (event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : '/dashboard';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (let i = 0; i < windowClients.length; i++) {
                const client = windowClients[i];
                if (client.url.includes(self.location.origin) && 'focus' in client) {
                    if ('navigate' in client) {
                        client.navigate(targetUrl);
                    }
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
