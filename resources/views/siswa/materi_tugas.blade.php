<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Belajar &amp; Nilai — Portal E-Learning</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>

@php
    $siswaObj   = $siswa ?? Auth::guard('siswa')->user();
    $namaSiswa  = $siswaObj->nama_siswa ?? $siswaObj->nama ?? $siswaObj->nama_lengkap ?? $siswaObj->name ?? 'Siswa';
    $namaKelas  = $siswaObj->kelas->nama_kelas ?? 'Kelas Aktif';
    $activeTab  = in_array(request('tab'), ['materi', 'tugas', 'nilai']) ? request('tab') : 'materi';
    $listMateri = collect($materis ?? $daftarMateri ?? []);
    $listTugas  = collect($tugas ?? $lkpds ?? $daftarTugas ?? []);
    $mapKumpul  = collect($pengumpulanMap ?? $pengumpulan ?? []);
    $dashUrl    = Route::has('siswa.dashboard') ? route('siswa.dashboard') : url('/siswa/dashboard');
@endphp

<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <!-- TOP BAR -->
    <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ $dashUrl }}"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span>Dashboard</span>
                </a>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span class="text-xs sm:text-sm font-extrabold text-slate-800">Ruang Belajar &amp; Rekap Nilai</span>
            </div>

            <div class="flex items-center gap-2">
                @include('partials.siswa-notifikasi-bell')
                <button type="button" onclick="bukaPopupPanduan()"
                    class="px-3 py-1.5 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-xl transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-circle-question"></i>
                    <span class="hidden sm:inline">Cara Mengerjakan</span>
                </button>
                <div class="flex items-center gap-2 text-xs bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl">
                    <i class="fa-solid fa-user-graduate text-blue-600"></i>
                    <span class="font-bold text-slate-800">{{ $namaSiswa }}</span>
                    <span class="hidden sm:inline text-slate-400">({{ $namaKelas }})</span>
                </div>
            </div>
        </div>
    </header>

    <!-- KONTEN UTAMA -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">

        <!-- Tab Navigasi -->
        <div class="bg-white rounded-2xl border border-slate-200 p-2 flex flex-wrap gap-2">
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'materi']) }}"
                class="px-4 py-2 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-2 {{ $activeTab === 'materi' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                <i class="fa-solid fa-book-open"></i>
                <span>Materi Belajar ({{ $listMateri->count() }})</span>
            </a>

            <a href="{{ request()->fullUrlWithQuery(['tab' => 'tugas']) }}"
                class="px-4 py-2 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-2 {{ $activeTab === 'tugas' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                <i class="fa-solid fa-file-pen"></i>
                <span>LKPD &amp; Tugas ({{ $listTugas->count() }})</span>
            </a>

            <a href="{{ request()->fullUrlWithQuery(['tab' => 'nilai']) }}"
                class="px-4 py-2 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-2 {{ $activeTab === 'nilai' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                <i class="fa-solid fa-award"></i>
                <span>Rekap Nilai Saya</span>
            </a>
        </div>

        <!-- TAB 1: MATERI BELAJAR -->
        @if ($activeTab === 'materi')
            @if ($listMateri->isEmpty())
                <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center">
                    <i class="fa-solid fa-book-open text-2xl text-slate-300 mb-2"></i>
                    <h2 class="text-sm font-extrabold text-slate-800">Belum Ada Materi Tersedia</h2>
                    <p class="text-xs text-slate-500 mt-1">Guru belum mengunggah materi pembelajaran untuk kelas Anda.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($listMateri as $m)
                        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-4">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-lg bg-blue-50 text-blue-700 text-[11px] font-bold">
                                    {{ $m->mapel->nama_mapel ?? 'Mata Pelajaran' }}
                                </span>
                                <h3 class="text-base font-extrabold text-slate-900 mt-2">
                                    {{ $m->judul ?? $m->nama_materi ?? 'Materi Pembelajaran' }}
                                </h3>
                                <p class="text-xs text-slate-500 line-clamp-2 mt-1">
                                    {{ strip_tags((string) ($m->deskripsi ?? $m->ringkasan ?? $m->konten ?? 'Pelajari materi pembelajaran ini.')) }}
                                </p>
                            </div>
                            <div class="pt-3 border-t border-slate-100 flex justify-end">
                                <a href="{{ Route::has('siswa.modul.show') ? route('siswa.modul.show', $m->id) : route('siswa.materi.show', $m->id) }}"
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold inline-flex items-center gap-1.5">
                                    <span>Buka Materi</span>
                                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

        <!-- TAB 2: LKPD & TUGAS -->
        @if ($activeTab === 'tugas')
            @if ($listTugas->isEmpty())
                <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center">
                    <i class="fa-solid fa-file-pen text-2xl text-slate-300 mb-2"></i>
                    <h2 class="text-sm font-extrabold text-slate-800">Belum Ada Tugas / LKPD</h2>
                    <p class="text-xs text-slate-500 mt-1">Belum ada tugas atau LKPD yang dibagikan untuk kelas Anda.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($listTugas as $t)
                        @php
                            $sub    = $mapKumpul[$t->id] ?? null;
                            $status = $sub->status ?? 'belum';
                        @endphp
                        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold">
                                        {{ $t->mapel->nama_mapel ?? 'Mata Pelajaran' }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $status === 'terkumpul' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $status === 'terkumpul' ? 'Terkumpul' : 'Belum Selesai' }}
                                    </span>
                                </div>
                                <h3 class="text-base font-extrabold text-slate-900 mt-2">{{ $t->judul }}</h3>
                                <p class="text-xs text-slate-500 line-clamp-2 mt-1">
                                    {{ $t->petunjuk ?? $t->deskripsi ?? 'Kerjakan sesuai instruksi guru.' }}
                                </p>
                            </div>
                            <div class="pt-3 border-t border-slate-100 flex justify-end">
                                <a href="{{ Route::has('siswa.lkpd.show') ? route('siswa.lkpd.show', $t->id) : route('siswa.tugas.show', $t->id) }}"
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold inline-flex items-center gap-1.5">
                                    <span>Buka LKPD / Tugas</span>
                                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

        <!-- TAB 3: REKAP NILAI -->
        @if ($activeTab === 'nilai')
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-200">
                    <h2 class="text-base font-extrabold text-slate-900">Rekap Nilai LKPD &amp; Tugas</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar status pengumpulan dan nilai yang sudah diperiksa oleh guru.</p>
                </div>

                @if ($listTugas->isEmpty())
                    <div class="p-8 text-center text-xs text-slate-500">
                        Belum ada data penilaian LKPD maupun tugas.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                                    <th class="py-3 px-4 font-extrabold">No</th>
                                    <th class="py-3 px-4 font-extrabold">Mata Pelajaran</th>
                                    <th class="py-3 px-4 font-extrabold">Judul LKPD / Tugas</th>
                                    <th class="py-3 px-4 font-extrabold">Status</th>
                                    <th class="py-3 px-4 font-extrabold">Catatan Guru</th>
                                    <th class="py-3 px-4 font-extrabold text-right">Nilai</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($listTugas as $i => $t)
                                    @php
                                        $sub   = $mapKumpul[$t->id] ?? null;
                                        $nilai = $sub->nilai ?? null;
                                    @endphp
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-4 font-bold text-slate-500">{{ $i + 1 }}</td>
                                        <td class="py-3 px-4 font-bold text-slate-700">{{ $t->mapel->nama_mapel ?? '-' }}</td>
                                        <td class="py-3 px-4 font-extrabold text-slate-900">{{ $t->judul }}</td>
                                        <td class="py-3 px-4">
                                            @if (($sub->status ?? '') === 'terkumpul')
                                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">Terkumpul</span>
                                            @elseif (($sub->status ?? '') === 'draft')
                                                <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-bold">Draf</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold">Belum</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-slate-600">{{ $sub->catatan_guru ?? '-' }}</td>
                                        <td class="py-3 px-4 text-right font-extrabold">
                                            @if ($nilai !== null)
                                                <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800">{{ $nilai }}</span>
                                            @else
                                                <span class="text-slate-400">Menunggu</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

    </main>

    @include('partials.siswa-panduan-modal', [
        'guideKey'   => 'materi_tugas',
        'guideTitle' => 'Cara Menggunakan Ruang Belajar & Rekap Nilai',
        'guideSteps' => [
            ['icon' => 'fa-book-open', 'title' => '1. Tab Materi Belajar', 'desc' => 'Pilih materi pembelajaran untuk membuka lembar modul, membaca bahan ajar, dan menandai selesai.'],
            ['icon' => 'fa-file-pen', 'title' => '2. Tab LKPD & Tugas', 'desc' => 'Lihat daftar tugas atau LKPD dari guru, lalu kerjakan dan unggah file tugas Anda sebelum batas waktu.'],
            ['icon' => 'fa-award', 'title' => '3. Tab Rekap Nilai Saya', 'desc' => 'Pantau status pengumpulan tugas, nilai yang diberikan guru, dan catatan umpan balik belajar.'],
        ],
    ])

    @include('layouts.siswa-navbar')
</body>
</html>