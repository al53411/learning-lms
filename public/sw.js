/* Service Worker — Portal E-Learning Siswa (PWA Installable, Offline Fallback & Web Push) */

const CACHE_NAME = 'elearning-siswa-v2';
const STATIC_ASSETS = [
    '/manifest.json',
    '/logo.png',
];

const OFFLINE_HTML = `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offline — Portal E-Learning</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            box-sizing: border-box;
        }
        .card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 28px 24px;
            max-width: 360px;
            width: 100%;
            text-align: center;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }
        .icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 14px;
            border-radius: 16px;
            background: #eff6ff;
            color: #1d4ed8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
        }
        h1 { font-size: 18px; margin: 0 0 8px; }
        p { font-size: 13px; color: #64748b; line-height: 1.5; margin: 0 0 20px; }
        button {
            background: #1d4ed8;
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 12px 20px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">📡</div>
        <h1>Tidak Ada Koneksi Internet</h1>
        <p>Portal E-Learning membutuhkan koneksi internet untuk memuat materi, tugas, dan ujian terbaru. Periksa jaringan Anda lalu coba lagi.</p>
        <button onclick="window.location.reload()">Muat Ulang Halaman</button>
    </div>
</body>
</html>`;

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(function (cache) {
                return cache.addAll(STATIC_ASSETS).catch(function () {});
            })
            .then(function () {
                return self.skipWaiting();
            })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys()
            .then(function (keys) {
                return Promise.all(
                    keys.filter(function (key) {
                        return key !== CACHE_NAME;
                    }).map(function (key) {
                        return caches.delete(key);
                    })
                );
            })
            .then(function () {
                return self.clients.claim();
            })
    );
});

self.addEventListener('fetch', function (event) {
    const request = event.request;

    // Abaikan non-GET (POST login, submit tugas/ujian, dll) dan request lintas origin
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Navigasi halaman: Network-first khusus area /siswa/, fallback offline jika jaringan putus
    if (request.mode === 'navigate') {
        if (!url.pathname.startsWith('/siswa')) {
            return;
        }
        event.respondWith(
            fetch(request).catch(function () {
                return new Response(OFFLINE_HTML, {
                    status: 503,
                    statusText: 'Offline',
                    headers: { 'Content-Type': 'text/html; charset=utf-8' },
                });
            })
        );
        return;
    }

    // Aset statis dasar (logo & manifest): Cache-first ringan
    if (STATIC_ASSETS.indexOf(url.pathname) !== -1) {
        event.respondWith(
            caches.match(request).then(function (cached) {
                return cached || fetch(request).then(function (response) {
                    if (response && response.status === 200) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then(function (cache) {
                            cache.put(request, copy);
                        });
                    }
                    return response;
                });
            })
        );
    }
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
