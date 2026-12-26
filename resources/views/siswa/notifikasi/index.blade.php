<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Notifikasi Saya — Portal E-Learning</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }

        /* Sembunyikan scrollbar di tab horizontal HP agar lebih bersih */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>

@php
    $namaSiswa = $siswa->nama_siswa ?? $siswa->nama ?? $siswa->nama_lengkap ?? $siswa->name ?? 'Siswa';
    $namaKelas = $siswa->kelas->nama_kelas ?? 'Kelas Aktif';
    $dashUrl   = Route::has('siswa.dashboard') ? route('siswa.dashboard') : url('/siswa/dashboard');

    $tabs = [
        'semua'      => ['label' => 'Semua', 'icon' => 'fa-layer-group'],
        'pengumuman' => ['label' => 'Pengumuman', 'icon' => 'fa-bullhorn'],
        'tugas'      => ['label' => 'Tugas & LKPD', 'icon' => 'fa-file-pen'],
        'materi'     => ['label' => 'Materi Baru', 'icon' => 'fa-book-open'],
        'posttest'   => ['label' => 'Post-Test', 'icon' => 'fa-circle-question'],
        'nilai'      => ['label' => 'Nilai', 'icon' => 'fa-award'],
    ];

    $colorMap = [
        'amber'   => 'bg-amber-100 text-amber-700 border-amber-200',
        'blue'    => 'bg-blue-100 text-blue-700 border-blue-200',
        'rose'    => 'bg-rose-100 text-rose-700 border-rose-200',
        'indigo'  => 'bg-indigo-100 text-indigo-700 border-indigo-200',
        'purple'  => 'bg-purple-100 text-purple-700 border-purple-200',
        'teal'    => 'bg-teal-100 text-teal-700 border-teal-200',
        'emerald' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
    ];

    $badgeMap = [
        'amber'   => 'bg-amber-50 text-amber-700 border-amber-200',
        'blue'    => 'bg-blue-50 text-blue-700 border-blue-200',
        'rose'    => 'bg-rose-50 text-rose-700 border-rose-200',
        'indigo'  => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'purple'  => 'bg-purple-50 text-purple-700 border-purple-200',
        'teal'    => 'bg-teal-50 text-teal-700 border-teal-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    ];
@endphp

<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased pb-24">

    <!-- TOP BAR -->
    <header class="bg-white border-b border-slate-200 px-3 sm:px-6 py-2.5 sm:py-3 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <a href="{{ $dashUrl }}"
                    class="inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition shrink-0">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span class="hidden sm:inline">Dashboard</span>
                </a>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span class="text-xs sm:text-sm font-extrabold text-slate-800 truncate">Pusat Notifikasi</span>
            </div>

            <div class="flex items-center gap-1.5 text-[11px] sm:text-xs bg-slate-50 border border-slate-200 px-2.5 py-1.5 rounded-xl max-w-[48%] sm:max-w-none shrink-0">
                <i class="fa-solid fa-user-graduate text-blue-600 shrink-0"></i>
                <span class="font-bold text-slate-800 truncate">{{ $namaSiswa }}</span>
                <span class="hidden sm:inline text-slate-400 shrink-0">({{ $namaKelas }})</span>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-8 space-y-4 sm:space-y-5">

        @if (session('success'))
            <div class="p-3 sm:p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Header Ringkasan -->
        <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 sm:gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg sm:text-2xl font-extrabold text-slate-900">Notifikasi &amp; Pemberitahuan</h1>
                    @if ($unreadCount > 0)
                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[11px] font-extrabold">
                            {{ $unreadCount }} Baru
                        </span>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                    Pantau pengumuman sekolah, tugas/LKPD terbaru, materi belajar, post-test, serta nilai dari guru.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto shrink-0">
                <a href="{{ route('siswa.notifikasi.index', ['kategori' => $filterKategori, 'unread' => $hanyaBelumDibaca ? 0 : 1]) }}"
                    class="flex-1 sm:flex-none text-center justify-center px-3 sm:px-3.5 py-2.5 sm:py-2 rounded-xl border text-xs font-bold transition inline-flex items-center gap-1.5 {{ $hanyaBelumDibaca ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-filter"></i>
                    <span>{{ $hanyaBelumDibaca ? 'Belum Dibaca' : 'Filter Belum Dibaca' }}</span>
                </a>

                @if ($unreadCount > 0)
                    <form action="{{ route('siswa.notifikasi.baca-semua') }}" method="POST" class="flex-1 sm:flex-none">
                        @csrf
                        <button type="submit"
                            class="w-full justify-center px-3 sm:px-3.5 py-2.5 sm:py-2 rounded-xl bg-slate-900 hover:bg-blue-700 text-white text-xs font-bold transition cursor-pointer inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-check-double"></i>
                            <span>Tandai Semua</span>
                        </button>
                    </form>
                @endif
            </div>
        </section>

        <!-- Filter Tab Kategori -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 -mx-3 px-3 sm:mx-0 sm:px-0">
            @foreach ($tabs as $key => $meta)
                @php
                    $isActive = $filterKategori === $key;
                    $cnt = $counts[$key] ?? 0;
                @endphp
                <a href="{{ route('siswa.notifikasi.index', ['kategori' => $key, 'unread' => $hanyaBelumDibaca ? 1 : 0]) }}"
                    class="px-3 sm:px-3.5 py-2 rounded-xl text-xs font-extrabold whitespace-nowrap transition inline-flex items-center gap-1.5 border shrink-0 {{ $isActive ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                    <i class="fa-solid {{ $meta['icon'] }} text-[11px]"></i>
                    <span>{{ $meta['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">
                        {{ $cnt }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Daftar Notifikasi -->
        <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden divide-y divide-slate-100">
            @forelse ($notifikasiItems as $item)
                @php
                    $color = $item['color'] ?? 'blue';
                    $iconStyle = $colorMap[$color] ?? $colorMap['blue'];
                    $badgeStyle = $badgeMap[$color] ?? $badgeMap['blue'];
                    $isRead = (bool) ($item['is_read'] ?? false);
                @endphp
                <div class="p-3.5 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 transition {{ $isRead ? 'bg-white' : 'bg-blue-50/40' }}">
                    <div class="flex items-start gap-3 sm:gap-3.5 min-w-0">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl border {{ $iconStyle }} flex items-center justify-center shrink-0 text-sm">
                            <i class="fa-solid {{ $item['icon'] ?? 'fa-bell' }}"></i>
                        </div>
                        <div class="space-y-1 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <span class="px-2 py-0.5 rounded-md border text-[10px] font-extrabold uppercase tracking-wider {{ $badgeStyle }}">
                                    {{ $item['label'] ?? 'Info' }}
                                </span>
                                @if (!$isRead)
                                    <span class="inline-flex items-center gap-1 text-[10px] font-extrabold text-blue-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span> Baru
                                    </span>
                                @endif
                                <span class="text-[11px] text-slate-400">
                                    <i class="fa-regular fa-clock mr-0.5"></i>{{ $item['waktu_lalu'] ?? '' }}
                                </span>
                            </div>
                            <h2 class="text-sm font-extrabold text-slate-900 leading-snug break-words">{{ $item['judul'] ?? '' }}</h2>
                            <p class="text-xs text-slate-600 leading-relaxed break-words">{{ $item['pesan'] ?? '' }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto pt-1 sm:pt-0">
                        @if (!$isRead)
                            <form action="{{ route('siswa.notifikasi.baca') }}" method="POST" class="flex-1 sm:flex-none">
                                @csrf
                                <input type="hidden" name="key" value="{{ $item['key'] }}">
                                <button type="submit"
                                    class="w-full justify-center px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 text-xs font-bold transition cursor-pointer">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('siswa.notifikasi.open', ['key' => $item['key']]) }}"
                            class="{{ $isRead ? 'w-full sm:w-auto' : 'flex-1 sm:flex-none' }} justify-center px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition inline-flex items-center gap-1.5">
                            <span>Buka</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 sm:p-12 text-center">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                        <i class="fa-regular fa-bell-slash text-xl sm:text-2xl"></i>
                    </div>
                    <h2 class="text-sm font-extrabold text-slate-800">Tidak Ada Notifikasi</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $hanyaBelumDibaca ? 'Semua notifikasi sudah Anda baca.' : 'Belum ada pemberitahuan atau tugas pada kategori ini.' }}
                    </p>
                </div>
            @endforelse
        </section>

    </main>

    <footer class="py-4 text-center text-[11px] sm:text-xs text-slate-500 border-t border-slate-200 bg-white mt-auto">
        &copy; {{ date('Y') }} Portal E-Learning Siswa. All rights reserved.
    </footer>

    @include('layouts.siswa-navbar')

</body>

</html>