@php
    $notifSiswa = $siswa ?? Auth::guard('siswa')->user() ?? Auth::user();
    $notifTheme = $bellTheme ?? 'light';
    $notifShowToast = (bool) ($showNotifToast ?? false);

    $notifData = [
        'items'        => collect(),
        'unread_count' => 0,
        'counts'       => [],
    ];

    if ($notifSiswa && class_exists(\App\Services\SiswaNotificationService::class)) {
        try {
            $notifData = app(\App\Services\SiswaNotificationService::class)->getForSiswa($notifSiswa, 20);
        } catch (\Throwable $e) {
            $notifData = ['items' => collect(), 'unread_count' => 0, 'counts' => []];
        }
    }

    $notifItems = collect($notifData['items'] ?? []);
    $notifUnread = (int) ($notifData['unread_count'] ?? 0);
    $notifBadgeText = $notifUnread > 9 ? '9+' : (string) $notifUnread;

    $bellBtnClass = $notifTheme === 'dark'
        ? 'relative px-3 py-1.5 text-xs font-bold text-amber-200 bg-emerald-900/90 hover:bg-emerald-800 border border-emerald-700 rounded-xl transition flex items-center gap-1.5 cursor-pointer'
        : 'relative px-3 py-2 text-xs font-bold text-slate-700 bg-slate-50 hover:bg-blue-50 hover:text-blue-700 hover:border-blue-200 border border-slate-200 rounded-xl transition flex items-center gap-1.5 cursor-pointer';

    $colorMap = [
        'amber'   => 'bg-amber-100 text-amber-700 border-amber-200',
        'blue'    => 'bg-blue-100 text-blue-700 border-blue-200',
        'rose'    => 'bg-rose-100 text-rose-700 border-rose-200',
        'indigo'  => 'bg-indigo-100 text-indigo-700 border-indigo-200',
        'purple'  => 'bg-purple-100 text-purple-700 border-purple-200',
        'teal'    => 'bg-teal-100 text-teal-700 border-teal-200',
        'emerald' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
    ];

    $labelColorMap = [
        'amber'   => 'bg-amber-50 text-amber-700',
        'blue'    => 'bg-blue-50 text-blue-700',
        'rose'    => 'bg-rose-50 text-rose-700',
        'indigo'  => 'bg-indigo-50 text-indigo-700',
        'purple'  => 'bg-purple-50 text-purple-700',
        'teal'    => 'bg-teal-50 text-teal-700',
        'emerald' => 'bg-emerald-50 text-emerald-700',
    ];

    $unreadItemsForToast = $notifItems->where('is_read', false)->values();
    $topToast = $unreadItemsForToast->first();
@endphp

