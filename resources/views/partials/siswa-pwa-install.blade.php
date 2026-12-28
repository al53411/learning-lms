@once
    @php
        $pwaBottomClass = $pwaBottomClass ?? 'bottom-4';
        $pwaDismissKey = $pwaDismissKey ?? 'siswa_pwa_install_dismissed_v1';
        $pwaLogo = file_exists(public_path('logo.png')) ? asset('logo.png') : '';
    @endphp

    <!-- Banner Install Aplikasi (PWA) -->
    <div id="siswaPwaInstallBanner"
        class="hidden fixed left-3 right-3 sm:left-5 sm:right-auto {{ $pwaBottomClass }} z-50 sm:w-[360px] bg-white border border-blue-200 rounded-2xl shadow-2xl p-3.5 items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-blue-50 border border-blue-100 p-1.5 flex items-center justify-center shrink-0 overflow-hidden">
            @if ($pwaLogo)
                <img src="{{ $pwaLogo }}" alt="Logo Aplikasi" class="w-full h-full object-contain">
            @else
                <i class="fa-solid fa-mobile-screen-button text-blue-700 text-lg"></i>
            @endif
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-extrabold text-slate-900 leading-tight">Pasang Aplikasi E-Learning</p>
            <p id="siswaPwaBannerDesc" class="text-[11px] text-slate-500 leading-snug mt-0.5">
                Akses lebih cepat langsung dari layar utama HP Anda.
            </p>
        </div>
        <div class="flex flex-col gap-1 shrink-0">
            <button type="button" onclick="window.triggerSiswaPwaInstall()"
                class="px-3 py-1.5 rounded-lg bg-[#0B2447] hover:bg-blue-800 text-white text-[11px] font-bold transition cursor-pointer inline-flex items-center justify-center gap-1">
                <i class="fa-solid fa-download text-[10px]"></i>
                <span>Pasang</span>
            </button>
            <button type="button" onclick="window.dismissSiswaPwaBanner()"
                class="px-2 py-0.5 text-[10px] font-semibold text-slate-400 hover:text-slate-600 cursor-pointer">
                Nanti
            </button>
        </div>
    </div>

    <!-- Modal Panduan Install untuk iOS / Safari -->
    <div id="siswaPwaIosModal"
        class="hidden fixed inset-0 z-[70] bg-slate-950/60 backdrop-blur-sm items-center justify-center p-4"
        role="dialog" aria-modal="true" aria-labelledby="pwaIosModalTitle">
        <div class="w-full max-w-sm bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden">
            <div class="bg-[#0B2447] border-b-4 border-amber-400 px-5 py-3.5 text-white flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <i class="fa-brands fa-apple text-lg"></i>
                    <h3 id="pwaIosModalTitle" class="text-sm font-extrabold">Pasang di iPhone / iPad</h3>
                </div>
                <button type="button" onclick="window.closeSiswaPwaIosModal()"
                    class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white cursor-pointer"
                    aria-label="Tutup panduan">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
            <div class="p-5 space-y-3 text-xs text-slate-700 leading-relaxed">
                <p>Untuk memasang Portal E-Learning di layar utama perangkat Apple Anda:</p>
                <ol class="space-y-2 list-decimal list-inside font-medium">
                    <li>Buka halaman ini menggunakan browser <b>Safari</b>.</li>
                    <li>Ketuk ikon <b>Bagikan</b> (<i class="fa-solid fa-arrow-up-from-bracket text-blue-600 mx-0.5"></i>) di bagian bawah layar.</li>
                    <li>Pilih menu <b>Tambahkan ke Layar Utama</b> (<i>Add to Home Screen</i>).</li>
                    <li>Ketuk <b>Tambah</b> di pojok kanan atas.</li>
                </ol>
                <div class="pt-2">
                    <button type="button" onclick="window.closeSiswaPwaIosModal()"
                        class="w-full py-2.5 rounded-xl bg-[#0B2447] hover:bg-blue-800 text-white font-bold transition cursor-pointer">
                        Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notifikasi Install Berhasil -->
    <div id="siswaPwaToast"
        class="hidden fixed top-4 left-1/2 -translate-x-1/2 z-[80] px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold shadow-xl items-center gap-2">
        <i class="fa-solid fa-circle-check"></i>
        <span id="siswaPwaToastText">Aplikasi berhasil dipasang di perangkat Anda.</span>
    </div>

    <script>
        (function () {
            const dismissKey = @json($pwaDismissKey);
            let deferredPrompt = null;

            const isStandalone = window.matchMedia('(display-mode: standalone)').matches
                || window.navigator.standalone === true
                || document.referrer.includes('android-app://');

            const isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent);
            const isSafari = /safari/i.test(window.navigator.userAgent) && !/crios|fxios|edgios|chrome/i.test(window.navigator.userAgent);

            // Registrasi Service Worker khusus area /siswa/ agar PWA hanya untuk portal & login siswa
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.getRegistrations().then(function (registrations) {
                        const rootScope = window.location.origin + '/';
                        registrations.forEach(function (reg) {
                            if (reg.scope === rootScope) {
                                reg.unregister().catch(function () {});
                            }
                        });
                    }).catch(function () {});

                    navigator.serviceWorker.register('/sw.js', { scope: '/siswa/' }).catch(function () {});
                });
            }

            function showToast(msg) {
                const toast = document.getElementById('siswaPwaToast');
                const text = document.getElementById('siswaPwaToastText');
                if (!toast) return;
                if (text && msg) text.textContent = msg;
                toast.classList.remove('hidden');
                toast.classList.add('flex');
                setTimeout(function () {
                    toast.classList.add('hidden');
                    toast.classList.remove('flex');
                }, 3500);
            }

            function setInstallButtonsVisible(visible) {
                document.querySelectorAll('[data-pwa-install-btn]').forEach(function (btn) {
                    if (visible) {
                        btn.classList.remove('hidden');
                        if (!btn.classList.contains('inline-flex') && !btn.classList.contains('flex')) {
                            btn.classList.add('inline-flex');
                        }
                    } else {
                        btn.classList.add('hidden');
                        btn.classList.remove('inline-flex', 'flex');
                    }
                });
            }

            function showBanner() {
                if (isStandalone) return;
                try {
                    if (sessionStorage.getItem(dismissKey) === '1') return;
                } catch (e) {}

                const banner = document.getElementById('siswaPwaInstallBanner');
                if (!banner) return;
                banner.classList.remove('hidden');
                banner.classList.add('flex');
            }

            function hideBanner() {
                const banner = document.getElementById('siswaPwaInstallBanner');
                if (!banner) return;
                banner.classList.add('hidden');
                banner.classList.remove('flex');
            }

            window.dismissSiswaPwaBanner = function () {
                hideBanner();
                try {
                    sessionStorage.setItem(dismissKey, '1');
                } catch (e) {}
            };

            window.closeSiswaPwaIosModal = function () {
                const modal = document.getElementById('siswaPwaIosModal');
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            function openIosModal() {
                const modal = document.getElementById('siswaPwaIosModal');
                if (!modal) return;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            window.triggerSiswaPwaInstall = function () {
                if (isStandalone) {
                    showToast('Aplikasi sudah terpasang di perangkat Anda.');
                    return;
                }

                if (deferredPrompt) {
                    hideBanner();
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.then(function (choice) {
                        if (choice && choice.outcome === 'accepted') {
                            setInstallButtonsVisible(false);
                            showToast('Aplikasi sedang dipasang...');
                        }
                        deferredPrompt = null;
                    }).catch(function () {
                        deferredPrompt = null;
                    });
                    return;
                }

                if (isIos) {
                    hideBanner();
                    openIosModal();
                    return;
                }

                // Fallback jika browser tidak memicu beforeinstallprompt (misal HTTP atau sudah pernah di-dismiss)
                showToast('Gunakan menu browser (⋮) → "Tambahkan ke layar utama" / "Install App".');
            };

            // Tutup modal iOS saat klik backdrop atau tekan Escape
            const iosModal = document.getElementById('siswaPwaIosModal');
            if (iosModal) {
                iosModal.addEventListener('click', function (e) {
                    if (e.target === iosModal) window.closeSiswaPwaIosModal();
                });
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') window.closeSiswaPwaIosModal();
            });

            // Sembunyikan semua tombol/banner jika sudah berjalan sebagai aplikasi PWA
            if (isStandalone) {
                setInstallButtonsVisible(false);
                hideBanner();
                return;
            }

            // Event Android Chrome / Edge / Desktop Chrome
            window.addEventListener('beforeinstallprompt', function (e) {
                e.preventDefault();
                deferredPrompt = e;
                setInstallButtonsVisible(true);
                showBanner();
            });

            // Event setelah aplikasi berhasil terpasang
            window.addEventListener('appinstalled', function () {
                deferredPrompt = null;
                hideBanner();
                setInstallButtonsVisible(false);
                showToast('Portal E-Learning berhasil dipasang!');
            });

            // Khusus iOS Safari: tampilkan tombol & banner panduan manual setelah jeda singkat
            if (isIos && isSafari) {
                setInstallButtonsVisible(true);
                setTimeout(function () {
                    const desc = document.getElementById('siswaPwaBannerDesc');
                    if (desc) {
                        desc.textContent = 'Ketuk Pasang untuk cara menambahkan ke layar utama iPhone/iPad.';
                    }
                    showBanner();
                }, 2000);
            }
        })();
    </script>
@endonce
