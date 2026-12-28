@php
    $finalLogo = asset('logo.png');

    if (!empty($logoUrl)) {
        $parsedPath = ltrim((string) parse_url($logoUrl, PHP_URL_PATH), '/');
        if ($parsedPath !== '' && file_exists(public_path($parsedPath))) {
            $finalLogo = $logoUrl;
        }
    } elseif (file_exists(public_path('logo.png'))) {
        $finalLogo = asset('logo.png');
    } elseif (file_exists(public_path('Logo.png'))) {
        $finalLogo = asset('Logo.png');
    }

    // Akun Demo Siswa
    $akunDemoSiswa = \App\Models\Siswa::where('nisn', '0000000001')->first();
    $demoNisn = $akunDemoSiswa?->nisn ?? '0000000001';
    $demoPin = $demoNisn . '*';

    // Sesi Ujian Aktif
    $daftarSesiAktif = $ujianAktifSekarang ?? \App\Models\Ujian::with(['mapel', 'kelas'])
        ->where('status', 'aktif')
        ->orderBy('waktu_mulai', 'asc')
        ->get();

    $ujianUtamaLogin = $daftarSesiAktif->first();
    $judulHeaderUjian = $ujianUtamaLogin?->nama_ujian
        ?? ($ujianUtamaLogin?->mapel?->nama_mapel
            ? 'UJIAN ' . $ujianUtamaLogin->mapel->nama_mapel
            : 'PORTAL PEMBELAJARAN & UJIAN CAT');

    // Ambil Berita dari Database (tabel `beritas`) yang berstatus tayang
    $beritaDb = \Illuminate\Support\Facades\Schema::hasTable('beritas')
        ? \App\Models\Berita::where('is_published', true)
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('beritas', 'sekolah_id'),
                fn ($q) => $q->whereNull('sekolah_id')
            )
            ->orderByDesc('tanggal_publish')
            ->orderByDesc('id')
            ->take(10)
            ->get()
        : collect();

    $beritaList = $beritaDb->isNotEmpty()
        ? $beritaDb->map(fn ($b) => [
            'id'          => $b->id,
            'kategori'    => $b->kategori,
            'badge_color' => $b->badge_color,
            'tanggal'     => optional($b->tanggal_publish ?? $b->created_at)->format('d M Y'),
            'penulis'     => $b->penulis ?? 'Admin Sekolah',
            'judul'       => $b->judul,
            'ringkasan'   => $b->ringkasan_pendek,
            'gambar'      => $b->gambar_url,
            'isi'         => $b->isi,
        ])->values()->toArray()
        : [
            [
                'id'          => 1,
                'kategori'    => 'Pengumuman',
                'badge_color' => 'bg-rose-100 text-rose-700 border-rose-200',
                'tanggal'     => date('d M Y'),
                'penulis'     => 'Admin Sekolah',
                'judul'       => 'Pelaksanaan Ujian & Evaluasi Berbasis Online Dimulai',
                'ringkasan'   => 'Seluruh peserta didik diharapkan menyiapkan NISN dan PIN ujian yang tertera pada kartu peserta 15 menit sebelum sesi dimulai.',
                'gambar'      => null,
                'isi'         => "Seluruh peserta didik diharapkan menyiapkan NISN dan PIN ujian (format NISN diikuti tanda *) yang tertera pada kartu peserta minimal 15 menit sebelum sesi dimulai.\n\nPastikan koneksi internet stabil dan tidak berpindah tab/aplikasi lain selama ujian berlangsung. Jika akun terkunci pada perangkat sebelumnya, segera hubungi proktor atau pengawas ruang untuk reset sesi login."
            ],
            [
                'id'          => 2,
                'kategori'    => 'Jadwal',
                'badge_color' => 'bg-blue-100 text-blue-700 border-blue-200',
                'tanggal'     => date('d M Y', strtotime('-1 day')),
                'penulis'     => 'Kurikulum',
                'judul'       => 'Panduan Akses Modul Belajar, LKPD, dan Post-Test',
                'ringkasan'   => 'Setelah login, siswa dapat mempelajari materi sesuai kelas masing-masing, mengerjakan LKPD, lalu menyelesaikan Post-Test.',
                'gambar'      => null,
                'isi'         => "Portal LMS siswa kini terintegrasi langsung dengan ruang evaluasi:\n\n1. Buka menu Modul & Materi untuk membaca atau mengunduh berkas pelajaran.\n2. Klik tombol Selesai Belajar agar menu Post-Test terbuka otomatis.\n3. Kumpulkan tugas LKPD sesuai batas waktu yang ditentukan guru mata pelajaran."
            ],
            [
                'id'          => 3,
                'kategori'    => 'Tips',
                'badge_color' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                'tanggal'     => date('d M Y', strtotime('-2 days')),
                'penulis'     => 'Tim Teknis MahesAPP',
                'judul'       => 'Uji Coba Tampilan Ujian Menggunakan Akun Demo Siswa',
                'ringkasan'   => 'Bagi peserta baru yang ingin berlatih cara navigasi soal dan penyimpanan jawaban otomatis, tersedia akun simulasi siap pakai.',
                'gambar'      => null,
                'isi'         => "Sebelum mengikuti ujian sesungguhnya, peserta didik dapat mencoba simulasi menggunakan akun demo:\n\n• NISN Demo: {$demoNisn}\n• PIN Demo: {$demoPin}\n\nKlik tombol 'Coba Akun Demo' pada halaman ini untuk mengisi form login secara otomatis."
            ],
        ];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Berita & Login Siswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ $finalLogo }}">
    @include('partials.siswa-pwa-head')
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #eef2f6;
            background-image:
                radial-gradient(at 0% 0%, rgba(15, 42, 86, 0.08) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(29, 78, 216, 0.08) 0px, transparent 50%);
        }

        @keyframes modalPopIn {
            from { opacity: 0; transform: scale(0.95) translateY(8px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-pop-in {
            animation: modalPopIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
    </style>
</head>

<body class="text-slate-800 min-h-screen flex flex-col justify-between antialiased">

    <!-- HEADER BAR -->
    <header class="bg-[#0B2447] text-white border-b-4 border-amber-400 shadow-md sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-sm shrink-0">
                    <img src="{{ $finalLogo }}"
                        onerror="this.onerror=null;this.src='{{ asset('logo.png') }}';"
                        alt="Logo" class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded bg-amber-400 text-[#0B2447] text-[10px] font-extrabold tracking-wider uppercase">
                            PORTAL SISWA
                        </span>
                        <span class="text-[11px] text-blue-200 font-semibold hidden sm:inline">
                            Berita, LMS &amp; CAT
                        </span>
                    </div>
                    <h1 class="text-sm sm:text-base font-extrabold tracking-tight leading-snug mt-0.5 uppercase">
                        {{ $judulHeaderUjian }}
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="hidden md:inline-flex items-center gap-1.5 text-xs font-bold text-emerald-300 bg-white/10 px-3 py-1.5 rounded-lg border border-white/15">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    SERVER ONLINE
                </span>
                <button type="button" data-pwa-install-btn onclick="window.triggerSiswaPwaInstall()"
                    class="hidden px-3 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-extrabold items-center gap-1.5 transition cursor-pointer"
                    title="Pasang Aplikasi ke Layar Utama">
                    <i class="fa-solid fa-download"></i>
                    <span class="hidden sm:inline">Pasang Aplikasi</span>
                    <span class="sm:hidden">Install</span>
                </button>
                <button type="button" onclick="isiAkunDemo(false)"
                    class="px-3 py-2 rounded-lg bg-amber-400 hover:bg-amber-300 text-[#0B2447] text-xs font-extrabold inline-flex items-center gap-1.5 transition cursor-pointer">
                    <i class="fa-solid fa-flask"></i>
                    <span class="hidden sm:inline">Coba Akun Demo</span>
                    <span class="sm:hidden">Demo</span>
                </button>
            </div>
        </div>
    </header>

    <!-- KONTEN UTAMA: BERITA AWAL (KIRI) & FORM LOGIN (KANAN) -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- KOLOM KIRI (7 KOLOM): PAPAN BERITA & PENGUMUMAN -->
            <section class="lg:col-span-7 space-y-5">

                <!-- Banner Selamat Datang / Sesi Aktif -->
                <div class="bg-gradient-to-br from-[#0B2447] via-[#133366] to-[#1d4ed8] text-white rounded-2xl p-6 shadow-lg relative overflow-hidden">
                    <div class="absolute -right-10 -bottom-10 w-44 h-44 rounded-full border-[18px] border-white/10 pointer-events-none"></div>
                    <div class="relative z-10 space-y-2.5">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/20 text-[11px] font-bold text-amber-300">
                            <i class="fa-solid fa-bullhorn"></i>
                            <span>Info Terbaru Sebelum Login</span>
                        </div>
                        <h2 class="text-xl sm:text-2xl font-extrabold leading-snug">
                            Berita, Ucapan &amp; Pengumuman
                        </h2>
                        <p class="text-xs sm:text-sm text-blue-100 leading-relaxed max-w-xl">
                            Baca pengumuman jadwal ujian, ucapan, kegiatan bulan Ramadhan, dan panduan belajar sebelum masuk ke ruang ujian Anda.
                        </p>

                        @if ($daftarSesiAktif->count() > 0)
                            <div class="pt-2 flex flex-wrap gap-2">
                                @foreach ($daftarSesiAktif->take(3) as $sesi)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/25 border border-emerald-300/40 text-[11px] font-bold text-emerald-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 animate-pulse"></span>
                                        {{ $sesi->mapel->nama_mapel ?? $sesi->nama_ujian }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Filter Kategori Berita -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-newspaper text-blue-700"></i>
                        <span>Daftar Berita &amp; Ucapan</span>
                    </h3>
                    <div class="flex flex-wrap items-center gap-1.5" id="filterBeritaBtns">
                        <button type="button" onclick="filterBerita('Semua', this)"
                            class="berita-filter-btn px-3 py-1.5 rounded-lg text-[11px] font-bold bg-[#0B2447] text-white cursor-pointer transition">
                            Semua
                        </button>
                        <button type="button" onclick="filterBerita('Pengumuman', this)"
                            class="berita-filter-btn px-3 py-1.5 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                            Pengumuman
                        </button>
                        <button type="button" onclick="filterBerita('Jadwal', this)"
                            class="berita-filter-btn px-3 py-1.5 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                            Jadwal
                        </button>
                        <button type="button" onclick="filterBerita('Tips', this)"
                            class="berita-filter-btn px-3 py-1.5 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                            Tips
                        </button>
                        <button type="button" onclick="filterBerita('Ucapan', this)"
                            class="berita-filter-btn px-3 py-1.5 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                            Ucapan
                        </button>
                        <button type="button" onclick="filterBerita('Ramadhan', this)"
                            class="berita-filter-btn px-3 py-1.5 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                            Ramadhan
                        </button>
                    </div>
                </div>

                <!-- List Kartu Berita -->
                <div class="space-y-3" id="beritaContainer">
                    @foreach ($beritaList as $item)
                        <article data-kategori="{{ $item['kategori'] }}"
                            class="berita-card bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-sm hover:shadow-md hover:border-blue-300 transition">
                            @if (!empty($item['gambar']))
                                <div class="w-full bg-slate-100 border-b border-slate-200 flex items-center justify-center p-2 cursor-pointer"
                                    onclick='openBeritaModal(@json($item))'>
                                    <img src="{{ $item['gambar'] }}" alt="{{ $item['judul'] }}"
                                        class="w-full max-h-80 object-contain rounded-lg">
                                </div>
                            @endif
                            <div class="p-5">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <span class="px-2.5 py-0.5 rounded-md border text-[10px] font-extrabold uppercase tracking-wide {{ $item['badge_color'] }}">
                                        {{ $item['kategori'] }}
                                    </span>
                                    <span class="text-[11px] text-slate-400 font-semibold flex items-center gap-1.5">
                                        <i class="fa-regular fa-calendar"></i> {{ $item['tanggal'] }}
                                        <span>&bull;</span>
                                        <span>{{ $item['penulis'] }}</span>
                                    </span>
                                </div>
                                <h4 class="text-sm sm:text-base font-extrabold text-slate-900 leading-snug">
                                    {{ $item['judul'] }}
                                </h4>
                                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                                    {{ $item['ringkasan'] }}
                                </p>
                                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between">
                                    <button type="button"
                                        onclick='openBeritaModal(@json($item))'
                                        class="text-xs font-bold text-blue-700 hover:text-blue-900 inline-flex items-center gap-1.5 cursor-pointer">
                                        <span>Baca selengkapnya</span>
                                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <!-- KOLOM KANAN (5 KOLOM): FORM LOGIN PESERTA (STICKY DI DESKTOP) -->
            <aside class="lg:col-span-5 lg:sticky lg:top-24">
                <div class="bg-white rounded-2xl shadow-xl border border-slate-200/90 p-6 sm:p-7">
                    <div class="border-b border-slate-200 pb-4 mb-5 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Autentikasi Peserta</span>
                            <h3 class="text-xl font-extrabold text-slate-900 mt-0.5">Login Ujian / LMS</h3>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 flex items-center justify-center">
                            <i class="fa-solid fa-user-lock"></i>
                        </div>
                    </div>

                    @if ($errors->any())
                        <div class="mb-4 bg-rose-50 border-l-4 border-rose-600 text-rose-700 text-xs p-3 rounded-r-lg space-y-1">
                            @foreach ($errors->all() as $error)
                                <div class="flex items-start gap-2 font-semibold">
                                    <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                                    <span>{{ $error }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-4 bg-rose-50 border-l-4 border-rose-600 text-rose-700 text-xs p-3 rounded-r-lg flex items-start gap-2 font-semibold">
                            <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    <form id="formLoginSiswa" action="{{ route('siswa.login.post') }}" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <label for="nisn" class="block text-xs font-bold text-slate-700 uppercase tracking-wide mb-1.5">
                                Nomor Peserta / NISN
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-id-badge text-sm"></i>
                                </span>
                                <input type="text" id="nisn" name="nisn" value="{{ old('nisn') }}" required
                                    inputmode="numeric" placeholder="Contoh: 0146752372" autocomplete="username"
                                    class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-blue-700 focus:ring-2 focus:ring-blue-700/15 transition font-semibold">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wide">
                                    Password / PIN Peserta
                                </label>
                                <span class="text-[10px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                                    Format: NISN + *
                                </span>
                            </div>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-key text-sm"></i>
                                </span>
                                <input type="password" id="password" name="password" required
                                    placeholder="NISN diakhiri tanda *" autocomplete="current-password"
                                    class="w-full pl-10 pr-11 py-3 bg-slate-50 border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-blue-700 focus:ring-2 focus:ring-blue-700/15 transition font-semibold">
                                <button type="button" onclick="togglePasswordVisibility()"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-blue-700 transition cursor-pointer"
                                    title="Tampilkan / Sembunyikan PIN">
                                    <i id="eye-icon" class="fa-solid fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" id="btnSubmitUjian"
                            class="w-full py-3.5 px-6 rounded-xl bg-[#0B2447] hover:bg-blue-800 active:bg-blue-900 text-white font-extrabold text-xs sm:text-sm uppercase tracking-wider shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-right-to-bracket"></i>
                            <span>Masuk ke Ruang Ujian</span>
                        </button>
                    </form>

                    <!-- Kotak Info Akun Demo Ringkas -->
                    <div class="mt-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2">
                        <div class="flex items-center justify-between text-[11px] font-bold text-emerald-900">
                            <span><i class="fa-solid fa-flask mr-1 text-emerald-600"></i> Akun Demo Siswa</span>
                            <button type="button" onclick="isiAkunDemo(true)"
                                class="text-emerald-700 hover:text-emerald-900 underline cursor-pointer">
                                Masuk Otomatis
                            </button>
                        </div>
                        <div class="flex items-center justify-between text-[11px] font-mono text-emerald-800 bg-white/80 rounded-lg px-2.5 py-1.5 border border-emerald-200/70">
                            <span>NISN: <b>{{ $demoNisn }}</b></span>
                            <span>PIN: <b>{{ $demoPin }}</b></span>
                        </div>
                    </div>

                    <div class="mt-4 p-3 rounded-xl bg-amber-50/80 border border-amber-200 flex items-center gap-2 text-[11px] text-amber-900">
                        <i class="fa-solid fa-headset text-amber-600 text-sm shrink-0"></i>
                        <span>Kendala login atau terkunci sesi? <b>Hubungi Proktor / Pengawas.</b></span>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="bg-white border-t border-slate-200 py-3 px-4 text-center text-[11px] text-slate-500 mt-6">
        &copy; {{ date('Y') }} <b>MahesAPP &bull; {{ $judulHeaderUjian }}</b>. Hak Cipta Dilindungi.
    </footer>

    <!-- MODAL DETAIL BERITA -->
    <div id="beritaModal" class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="modal-pop-in w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200">
            <div class="bg-[#0B2447] border-b-4 border-amber-400 px-6 py-4 text-white flex items-start justify-between gap-3 sticky top-0 z-10">
                <div>
                    <span id="modalBeritaKategori" class="inline-block px-2 py-0.5 rounded bg-amber-400 text-[#0B2447] text-[10px] font-extrabold uppercase tracking-wider mb-1"></span>
                    <h3 id="modalBeritaJudul" class="text-base font-extrabold leading-snug"></h3>
                </div>
                <button type="button" onclick="closeBeritaModal()" class="text-white/80 hover:text-white p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div id="modalBeritaGambarWrapper" class="hidden w-full bg-slate-100 rounded-xl border border-slate-200 p-2 flex items-center justify-center">
                    <img id="modalBeritaGambar" src="" alt="Gambar Berita"
                        class="w-full max-h-[65vh] object-contain rounded-lg">
                </div>
                <div id="modalBeritaMeta" class="text-[11px] text-slate-500 font-semibold"></div>
                <div id="modalBeritaIsi" class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line"></div>
                <div class="pt-2 border-t border-slate-100 flex justify-end">
                    <button type="button" onclick="closeBeritaModal()"
                        class="px-4 py-2 rounded-xl bg-[#0B2447] hover:bg-blue-800 text-white text-xs font-bold cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- OVERLAY LOADING LOGIN -->
    <div id="loadingLoginOverlay"
        class="hidden fixed inset-0 bg-[#0B2447]/75 backdrop-blur-md z-50 flex flex-col items-center justify-center text-white px-4 text-center">
        <div class="w-16 h-16 rounded-2xl bg-white text-[#0B2447] flex items-center justify-center animate-bounce mb-4 shadow-2xl">
            <i class="fa-solid fa-spinner fa-spin text-2xl"></i>
        </div>
        <h3 class="text-sm font-extrabold tracking-wide uppercase">Memverifikasi Data Peserta...</h3>
        <p class="text-xs text-blue-200 mt-1">Menyiapkan ruang ujian &amp; LMS Anda.</p>
    </div>

    <script>
        const DEMO_NISN = @json($demoNisn);
        const DEMO_PIN = @json($demoPin);

        function togglePasswordVisibility() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('eye-icon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                pwd.type = 'password';
                icon.classList.add('fa-eye');
                icon.classList.remove('fa-eye-slash');
            }
        }

        function isiAkunDemo(autoSubmit = false) {
            const nisnInput = document.getElementById('nisn');
            const pwdInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');

            if (nisnInput) nisnInput.value = DEMO_NISN;
            if (pwdInput) {
                pwdInput.value = DEMO_PIN;
                pwdInput.type = 'text';
            }
            if (eyeIcon) {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            }

            if (autoSubmit) {
                document.getElementById('btnSubmitUjian').disabled = true;
                document.getElementById('loadingLoginOverlay').classList.remove('hidden');
                document.getElementById('formLoginSiswa').submit();
            } else {
                nisnInput?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                document.getElementById('btnSubmitUjian')?.focus();
            }
        }

        function filterBerita(kategori, btn) {
            document.querySelectorAll('.berita-filter-btn').forEach(el => {
                el.classList.remove('bg-[#0B2447]', 'text-white');
                el.classList.add('bg-white', 'text-slate-600', 'border', 'border-slate-200');
            });
            btn.classList.add('bg-[#0B2447]', 'text-white');
            btn.classList.remove('bg-white', 'text-slate-600', 'border', 'border-slate-200');

            document.querySelectorAll('.berita-card').forEach(card => {
                const match = kategori === 'Semua' || card.dataset.kategori === kategori;
                card.classList.toggle('hidden', !match);
            });
        }

        function openBeritaModal(item) {
            document.getElementById('modalBeritaKategori').textContent = item.kategori;
            document.getElementById('modalBeritaJudul').textContent = item.judul;
            document.getElementById('modalBeritaMeta').textContent = `${item.tanggal} • Oleh ${item.penulis}`;
            document.getElementById('modalBeritaIsi').textContent = item.isi;

            const imgWrapper = document.getElementById('modalBeritaGambarWrapper');
            const imgEl = document.getElementById('modalBeritaGambar');
            if (item.gambar) {
                imgEl.src = item.gambar;
                imgWrapper.classList.remove('hidden');
            } else {
                imgEl.src = '';
                imgWrapper.classList.add('hidden');
            }

            document.getElementById('beritaModal').classList.remove('hidden');
        }

        function closeBeritaModal() {
            document.getElementById('beritaModal').classList.add('hidden');
        }

        document.getElementById('beritaModal').addEventListener('click', function (e) {
            if (e.target === this) closeBeritaModal();
        });

        document.getElementById('formLoginSiswa').addEventListener('submit', function () {
            document.getElementById('btnSubmitUjian').disabled = true;
            document.getElementById('loadingLoginOverlay').classList.remove('hidden');
        });
    </script>

    @include('partials.siswa-pwa-install', ['pwaBottomClass' => 'bottom-4'])
</body>

</html>