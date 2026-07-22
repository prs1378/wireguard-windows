/* تسک‌ورک service worker — OS/phone push notifications */

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    } catch {
        payload = { title: 'تسک‌ورک', body: event.data ? event.data.text() : '' };
    }

    const title = payload.title || 'تسک‌ورک';
    const options = {
        body: payload.body || '',
        icon: payload.icon || '/icons/icon-192.png',
        badge: payload.badge || '/icons/icon-192.png',
        dir: 'rtl',
        lang: 'fa',
        tag: payload.tag || undefined,
        data: payload.data || {},
    };

    event.waitUntil(
        (async () => {
            // If a TaskWork tab is focused, the in-app toast already covers it.
            const clientList = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
            const focused = clientList.some((c) => c.focused);
            if (!focused) {
                await self.registration.showNotification(title, options);
            }
        })(),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || '/dashboard';

    event.waitUntil(
        (async () => {
            const clientList = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
            for (const client of clientList) {
                if ('focus' in client) {
                    await client.focus();
                    if ('navigate' in client) await client.navigate(url);
                    return;
                }
            }
            await self.clients.openWindow(url);
        })(),
    );
});
