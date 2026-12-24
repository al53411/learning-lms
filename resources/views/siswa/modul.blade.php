<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $selectedMateri->judul ?? 'Ruang Modul Belajar' }} - E-Learning</title>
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
    $namaSiswa   = $siswa->nama_siswa ?? $siswa->nama ?? $siswa->nama_lengkap ?? $siswa->name ?? 'Siswa';
    $namaKelas   = $siswa->kelas->nama_kelas ?? 'Kelas Aktif';
    $namaSekolah = $siswa->sekolah->nama_sekolah ?? 'E-Learning Sekolah';

    $namaMapel   = $selectedMateri->mapel->nama_mapel ?? 'Mata Pelajaran';
    $namaGuru    = $selectedMateri->guru->nama ?? $selectedMateri->guru->name ?? $selectedMateri->mapel->guru->nama ?? ('Guru Pengampu ' . $namaSekolah);
    $judulModul  = $selectedMateri->judul ?? $selectedMateri->nama_materi ?? 'Modul Pembelajaran';
    $nomorModul  = $selectedMateri->nomor_urut ?? 1;
    $isCompleted = (bool) ($selectedMateri->is_completed ?? false);

    $media       = $selectedMateri->media_resolved ?? [];
    $embedUrl    = $media['video_embed'] ?? '';
    $videoDirect = $media['video_direct'] ?? '';
    $rawDocUrl   = $media['file_url'] ?? '';
    $isExternal  = preg_match('/^https?:\/\//i', $rawDocUrl) && !str_contains($rawDocUrl, request()->getHttpHost());
    $docUrl      = ($rawDocUrl !== '' && !$isExternal && Route::has('siswa.materi.file'))
        ? route('siswa.materi.file', $selectedMateri->id)
        : $rawDocUrl;
    $isPdf       = $media['is_pdf'] ?? false;
    $isImage     = $media['is_image'] ?? false;
    $docExt      = $media['ext'] ?? '';
    $docName     = $media['file_name'] ?? 'Dokumen_Bahan_Ajar.pdf';

    $kontenTeks  = trim((string) ($selectedMateri->konten ?? $selectedMateri->isi_materi ?? ''));
    $tujuanRaw   = trim((string) (
        $selectedMateri->tujuan
        ?? $selectedMateri->tujuan_pembelajaran
        ?? $selectedMateri->deskripsi
        ?? $selectedMateri->ringkasan
        ?? ''
    ));

    // Pecah baris baru menjadi daftar poin "Yang akan dipelajari" secara dinamis
    $daftarTujuan = collect(preg_split('/\r\n|\r|\n/', $tujuanRaw))
        ->map(fn($baris) => trim(preg_replace('/^[\-\•\*\d\.\)\s]+/', '', $baris)))
        ->filter()
        ->values();

    // Susun sub-aktivitas materi di dalam modul ini (Video, Dokumen PDF, Bacaan)
    $subMateriList = [];
    if ($embedUrl !== '' || $videoDirect !== '') {
        $subMateriList[] = [
            'key'   => 'video',
            'judul' => 'Video Pembelajaran: ' . $judulModul,
            'jenis' => 'Video Interaktif',
            'icon'  => 'fa-play',
        ];
    }
    if ($docUrl !== '') {
        $subMateriList[] = [
            'key'   => 'dokumen',
            'judul' => 'Bahan Ajar & Bacaan (' . strtoupper($docExt ?: 'PDF') . ')',
            'jenis' => 'Dokumen Materi',
            'icon'  => 'fa-file-pdf',
        ];
    }
    if ($kontenTeks !== '' || count($subMateriList) === 0) {
        $subMateriList[] = [
            'key'   => 'ringkasan',
            'judul' => 'Konsep Dasar & Ringkasan Materi',
            'jenis' => 'Materi Bacaan',
            'icon'  => 'fa-book-open',
        ];
    }

    $jumlahSubMateri = count($subMateriList);
    $materiAwalKey   = $subMateriList[0]['key'] ?? null;
    $isVideoAwal     = ($materiAwalKey === 'video');
    $daftarModul     = $daftarModulMapel ?? collect([$selectedMateri]);
@endphp

