<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar LKPD &amp; Tugas — Portal E-Learning</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>

@php
    $namaSiswa = $siswa->nama_siswa ?? $siswa->nama ?? $siswa->nama_lengkap ?? $siswa->name ?? 'Siswa';
    $namaKelas = $siswa->kelas->nama_kelas ?? 'Kelas Aktif';
    $dashUrl   = Route::has('siswa.dashboard') ? route('siswa.dashboard') : url('/siswa/dashboard');
@endphp

<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased overflow-x-hidden pb-24">

    <!-- TOP BAR (RAPI 1 BARIS DI HP & DESKTOP) -->
    <header class="bg-white border-b border-slate-200 px-3 sm:px-6 py-2.5 sm:py-3 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto flex items-center justify-between gap-2 sm:gap-3">
            <!-- Kiri: Tombol Kembali & Judul -->
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <a href="{{ $dashUrl }}"
                    class="w-9 h-9 sm:w-auto sm:h-auto sm:px-3 sm:py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition inline-flex items-center justify-center gap-2 shrink-0"
                    title="Kembali ke Dashboard">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span class="hidden sm:inline">Dashboard</span>
                </a>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span class="text-xs sm:text-sm font-extrabold text-slate-800 whitespace-nowrap truncate">
                    LKPD &amp; Tugas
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

                <div class="flex items-center gap-1.5 sm:gap-2 text-xs bg-slate-50 border border-slate-200 px-2.5 sm:px-3 py-1.5 rounded-xl max-w-[115px] sm:max-w-[200px] md:max-w-none">
                    <i class="fa-solid fa-user-graduate text-blue-600 shrink-0"></i>
                    <span class="font-bold text-slate-800 truncate">{{ $namaSiswa }}</span>
                    <span class="hidden md:inline text-slate-400 shrink-0">({{ $namaKelas }})</span>
                </div>
            </div>
        </div>
    </header>

    <!-- KONTEN -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-3.5 sm:px-6 py-4 sm:py-8 space-y-4 sm:space-y-6">

        <!-- Banner Ringkas -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider mb-2">
                    <i class="fa-solid fa-file-pen"></i> Lembar Kerja Peserta Didik
                </span>
                <h1 class="text-lg sm:text-2xl font-extrabold text-slate-900 leading-tight">Daftar LKPD &amp; Penugasan</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">
                    Pilih LKPD yang tersedia untuk membaca petunjuk aktivitas dan mengirimkan hasil pekerjaan Anda.
                </p>
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2.5 sm:gap-3 shrink-0">
                <div class="px-4 py-2.5 rounded-xl bg-blue-50 border border-blue-100 text-center min-w-[96px]">
                    <span class="text-[10px] sm:text-[11px] font-bold text-blue-600 block">Total LKPD</span>
                    <span class="text-lg font-extrabold text-slate-900">{{ $lkpds->count() }}</span>
                </div>
                <div class="px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-100 text-center min-w-[96px]">
                    <span class="text-[10px] sm:text-[11px] font-bold text-emerald-600 block">Terkumpul</span>
                    <span class="text-lg font-extrabold text-slate-900">
                        {{ collect($pengumpulanMap)->where('status', 'terkumpul')->count() }}
                    </span>
                </div>
            </div>
        </div>

        @if (session('success'))
            <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Grid Kartu LKPD -->
        @if ($lkpds->isEmpty())
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-8 sm:p-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <i class="fa-regular fa-folder-open text-xl"></i>
                </div>
                <h2 class="text-sm font-extrabold text-slate-800">Belum Ada LKPD Aktif</h2>
                <p class="text-xs text-slate-500 mt-1">Guru belum membagikan LKPD atau tugas baru untuk kelas Anda.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                @foreach ($lkpds as $item)
                    @php
                        $sub        = $pengumpulanMap[$item->id] ?? null;
                        $status     = $sub->status ?? 'belum';
                        $nilai      = $sub->nilai ?? null;
                        $mapelName  = $item->mapel->nama_mapel ?? 'Mata Pelajaran';
                        $deadline   = !empty($item->deadline)
                            ? \Carbon\Carbon::parse($item->deadline)->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
                            : 'Tanpa Batas Waktu';
                        $butirArr   = is_array($item->butir_lkpd)
                            ? $item->butir_lkpd
                            : (json_decode((string) ($item->butir_lkpd ?? '[]'), true) ?: []);
                    @endphp

                    <article class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col justify-between gap-4 hover:border-blue-300 transition">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] sm:text-[11px] font-bold">
                                    {{ $mapelName }}
                                </span>

                                @if ($nilai !== null)
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] sm:text-[11px] font-extrabold shrink-0">
                                        Nilai: {{ $nilai }}
                                    </span>
                                @elseif ($status === 'terkumpul')
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] sm:text-[11px] font-bold shrink-0">
                                        <i class="fa-solid fa-check mr-1"></i> Terkumpul
                                    </span>
                                @elseif ($status === 'draft')
                                    <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] sm:text-[11px] font-bold shrink-0">
                                        Draf Tersimpan
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-[10px] sm:text-[11px] font-bold shrink-0">
                                        Belum Dikerjakan
                                    </span>
                                @endif
                            </div>

                            <div>
                                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 leading-snug">
                                    {{ $item->judul }}
                                </h2>
                                <p class="text-xs text-slate-500 line-clamp-2 mt-1">
                                    {{ $item->petunjuk ?? $item->deskripsi ?? 'Kerjakan aktivitas LKPD sesuai instruksi guru.' }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 pt-1">
                                <span><i class="fa-regular fa-clock text-amber-500 mr-1"></i> {{ $deadline }}</span>
                                <span><i class="fa-solid fa-list-check text-blue-500 mr-1"></i> {{ count($butirArr) }} Aktivitas</span>
                                <span><i class="fa-solid fa-star text-amber-400 mr-1"></i> Maks {{ $item->skor_maksimal ?? 100 }}</span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <span class="text-[10px] sm:text-[11px] text-slate-400 truncate">
                                {{ !empty($sub?->updated_at) ? 'Diperbarui ' . \Carbon\Carbon::parse($sub->updated_at)->diffForHumans() : 'Siap dikerjakan' }}
                            </span>

                            <a href="{{ route('siswa.lkpd.show', $item->id) }}"
                                class="px-3.5 sm:px-4 py-2 rounded-xl {{ $status === 'terkumpul' ? 'bg-slate-900 hover:bg-slate-800' : 'bg-blue-600 hover:bg-blue-700' }} text-white text-xs font-bold inline-flex items-center gap-1.5 transition shrink-0">
                                <span>{{ $status === 'terkumpul' ? 'Lihat / Perbarui' : 'Kerjakan' }}</span>
                                <i class="fa-solid fa-arrow-right text-[11px]"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </main>

    @include('partials.siswa-panduan-modal', [
        'guideKey'   => 'lkpd_index',
        'guideTitle' => 'Cara Mengerjakan Daftar LKPD & Tugas',
        'guideSteps' => [
            ['icon' => 'fa-list-check', 'title' => '1. Pilih LKPD Aktif', 'desc' => 'Perhatikan mata pelajaran, batas waktu (deadline), dan status pengerjaan pada kartu LKPD.'],
            ['icon' => 'fa-pen-to-square', 'title' => '2. Klik Kerjakan LKPD', 'desc' => 'Klik tombol "Kerjakan" untuk membaca petunjuk guru, mengisi aktivitas, dan mengunggah berkas tugas.'],
            ['icon' => 'fa-award', 'title' => '3. Pantau Nilai & Catatan Guru', 'desc' => 'Setelah dikumpulkan dan dinilai, skor serta catatan guru akan tampil langsung pada kartu LKPD.'],
        ],
    ])

    @include('layouts.siswa-navbar')
</body>
</html>