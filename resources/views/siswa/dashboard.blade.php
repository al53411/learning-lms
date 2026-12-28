<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ruang Belajar Siswa - E-Learning Sekolah</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @php
        $logoPath = public_path('logo.png');
        $logoUrl = is_file($logoPath)
            ? asset('logo.png') . '?v=' . @filemtime($logoPath)
            : (is_file(public_path('favicon.png')) ? asset('favicon.png') : '');
    @endphp
    @if ($logoUrl)
        <link rel="icon" type="image/png" href="{{ $logoUrl }}">
    @endif
    @include('partials.siswa-pwa-head')
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

@php
    $listMapel  = $daftarMapel ?? collect();
    $listMateri = $materiTerbaru ?? collect();
    $listTugas  = $tugasAktif ?? collect();

    $namaSiswa   = $siswa->nama_siswa ?? $siswa->nama ?? $siswa->nama_lengkap ?? $siswa->name ?? 'Siswa';
    $namaKelas   = $siswa->kelas->nama_kelas ?? 'Kelas Aktif';
    $namaSekolah = $siswa->sekolah->nama_sekolah ?? 'E-Learning Sekolah';

    $totalMateriCount   = $totalMateri ?? $listMateri->count();
    $materiSelesaiCount = $materiSelesai ?? $listMateri->where('is_completed', true)->count();

    $totalTugasCount   = $totalTugas ?? $listTugas->count();
    $tugasSelesaiCount = $tugasSelesai ?? $listTugas->where('is_completed', true)->count();

    $totalSemuaItem = $totalMateriCount + $totalTugasCount;
    $persenBelajar  = $persenProgres ?? ($totalSemuaItem > 0 ? (int) round((($materiSelesaiCount + $tugasSelesaiCount) / $totalSemuaItem) * 100) : 0);

    $modulPertamaAtauAktif = $listMateri->firstWhere(fn($m) => ($m->is_unlocked ?? false) && !($m->is_completed ?? false))
        ?? $listMateri->first();

    $urlRuangModul = $modulPertamaAtauAktif
        ? route('siswa.modul.show', $modulPertamaAtauAktif->id)
        : route('siswa.modul.show');

    $urlTugas = Route::has('siswa.lkpd.index')
        ? route('siswa.lkpd.index')
        : (Route::has('siswa.belajar.index') ? route('siswa.belajar.index', ['tab' => 'tugas']) : '#');

    $urlNilai = Route::has('siswa.belajar.index')
        ? route('siswa.belajar.index', ['tab' => 'nilai'])
        : '#';

    $urlRamadhan = Route::has('siswa.ramadhan.index')
        ? route('siswa.ramadhan.index')
        : (Route::has('siswa.lkpd.index') ? route('siswa.lkpd.index') : '#');
@endphp

