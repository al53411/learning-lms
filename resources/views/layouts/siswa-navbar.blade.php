@php
    $navSiswa = $siswa ?? Auth::guard('siswa')->user() ?? Auth::user();

    $navUnread = 0;
    if ($navSiswa && class_exists(\App\Services\SiswaNotificationService::class)) {
        try {
            $navNotifData = app(\App\Services\SiswaNotificationService::class)->getForSiswa($navSiswa, 20);
            $navUnread = (int) ($navNotifData['unread_count'] ?? 0);
        } catch (\Throwable $e) {
            $navUnread = 0;
        }
    }

    $isHome     = request()->routeIs('siswa.dashboard');
    $isModul    = request()->routeIs('siswa.modul.*', 'siswa.materi.*', 'siswa.posttest.*');
    $isRamadhan = request()->routeIs('siswa.ramadhan.*');
    $isLkpd     = request()->routeIs('siswa.lkpd.*', 'siswa.tugas.*');
    $isNotif    = request()->routeIs('siswa.notifikasi.*');

    $urlHome     = Route::has('siswa.dashboard') ? route('siswa.dashboard') : url('/siswa/dashboard');
    $urlModul    = Route::has('siswa.modul.show') ? route('siswa.modul.show') : url('/siswa/modul');
    $urlRamadhan = Route::has('siswa.ramadhan.index') ? route('siswa.ramadhan.index') : url('/siswa/ramadhan');
    $urlLkpd     = Route::has('siswa.lkpd.index') ? route('siswa.lkpd.index') : url('/siswa/lkpd');
    $urlNotif    = Route::has('siswa.notifikasi.index') ? route('siswa.notifikasi.index') : url('/siswa/notifikasi');

    $navBadge = $navUnread > 9 ? '9+' : (string) $navUnread;
@endphp

<!-- MOBILE APP BOTTOM NAVBAR (LAYOUT SISWA) -->
<nav id="siswaMobileBottomNav"
    aria-label="Navigasi utama siswa"
    class="fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-6px_24px_rgba(15,23,42,0.08)]"
    style="padding-bottom: env(safe-area-inset-bottom, 0px);">
    <div class="max-w-lg mx-auto px-2 py-1.5 grid grid-cols-5 items-end gap-1">

        <!-- 1. Beranda -->
        <a href="{{ $urlHome }}"
            aria-current="{{ $isHome ? 'page' : 'false' }}"
            class="relative flex flex-col items-center justify-center py-1.5 px-1 rounded-2xl transition active:scale-95 {{ $isHome ? 'text-blue-700 bg-blue-50/90' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50' }}">
            @if ($isHome)
                <span class="w-5 h-0.5 rounded-full bg-blue-600 absolute top-0.5"></span>
            @endif
            <i class="fa-solid fa-house text-base leading-none mb-1"></i>
            <span class="text-[10px] leading-tight truncate max-w-full {{ $isHome ? 'font-extrabold' : 'font-semibold' }}">Beranda</span>
        </a>

        <!-- 2. Modul -->
        <a href="{{ $urlModul }}"
            aria-current="{{ $isModul ? 'page' : 'false' }}"
            class="relative flex flex-col items-center justify-center py-1.5 px-1 rounded-2xl transition active:scale-95 {{ $isModul ? 'text-indigo-700 bg-indigo-50/90' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50' }}">
            @if ($isModul)
                <span class="w-5 h-0.5 rounded-full bg-indigo-600 absolute top-0.5"></span>
            @endif
            <i class="fa-solid fa-book-open text-base leading-none mb-1"></i>
            <span class="text-[10px] leading-tight truncate max-w-full {{ $isModul ? 'font-extrabold' : 'font-semibold' }}">Modul</span>
        </a>

        <!-- 3. Ramadhan (Center Floating Action Style) -->
        <a href="{{ $urlRamadhan }}"
            aria-current="{{ $isRamadhan ? 'page' : 'false' }}"
            class="flex flex-col items-center justify-center -mt-4 pb-1 px-1 transition active:scale-95 group">
            <span class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-lg border-4 border-white transition {{ $isRamadhan ? 'bg-gradient-to-br from-emerald-600 to-teal-700 text-amber-300 shadow-emerald-600/30' : 'bg-gradient-to-br from-emerald-700 to-emerald-900 text-amber-300 group-hover:brightness-110 shadow-emerald-900/20' }}">
                <i class="fa-solid fa-moon text-lg leading-none"></i>
            </span>
            <span class="mt-0.5 text-[10px] leading-tight truncate max-w-full {{ $isRamadhan ? 'font-extrabold text-emerald-700' : 'font-semibold text-slate-600 group-hover:text-emerald-700' }}">Ramadhan</span>
        </a>

        <!-- 4. LKPD / Tugas -->
        <a href="{{ $urlLkpd }}"
            aria-current="{{ $isLkpd ? 'page' : 'false' }}"
            class="relative flex flex-col items-center justify-center py-1.5 px-1 rounded-2xl transition active:scale-95 {{ $isLkpd ? 'text-amber-700 bg-amber-50/90' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50' }}">
            @if ($isLkpd)
                <span class="w-5 h-0.5 rounded-full bg-amber-500 absolute top-0.5"></span>
            @endif
            <i class="fa-solid fa-file-pen text-base leading-none mb-1"></i>
            <span class="text-[10px] leading-tight truncate max-w-full {{ $isLkpd ? 'font-extrabold' : 'font-semibold' }}">LKPD</span>
        </a>

        <!-- 5. Notifikasi -->
        <a href="{{ $urlNotif }}"
            aria-current="{{ $isNotif ? 'page' : 'false' }}"
            class="relative flex flex-col items-center justify-center py-1.5 px-1 rounded-2xl transition active:scale-95 {{ $isNotif ? 'text-blue-700 bg-blue-50/90' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50' }}">
            @if ($isNotif)
                <span class="w-5 h-0.5 rounded-full bg-blue-600 absolute top-0.5"></span>
            @endif
            <span class="relative inline-flex items-center justify-center">
                <i class="fa-solid fa-bell text-base leading-none mb-1"></i>
                <span id="siswaNavBadge"
                    class="absolute -top-1.5 -right-2.5 min-w-[16px] h-[16px] px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold leading-none items-center justify-center ring-2 ring-white {{ $navUnread > 0 ? 'flex' : 'hidden' }}">
                    {{ $navBadge }}
                </span>
            </span>
            <span class="text-[10px] leading-tight truncate max-w-full {{ $isNotif ? 'font-extrabold' : 'font-semibold' }}">Notif</span>
        </a>

    </div>
</nav>

@include('partials.siswa-push-init')
