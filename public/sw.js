/* Service Worker — Portal E-Learning Siswa (Status Bar Notifications & Web Push) */

self.addEventListener('install', function (event) {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', function (event) {
    let data = {};
    if (event.data) {
        try {
            data = event.data.json();
        } catch (e) {
            data = {
                title: 'Notifikasi E-Learning',
                body: event.data.text(),
                url: '/siswa/notifikasi',
            };
        }
    }

    const title = data.title || 'Notifikasi Baru';
    const options = {
        body: data.body || 'Ada pembaruan terbaru di Portal E-Learning.',
        icon: data.icon || '/logo.png',
        badge: data.badge || '/logo.png',
        tag: data.tag || ('elearning-' + Date.now()),
        renotify: true,
        requireInteraction: false,
        vibrate: [200, 100, 200],
        timestamp: data.timestamp ? Number(data.timestamp) * 1000 : Date.now(),
        data: {
            url: data.url || '/siswa/notifikasi',
            key: data.key || '',
        },
        actions: [
            {
                action: 'open',
                title: 'Buka',
            },
        ],
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const targetUrl = (event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : '/siswa/notifikasi';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            for (let i = 0; i < clientList.length; i++) {
                const client = clientList[i];
                if (client.url && client.url.indexOf(self.location.origin) === 0 && 'focus' in client) {
                    if ('navigate' in client) {
                        client.navigate(targetUrl).catch(function () {});
                    }
                    return client.focus();
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
        })
    );
});