<body class="bg-[#F8FAFC] min-h-screen flex flex-col antialiased text-slate-800 overflow-x-hidden pb-24">

    <!-- TOP BAR (RAPI 1 BARIS DI HP & DESKTOP) -->
    <header class="bg-white border-b border-slate-200 px-3 sm:px-6 py-2.5 sm:py-3 sticky top-0 z-40">
        <div class="max-w-6xl mx-auto flex items-center justify-between gap-2 sm:gap-3">
            <!-- Kiri: Tombol Kembali & Nama Sekolah/Judul -->
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <a href="{{ route('siswa.dashboard') }}"
                    class="w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition inline-flex items-center justify-center gap-2 shrink-0"
                    title="Kembali ke Dashboard">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span class="hidden sm:inline">Dashboard</span>
                </a>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span class="text-xs sm:text-sm font-extrabold text-slate-800 whitespace-nowrap truncate max-w-[140px] sm:max-w-[260px] md:max-w-md">
                    Modul {{ $nomorModul }}
                </span>
            </div>

            <!-- Kanan: Notif, Panduan, & Nama Siswa Ringkas -->
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                @include('partials.siswa-notifikasi-bell')

                <button type="button" onclick="bukaPopupPanduan()"
                    class="w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-xl transition inline-flex items-center justify-center gap-1.5 cursor-pointer"
                    title="Cara Mengerjakan">
                    <i class="fa-solid fa-circle-question"></i>
                    <span class="hidden sm:inline">Cara Mengerjakan</span>
                </button>

                <div class="flex items-center gap-1.5 sm:gap-2 text-xs bg-slate-50 border border-slate-200 px-2.5 sm:px-3 py-1.5 rounded-xl max-w-[110px] sm:max-w-[200px] md:max-w-none">
                    <i class="fa-solid fa-user-graduate text-blue-600 shrink-0"></i>
                    <span class="font-bold text-slate-800 truncate">{{ $namaSiswa }}</span>
                    <span class="hidden md:inline text-slate-400 shrink-0">({{ $namaKelas }})</span>
                </div>
            </div>
        </div>
    </header>

    <!-- TOAST NOTIFIKASI PROGRES / KUNCI MATERI -->
    <div id="toastMateriNotif"
        class="fixed top-16 right-3.5 left-3.5 sm:left-auto sm:right-4 sm:w-96 z-50 hidden transition-all duration-300 transform -translate-y-2 opacity-0">
        <div id="toastMateriBox"
            class="p-3.5 rounded-xl border shadow-lg text-xs font-semibold flex items-start gap-2.5 bg-amber-50 border-amber-300 text-amber-900">
            <i id="toastMateriIcon" class="fa-solid fa-lock text-amber-600 text-sm mt-0.5 shrink-0"></i>
            <span id="toastMateriText" class="flex-1 leading-relaxed">Selesaikan materi awal dulu!</span>
            <button type="button" onclick="tutupNotifMateri()" class="text-slate-400 hover:text-slate-600 cursor-pointer shrink-0">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    <!-- KONTEN UTAMA 2 KOLOM (GAYA RUANG BELAJAR / PMM) -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-3.5 sm:px-6 py-4 sm:py-6 md:py-8">

        @if (session('error'))
            <div class="mb-4 sm:mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                <i class="fa-solid fa-triangle-exclamation text-rose-600 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if (session('success'))
            <div class="mb-4 sm:mb-5 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">

            <!-- ============================================================== -->
            <!-- KOLOM KIRI (4 Kolom): TOPIK, YANG AKAN DIPELAJARI & LIST MODUL -->
            <!-- ============================================================== -->
            <aside class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-4 sm:space-y-5 shadow-2xs">
                <!-- Label & Judul Topik -->
                <div class="space-y-1">
                    <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-slate-400 block">
                        TOPIK
                    </span>
                    <h1 class="text-base sm:text-xl font-extrabold text-slate-900 leading-snug">
                        {{ $namaMapel }} - {{ $namaKelas }}
                    </h1>
                </div>

                <!-- Yang akan dipelajari -->
                <div class="space-y-1.5 sm:space-y-2">
                    <h2 class="text-xs font-extrabold text-slate-800">
                        Yang akan dipelajari
                    </h2>
                    @if ($daftarTujuan->isNotEmpty())
                        <ul class="list-disc pl-4 space-y-1 text-xs text-slate-600 leading-relaxed">
                            @foreach ($daftarTujuan as $poinTujuan)
                                <li>{{ $poinTujuan }}</li>
                            @endforeach
                        </ul>
                    @else
                        <ul class="list-disc pl-4 space-y-1 text-xs text-slate-600 leading-relaxed">
                            <li>Memahami konsep dasar dan materi inti pada topik <strong>{{ $judulModul }}</strong>.</li>
                        </ul>
                    @endif
                </div>

                <!-- Modul Pembelajaran -->
                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <div>
                        <h2 class="text-xs font-extrabold text-slate-800">
                            Modul Pembelajaran
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Pelajari modul sesuai urutan.
                        </p>
                    </div>

                    <div class="space-y-2.5">
                        @foreach ($daftarModul as $item)
                            @php
                                $isCurrent  = (int) $item->id === (int) $selectedMateri->id;
                                $unlocked   = (bool) ($item->is_unlocked ?? false);
                                $completed  = (bool) ($item->is_completed ?? false);
                                $itemMedia  = $item->media_resolved ?? [];
                                $jmlItemSub = (!empty($itemMedia['video_embed']) || !empty($itemMedia['video_direct']) ? 1 : 0)
                                            + (!empty($itemMedia['file_url']) ? 1 : 0)
                                            + (!empty($item->konten ?? $item->isi_materi) ? 1 : 0);
                                $jmlItemSub = max(1, $jmlItemSub);
                            @endphp

                            @if ($unlocked)
                                <a href="{{ route('siswa.modul.show', $item->id) }}"
                                    class="block p-3.5 sm:p-4 rounded-xl border transition {{ $isCurrent ? 'border-blue-500 bg-[#F0F7FF]' : ($completed ? 'border-emerald-200 bg-emerald-50/30 hover:bg-emerald-50/60' : 'border-slate-200 bg-white hover:border-blue-300') }}">
                                    <div class="flex items-start gap-3">
                                        <span class="w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center shrink-0 mt-0.5
                                            {{ $completed ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-700') }}">
                                            @if ($completed)
                                                <i class="fa-solid fa-check text-[10px]"></i>
                                            @else
                                                {{ $item->nomor_urut }}
                                            @endif
                                        </span>

                                        <div class="min-w-0 flex-1 space-y-1.5 sm:space-y-2">
                                            <div>
                                                <span class="text-[11px] font-medium text-slate-500 block">
                                                    Modul {{ $item->nomor_urut }}
                                                </span>
                                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-snug mt-0.5 break-words">
                                                    {{ $item->judul ?? $item->nama_materi }}
                                                </h3>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                                                <span><i class="fa-regular fa-clock mr-1"></i> 15 menit</span>
                                                <span><i class="fa-solid fa-book-open mr-1"></i> {{ $jmlItemSub }} materi</span>
                                            </div>

                                            <div>
                                                @if ($completed)
                                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">
                                                        Selesai Dipelajari
                                                    </span>
                                                @elseif ($isCurrent)
                                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-700 text-[10px] font-bold">
                                                        Pelajari Materi
                                                    </span>
                                                @else
                                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">
                                                        Terbuka
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            @else
                                <div role="button" tabindex="0"
                                    onclick="tampilkanNotifMateriAwal('Selesaikan materi awal dulu sebelum melanjutkan ke modul berikutnya!')"
                                    class="p-3.5 sm:p-4 rounded-xl border border-slate-200 bg-slate-50 opacity-75 cursor-not-allowed hover:border-amber-300 transition">
                                    <div class="flex items-start gap-3">
                                        <span class="w-6 h-6 rounded-full bg-slate-300 text-slate-600 text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">
                                            <i class="fa-solid fa-lock"></i>
                                        </span>
                                        <div class="min-w-0 flex-1 space-y-1.5">
                                            <span class="text-[11px] font-medium text-slate-400 block">
                                                Modul {{ $item->nomor_urut }}
                                            </span>
                                            <h3 class="text-xs sm:text-sm font-bold text-slate-600 leading-snug break-words">
                                                {{ $item->judul ?? $item->nama_materi }}
                                            </h3>
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-600 text-[10px] font-bold">
                                                Terkunci
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </aside>

            <!-- ============================================================== -->
            <!-- KOLOM KANAN (8 Kolom): HEADER MODUL + DAFTAR MATERI + POST TEST -->
            <!-- ============================================================== -->
            <div class="lg:col-span-8 space-y-4 sm:space-y-5 min-w-0">

                <!-- KARTU 1: HEADER DETAIL MODUL -->
                <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-3.5 sm:space-y-4 shadow-2xs">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                MODUL {{ $nomorModul }}
                            </span>
                            <span id="badgeProgresHeader"
                                class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold {{ $isCompleted ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                                {{ $isCompleted ? '100% Selesai' : 'Progres: 0%' }}
                            </span>
                        </div>

                        <h2 class="text-base sm:text-xl font-extrabold text-slate-900 leading-snug break-words">
                            {{ $judulModul }}
                        </h2>
                    </div>

                    <!-- Info Pengembang / Guru Pengampu -->
                    <div class="flex items-center gap-2.5 text-xs text-slate-600">
                        <div class="w-6 h-6 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-[11px] font-bold shrink-0">
                            <i class="fa-solid fa-chalkboard-user"></i>
                        </div>
                        <span class="leading-snug">Disusun oleh <strong>{{ $namaGuru }}</strong> • {{ $namaSekolah }}</span>
                    </div>

                    <!-- Tombol Baca Detail Modul & Progress Bar -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                        <button type="button" onclick="toggleDetailModul()"
                            class="self-start px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer transition inline-flex items-center gap-1.5 shrink-0">
                            <i class="fa-solid fa-circle-info text-slate-500"></i>
                            <span id="labelBtnDetailModul">Baca detail modul</span>
                        </button>

                        <div class="flex items-center gap-2.5 w-full sm:flex-1 sm:max-w-xs sm:ml-auto">
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div id="barProgresModul"
                                    class="h-full {{ $isCompleted ? 'bg-emerald-500' : 'bg-blue-600' }} rounded-full transition-all duration-300"
                                    style="width: {{ $isCompleted ? '100%' : '0%' }}"></div>
                            </div>
                            <span id="persenProgresModulText" class="text-[11px] font-bold text-slate-600 shrink-0">
                                {{ $isCompleted ? '100%' : '0%' }}
                            </span>
                        </div>
                    </div>

                    <!-- Box Detail Modul (Bisa dibuka/tutup) -->
                    <div id="boxDetailModul" class="hidden p-3.5 sm:p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-1.5 leading-relaxed">
                        <p class="font-bold text-slate-800">Deskripsi &amp; Tujuan Pembelajaran Modul:</p>
                        <p>{{ $tujuanRaw !== '' ? $tujuanRaw : 'Modul ini memuat rangkaian materi pembelajaran interaktif untuk membantu siswa memahami konsep secara bertahap sebelum mengerjakan latihan evaluasi.' }}</p>
                    </div>
                </section>

                <!-- KARTU 2: DAFTAR MATERI (ACCORDION INTERAKTIF) & POST TEST -->
                <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 space-y-5 sm:space-y-6 shadow-2xs">

                    <!-- Daftar Materi -->
                    <div class="space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h3 class="text-sm font-extrabold text-slate-900">
                                Daftar Materi
                            </h3>
                            <span class="text-[11px] text-slate-500 font-medium">
                                Klik materi di bawah untuk membuka video &amp; bahan ajar
                            </span>
                        </div>

                        <div class="space-y-3">
                            @foreach ($subMateriList as $sIdx => $sub)
                                @php
                                    $isFirstOpen = ($sIdx === 0);
                                    $isAwal      = ($sIdx === 0);
                                    $isLockedSub = (!$isCompleted && !$isAwal);
                                @endphp
                                <div id="card-materi-{{ $sub['key'] }}"
                                    data-locked="{{ $isLockedSub ? 'true' : 'false' }}"
                                    class="rounded-xl border {{ $isLockedSub ? 'border-slate-200 bg-slate-50/80 opacity-80' : 'border-slate-200 bg-white' }} overflow-hidden transition">
                                    <!-- Header Accordion Materi -->
                                    <button type="button" onclick="handleKlikSubMateri('{{ $sub['key'] }}', 'panel-materi-{{ $sub['key'] }}', 'chevron-{{ $sub['key'] }}')"
                                        class="w-full px-3.5 sm:px-4 py-3 sm:py-3.5 flex items-center justify-between gap-2.5 sm:gap-3 text-left hover:bg-slate-50 transition cursor-pointer">
                                        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                                            <span id="check-icon-{{ $sub['key'] }}"
                                                class="w-6 h-6 rounded-full flex items-center justify-center text-xs shrink-0 transition
                                                {{ $isCompleted ? 'bg-emerald-500 text-white' : ($isLockedSub ? 'bg-slate-200 text-slate-500' : 'bg-slate-300 text-white') }}">
                                                <i class="fa-solid {{ $isLockedSub ? 'fa-lock' : 'fa-check' }} text-[10px]"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <span class="text-xs sm:text-sm font-bold text-slate-800 block truncate">
                                                    {{ $sub['judul'] }}
                                                </span>
                                                <span class="text-[11px] text-slate-400">
                                                    {{ $sub['jenis'] }}
                                                    @if ($isAwal && !$isCompleted)
                                                        <span class="text-blue-600 font-semibold">• Materi Awal (Wajib)</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 shrink-0">
                                            @if ($isLockedSub)
                                                <span id="badge-lock-{{ $sub['key'] }}"
                                                    class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 text-[10px] font-bold">
                                                    Terkunci
                                                </span>
                                            @endif
                                            <i id="chevron-{{ $sub['key'] }}"
                                                class="fa-solid fa-chevron-down text-xs text-slate-500 transition-transform duration-200 {{ $isFirstOpen ? 'rotate-180' : '' }} {{ $isLockedSub ? 'hidden' : '' }}"></i>
                                        </div>
                                    </button>

                                    <!-- Konten Accordion Materi -->
                                    <div id="panel-materi-{{ $sub['key'] }}"
                                        class="{{ $isFirstOpen ? '' : 'hidden' }} px-3.5 sm:px-4 pb-4 pt-2.5 border-t border-slate-100 bg-slate-50/50 space-y-3">

                                        @if ($sub['key'] === 'video')
                                            @if (!$isCompleted)
                                                <div id="infoWajibVideo"
                                                    class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-[11px] sm:text-xs font-medium flex items-start sm:items-center gap-2">
                                                    <i class="fa-solid fa-circle-play text-blue-600 shrink-0 mt-0.5 sm:mt-0"></i>
                                                    <span class="leading-relaxed">Tonton video materi awal ini <strong>sampai selesai (tidak dapat di-skip maju)</strong> untuk membuka materi lainnya.</span>
                                                </div>
                                            @endif
                                            @if ($embedUrl !== '')
                                                @php
                                                    $ytParams = [];
                                                    if (!str_contains($embedUrl, 'enablejsapi=')) $ytParams[] = 'enablejsapi=1';
                                                    if (!str_contains($embedUrl, 'rel=')) $ytParams[] = 'rel=0';
                                                    if (!$isCompleted && !str_contains($embedUrl, 'disablekb=')) $ytParams[] = 'disablekb=1';
                                                    $ytSrc = $embedUrl . (count($ytParams) ? (str_contains($embedUrl, '?') ? '&' : '?') . implode('&', $ytParams) : '');
                                                @endphp
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[11px] font-bold text-slate-600 truncate">
                                                        <i class="fa-brands fa-youtube text-rose-600 mr-1"></i> Pemutar Video
                                                    </span>
                                                    <button type="button" onclick="bukaLayarPenuh('boxVideoModul')"
                                                        class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold cursor-pointer shrink-0">
                                                        <i class="fa-solid fa-expand mr-1"></i> Layar Penuh
                                                    </button>
                                                </div>
                                                <div id="boxVideoModul" class="w-full aspect-video rounded-xl overflow-hidden bg-black border border-slate-300">
                                                    <iframe id="ytPlayerIframe" src="{{ $ytSrc }}" title="Video Pembelajaran"
                                                        class="w-full h-full border-0"
                                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                                                        allowfullscreen></iframe>
                                                </div>
                                            @elseif ($videoDirect !== '')
                                                <video id="directVideoPlayer" controls playsinline
                                                    @if (!$isCompleted) controlsList="nodownload noplaybackrate" disablePictureInPicture @endif
                                                    class="w-full max-h-[460px] rounded-xl border border-slate-300 bg-black">
                                                    <source src="{{ $videoDirect }}">
                                                    Browser Anda tidak mendukung pemutar video.
                                                </video>
                                            @endif
                                        @endif

                                        @if ($sub['key'] === 'dokumen')
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-[11px] font-bold text-slate-700 truncate max-w-[200px] sm:max-w-none">
                                                    <i class="fa-solid fa-file-pdf text-rose-600 mr-1"></i> {{ $docName }}
                                                </span>
                                                <div class="flex items-center gap-2">
                                                    @if ($isPdf || $isImage)
                                                        <button type="button" onclick="bukaLayarPenuh('boxDokumenModul')"
                                                            class="px-2.5 py-1 rounded-lg bg-slate-700 hover:bg-slate-800 text-white text-[11px] font-bold cursor-pointer">
                                                            <i class="fa-solid fa-expand mr-1"></i> Layar Penuh
                                                        </button>
                                                    @endif
                                                    <a href="{{ $docUrl }}" download="{{ $docName }}"
                                                        class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold">
                                                        <i class="fa-solid fa-download mr-1"></i> Unduh
                                                    </a>
                                                </div>
                                            </div>

                                            @if ($isImage)
                                                <div id="boxDokumenModul" class="bg-white p-2 rounded-xl border border-slate-200 flex justify-center">
                                                    <img src="{{ $docUrl }}" alt="Lampiran Materi" class="max-h-[460px] w-auto object-contain rounded">
                                                </div>
                                            @elseif ($isPdf)
                                                <div id="boxDokumenModul" class="w-full h-[420px] sm:h-[540px] rounded-xl overflow-y-auto border border-slate-300 bg-slate-200 p-2.5 sm:p-3 space-y-3">
                                                    <div id="pdfLoadingStatus" class="py-12 text-center text-xs text-slate-600 space-y-2">
                                                        <i class="fa-solid fa-spinner fa-spin text-xl text-blue-600"></i>
                                                        <p class="font-semibold">Memuat halaman dokumen PDF...</p>
                                                    </div>
                                                    <div id="pdfCanvasContainer" class="flex flex-col items-center gap-3"></div>
                                                </div>
                                            @else
                                                <div class="p-4 rounded-xl bg-white border border-slate-200 text-center space-y-2">
                                                    <p class="text-xs text-slate-600">Dokumen format <strong>.{{ strtoupper($docExt) }}</strong> siap diunduh.</p>
                                                    <a href="{{ $docUrl }}" download="{{ $docName }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-bold">
                                                        <i class="fa-solid fa-download"></i> Unduh Dokumen
                                                    </a>
                                                </div>
                                            @endif
                                        @endif

                                        @if ($sub['key'] === 'ringkasan')
                                            <div class="p-3.5 sm:p-4 rounded-xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line break-words">{{ $kontenTeks !== '' ? $kontenTeks : ($tujuanRaw !== '' ? $tujuanRaw : 'Silakan pelajari bahan ajar dan video pada modul ini dengan saksama.') }}</div>
                                        @endif

                                        @if (!$isCompleted)
                                            <div class="flex justify-end pt-1">
                                                @if ($sub['key'] === 'video')
                                                    <button type="button" id="btnSelesaiSub-video" disabled
                                                        onclick="handleKlikBtnVideo(this)"
                                                        class="w-full sm:w-auto px-3.5 py-2 rounded-lg bg-slate-200 text-slate-500 border border-slate-300 text-[11px] font-bold transition cursor-not-allowed inline-flex items-center justify-center gap-1.5">
                                                        <i class="fa-solid fa-lock"></i>
                                                        <span id="labelBtnVideo">Tonton Video Sampai Selesai (0%)</span>
                                                    </button>
                                                @else
                                                    <button type="button" id="btnSelesaiSub-{{ $sub['key'] }}"
                                                        onclick="tandaiSubMateriSelesai('{{ $sub['key'] }}', this)"
                                                        class="w-full sm:w-auto px-3.5 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 text-[11px] font-bold transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                                                        <i class="fa-solid fa-check"></i> Tandai Bagian Ini Sudah Dibaca
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Post Test / Evaluasi Pemahaman Modul -->
                    <div class="pt-2 space-y-3">
                        <h3 class="text-sm font-extrabold text-slate-900">
                            Post Test &amp; Konfirmasi Pemahaman
                        </h3>

                        <div id="cardPostTest" onclick="handleKlikPostTestCard(event)"
                            class="rounded-xl border border-slate-200 overflow-hidden bg-white">
                            <div class="p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-start sm:items-center gap-3 min-w-0">
                                    <span id="iconPostTest"
                                        class="w-7 h-7 rounded-full flex items-center justify-center text-xs shrink-0 mt-0.5 sm:mt-0
                                        {{ $isCompleted ? 'bg-emerald-500 text-white' : 'bg-slate-300 text-white' }}">
                                        <i class="fa-solid fa-check text-[11px]"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <h4 class="text-xs sm:text-sm font-bold text-slate-800 leading-snug">
                                            Selesaikan Modul &amp; Lanjut Tahap Berikutnya
                                        </h4>
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            Evaluasi pemahaman modul dan buka kunci modul/tugas berikutnya
                                        </p>
                                    </div>
                                </div>

                                @if ($isCompleted)
                                    @if (!empty($postTest) && Route::has('siswa.posttest.show'))
                                        <a href="{{ route('siswa.posttest.show', $selectedMateri->id) }}"
                                            class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shrink-0 transition">
                                            <i class="fa-solid fa-circle-question"></i>
                                            <span>{{ !empty($postTestHasil) ? 'Hasil Post-Test (' . number_format((float) $postTestHasil->nilai, 0) . ')' : 'Kerjakan Post-Test' }}</span>
                                        </a>
                                    @else
                                        <a href="{{ route('siswa.dashboard') }}"
                                            class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shrink-0 transition">
                                            <span>Selesai</span>
                                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                        </a>
                                    @endif
                                @else
                                    <form id="formSelesaiModul" action="{{ route('siswa.materi.selesai', $selectedMateri->id) }}" method="POST"
                                        onsubmit="return validasiSubmitSelesaiModul(event)" class="w-full sm:w-auto shrink-0">
                                        @csrf
                                        <button type="submit" id="btnSelesaiPostTest" disabled
                                            class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-lg bg-slate-200 text-slate-500 text-xs font-bold cursor-not-allowed inline-flex items-center justify-center gap-1.5 transition">
                                            <span id="labelBtnPostTest">Terkunci (0%)</span>
                                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <!-- Strip Kunci Bawah -->
                            <div id="stripKunciPostTest"
                                class="px-3.5 sm:px-4 py-2.5 {{ $isCompleted ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200/80 text-slate-600' }} text-[11px] font-medium flex items-start sm:items-center gap-2">
                                @if ($isCompleted)
                                    <i class="fa-solid fa-circle-check text-emerald-600 shrink-0 mt-0.5 sm:mt-0"></i>
                                    <span>Modul telah selesai 100%. Anda dapat melanjutkan ke modul berikutnya atau mengerjakan tugas kelas.</span>
                                @else
                                    <i class="fa-solid fa-lock text-slate-600 shrink-0 mt-0.5 sm:mt-0"></i>
                                    <span id="teksKunciPostTest">Selesaikan materi awal terlebih dahulu, lalu pelajari dan tandai semua materi di atas selesai.</span>
                                @endif
                            </div>
                        </div>
                    </div>

                </section>

            </div>
        </div>
    </main>

    <footer class="py-4 px-4 text-center text-xs text-slate-500 border-t border-slate-200 bg-white mt-auto">
        &copy; {{ date('Y') }} Portal E-Learning - {{ $namaSekolah }}. All rights reserved.
    </footer>

    <script>
        const sudahSelesaiAwal = {{ $isCompleted ? 'true' : 'false' }};
        const daftarKeyMateri  = @json(array_column($subMateriList, 'key'));
        const materiAwalKey    = @json($materiAwalKey);
        const isVideoAwal      = {{ $isVideoAwal ? 'true' : 'false' }};
        const materiTerbacaSet = new Set(sudahSelesaiAwal ? daftarKeyMateri : []);
        let materiAwalSelesai  = sudahSelesaiAwal;
        let toastTimeoutId     = null;

        function tampilkanNotifMateriAwal(pesan, tipe = 'warning') {
            const toast = document.getElementById('toastMateriNotif');
            const box   = document.getElementById('toastMateriBox');
            const icon  = document.getElementById('toastMateriIcon');
            const text  = document.getElementById('toastMateriText');
            if (!toast || !box || !icon || !text) return;

            text.textContent = pesan || 'Selesaikan materi awal dulu!';

            if (tipe === 'success') {
                box.className = 'p-3.5 rounded-xl border shadow-lg text-xs font-semibold flex items-start gap-2.5 bg-emerald-50 border-emerald-300 text-emerald-900';
                icon.className = 'fa-solid fa-circle-check text-emerald-600 text-sm mt-0.5 shrink-0';
            } else if (tipe === 'error') {
                box.className = 'p-3.5 rounded-xl border shadow-lg text-xs font-semibold flex items-start gap-2.5 bg-rose-50 border-rose-300 text-rose-900';
                icon.className = 'fa-solid fa-triangle-exclamation text-rose-600 text-sm mt-0.5 shrink-0';
            } else {
                box.className = 'p-3.5 rounded-xl border shadow-lg text-xs font-semibold flex items-start gap-2.5 bg-amber-50 border-amber-300 text-amber-900';
                icon.className = 'fa-solid fa-lock text-amber-600 text-sm mt-0.5 shrink-0';
            }

            toast.classList.remove('hidden');
            requestAnimationFrame(() => {
                toast.classList.remove('-translate-y-2', 'opacity-0');
                toast.classList.add('translate-y-0', 'opacity-100');
            });

            if (toastTimeoutId) clearTimeout(toastTimeoutId);
            toastTimeoutId = setTimeout(tutupNotifMateri, 4000);
        }

        function tutupNotifMateri() {
            const toast = document.getElementById('toastMateriNotif');
            if (!toast) return;
            toast.classList.add('-translate-y-2', 'opacity-0');
            toast.classList.remove('translate-y-0', 'opacity-100');
            setTimeout(() => toast.classList.add('hidden'), 300);
        }

        function sorotMateriAwal() {
            if (!materiAwalKey) return;
            const cardAwal = document.getElementById('card-materi-' + materiAwalKey);
            const panelAwal = document.getElementById('panel-materi-' + materiAwalKey);
            const chevronAwal = document.getElementById('chevron-' + materiAwalKey);
            if (panelAwal && panelAwal.classList.contains('hidden')) {
                panelAwal.classList.remove('hidden');
                if (chevronAwal) chevronAwal.classList.add('rotate-180');
            }
            if (cardAwal) {
                cardAwal.scrollIntoView({ behavior: 'smooth', block: 'center' });
                cardAwal.classList.add('ring-2', 'ring-amber-400');
                setTimeout(() => cardAwal.classList.remove('ring-2', 'ring-amber-400'), 1800);
            }
        }

        function toggleDetailModul() {
            const box = document.getElementById('boxDetailModul');
            const label = document.getElementById('labelBtnDetailModul');
            if (!box) return;
            box.classList.toggle('hidden');
            label.textContent = box.classList.contains('hidden') ? 'Baca detail modul' : 'Tutup detail modul';
        }

        function toggleAccordionMateri(panelId, chevronId) {
            const panel = document.getElementById(panelId);
            const chevron = document.getElementById(chevronId);
            if (!panel) return;
            panel.classList.toggle('hidden');
            if (chevron) {
                chevron.classList.toggle('rotate-180');
            }
        }

        function handleKlikSubMateri(key, panelId, chevronId) {
            const card = document.getElementById('card-materi-' + key);
            if (card && card.dataset.locked === 'true' && !materiAwalSelesai) {
                tampilkanNotifMateriAwal('Selesaikan materi awal dulu sebelum membuka materi lainnya!', 'warning');
                sorotMateriAwal();
                return;
            }
            toggleAccordionMateri(panelId, chevronId);
        }

        function bukaKunciSubMateriLainnya() {
            materiAwalSelesai = true;
            daftarKeyMateri.forEach((k, idx) => {
                if (idx === 0) return;
                const card = document.getElementById('card-materi-' + k);
                const checkIcon = document.getElementById('check-icon-' + k);
                const badgeLock = document.getElementById('badge-lock-' + k);
                const chevron = document.getElementById('chevron-' + k);

                if (card) {
                    card.dataset.locked = 'false';
                    card.classList.remove('bg-slate-50/80', 'opacity-80');
                    card.classList.add('bg-white');
                }
                if (badgeLock) badgeLock.remove();
                if (chevron) chevron.classList.remove('hidden');
                if (checkIcon && !materiTerbacaSet.has(k)) {
                    checkIcon.classList.remove('bg-slate-200', 'text-slate-500');
                    checkIcon.classList.add('bg-slate-300', 'text-white');
                    checkIcon.innerHTML = '<i class="fa-solid fa-check text-[10px]"></i>';
                }
            });
        }

        function bukaLayarPenuh(elementId) {
            const el = document.getElementById(elementId);
            if (!el) return;
            if (el.requestFullscreen) {
                el.requestFullscreen();
            } else if (el.webkitRequestFullscreen) {
                el.webkitRequestFullscreen();
            } else if (el.msRequestFullscreen) {
                el.msRequestFullscreen();
            }
        }

        function bukaKunciPostTest() {
            const btn = document.getElementById('btnSelesaiPostTest');
            const label = document.getElementById('labelBtnPostTest');
            const strip = document.getElementById('stripKunciPostTest');
            const bar = document.getElementById('barProgresModul');
            const persenText = document.getElementById('persenProgresModulText');
            const badgeHeader = document.getElementById('badgeProgresHeader');

            if (bar) {
                bar.style.width = '100%';
                bar.classList.remove('bg-blue-600');
                bar.classList.add('bg-emerald-500');
            }
            if (persenText) persenText.textContent = '100%';
            if (badgeHeader) {
                badgeHeader.textContent = 'Siap Diselesaikan (100%)';
                badgeHeader.className = 'px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold bg-emerald-100 text-emerald-700';
            }

            if (btn) {
                btn.disabled = false;
                btn.className = 'w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer inline-flex items-center justify-center gap-1.5 transition shadow-xs';
            }
            if (label) {
                label.textContent = 'Konfirmasi Selesai';
            }
            if (strip) {
                strip.className = 'px-3.5 sm:px-4 py-2.5 bg-blue-50 text-blue-800 text-[11px] font-semibold flex items-start sm:items-center gap-2';
                strip.innerHTML = '<i class="fa-solid fa-lock-open text-blue-600 shrink-0 mt-0.5 sm:mt-0"></i> <span>Materi telah dipelajari 100%! Klik tombol <strong>Konfirmasi Selesai</strong> di atas untuk melanjutkan.</span>';
            }
        }

        function tandaiSubMateriSelesai(key, btnEl) {
            if (key !== materiAwalKey && !materiAwalSelesai) {
                tampilkanNotifMateriAwal('Selesaikan materi awal dulu!', 'warning');
                sorotMateriAwal();
                return;
            }

            const baruSelesaiAwal = (key === materiAwalKey && !materiAwalSelesai);
            materiTerbacaSet.add(key);

            const checkIcon = document.getElementById('check-icon-' + key);
            if (checkIcon) {
                checkIcon.classList.remove('bg-slate-300', 'bg-slate-200', 'text-slate-500');
                checkIcon.classList.add('bg-emerald-500', 'text-white');
                checkIcon.innerHTML = '<i class="fa-solid fa-check text-[10px]"></i>';
            }
            if (btnEl) {
                btnEl.disabled = true;
                btnEl.className = 'w-full sm:w-auto px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-[11px] font-bold inline-flex items-center justify-center gap-1.5';
                btnEl.innerHTML = '<i class="fa-solid fa-circle-check"></i> Sudah Dipelajari';
            }

            if (baruSelesaiAwal) {
                bukaKunciSubMateriLainnya();
                const infoWajib = document.getElementById('infoWajibVideo');
                if (infoWajib) {
                    infoWajib.className = 'p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] sm:text-xs font-medium flex items-start sm:items-center gap-2';
                    infoWajib.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-600 shrink-0 mt-0.5 sm:mt-0"></i> <span>Video materi awal selesai! Materi lainnya sekarang sudah terbuka.</span>';
                }
                if (daftarKeyMateri.length > 1) {
                    tampilkanNotifMateriAwal('Materi awal selesai! Materi berikutnya sekarang sudah terbuka.', 'success');
                }
            }

            const persen = Math.round((materiTerbacaSet.size / daftarKeyMateri.length) * 100);
            const bar = document.getElementById('barProgresModul');
            const persenText = document.getElementById('persenProgresModulText');
            const badgeHeader = document.getElementById('badgeProgresHeader');
            const labelBtnPost = document.getElementById('labelBtnPostTest');

            if (bar) bar.style.width = persen + '%';
            if (persenText) persenText.textContent = persen + '%';
            if (badgeHeader && persen < 100) badgeHeader.textContent = 'Progres: ' + persen + '%';
            if (labelBtnPost && persen < 100) labelBtnPost.textContent = `Terkunci (${persen}%)`;

            if (materiTerbacaSet.size >= daftarKeyMateri.length) {
                bukaKunciPostTest();
            }
        }

        function handleKlikPostTestCard(event) {
            if (sudahSelesaiAwal) return;
            const btn = document.getElementById('btnSelesaiPostTest');
            if (btn && btn.disabled) {
                if (!materiAwalSelesai) {
                    tampilkanNotifMateriAwal('Selesaikan materi awal dulu sebelum melanjutkan ke halaman selanjutnya!', 'warning');
                    sorotMateriAwal();
                } else if (materiTerbacaSet.size < daftarKeyMateri.length) {
                    tampilkanNotifMateriAwal('Selesaikan semua materi di atas terlebih dahulu!', 'warning');
                }
            }
        }

        function validasiSubmitSelesaiModul(event) {
            if (sudahSelesaiAwal) return true;
            if (!materiAwalSelesai) {
                event.preventDefault();
                tampilkanNotifMateriAwal('Selesaikan materi awal dulu sebelum melanjutkan ke halaman selanjutnya!', 'warning');
                sorotMateriAwal();
                return false;
            }
            if (materiTerbacaSet.size < daftarKeyMateri.length) {
                event.preventDefault();
                tampilkanNotifMateriAwal('Selesaikan semua materi di atas terlebih dahulu!', 'warning');
                return false;
            }
            return true;
        }

        function handleKlikBtnVideo(btnEl) {
            if (btnEl && btnEl.dataset.ready === 'true') {
                tandaiSubMateriSelesai('video', btnEl);
            } else {
                tampilkanNotifMateriAwal('Selesaikan menonton video materi awal terlebih dahulu (tidak dapat di-skip)!', 'warning');
            }
        }

        // Format detik ke mm:ss
        function formatWaktuVideo(detik) {
            const s = Math.max(0, Math.floor(detik || 0));
            const m = Math.floor(s / 60);
            const r = s % 60;
            return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
        }

        // ==============================================================
        // PELACAKAN ANTI-SKIP VIDEO (YOUTUBE IFRAME API & VIDEO LANGSUNG)
        // Wajib tonton sampai selesai; jika di-skip maju otomatis ditarik balik
        // ==============================================================
        (function () {
            if (sudahSelesaiAwal || !isVideoAwal) return;

            const btnVideo    = document.getElementById('btnSelesaiSub-video');
            const labelVideo  = document.getElementById('labelBtnVideo');
            const ytIframe    = document.getElementById('ytPlayerIframe');
            const directVideo = document.getElementById('directVideoPlayer');

            let maxWatchedTime = 0;
            let videoDuration  = 0;
            let checkTimer     = null;
            let lastWarnAt     = 0;

            function ingatkanJanganSkip() {
                const now = Date.now();
                if (now - lastWarnAt > 3000) {
                    lastWarnAt = now;
                    tampilkanNotifMateriAwal('Video tidak dapat dipercepat atau di-skip maju. Tonton sampai selesai!', 'warning');
                }
            }

            function updateProgressLabel(currentTime, duration) {
                if (materiTerbacaSet.has('video') || !labelVideo) return;
                if (duration > 0) {
                    const persen = Math.min(100, Math.floor((maxWatchedTime / duration) * 100));
                    labelVideo.textContent = `Menonton (${formatWaktuVideo(maxWatchedTime)} / ${formatWaktuVideo(duration)} • ${persen}%)`;
                } else {
                    labelVideo.textContent = `Menonton Video (${formatWaktuVideo(maxWatchedTime)})`;
                }
            }

            function selesaikanVideoOtomatis() {
                if (checkTimer) {
                    clearInterval(checkTimer);
                    checkTimer = null;
                }
                if (!materiTerbacaSet.has('video')) {
                    tandaiSubMateriSelesai('video', btnVideo);
                }
            }

            // 1. VIDEO LANGSUNG (MP4 / WEBM)
            if (directVideo) {
                directVideo.addEventListener('loadedmetadata', () => {
                    if (directVideo.duration && isFinite(directVideo.duration)) {
                        videoDuration = directVideo.duration;
                        updateProgressLabel(0, videoDuration);
                    }
                });

                directVideo.addEventListener('timeupdate', () => {
                    if (materiTerbacaSet.has('video')) return;
                    const curr = directVideo.currentTime || 0;
                    if (curr > maxWatchedTime + 2.0) {
                        directVideo.currentTime = maxWatchedTime;
                        ingatkanJanganSkip();
                        return;
                    }
                    if (curr > maxWatchedTime) maxWatchedTime = curr;
                    if (videoDuration > 0) {
                        updateProgressLabel(curr, videoDuration);
                        if (maxWatchedTime >= videoDuration * 0.98) {
                            selesaikanVideoOtomatis();
                        }
                    }
                });

                directVideo.addEventListener('seeking', () => {
                    if (materiTerbacaSet.has('video')) return;
                    if (directVideo.currentTime > maxWatchedTime + 1.5) {
                        directVideo.currentTime = maxWatchedTime;
                        ingatkanJanganSkip();
                    }
                });

                directVideo.addEventListener('ended', selesaikanVideoOtomatis);
            }

            // 2. YOUTUBE IFRAME API (ANTI-SKIP MAJU & WAJIB SAMPAI SELESAI)
            if (ytIframe) {
                let ytPlayer = null;
                let ytApiReady = false;

                function mulaiMonitorYT() {
                    if (checkTimer || !ytPlayer || materiTerbacaSet.has('video')) return;
                    checkTimer = setInterval(() => {
                        if (!ytPlayer || typeof ytPlayer.getCurrentTime !== 'function' || materiTerbacaSet.has('video')) {
                            clearInterval(checkTimer);
                            checkTimer = null;
                            return;
                        }

                        const curr = ytPlayer.getCurrentTime() || 0;
                        const dur  = ytPlayer.getDuration() || 0;
                        if (dur > 0) videoDuration = dur;

                        // Jika melompat maju lebih dari 2.5 detik dari posisi terjauh -> tarik balik!
                        if (curr > maxWatchedTime + 2.5) {
                            ytPlayer.seekTo(maxWatchedTime, true);
                            ingatkanJanganSkip();
                            return;
                        }

                        if (curr > maxWatchedTime) maxWatchedTime = curr;
                        updateProgressLabel(curr, videoDuration);

                        // Selesai otomatis saat menonton >= 98% durasi
                        if (videoDuration > 0 && maxWatchedTime >= videoDuration * 0.98) {
                            selesaikanVideoOtomatis();
                        }
                    }, 500);
                }

                window.onYouTubeIframeAPIReady = function () {
                    ytPlayer = new YT.Player('ytPlayerIframe', {
                        events: {
                            onReady: function (event) {
                                ytApiReady = true;
                                const dur = event.target.getDuration ? event.target.getDuration() : 0;
                                if (dur > 0) {
                                    videoDuration = dur;
                                    updateProgressLabel(0, videoDuration);
                                }
                            },
                            onStateChange: function (event) {
                                if (event.data === YT.PlayerState.PLAYING) {
                                    const dur = event.target.getDuration ? event.target.getDuration() : 0;
                                    if (dur > 0) videoDuration = dur;
                                    mulaiMonitorYT();
                                } else if (event.data === YT.PlayerState.ENDED) {
                                    if (videoDuration > 0 && maxWatchedTime < videoDuration * 0.9) {
                                        // Cegah trik langsung geser ke detik terakhir
                                        ytPlayer.seekTo(maxWatchedTime, true);
                                        ytPlayer.playVideo();
                                        ingatkanJanganSkip();
                                    } else {
                                        selesaikanVideoOtomatis();
                                    }
                                }
                            }
                        }
                    });
                };

                const ytScript = document.createElement('script');
                ytScript.src = 'https://www.youtube.com/iframe_api';
                document.head.appendChild(ytScript);
            }
        })();
    </script>

    @if ($isPdf && $docUrl !== '')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
        <script>
            (async function renderPdfPages() {
                const url = @json($docUrl);
                const container = document.getElementById('pdfCanvasContainer');
                const statusEl = document.getElementById('pdfLoadingStatus');

                if (!container || typeof pdfjsLib === 'undefined') return;

                pdfjsLib.GlobalWorkerOptions.workerSrc =
                    'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

                try {
                    const pdf = await pdfjsLib.getDocument({
                        url: url,
                        withCredentials: true
                    }).promise;
                    if (statusEl) statusEl.remove();

                    for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
                        const page = await pdf.getPage(pageNum);
                        const viewport = page.getViewport({ scale: 1.4 });

                        const canvas = document.createElement('canvas');
                        const context = canvas.getContext('2d');
                        canvas.height = viewport.height;
                        canvas.width = viewport.width;
                        canvas.className = 'max-w-full h-auto rounded-lg shadow bg-white';

                        container.appendChild(canvas);
                        await page.render({ canvasContext: context, viewport: viewport }).promise;
                    }
                } catch (err) {
                    if (statusEl) {
                        statusEl.innerHTML = `
                            <i class="fa-solid fa-triangle-exclamation text-2xl text-rose-500"></i>
                            <p class="font-bold text-slate-700">Gagal memuat berkas PDF (${err.message}).</p>
                            <a href="${url}" download="{{ $docName }}" class="inline-block mt-2 px-4 py-2 rounded-lg bg-rose-600 text-white text-xs font-bold">
                                Unduh PDF
                            </a>
                        `;
                    }
                }
            })();
        </script>
    @endif
    @include('partials.siswa-panduan-modal', [
        'guideKey'   => 'modul',
        'guideTitle' => 'Cara Mengerjakan Modul Pembelajaran',
        'guideSteps' => [
            ['icon' => 'fa-book-open', 'title' => '1. Pelajari Semua Sub-Materi', 'desc' => 'Buka video pembelajaran (tonton hingga selesai tanpa di-skip), dokumen PDF, atau ringkasan materi lalu klik tombol selesai pada setiap bagian.'],
            ['icon' => 'fa-lock-open', 'title' => '2. Klik Konfirmasi Selesai', 'desc' => 'Setelah progres mencapai 100%, klik tombol "Konfirmasi Selesai" untuk membuka kunci modul berikutnya.'],
            ['icon' => 'fa-circle-question', 'title' => '3. Lanjut ke Post-Test', 'desc' => 'Jika guru menyediakan Post-Test untuk modul ini, tombol "Kerjakan Post-Test" akan muncul setelah modul selesai.'],
        ],
    ])

    @include('layouts.siswa-navbar')
</body>

</html>