<body class="bg-slate-100 min-h-screen flex flex-col antialiased text-slate-800 pb-24">

    <!-- TOP NAVBAR (RINGKAS DI HP) -->
    <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-2.5 sticky top-0 z-40">
        <div class="max-w-5xl mx-auto flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo E-Learning" class="w-9 h-9 rounded-xl object-contain shrink-0">
                @else
                    <div class="w-9 h-9 rounded-xl bg-blue-700 text-white flex items-center justify-center font-extrabold text-sm shrink-0">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                @endif
                <div class="min-w-0">
                    <span class="text-xs font-extrabold text-slate-800 tracking-wide block truncate">RUANG BELAJAR</span>
                    <span class="text-[10px] text-slate-500 font-medium block truncate">{{ $namaSekolah }}</span>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                @if (!empty($beritaPopup))
                    <button type="button" onclick="bukaPopupBerita()"
                        class="relative w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-2 text-xs font-bold text-amber-800 bg-amber-50 hover:bg-amber-500 hover:text-white border border-amber-300 rounded-xl transition flex items-center justify-center gap-1.5 cursor-pointer"
                        title="Pengumuman">
                        <i class="fa-solid fa-bullhorn text-xs"></i>
                        <span class="hidden sm:inline">Pengumuman</span>
                        <span class="w-2 h-2 rounded-full bg-rose-500 absolute -top-0.5 -right-0.5 animate-pulse"></span>
                    </button>
                @endif

                <button type="button" data-pwa-install-btn onclick="window.triggerSiswaPwaInstall()"
                    class="hidden w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-2 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-600 hover:text-white border border-indigo-200 rounded-xl transition items-center justify-center gap-1.5 cursor-pointer"
                    title="Pasang Aplikasi ke Layar Utama">
                    <i class="fa-solid fa-download text-xs"></i>
                    <span class="hidden sm:inline">Pasang App</span>
                </button>

                <button type="button" onclick="bukaPopupPanduan()"
                    class="w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-2 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-xl transition flex items-center justify-center gap-1.5 cursor-pointer"
                    title="Cara Mengerjakan">
                    <i class="fa-solid fa-circle-question text-xs"></i>
                    <span class="hidden sm:inline">Panduan</span>
                </button>

                <div class="hidden md:flex items-center gap-2 text-xs text-slate-600 bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200">
                    <i class="fa-solid fa-user-graduate text-blue-600"></i>
                    <span class="font-semibold">{{ $namaSiswa }}</span>
                    <span class="text-slate-400">({{ $namaKelas }})</span>
                </div>

                <form action="{{ route('siswa.logout') }}" method="POST"
                    onsubmit="return confirm('Keluar dari portal E-Learning?')">
                    @csrf
                    <button type="submit"
                        class="w-9 h-9 sm:w-auto sm:h-auto sm:px-3.5 sm:py-2 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-200 rounded-xl transition flex items-center justify-center gap-1.5 cursor-pointer"
                        title="Keluar">
                        <i class="fa-solid fa-power-off text-xs"></i>
                        <span class="hidden sm:inline">Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- KONTEN UTAMA -->
    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-4 sm:py-6 space-y-5">

        <!-- HERO RINGKAS ALA APLIKASI MOBILE -->
        <div class="bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 border border-slate-800 p-4 sm:p-6 rounded-2xl text-white space-y-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-blue-200 uppercase tracking-wider">Halo, Selamat Belajar</p>
                    <h1 class="text-lg sm:text-2xl font-extrabold tracking-tight text-white truncate mt-0.5">
                        {{ $namaSiswa }}
                    </h1>
                    <p class="text-[11px] sm:text-xs text-slate-300 mt-0.5">
                        {{ $namaKelas }} &bull; NISN: <b class="text-white">{{ $siswa->nisn ?? ($siswa->nis ?? '-') }}</b>
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-xs font-extrabold shrink-0">
                    {{ $persenBelajar }}%
                </span>
            </div>

            <!-- Bar Progres -->
            <div class="space-y-1.5">
                <div class="w-full h-2.5 bg-slate-800 rounded-full overflow-hidden p-0.5">
                    <div class="h-full bg-gradient-to-r from-blue-500 via-indigo-400 to-emerald-400 rounded-full transition-all duration-500"
                        style="width: {{ $persenBelajar }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[10px] sm:text-xs text-slate-300">
                    <span>Modul: <b class="text-white">{{ $materiSelesaiCount }}/{{ $totalMateriCount }}</b></span>
                    <span>Tugas: <b class="text-white">{{ $tugasSelesaiCount }}/{{ $totalTugasCount }}</b></span>
                    <span>Nilai: <b class="text-emerald-300">{{ $rataRataNilai ?? '-' }}</b></span>
                </div>
            </div>
        </div>

        <!-- Alert Notifikasi -->
        @if (session('error'))
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (session('success'))
            <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- APP GRID MENU UTAMA (4 KOLOM DI HP, RAPI SEPERTI APLIKASI) -->
        <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Menu Utama</h2>
                <span class="text-[10px] font-semibold text-slate-400">Ketuk ikon untuk membuka</span>
            </div>

            <div class="grid grid-cols-4 gap-3 sm:gap-4">
                <!-- App 1: Modul -->
                <a href="{{ $urlRuangModul }}" class="flex flex-col items-center text-center group">
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-indigo-50 border border-indigo-100 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white group-active:scale-95 transition flex items-center justify-center text-xl sm:text-2xl shadow-sm">
                        <i class="fa-solid fa-circle-play"></i>
                        <span class="absolute -top-1.5 -right-1.5 px-1.5 py-0.5 rounded-full bg-indigo-600 text-white text-[9px] font-extrabold leading-none border-2 border-white">
                            {{ $materiSelesaiCount }}/{{ $totalMateriCount }}
                        </span>
                    </div>
                    <span class="mt-2 text-[11px] sm:text-xs font-bold text-slate-700 leading-tight group-hover:text-indigo-700">
                        Modul
                    </span>
                </a>

                <!-- App 2: Tugas & LKPD -->
                <a href="{{ $urlTugas }}" class="flex flex-col items-center text-center group">
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-amber-50 border border-amber-100 text-amber-600 group-hover:bg-amber-500 group-hover:text-white group-active:scale-95 transition flex items-center justify-center text-xl sm:text-2xl shadow-sm">
                        <i class="fa-solid fa-list-check"></i>
                        <span class="absolute -top-1.5 -right-1.5 px-1.5 py-0.5 rounded-full bg-amber-500 text-white text-[9px] font-extrabold leading-none border-2 border-white">
                            {{ $tugasSelesaiCount }}/{{ $totalTugasCount }}
                        </span>
                    </div>
                    <span class="mt-2 text-[11px] sm:text-xs font-bold text-slate-700 leading-tight group-hover:text-amber-700">
                        Tugas LKPD
                    </span>
                </a>

                <!-- App 3: Ramadhan -->
                <a href="{{ $urlRamadhan }}" class="flex flex-col items-center text-center group">
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white group-active:scale-95 transition flex items-center justify-center text-xl sm:text-2xl shadow-sm">
                        <i class="fa-solid fa-moon"></i>
                        <span class="absolute -top-1.5 -right-1.5 px-1.5 py-0.5 rounded-full bg-amber-400 text-emerald-950 text-[8px] font-extrabold leading-none border-2 border-white">
                            BARU
                        </span>
                    </div>
                    <span class="mt-2 text-[11px] sm:text-xs font-bold text-slate-700 leading-tight group-hover:text-emerald-700">
                        Ramadhan
                    </span>
                </a>

                <!-- App 4: Nilai -->
                <a href="{{ $urlNilai }}" class="flex flex-col items-center text-center group">
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-teal-50 border border-teal-100 text-teal-600 group-hover:bg-teal-600 group-hover:text-white group-active:scale-95 transition flex items-center justify-center text-xl sm:text-2xl shadow-sm">
                        <i class="fa-solid fa-square-poll-vertical"></i>
                        @if (!is_null($rataRataNilai))
                            <span class="absolute -top-1.5 -right-1.5 px-1.5 py-0.5 rounded-full bg-teal-600 text-white text-[9px] font-extrabold leading-none border-2 border-white">
                                {{ $rataRataNilai }}
                            </span>
                        @endif
                    </div>
                    <span class="mt-2 text-[11px] sm:text-xs font-bold text-slate-700 leading-tight group-hover:text-teal-700">
                        Nilai
                    </span>
                </a>
            </div>
        </section>

        <!-- BANNER RAMADHAN RINGKAS -->
        <a href="{{ $urlRamadhan }}"
            class="flex items-center justify-between gap-3 bg-gradient-to-r from-emerald-900 via-teal-800 to-emerald-950 rounded-2xl border border-emerald-700/70 p-4 text-white shadow-sm hover:brightness-105 transition">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-amber-400/20 border border-amber-300/40 text-amber-300 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-mosque"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-xs sm:text-sm font-extrabold truncate">Jurnal Kegiatan Bulan Ramadhan</h2>
                    <p class="text-[11px] text-emerald-100/85 truncate">Isi puasa, sholat berjamaah, tadarus &amp; kebaikan harian.</p>
                </div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-amber-400 text-emerald-950 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </span>
        </a>

        <!-- GRID MATA PELAJARAN KELAS (2 KOLOM HP, 3 TABLET, 4 DESKTOP) -->
        <section class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 space-y-3.5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <h2 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-layer-group text-blue-600"></i>
                    <span>Mata Pelajaran {{ $namaKelas }}</span>
                </h2>
                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-bold">
                    {{ $listMapel->count() }} Mapel
                </span>
            </div>

            @if ($listMapel->isEmpty())
                <div class="py-8 px-4 text-center text-slate-500 text-xs italic bg-slate-50 rounded-xl border border-dashed border-slate-300">
                    Belum ada mata pelajaran yang ditautkan ke {{ $namaKelas }}.
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                    @foreach ($listMapel as $mapel)
                        @php
                            $namaMapel = $mapel->nama_mapel ?? $mapel->nama ?? 'Mata Pelajaran';
                            $statMapel = $progresPerMapel[$mapel->id] ?? null;

                            if ($statMapel) {
                                $totMapel = $statMapel['total'];
                                $selMapel = $statMapel['selesai'];
                                $pctMapel = $statMapel['persen'];
                            } else {
                                $mMapel   = $listMateri->where('mapel_id', $mapel->id);
                                $tMapel   = $listTugas->where('mapel_id', $mapel->id);
                                $totMapel = $mMapel->count() + $tMapel->count();
                                $selMapel = $mMapel->where('is_completed', true)->count() + $tMapel->where('is_completed', true)->count();
                                $pctMapel = $totMapel > 0 ? (int) round(($selMapel / $totMapel) * 100) : 0;
                            }

                            $modulTargetMapel = $listMateri
                                ->where('mapel_id', $mapel->id)
                                ->firstWhere(fn($m) => ($m->is_unlocked ?? false) && !($m->is_completed ?? false))
                                ?? $listMateri->where('mapel_id', $mapel->id)->first();

                            $urlMapel = $modulTargetMapel
                                ? route('siswa.modul.show', $modulTargetMapel->id)
                                : route('siswa.modul.show');
                        @endphp

                        <a href="{{ $urlMapel }}"
                            class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-blue-50/50 hover:border-blue-400 active:scale-[0.98] transition flex flex-col justify-between group">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 group-hover:bg-blue-600 group-hover:text-white transition flex items-center justify-center text-xs">
                                        <i class="fa-solid fa-book"></i>
                                    </div>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ $pctMapel === 100 && $totMapel > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-white border border-slate-200 text-slate-600' }}">
                                        {{ $pctMapel }}%
                                    </span>
                                </div>
                                <h3 class="text-xs sm:text-sm font-extrabold text-slate-800 group-hover:text-blue-700 line-clamp-2 leading-snug">
                                    {{ $namaMapel }}
                                </h3>
                            </div>
                            <div class="mt-2.5">
                                <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full {{ $pctMapel === 100 ? 'bg-emerald-500' : 'bg-blue-600' }} rounded-full transition-all"
                                        style="width: {{ $pctMapel }}%"></div>
                                </div>
                                <p class="text-[10px] text-slate-500 mt-1">{{ $selMapel }}/{{ $totMapel }} Selesai</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if (($postTestsTersedia ?? collect())->isNotEmpty() && Route::has('siswa.posttest.show'))
            <!-- POST-TEST TERBUKA -->
            <section class="bg-white p-4 sm:p-5 rounded-2xl border border-purple-200 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <h2 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-circle-question text-purple-600"></i>
                        <span>Post-Test Pemahaman</span>
                    </h2>
                    <span class="px-2 py-0.5 rounded-lg bg-purple-50 text-purple-700 text-[10px] font-bold">
                        {{ $postTestsTersedia->count() }} Tes
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($postTestsTersedia as $pt)
                        <a href="{{ route('siswa.posttest.show', $pt->materi_id) }}"
                            class="p-3.5 rounded-xl border border-slate-200 bg-purple-50/30 hover:bg-purple-50/70 hover:border-purple-400 transition flex items-center justify-between gap-3 group">
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-sm font-extrabold text-slate-800 group-hover:text-purple-800 truncate">
                                    {{ $pt->judul }}
                                </h3>
                                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 truncate">
                                    {{ $pt->materi->judul ?? 'Materi Selesai' }} &bull; KKM: {{ $pt->kkm }}
                                </p>
                            </div>
                            @if (!empty($pt->hasil))
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-[11px] font-extrabold shrink-0">
                                    {{ number_format((float) $pt->hasil->nilai, 0) }}
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-lg bg-purple-600 text-white text-[11px] font-bold shrink-0">
                                    Mulai
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

    </main>

    <!-- FOOTER -->
    <footer class="py-3.5 text-center text-[11px] text-slate-500 border-t border-slate-200 bg-white mt-auto">
        &copy; {{ date('Y') }} Portal E-Learning - {{ $namaSekolah }}.
    </footer>

    @if (!empty($beritaPopup))
        @php
            $autoOpenBerita = (bool) session('show_welcome_popup');
            $tanggalBerita = optional($beritaPopup->tanggal_publish ?? $beritaPopup->created_at)->format('d M Y');
            $sumberBerita = !is_null($beritaPopup->sekolah_id)
                ? ($beritaPopup->sekolah->nama_sekolah ?? $namaSekolah)
                : 'Pengumuman Pusat';
        @endphp
        <!-- POPUP BERITA / PENGUMUMAN ADMIN & KEPALA SEKOLAH SAAT SISWA LOGIN -->
        <div id="modalBeritaPopup"
            class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/65 backdrop-blur-sm p-4"
            role="dialog" aria-modal="true" aria-labelledby="judulPopupBerita">
            <div class="bg-white w-full max-w-xl max-h-[92vh] rounded-2xl border border-slate-200 shadow-2xl overflow-hidden flex flex-col">
                <div class="bg-gradient-to-r from-[#0B2447] via-[#133366] to-[#1d4ed8] border-b-4 border-amber-400 px-5 py-4 text-white flex items-start justify-between gap-3 shrink-0">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-block px-2 py-0.5 rounded bg-amber-400 text-[#0B2447] text-[10px] font-extrabold uppercase tracking-wider">
                                {{ $beritaPopup->kategori }}
                            </span>
                            <span class="text-[11px] text-blue-100 font-semibold">
                                {{ $sumberBerita }}
                            </span>
                        </div>
                        <h3 id="judulPopupBerita" class="text-sm sm:text-base font-extrabold leading-snug">
                            {{ $beritaPopup->judul }}
                        </h3>
                    </div>
                    <button type="button" onclick="tutupPopupBerita()"
                        class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition cursor-pointer shrink-0"
                        aria-label="Tutup pengumuman">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="p-5 space-y-3.5 overflow-y-auto flex-1">
                    @if ($beritaPopup->gambar_url)
                        <div class="w-full bg-slate-100 rounded-xl border border-slate-200 p-2 flex items-center justify-center">
                            <img src="{{ $beritaPopup->gambar_url }}" alt="{{ $beritaPopup->judul }}"
                                class="w-full max-h-[55vh] object-contain rounded-lg">
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-500 font-semibold">
                        <span><i class="fa-regular fa-calendar mr-1"></i>{{ $tanggalBerita }}</span>
                        <span>&bull;</span>
                        <span><i class="fa-regular fa-user mr-1"></i>{{ $beritaPopup->penulis ?? 'Admin Sekolah' }}</span>
                    </div>

                    <div class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $beritaPopup->isi }}</div>
                </div>

                <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2 shrink-0">
                    <button type="button" onclick="tutupPopupBerita()"
                        class="px-4 py-2.5 rounded-xl bg-[#0B2447] hover:bg-blue-800 text-white text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i>
                        <span>Tutup &amp; Mulai Belajar</span>
                    </button>
                </div>
            </div>
        </div>

        <script>
            window.__suppressPanduanAutoOpen = @json($autoOpenBerita);
            (function () {
                const modalBerita = document.getElementById('modalBeritaPopup');
                const autoOpen = @json($autoOpenBerita);

                window.bukaPopupBerita = function () {
                    if (!modalBerita) return;
                    modalBerita.classList.remove('hidden');
                    modalBerita.classList.add('flex');
                };

                window.tutupPopupBerita = function () {
                    if (!modalBerita) return;
                    modalBerita.classList.add('hidden');
                    modalBerita.classList.remove('flex');
                };

                if (modalBerita) {
                    modalBerita.addEventListener('click', function (e) {
                        if (e.target === modalBerita) window.tutupPopupBerita();
                    });
                }

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && modalBerita && !modalBerita.classList.contains('hidden')) {
                        window.tutupPopupBerita();
                    }
                });

                if (autoOpen) {
                    document.addEventListener('DOMContentLoaded', function () {
                        window.bukaPopupBerita();
                    });
                }
            })();
        </script>
    @endif

    @include('partials.siswa-panduan-modal', [
        'guideKey'   => 'dashboard',
        'guideTitle' => 'Cara Menggunakan Portal Belajar Siswa',
        'guideSteps' => [
            ['icon' => 'fa-circle-play', 'title' => '1. Buka Modul & Materi Belajar', 'desc' => 'Pilih menu Modul & Materi Belajar atau klik salah satu Mata Pelajaran untuk mulai membaca/menonton video.'],
            ['icon' => 'fa-moon', 'title' => '2. Isi Kegiatan Ramadhan', 'desc' => 'Klik menu Kegiatan Ramadhan untuk mencatat puasa, sholat berjamaah (beserta nama imam & tempat), dan tadarus harian.'],
            ['icon' => 'fa-file-pen', 'title' => '3. Kerjakan Tugas & LKPD Kelas', 'desc' => 'Buka menu Tugas & LKPD Kelas untuk mengisi lembar kerja dan mengunggah file tugas (otomatis dikompres sistem).'],
        ],
    ])

    @include('layouts.siswa-navbar')

    @include('partials.siswa-pwa-install', ['pwaBottomClass' => 'bottom-20'])

</body>

</html>