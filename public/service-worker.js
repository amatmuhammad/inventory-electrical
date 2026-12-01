const DEFAULT_ICON = '/assets/images/favicon/android-icon-192x192.png';
const DEFAULT_BADGE = '/assets/images/favicon/favicon-96x96.png';

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
    let payload = {};

    if (event.data) {
        try {
            payload = event.data.json();
        } catch (error) {
            payload = {
                title: 'E-Inventory',
                body: event.data.text(),
            };
        }
    }

    const data = payload.data && typeof payload.data === 'object' ? payload.data : {};
    const title = payload.title || 'E-Inventory';
    const options = {
        body: payload.body || '',
        icon: payload.icon || DEFAULT_ICON,
        badge: payload.badge || DEFAULT_BADGE,
        tag: payload.tag || 'e-inventory',
        renotify: true,
        data: {
            url: data.url || payload.url || '/',
            level: data.level || payload.level || 'info',
        },
    };

    event.waitUntil(Promise.all([
        self.registration.showNotification(title, options),
        notifyOpenClients(payload),
    ]));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = event.notification.data?.url || '/';

    event.waitUntil((async () => {
        const clients = await self.clients.matchAll({
            type: 'window',
            includeUncontrolled: true,
        });
        const target = new URL(targetUrl, self.location.origin);

        for (const client of clients) {
            const clientUrl = new URL(client.url);

            if (clientUrl.origin === target.origin && 'focus' in client) {
                if (clientUrl.pathname === target.pathname && clientUrl.search === target.search) {
                    return client.focus();
                }
            }
        }

        return self.clients.openWindow(target.href);
    })());
});

self.addEventListener('pushsubscriptionchange', (event) => {
    event.waitUntil(notifyOpenClients({
        title: 'E-Inventory',
        body: 'Langganan notifikasi browser perlu diperbarui.',
        data: {
            url: '/',
            level: 'warning',
            subscriptionChanged: true,
        },
    }));
});

async function notifyOpenClients(payload) {
    const clients = await self.clients.matchAll({
        type: 'window',
        includeUncontrolled: true,
    });

    clients.forEach((client) => {
        client.postMessage({
            type: 'e-inventory:notification',
            payload,
        });
    });
}