<div class="relative" id="siswaNotifWrapper">
    <!-- Tombol Lonceng Notifikasi -->
    <button type="button" id="btnSiswaNotifBell" onclick="toggleSiswaNotifPanel(event)"
        class="{{ $bellBtnClass }}"
        aria-label="Buka notifikasi" aria-expanded="false" aria-controls="siswaNotifPanel">
        <i class="fa-solid fa-bell {{ $notifUnread > 0 ? 'text-amber-500' : '' }}"></i>
        <span class="hidden md:inline">Notifikasi</span>
        <span id="siswaNotifBadge"
            class="{{ $notifUnread > 0 ? 'flex' : 'hidden' }} items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-extrabold leading-none shadow-sm absolute -top-1.5 -right-1.5 ring-2 ring-white">
            {{ $notifBadgeText }}
        </span>
    </button>

    <!-- Dropdown Panel Notifikasi -->
    <div id="siswaNotifPanel"
        class="hidden absolute right-0 mt-2 w-[330px] sm:w-[390px] max-w-[92vw] bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden z-[70] text-slate-800">
        <!-- Header Dropdown -->
        <div class="px-4 py-3 bg-gradient-to-r from-slate-900 to-blue-950 text-white flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-bell text-amber-400"></i>
                <h3 class="text-xs sm:text-sm font-extrabold tracking-wide">Notifikasi Saya</h3>
                <span id="siswaNotifHeaderCount"
                    class="{{ $notifUnread > 0 ? 'inline-flex' : 'hidden' }} px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold">
                    {{ $notifUnread }} Baru
                </span>
            </div>

            @if ($notifUnread > 0 && Route::has('siswa.notifikasi.baca-semua'))
                <button type="button" id="btnMarkAllNotifRead" onclick="tandaiSemuaNotifDibaca()"
                    class="text-[10px] font-bold text-blue-200 hover:text-white underline underline-offset-2 cursor-pointer transition">
                    Tandai dibaca
                </button>
            @endif
        </div>

        <!-- Filter Kategori Singkat -->
        <div class="px-3 py-2 bg-slate-50 border-b border-slate-200 flex items-center gap-1.5 overflow-x-auto text-[11px] font-bold">
            <button type="button" onclick="filterSiswaNotif('semua', this)"
                class="notif-filter-btn px-2.5 py-1 rounded-lg bg-blue-600 text-white shrink-0 cursor-pointer transition">
                Semua
            </button>
            <button type="button" onclick="filterSiswaNotif('tugas', this)"
                class="notif-filter-btn px-2.5 py-1 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 shrink-0 cursor-pointer transition">
                Tugas
            </button>
            <button type="button" onclick="filterSiswaNotif('materi', this)"
                class="notif-filter-btn px-2.5 py-1 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 shrink-0 cursor-pointer transition">
                Materi
            </button>
            <button type="button" onclick="filterSiswaNotif('pengumuman', this)"
                class="notif-filter-btn px-2.5 py-1 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 shrink-0 cursor-pointer transition">
                Info
            </button>
            <button type="button" onclick="filterSiswaNotif('nilai', this)"
                class="notif-filter-btn px-2.5 py-1 rounded-lg bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 shrink-0 cursor-pointer transition">
                Nilai
            </button>
        </div>

        <!-- Daftar Item Notifikasi -->
        <div id="siswaNotifList" class="max-h-[360px] overflow-y-auto divide-y divide-slate-100">
            @forelse ($notifItems as $item)
                @php
                    $color = $item['color'] ?? 'blue';
                    $iconClass = $colorMap[$color] ?? $colorMap['blue'];
                    $lblClass = $labelColorMap[$color] ?? $labelColorMap['blue'];
                    $isRead = (bool) ($item['is_read'] ?? false);
                    $openUrl = Route::has('siswa.notifikasi.open')
                        ? route('siswa.notifikasi.open', ['key' => $item['key']])
                        : ($item['url'] ?? '#');
                @endphp
                <a href="{{ $openUrl }}"
                    data-notif-key="{{ $item['key'] }}"
                    data-notif-kategori="{{ $item['kategori'] }}"
                    class="siswa-notif-item flex items-start gap-3 px-4 py-3 hover:bg-slate-50 transition {{ $isRead ? 'opacity-75 bg-white' : 'bg-blue-50/40' }}">
                    <div class="w-9 h-9 rounded-xl border {{ $iconClass }} flex items-center justify-center shrink-0 mt-0.5 text-xs">
                        <i class="fa-solid {{ $item['icon'] ?? 'fa-bell' }}"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 mb-0.5">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider {{ $lblClass }}">
                                {{ $item['label'] ?? 'Info' }}
                            </span>
                            <span class="text-[10px] text-slate-400 shrink-0">{{ $item['waktu_lalu'] ?? '' }}</span>
                        </div>
                        <p class="text-xs font-extrabold text-slate-800 leading-snug line-clamp-1">
                            {{ $item['judul'] ?? '' }}
                        </p>
                        <p class="text-[11px] text-slate-500 leading-snug line-clamp-2 mt-0.5">
                            {{ $item['pesan'] ?? '' }}
                        </p>
                    </div>
                    @if (!$isRead)
                        <span class="notif-unread-dot w-2 h-2 rounded-full bg-blue-600 shrink-0 mt-2"></span>
                    @endif
                </a>
            @empty
                <div class="px-6 py-10 text-center">
                    <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5">
                        <i class="fa-regular fa-bell-slash text-lg"></i>
                    </div>
                    <p class="text-xs font-extrabold text-slate-700">Tidak ada notifikasi</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Semua pemberitahuan dan tugas akan muncul di sini.</p>
                </div>
            @endforelse
            <div id="siswaNotifEmptyFilter" class="hidden px-6 py-8 text-center">
                <p class="text-xs font-bold text-slate-500">Belum ada notifikasi pada kategori ini.</p>
            </div>
        </div>

        <!-- Footer Dropdown -->
        @if (Route::has('siswa.notifikasi.index'))
            <a href="{{ route('siswa.notifikasi.index') }}"
                class="block px-4 py-2.5 bg-slate-50 hover:bg-blue-50 border-t border-slate-200 text-center text-xs font-extrabold text-blue-700 transition">
                Lihat Semua Notifikasi <i class="fa-solid fa-arrow-right ml-1 text-[10px]"></i>
            </a>
        @endif
    </div>
</div>

