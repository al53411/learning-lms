@once
    @php
        $pushCheckUrl = Route::has('siswa.notifikasi.check') ? route('siswa.notifikasi.check') : '';
        $pushSubscribeUrl = Route::has('siswa.notifikasi.subscribe') ? route('siswa.notifikasi.subscribe') : '';
        $pushSiswaId = (int) (Auth::guard('siswa')->id() ?? Auth::id() ?? 0);
        $pushLogoUrl = asset('logo.png');
    @endphp

    @if ($pushSiswaId > 0 && $pushCheckUrl !== '')
        <!-- Banner Izin Notifikasi HP (Muncul hanya jika izin belum diaktifkan) -->
        <div id="siswaPushPrompt"
            class="hidden fixed left-3 right-3 sm:left-auto sm:right-5 bottom-20 z-50 sm:w-[340px] bg-white border border-blue-200 rounded-2xl shadow-xl p-3.5 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-bell"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-extrabold text-slate-900 leading-tight">Aktifkan Notifikasi HP</p>
                <p class="text-[11px] text-slate-500 leading-snug mt-0.5">
                    Terima info tugas baru &amp; pengumuman langsung di status bar HP.
                </p>
            </div>
            <div class="flex flex-col gap-1 shrink-0">
                <button type="button" id="btnEnableSiswaPush"
                    class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold transition cursor-pointer">
                    Aktifkan
                </button>
                <button type="button" id="btnDismissSiswaPush"
                    class="px-2 py-0.5 text-[10px] font-semibold text-slate-400 hover:text-slate-600 cursor-pointer">
                    Nanti
                </button>
            </div>
        </div>

        <script>
            (function () {
                if (!('Notification' in window)) {
                    return;
                }

                const checkUrl = @json($pushCheckUrl);
                const subscribeUrl = @json($pushSubscribeUrl);
                const csrfToken = @json(csrf_token());
                const iconUrl = @json($pushLogoUrl);
                const storageKey = 'siswa_pushed_notif_keys_v1_' + @json($pushSiswaId);
                const dismissKey = 'siswa_push_prompt_dismissed_v1';
                const maxStoredKeys = 150;
                const pollIntervalMs = 30000;

                let swRegistration = null;
                let vapidPublicKey = null;
                let isChecking = false;

                // Sisipkan manifest.json agar bisa di-install sebagai PWA di HP
                if (!document.querySelector('link[rel="manifest"]')) {
                    const manifestLink = document.createElement('link');
                    manifestLink.rel = 'manifest';
                    manifestLink.href = '/manifest.json';
                    document.head.appendChild(manifestLink);
                }

                if (!document.querySelector('meta[name="theme-color"]')) {
                    const themeMeta = document.createElement('meta');
                    themeMeta.name = 'theme-color';
                    themeMeta.content = '#1d4ed8';
                    document.head.appendChild(themeMeta);
                }

                function getSeenKeys() {
                    try {
                        const raw = localStorage.getItem(storageKey);
                        const parsed = raw ? JSON.parse(raw) : [];
                        return Array.isArray(parsed) ? parsed : [];
                    } catch (e) {
                        return [];
                    }
                }

                function saveSeenKeys(keys) {
                    try {
                        const trimmed = keys.slice(-maxStoredKeys);
                        localStorage.setItem(storageKey, JSON.stringify(trimmed));
                    } catch (e) {}
                }

                function urlBase64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
                    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                    const rawData = window.atob(base64);
                    const outputArray = new Uint8Array(rawData.length);
                    for (let i = 0; i < rawData.length; i++) {
                        outputArray[i] = rawData.charCodeAt(i);
                    }
                    return outputArray;
                }

                function updateBadges(unreadCount) {
                    const text = unreadCount > 9 ? '9+' : String(unreadCount);

                    const navBadge = document.getElementById('siswaNavBadge');
                    if (navBadge) {
                        if (unreadCount > 0) {
                            navBadge.textContent = text;
                            navBadge.classList.remove('hidden');
                            navBadge.classList.add('flex');
                        } else {
                            navBadge.classList.add('hidden');
                            navBadge.classList.remove('flex');
                        }
                    }

                    const bellBadge = document.getElementById('siswaNotifBadge');
                    if (bellBadge) {
                        if (unreadCount > 0) {
                            bellBadge.textContent = text;
                            bellBadge.classList.remove('hidden');
                            bellBadge.classList.add('flex');
                        } else {
                            bellBadge.classList.add('hidden');
                            bellBadge.classList.remove('flex');
                        }
                    }
                }

                function showStatusBarNotification(item) {
                    if (Notification.permission !== 'granted') {
                        return;
                    }

                    const prefix = item.kategori === 'tugas'
                        ? 'Tugas Baru: '
                        : ((item.label || 'Pengumuman') + ': ');
                    const title = prefix + (item.judul || 'Pemberitahuan');
                    const options = {
                        body: item.pesan || 'Ketuk untuk membuka di Portal E-Learning.',
                        icon: iconUrl,
                        badge: iconUrl,
                        tag: item.key || ('elearning-' + Date.now()),
                        renotify: true,
                        vibrate: [200, 100, 200],
                        data: {
                            url: item.url || '/siswa/notifikasi',
                            key: item.key || '',
                        },
                    };

                    if (swRegistration && typeof swRegistration.showNotification === 'function') {
                        swRegistration.showNotification(title, options).catch(function () {
                            try {
                                const notif = new Notification(title, options);
                                notif.onclick = function () {
                                    window.focus();
                                    window.location.href = options.data.url;
                                };
                            } catch (e) {}
                        });
                        return;
                    }

                    try {
                        const notif = new Notification(title, options);
                        notif.onclick = function () {
                            window.focus();
                            window.location.href = options.data.url;
                        };
                    } catch (e) {}
                }

                function syncWebPushSubscription() {
                    if (!swRegistration || !swRegistration.pushManager || !vapidPublicKey || !subscribeUrl) {
                        return;
                    }
                    if (Notification.permission !== 'granted') {
                        return;
                    }

                    swRegistration.pushManager.getSubscription().then(function (existing) {
                        if (existing) {
                            return sendSubscriptionToServer(existing);
                        }
                        return swRegistration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
                        }).then(sendSubscriptionToServer);
                    }).catch(function () {});
                }

                function sendSubscriptionToServer(subscription) {
                    if (!subscription || !subscribeUrl) return;
                    const json = subscription.toJSON ? subscription.toJSON() : subscription;
                    fetch(subscribeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(json),
                    }).catch(function () {});
                }

                function checkNotifications(isInitial) {
                    if (isChecking) return;
                    isChecking = true;

                    fetch(checkUrl, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    })
                    .then(function (res) {
                        if (!res.ok) return null;
                        return res.json();
                    })
                    .then(function (data) {
                        if (!data || !data.ok) return;

                        if (typeof data.unread_count === 'number') {
                            updateBadges(data.unread_count);
                        }

                        if (data.vapid_public_key && !vapidPublicKey) {
                            vapidPublicKey = data.vapid_public_key;
                            syncWebPushSubscription();
                        }

                        const items = Array.isArray(data.latest_items) ? data.latest_items : [];
                        if (!items.length) return;

                        const seen = getSeenKeys();
                        const seenSet = new Set(seen);
                        const newItems = items.filter(function (item) {
                            return item && item.key && !seenSet.has(item.key);
                        });

                        if (!newItems.length) return;

                        if (Notification.permission === 'granted') {
                            // Saat pengecekan pertama kali, tampilkan maksimal 2 notifikasi terbaru agar tidak spam
                            const toShow = isInitial ? newItems.slice(0, 2) : newItems;
                            toShow.forEach(function (item, idx) {
                                setTimeout(function () {
                                    showStatusBarNotification(item);
                                }, idx * 450);
                            });

                            newItems.forEach(function (item) {
                                seen.push(item.key);
                            });
                            saveSeenKeys(seen);
                        }
                    })
                    .catch(function () {})
                    .finally(function () {
                        isChecking = false;
                    });
                }

                function hidePrompt() {
                    const el = document.getElementById('siswaPushPrompt');
                    if (el) el.classList.add('hidden');
                }

                function maybeShowPrompt() {
                    if (Notification.permission !== 'default') return;
                    try {
                        if (sessionStorage.getItem(dismissKey) === '1') return;
                    } catch (e) {}

                    const el = document.getElementById('siswaPushPrompt');
                    if (el) el.classList.remove('hidden');
                }

                // Registrasi Service Worker khusus area /siswa/
                if ('serviceWorker' in navigator) {
                    navigator.serviceWorker.register('/sw.js', { scope: '/siswa/' })
                        .then(function (reg) {
                            swRegistration = reg;
                            syncWebPushSubscription();
                        })
                        .catch(function () {});
                }

                // Event tombol izin notifikasi
                const btnEnable = document.getElementById('btnEnableSiswaPush');
                if (btnEnable) {
                    btnEnable.addEventListener('click', function () {
                        hidePrompt();
                        Notification.requestPermission().then(function (permission) {
                            if (permission === 'granted') {
                                syncWebPushSubscription();
                                checkNotifications(true);
                            }
                        }).catch(function () {});
                    });
                }

                const btnDismiss = document.getElementById('btnDismissSiswaPush');
                if (btnDismiss) {
                    btnDismiss.addEventListener('click', function () {
                        hidePrompt();
                        try {
                            sessionStorage.setItem(dismissKey, '1');
                        } catch (e) {}
                    });
                }

                // Jalankan saat halaman siap
                setTimeout(function () {
                    maybeShowPrompt();
                    checkNotifications(true);
                }, 1500);

                // Polling berkala saat tab terbuka/berjalan di latar belakang
                setInterval(function () {
                    checkNotifications(false);
                }, pollIntervalMs);

                // Cek langsung saat siswa kembali membuka tab/aplikasi di HP
                document.addEventListener('visibilitychange', function () {
                    if (document.visibilityState === 'visible') {
                        checkNotifications(false);
                    }
                });
            })();
        </script>
    @endif
@endonce
