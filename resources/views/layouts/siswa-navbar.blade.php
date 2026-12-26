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

    $isMenu   = request()->routeIs('siswa.dashboard');
    $isModul  = request()->routeIs('siswa.modul.*', 'siswa.materi.*', 'siswa.posttest.*');
    $isLkpd   = request()->routeIs('siswa.lkpd.*', 'siswa.tugas.*');
    $isNotif  = request()->routeIs('siswa.notifikasi.*');
    $isProfil = request()->routeIs('siswa.profil.*');

    $urlMenu   = Route::has('siswa.dashboard') ? route('siswa.dashboard') : url('/siswa/dashboard');
    $urlModul  = Route::has('siswa.modul.show') ? route('siswa.modul.show') : url('/siswa/modul');
    $urlLkpd   = Route::has('siswa.lkpd.index') ? route('siswa.lkpd.index') : url('/siswa/lkpd');
    $urlNotif  = Route::has('siswa.notifikasi.index') ? route('siswa.notifikasi.index') : url('/siswa/notifikasi');
    $urlProfil = Route::has('siswa.profil.index') ? route('siswa.profil.index') : url('/siswa/profil');

    $navBadge = $navUnread > 9 ? '9+' : (string) $navUnread;
@endphp

<!-- MOBILE APP BOTTOM NAVBAR (LAYOUT SISWA) -->
<nav id="siswaMobileBottomNav"
    aria-label="Navigasi utama siswa"
    class="fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-6px_24px_rgba(15,23,42,0.08)]"
    style="padding-bottom: env(safe-area-inset-bottom, 0px);">
    <div class="max-w-lg mx-auto px-2 py-1.5 grid grid-cols-5 items-center gap-1">

        <!-- 1. Menu -->
        <a href="{{ $urlMenu }}"
            aria-current="{{ $isMenu ? 'page' : 'false' }}"
            class="relative flex flex-col items-center justify-center py-1.5 px-1 rounded-2xl transition active:scale-95 {{ $isMenu ? 'text-blue-700 bg-blue-50/90' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50' }}">
            @if ($isMenu)
                <span class="w-5 h-0.5 rounded-full bg-blue-600 absolute top-0.5"></span>
            @endif
            <i class="fa-solid fa-house text-base leading-none mb-1"></i>
            <span class="text-[10px] leading-tight truncate max-w-full {{ $isMenu ? 'font-extrabold' : 'font-semibold' }}">Menu</span>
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

        <!-- 3. LKPD / Tugas -->
        <a href="{{ $urlLkpd }}"
            aria-current="{{ $isLkpd ? 'page' : 'false' }}"
            class="relative flex flex-col items-center justify-center py-1.5 px-1 rounded-2xl transition active:scale-95 {{ $isLkpd ? 'text-amber-700 bg-amber-50/90' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50' }}">
            @if ($isLkpd)
                <span class="w-5 h-0.5 rounded-full bg-amber-500 absolute top-0.5"></span>
            @endif
            <i class="fa-solid fa-file-pen text-base leading-none mb-1"></i>
            <span class="text-[10px] leading-tight truncate max-w-full {{ $isLkpd ? 'font-extrabold' : 'font-semibold' }}">LKPD</span>
        </a>

        <!-- 4. Notifikasi -->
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

        <!-- 5. Profil -->
        <a href="{{ $urlProfil }}"
            aria-current="{{ $isProfil ? 'page' : 'false' }}"
            class="relative flex flex-col items-center justify-center py-1.5 px-1 rounded-2xl transition active:scale-95 {{ $isProfil ? 'text-emerald-700 bg-emerald-50/90' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-50' }}">
            @if ($isProfil)
                <span class="w-5 h-0.5 rounded-full bg-emerald-600 absolute top-0.5"></span>
            @endif
            <i class="fa-solid fa-user text-base leading-none mb-1"></i>
            <span class="text-[10px] leading-tight truncate max-w-full {{ $isProfil ? 'font-extrabold' : 'font-semibold' }}">Profil</span>
        </a>

    </div>
</nav>

@include('partials.siswa-push-init')