@if ($notifShowToast && $topToast && $notifUnread > 0)
    <!-- Toast Popup Notifikasi Baru di Sudut Kanan Bawah -->
    <div id="siswaNotifToast"
        class="hidden fixed bottom-4 right-4 z-[65] w-[330px] max-w-[92vw] bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden">
        <div class="h-1 bg-gradient-to-r from-blue-600 via-indigo-500 to-amber-400"></div>
        <div class="p-4 flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 border border-amber-200 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-bell"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-700">
                        {{ $notifUnread }} Notifikasi Belum Dibaca
                    </span>
                    <button type="button" onclick="tutupSiswaNotifToast()"
                        class="text-slate-400 hover:text-slate-700 cursor-pointer text-xs" aria-label="Tutup">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <p class="text-xs font-extrabold text-slate-900 mt-1 line-clamp-1">{{ $topToast['judul'] }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2">{{ $topToast['pesan'] }}</p>
                <div class="mt-2.5 flex items-center gap-2">
                    <a href="{{ Route::has('siswa.notifikasi.open') ? route('siswa.notifikasi.open', ['key' => $topToast['key']]) : ($topToast['url'] ?? '#') }}"
                        class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold transition">
                        Buka
                    </a>
                    @if (Route::has('siswa.notifikasi.index'))
                        <a href="{{ route('siswa.notifikasi.index') }}"
                            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition">
                            Lihat Semua
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif

@once
    <script>
        (function () {
            const csrfToken = @json(csrf_token());
            const markAllUrl = @json(Route::has('siswa.notifikasi.baca-semua') ? route('siswa.notifikasi.baca-semua') : '');

            window.toggleSiswaNotifPanel = function (e) {
                if (e) e.stopPropagation();
                const panel = document.getElementById('siswaNotifPanel');
                const btn = document.getElementById('btnSiswaNotifBell');
                if (!panel) return;
                const isHidden = panel.classList.contains('hidden');
                panel.classList.toggle('hidden', !isHidden);
                if (btn) btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            };

            window.filterSiswaNotif = function (kategori, clickedBtn) {
                document.querySelectorAll('.notif-filter-btn').forEach(function (b) {
                    b.classList.remove('bg-blue-600', 'text-white');
                    b.classList.add('bg-white', 'text-slate-600', 'border', 'border-slate-200');
                });
                if (clickedBtn) {
                    clickedBtn.classList.add('bg-blue-600', 'text-white');
                    clickedBtn.classList.remove('bg-white', 'text-slate-600', 'border', 'border-slate-200');
                }

                const items = document.querySelectorAll('.siswa-notif-item');
                let visibleCount = 0;
                items.forEach(function (el) {
                    const kat = el.getAttribute('data-notif-kategori');
                    const show = kategori === 'semua' || kat === kategori || (kategori === 'tugas' && kat === 'posttest');
                    el.classList.toggle('hidden', !show);
                    if (show) visibleCount++;
                });

                const emptyFilter = document.getElementById('siswaNotifEmptyFilter');
                if (emptyFilter && items.length > 0) {
                    emptyFilter.classList.toggle('hidden', visibleCount > 0);
                }
            };

            window.tandaiSemuaNotifDibaca = function () {
                if (!markAllUrl) return;
                fetch(markAllUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({})
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res || !res.ok) return;
                    const badge = document.getElementById('siswaNotifBadge');
                    const headerCount = document.getElementById('siswaNotifHeaderCount');
                    const markBtn = document.getElementById('btnMarkAllNotifRead');
                    if (badge) badge.classList.add('hidden');
                    if (headerCount) headerCount.classList.add('hidden');
                    if (markBtn) markBtn.classList.add('hidden');
                    document.querySelectorAll('.siswa-notif-item').forEach(function (el) {
                        el.classList.remove('bg-blue-50/40');
                        el.classList.add('opacity-75', 'bg-white');
                    });
                    document.querySelectorAll('.notif-unread-dot').forEach(function (d) {
                        d.remove();
                    });
                    window.tutupSiswaNotifToast();
                })
                .catch(function () {});
            };

            window.tutupSiswaNotifToast = function () {
                const toast = document.getElementById('siswaNotifToast');
                if (toast) toast.classList.add('hidden');
            };

            document.addEventListener('click', function (e) {
                const wrapper = document.getElementById('siswaNotifWrapper');
                const panel = document.getElementById('siswaNotifPanel');
                const btn = document.getElementById('btnSiswaNotifBell');
                if (wrapper && panel && !panel.classList.contains('hidden') && !wrapper.contains(e.target)) {
                    panel.classList.add('hidden');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    const panel = document.getElementById('siswaNotifPanel');
                    const btn = document.getElementById('btnSiswaNotifBell');
                    if (panel && !panel.classList.contains('hidden')) {
                        panel.classList.add('hidden');
                        if (btn) btn.setAttribute('aria-expanded', 'false');
                    }
                    window.tutupSiswaNotifToast();
                }
            });

            // Tampilkan toast ringan 1 kali per sesi tab jika ada notifikasi belum dibaca
            document.addEventListener('DOMContentLoaded', function () {
                const toast = document.getElementById('siswaNotifToast');
                if (!toast) return;
                const toastKey = 'siswa_notif_toast_shown_' + @json($notifUnread);
                try {
                    if (sessionStorage.getItem(toastKey) === '1') return;
                    setTimeout(function () {
                        toast.classList.remove('hidden');
                        sessionStorage.setItem(toastKey, '1');
                        setTimeout(function () {
                            toast.classList.add('hidden');
                        }, 9000);
                    }, 800);
                } catch (e) {
                    toast.classList.remove('hidden');
                }
            });
        })();
    </script>
@endonce
