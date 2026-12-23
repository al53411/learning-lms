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

    // Modul aktif atau modul pertama yang siap dibuka langsung
    $modulPertamaAtauAktif = $listMateri->firstWhere(fn($m) => ($m->is_unlocked ?? false) && !($m->is_completed ?? false))
        ?? $listMateri->first();

    $urlRuangModul = $modulPertamaAtauAktif
        ? route('siswa.modul.show', $modulPertamaAtauAktif->id)
        : route('siswa.modul.show');

    // URL Kegiatan Ramadhan (aman jika route khusus belum dibuat)
    $urlRamadhan = Route::has('siswa.ramadhan.index')
        ? route('siswa.ramadhan.index')
        : (Route::has('siswa.lkpd.index') ? route('siswa.lkpd.index') : '#');
@endphp

<body class="bg-slate-100 min-h-screen flex flex-col antialiased text-slate-800">

    <!-- TOP NAVBAR -->
    <header class="bg-white border-b border-slate-200 px-6 py-3 sticky top-0 z-40">
        <div class="max-w-6xl mx-auto flex items-center justify-between">
            <div class="flex items-center space-x-3">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo E-Learning" class="w-10 h-10 rounded-xl object-contain">
                @else
                    <div class="w-10 h-10 rounded-xl bg-blue-700 text-white flex items-center justify-center font-extrabold text-sm">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                @endif
                <div>
                    <span class="text-xs font-extrabold text-slate-800 tracking-wide block">RUANG BELAJAR SISWA</span>
                    <span class="text-[10px] text-slate-500 font-medium">{{ $namaSekolah }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                @if (!empty($beritaPopup))
                    <button type="button" onclick="bukaPopupBerita()"
                        class="relative px-3 py-2 text-xs font-bold text-amber-800 bg-amber-50 hover:bg-amber-500 hover:text-white border border-amber-300 rounded-xl transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-bullhorn"></i>
                        <span class="hidden sm:inline">Pengumuman</span>
                        <span class="w-2 h-2 rounded-full bg-rose-500 absolute -top-0.5 -right-0.5 animate-pulse"></span>
                    </button>
                @endif

                <button type="button" onclick="bukaPopupPanduan()"
                    class="px-3 py-2 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-xl transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-circle-question"></i>
                    <span class="hidden sm:inline">Cara Mengerjakan</span>
                </button>

                <div class="hidden sm:flex items-center gap-2 text-xs text-slate-600 bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200">
                    <i class="fa-solid fa-user-graduate text-blue-600"></i>
                    <span class="font-semibold">{{ $namaSiswa }}</span>
                    <span class="text-slate-400">({{ $namaKelas }})</span>
                </div>

                <form action="{{ route('siswa.logout') }}" method="POST"
                    onsubmit="return confirm('Keluar dari portal E-Learning?')">
                    @csrf
                    <button type="submit"
                        class="px-3.5 py-2 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-200 rounded-xl transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-power-off"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- KONTEN UTAMA -->
    <main class="flex-1 max-w-6xl w-full mx-auto p-4 md:p-8 space-y-6">

        <!-- Banner Sambutan & Ringkasan Progres -->
        <div class="bg-gradient-to-r from-slate-900 via-blue-950 to-indigo-950 border border-slate-800 p-6 md:p-8 rounded-2xl text-white space-y-5">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div class="space-y-2">
                    <span class="inline-flex items-center px-3 py-1 bg-blue-500/20 border border-blue-400/30 text-blue-200 rounded-lg text-xs font-semibold tracking-wide">
                        <i class="fa-solid fa-book-open-reader mr-1.5"></i> Portal Belajar Mandiri Siswa
                    </span>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white">
                        Selamat Belajar, {{ $namaSiswa }}!
                    </h1>
                    <p class="text-xs md:text-sm text-slate-300 flex flex-wrap items-center gap-2 pt-1">
                        <span>NISN: <b class="text-white">{{ $siswa->nisn ?? ($siswa->nis ?? '-') }}</b></span>
                        <span class="text-slate-600">•</span>
                        <span>Kelas: <b class="text-white">{{ $namaKelas }}</b></span>
                        <span class="text-slate-600">•</span>
                        <span>Sekolah: <b class="text-white">{{ $namaSekolah }}</b></span>
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-2.5 shrink-0">
                    <div class="px-3.5 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-center">
                        <span class="block text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Modul</span>
                        <span class="text-xl font-extrabold text-blue-400">{{ $materiSelesaiCount }}/{{ $totalMateriCount }}</span>
                        <span class="block text-[10px] text-slate-400">Selesai</span>
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-center">
                        <span class="block text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Tugas</span>
                        <span class="text-xl font-extrabold text-amber-400">{{ $tugasSelesaiCount }}/{{ $totalTugasCount }}</span>
                        <span class="block text-[10px] text-slate-400">Terkumpul</span>
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl bg-slate-800/90 border border-slate-700 text-center">
                        <span class="block text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Rata-Rata</span>
                        <span class="text-xl font-extrabold text-emerald-400">{{ $rataRataNilai ?? '-' }}</span>
                        <span class="block text-[10px] text-slate-400">Nilai Tugas</span>
                    </div>
                </div>
            </div>

            <!-- Bar Progres Belajar Keseluruhan -->
            <div class="pt-3 border-t border-slate-800/80 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-slate-300 font-semibold">
                        <i class="fa-solid fa-route text-blue-400 mr-1.5"></i>
                        Total Progres Belajar ({{ $materiSelesaiCount + $tugasSelesaiCount }} dari {{ $totalSemuaItem }} Aktivitas Selesai)
                    </span>
                    <span class="font-extrabold text-emerald-400">{{ $persenBelajar }}% Selesai</span>
                </div>
                <div class="w-full h-3 bg-slate-800 rounded-full overflow-hidden p-0.5">
                    <div class="h-full bg-gradient-to-r from-blue-500 via-indigo-400 to-emerald-400 rounded-full transition-all duration-500"
                        style="width: {{ $persenBelajar }}%"></div>
                </div>
            </div>
        </div>

        <!-- BANNER KHUSUS KEGIATAN BULAN RAMADHAN -->
        <section class="relative overflow-hidden bg-gradient-to-r from-emerald-900 via-teal-800 to-emerald-950 rounded-2xl border border-emerald-700/70 p-5 sm:p-6 text-white shadow-sm">
            <div class="absolute -right-4 -top-6 text-amber-300/15 text-[120px] pointer-events-none select-none">
                <i class="fa-solid fa-mosque"></i>
            </div>
            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1.5 max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-300 text-[10px] font-extrabold uppercase tracking-wider">
                        <i class="fa-solid fa-star-and-crescent"></i> Kegiatan Bulan Ramadhan
                    </span>
                    <h2 class="text-lg sm:text-xl font-extrabold leading-snug">
                        Jurnal Ibadah &amp; Amalan Harian Ramadhan
                    </h2>
                    <p class="text-xs text-emerald-100/90 leading-relaxed">
                        Catat puasa harian, sholat wajib &amp; sunnah (berjamaah/sendiri, tempat masjid/rumah, serta nama imam), tadarus, dan kebaikan setiap hari selama bulan suci Ramadhan.
                    </p>
                </div>
                <a href="{{ $urlRamadhan }}"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-emerald-950 text-xs font-extrabold transition shrink-0 shadow">
                    <i class="fa-solid fa-moon"></i>
                    <span>Isi Kegiatan Ramadhan</span>
                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                </a>
            </div>
        </section>

        <!-- Alert Notifikasi -->
        @if (session('error'))
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold flex items-center gap-3">
                <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-3">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- MENU UTAMA PORTAL SISWA -->
        <section class="space-y-3">
            <h2 class="text-xs font-extrabold text-slate-500 uppercase tracking-wider px-1">
                Menu Utama Ruang Belajar
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Menu 1: Modul & Materi Belajar -->
                <a href="{{ $urlRuangModul }}"
                    class="bg-white p-5 rounded-2xl border border-slate-200 hover:border-indigo-400 hover:shadow-md transition flex flex-col justify-between group">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition flex items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-circle-play"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold">
                            {{ $materiSelesaiCount }}/{{ $totalMateriCount }}
                        </span>
                    </div>
                    <div class="mt-4">
                        <h3 class="text-base font-extrabold text-slate-900 group-hover:text-indigo-700 transition">
                            Modul &amp; Materi
                        </h3>
                        <p class="text-xs text-slate-500 mt-1">
                            Tonton video pembelajaran, baca modul PDF, dan ikuti urutan materi.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-indigo-600">
                        <span>Buka Ruang Modul</span>
                        <i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                    </div>
                </a>

                <!-- Menu 2: Tugas & LKPD -->
                <a href="{{ Route::has('siswa.lkpd.index') ? route('siswa.lkpd.index') : (Route::has('siswa.belajar.index') ? route('siswa.belajar.index', ['tab' => 'tugas']) : '#') }}"
                    class="bg-white p-5 rounded-2xl border border-slate-200 hover:border-amber-400 hover:shadow-md transition flex flex-col justify-between group">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 group-hover:bg-amber-500 group-hover:text-white transition flex items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-list-check"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold">
                            {{ $tugasSelesaiCount }}/{{ $totalTugasCount }}
                        </span>
                    </div>
                    <div class="mt-4">
                        <h3 class="text-base font-extrabold text-slate-900 group-hover:text-amber-700 transition">
                            Tugas &amp; LKPD
                        </h3>
                        <p class="text-xs text-slate-500 mt-1">
                            Kerjakan lembar kerja, unggah file tugas, dan pantau batas waktu.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-amber-600">
                        <span>Buka Daftar Tugas</span>
                        <i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                    </div>
                </a>

                <!-- Menu 3: Kegiatan Selama Ramadhan -->
                <a href="{{ $urlRamadhan }}"
                    class="bg-white p-5 rounded-2xl border border-emerald-200 hover:border-emerald-500 hover:shadow-md transition flex flex-col justify-between group">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white transition flex items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-moon"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-extrabold uppercase">
                            Ramadhan
                        </span>
                    </div>
                    <div class="mt-4">
                        <h3 class="text-base font-extrabold text-slate-900 group-hover:text-emerald-700 transition">
                            Kegiatan Ramadhan
                        </h3>
                        <p class="text-xs text-slate-500 mt-1">
                            Jurnal puasa, sholat berjamaah, nama imam, tempat sholat &amp; tadarus.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-emerald-100 flex items-center justify-between text-xs font-bold text-emerald-700">
                        <span>Isi Jurnal Ramadhan</span>
                        <i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                    </div>
                </a>

                <!-- Menu 4: Nilai & Rekap Belajar -->
                <a href="{{ Route::has('siswa.belajar.index') ? route('siswa.belajar.index', ['tab' => 'nilai']) : '#' }}"
                    class="bg-white p-5 rounded-2xl border border-slate-200 hover:border-teal-400 hover:shadow-md transition flex flex-col justify-between group">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 group-hover:bg-teal-600 group-hover:text-white transition flex items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-square-poll-vertical"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 text-[11px] font-bold">
                            Rata-rata: {{ $rataRataNilai ?? '-' }}
                        </span>
                    </div>
                    <div class="mt-4">
                        <h3 class="text-base font-extrabold text-slate-900 group-hover:text-teal-700 transition">
                            Nilai &amp; Evaluasi
                        </h3>
                        <p class="text-xs text-slate-500 mt-1">
                            Lihat rekap ketuntasan modul, nilai tugas, dan catatan penilaian guru.
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-teal-600">
                        <span>Lihat Rekap Nilai</span>
                        <i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                    </div>
                </a>
            </div>
        </section>

        <!-- MENU MATA PELAJARAN KELAS -->
        <section class="bg-white p-6 rounded-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-layer-group text-blue-600"></i>
                        <span>Menu Mata Pelajaran {{ $namaKelas }}</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Pilih mata pelajaran untuk langsung masuk ke lembar kerja modulnya.
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-bold">
                    {{ $listMapel->count() }} Mapel
                </span>
            </div>

            @if ($listMapel->isEmpty())
                <div class="py-8 px-4 text-center text-slate-500 text-xs italic bg-slate-50 rounded-xl border border-dashed border-slate-300">
                    Belum ada mata pelajaran yang ditautkan ke {{ $namaKelas }}.
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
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
                            class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-blue-50/40 hover:border-blue-400 transition flex flex-col justify-between group">
                            <div>
                                <div class="flex items-center justify-between mb-2.5">
                                    <div class="w-9 h-9 rounded-lg bg-blue-100 text-blue-700 group-hover:bg-blue-600 group-hover:text-white transition flex items-center justify-center font-bold text-xs">
                                        <i class="fa-solid fa-book"></i>
                                    </div>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded {{ $pctMapel === 100 && $totMapel > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-white border border-slate-200 text-slate-600' }}">
                                        {{ $pctMapel }}% Selesai
                                    </span>
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-800 group-hover:text-blue-700 line-clamp-1">
                                    {{ $namaMapel }}
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $selMapel }}/{{ $totMapel }} Aktivitas Selesai
                                </p>
                                <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden mt-2">
                                    <div class="h-full {{ $pctMapel === 100 ? 'bg-emerald-500' : 'bg-blue-600' }} rounded-full transition-all"
                                        style="width: {{ $pctMapel }}%"></div>
                                </div>
                            </div>
                            <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-center justify-between text-[11px] font-bold text-blue-700">
                                <span>Buka Lembar Modul</span>
                                <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-1 transition-transform"></i>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if (($postTestsTersedia ?? collect())->isNotEmpty() && Route::has('siswa.posttest.show'))
            <!-- POST-TEST TERBUKA (SETELAH MATERI SELESAI) -->
            <section class="bg-white p-6 rounded-2xl border border-purple-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-circle-question text-purple-600"></i>
                            <span>Post-Test Pemahaman Materi</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Terbuka otomatis karena Anda telah menyelesaikan materi pembelajaran terkait.
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-purple-50 text-purple-700 text-[11px] font-bold">
                        {{ $postTestsTersedia->count() }} Post-Test
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach ($postTestsTersedia as $pt)
                        <a href="{{ route('siswa.posttest.show', $pt->materi_id) }}"
                            class="p-4 rounded-xl border border-slate-200 bg-purple-50/30 hover:bg-purple-50/70 hover:border-purple-400 transition flex items-center justify-between gap-3 group">
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-800 group-hover:text-purple-800">
                                    {{ $pt->judul }}
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Materi: {{ $pt->materi->judul ?? 'Materi Selesai' }} • KKM: {{ $pt->kkm }}
                                </p>
                            </div>
                            @if (!empty($pt->hasil))
                                <span class="px-3 py-1.5 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-extrabold shrink-0">
                                    Skor: {{ number_format((float) $pt->hasil->nilai, 0) }}
                                </span>
                            @else
                                <span class="px-3 py-1.5 rounded-lg bg-purple-600 text-white text-xs font-bold shrink-0">
                                    Kerjakan <i class="fa-solid fa-arrow-right ml-1"></i>
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

    </main>

    <!-- FOOTER -->
    <footer class="py-4 text-center text-xs text-slate-500 border-t border-slate-200 bg-white mt-auto">
        &copy; {{ date('Y') }} Portal E-Learning - {{ $namaSekolah }}. All rights reserved.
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
                <!-- Header Modal -->
                <div class="bg-gradient-to-r from-[#0B2447] via-[#133366] to-[#1d4ed8] border-b-4 border-amber-400 px-6 py-4 text-white flex items-start justify-between gap-3 shrink-0">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-block px-2 py-0.5 rounded bg-amber-400 text-[#0B2447] text-[10px] font-extrabold uppercase tracking-wider">
                                {{ $beritaPopup->kategori }}
                            </span>
                            <span class="text-[11px] text-blue-100 font-semibold">
                                {{ $sumberBerita }}
                            </span>
                        </div>
                        <h3 id="judulPopupBerita" class="text-base sm:text-lg font-extrabold leading-snug">
                            {{ $beritaPopup->judul }}
                        </h3>
                    </div>
                    <button type="button" onclick="tutupPopupBerita()"
                        class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition cursor-pointer shrink-0"
                        aria-label="Tutup pengumuman">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Isi Berita -->
                <div class="p-5 sm:p-6 space-y-4 overflow-y-auto flex-1">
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

                <!-- Footer Modal -->
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2 shrink-0">
                    <button type="button" onclick="tutupPopupBerita()"
                        class="px-5 py-2.5 rounded-xl bg-[#0B2447] hover:bg-blue-800 text-white text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5">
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

</body>

</html>