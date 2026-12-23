<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kegiatan &amp; Jurnal Ramadhan — Portal E-Learning</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background-color: #f0fdf4;
            background-image:
                radial-gradient(at 0% 0%, rgba(16, 185, 129, 0.08) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(245, 158, 11, 0.08) 0px, transparent 50%);
        }
    </style>
</head>

@php
    $namaSiswa    = $siswa->nama_siswa ?? $siswa->nama ?? $siswa->nama_lengkap ?? $siswa->name ?? 'Siswa';
    $namaKelas    = $siswa->kelas->nama_kelas ?? 'Kelas Aktif';
    $dashUrl      = Route::has('siswa.dashboard') ? route('siswa.dashboard') : url('/siswa/dashboard');
    $listMateri   = $materiRamadhan ?? collect();
    $listRiwayat  = $riwayat ?? collect();
    $tglDipilih   = $tanggal ?? now()->toDateString();

    $detailIbadah = [];
    if (!empty($jurnal?->detail_ibadah)) {
        $detailIbadah = is_array($jurnal->detail_ibadah)
            ? $jurnal->detail_ibadah
            : (json_decode((string) $jurnal->detail_ibadah, true) ?: []);
    }

    $daftarIbadah = class_exists(\App\Models\JurnalRamadhan::class) && defined('\App\Models\JurnalRamadhan::DAFTAR_IBADAH')
        ? \App\Models\JurnalRamadhan::DAFTAR_IBADAH
        : [
            'subuh'   => 'Sholat Subuh',
            'dzuhur'  => 'Sholat Dzuhur',
            'ashar'   => 'Sholat Ashar',
            'maghrib' => 'Sholat Maghrib',
            'isya'    => 'Sholat Isya',
            'tarawih' => 'Sholat Tarawih',
        ];
@endphp

<body class="text-slate-800 min-h-screen flex flex-col antialiased pb-24">

    <!-- STICKY TOP BAR -->
    <header class="bg-emerald-950 text-white border-b-4 border-amber-400 px-4 sm:px-6 py-3 sticky top-0 z-30 shadow-md">
        <div class="max-w-4xl mx-auto flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <a href="{{ $dashUrl }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-emerald-700 bg-emerald-900 hover:bg-emerald-800 text-xs font-bold text-emerald-50 transition">
                    <i class="fa-solid fa-arrow-left text-amber-300"></i>
                    <span class="hidden sm:inline">Dashboard</span>
                </a>
                <span class="text-xs sm:text-sm font-extrabold text-amber-300 flex items-center gap-1.5">
                    <i class="fa-solid fa-moon"></i>
                    <span>Ramadhan</span>
                </span>
            </div>

            <div class="flex items-center gap-2">
                @include('partials.siswa-notifikasi-bell', ['bellTheme' => 'dark'])
                <div class="flex items-center gap-2 text-xs bg-emerald-900/90 border border-emerald-700 px-3 py-1.5 rounded-xl text-emerald-50">
                    <i class="fa-solid fa-user-graduate text-amber-300"></i>
                    <span class="font-bold truncate max-w-[120px] sm:max-w-none">{{ $namaSiswa }}</span>
                    <span class="hidden sm:inline text-emerald-300">({{ $namaKelas }})</span>
                </div>
            </div>
        </div>
    </header>

    <!-- KONTEN UTAMA -->
    <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-5 space-y-5">

        <!-- ALERT SUKSES / ERROR -->
        @if (session('success'))
            <div class="p-3.5 bg-emerald-50 border border-emerald-300 text-emerald-900 rounded-xl text-xs font-bold flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3.5 bg-rose-50 border border-rose-300 text-rose-800 rounded-xl text-xs space-y-1">
                <p class="font-bold">Periksa kembali isian jurnal kamu:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- ===================================================== -->
        <!-- HALAMAN 1: HOME (GRID ICON MENU ALA APLIKASI HP)      -->
        <!-- ===================================================== -->
        <section id="view-home" class="app-view space-y-5">
            <!-- BANNER RINGKAS -->
            <div class="relative overflow-hidden bg-gradient-to-br from-emerald-900 via-teal-800 to-emerald-950 text-white rounded-2xl p-5 shadow-md border border-emerald-700/60">
                <div class="absolute -right-5 -top-5 text-amber-300/15 text-[110px] pointer-events-none select-none">
                    <i class="fa-solid fa-mosque"></i>
                </div>
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <div class="space-y-1">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-300 text-[10px] font-extrabold uppercase tracking-wider">
                            <i class="fa-solid fa-star-and-crescent"></i> Marhaban Ya Ramadhan
                        </span>
                        <h1 class="text-lg sm:text-xl font-extrabold leading-snug">
                            Assalamu'alaikum, {{ explode(' ', $namaSiswa)[0] }}!
                        </h1>
                        <form method="GET" action="{{ route('siswa.ramadhan.index') }}" class="flex items-center gap-2 pt-1">
                            <span class="text-[11px] text-emerald-200 font-semibold">Tanggal:</span>
                            <input type="date" name="tanggal" value="{{ $tglDipilih }}" onchange="this.form.submit()"
                                class="rounded-lg border border-emerald-500/60 bg-emerald-950/70 text-white px-2.5 py-1 text-[11px] font-bold focus:outline-none focus:border-amber-400">
                        </form>
                    </div>
                    <div class="px-4 py-2.5 rounded-2xl bg-white/10 border border-white/15 text-center shrink-0">
                        <span class="text-[10px] font-bold text-amber-300 block uppercase">Poin</span>
                        <span class="text-2xl font-extrabold text-white">{{ $totalPoinSemua ?? 0 }}</span>
                    </div>
                </div>
            </div>

            <!-- GRID ICON MENU -->
            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-emerald-900 mb-3 px-1">
                    Pilih Menu Kegiatan
                </h2>
                <div class="grid grid-cols-3 gap-3 sm:gap-4">

                    <!-- ICON 1: PUASA -->
                    <button type="button" onclick="bukaMenu('puasa')"
                        class="cursor-pointer bg-white rounded-2xl border border-emerald-200/80 shadow-sm p-4 flex flex-col items-center justify-center gap-2 hover:border-emerald-500 hover:shadow-md active:scale-95 transition">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl sm:text-2xl">
                            <i class="fa-solid fa-moon"></i>
                        </div>
                        <span class="text-xs sm:text-sm font-extrabold text-slate-800">Puasa</span>
                    </button>

                    <!-- ICON 2: SHOLAT -->
                    <button type="button" onclick="bukaMenu('sholat')"
                        class="cursor-pointer bg-white rounded-2xl border border-emerald-200/80 shadow-sm p-4 flex flex-col items-center justify-center gap-2 hover:border-teal-500 hover:shadow-md active:scale-95 transition">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-teal-100 text-teal-700 flex items-center justify-center text-xl sm:text-2xl">
                            <i class="fa-solid fa-mosque"></i>
                        </div>
                        <span class="text-xs sm:text-sm font-extrabold text-slate-800">Sholat</span>
                    </button>

                    <!-- ICON 3: TADARUS -->
                    <button type="button" onclick="bukaMenu('tadarus')"
                        class="cursor-pointer bg-white rounded-2xl border border-emerald-200/80 shadow-sm p-4 flex flex-col items-center justify-center gap-2 hover:border-amber-500 hover:shadow-md active:scale-95 transition">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl sm:text-2xl">
                            <i class="fa-solid fa-book-quran"></i>
                        </div>
                        <span class="text-xs sm:text-sm font-extrabold text-slate-800">Tadarus</span>
                    </button>

                    <!-- ICON 4: KEBAIKAN -->
                    <button type="button" onclick="bukaMenu('kebaikan')"
                        class="cursor-pointer bg-white rounded-2xl border border-emerald-200/80 shadow-sm p-4 flex flex-col items-center justify-center gap-2 hover:border-rose-400 hover:shadow-md active:scale-95 transition">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl sm:text-2xl">
                            <i class="fa-solid fa-hand-holding-heart"></i>
                        </div>
                        <span class="text-xs sm:text-sm font-extrabold text-slate-800">Kebaikan</span>
                    </button>

                    <!-- ICON 5: MATERI PAI -->
                    <button type="button" onclick="bukaMenu('materi')"
                        class="cursor-pointer relative bg-white rounded-2xl border border-emerald-200/80 shadow-sm p-4 flex flex-col items-center justify-center gap-2 hover:border-sky-500 hover:shadow-md active:scale-95 transition">
                        @if ($listMateri->count() > 0)
                            <span class="absolute top-2.5 right-2.5 px-1.5 py-0.5 rounded-full bg-amber-400 text-emerald-950 text-[10px] font-extrabold leading-none">
                                {{ $listMateri->count() }}
                            </span>
                        @endif
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-sky-100 text-sky-700 flex items-center justify-center text-xl sm:text-2xl">
                            <i class="fa-solid fa-book-open-reader"></i>
                        </div>
                        <span class="text-xs sm:text-sm font-extrabold text-slate-800">Materi PAI</span>
                    </button>

                    <!-- ICON 6: RIWAYAT -->
                    <button type="button" onclick="bukaMenu('riwayat')"
                        class="cursor-pointer bg-white rounded-2xl border border-emerald-200/80 shadow-sm p-4 flex flex-col items-center justify-center gap-2 hover:border-indigo-500 hover:shadow-md active:scale-95 transition">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-xl sm:text-2xl">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>
                        <span class="text-xs sm:text-sm font-extrabold text-slate-800">Riwayat</span>
                    </button>

                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- FORM TERPADU (PUASA, SHOLAT, TADARUS, KEBAIKAN)       -->
        <!-- ===================================================== -->
        <form method="POST" action="{{ route('siswa.ramadhan.store') }}" id="form-jurnal-ramadhan">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $tglDipilih }}">

            <!-- SUB-MENU: PUASA -->
            <section id="view-puasa" class="app-view hidden bg-white rounded-2xl border border-emerald-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-emerald-900 text-white flex items-center justify-between">
                    <button type="button" onclick="bukaMenu('home')" class="cursor-pointer text-xs font-bold text-amber-300 hover:text-amber-200 flex items-center gap-1.5">
                        <i class="fa-solid fa-chevron-left"></i> Menu Utama
                    </button>
                    <h2 class="text-sm font-extrabold"><i class="fa-solid fa-moon mr-1.5 text-amber-300"></i> Puasa Hari Ini</h2>
                </div>
                <div class="p-5 space-y-4">
                    @php $puasaVal = old('puasa', $jurnal->puasa ?? 'penuh'); @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label class="cursor-pointer flex items-center gap-3 p-4 rounded-xl border-2 border-emerald-200 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50 transition">
                            <input type="radio" name="puasa" value="penuh" @checked($puasaVal === 'penuh') class="accent-emerald-700 w-4 h-4">
                            <div>
                                <div class="text-sm font-extrabold text-slate-800">Puasa Penuh</div>
                                <div class="text-[11px] text-slate-500">Hingga adzan Maghrib</div>
                            </div>
                        </label>
                        <label class="cursor-pointer flex items-center gap-3 p-4 rounded-xl border-2 border-amber-200 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 transition">
                            <input type="radio" name="puasa" value="setengah" @checked($puasaVal === 'setengah') class="accent-amber-600 w-4 h-4">
                            <div>
                                <div class="text-sm font-extrabold text-slate-800">Setengah Hari</div>
                                <div class="text-[11px] text-slate-500">Latihan berpuasa</div>
                            </div>
                        </label>
                        <label class="cursor-pointer flex items-center gap-3 p-4 rounded-xl border-2 border-slate-200 has-[:checked]:border-slate-500 has-[:checked]:bg-slate-50 transition">
                            <input type="radio" name="puasa" value="halangan" @checked($puasaVal === 'halangan') class="accent-slate-600 w-4 h-4">
                            <div>
                                <div class="text-sm font-extrabold text-slate-800">Berhalangan</div>
                                <div class="text-[11px] text-slate-500">Sakit / udzur syar'i</div>
                            </div>
                        </label>
                    </div>
                    <div class="flex justify-between pt-2">
                        <button type="button" onclick="bukaMenu('sholat')" class="cursor-pointer px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-extrabold transition">
                            Lanjut ke Sholat <i class="fa-solid fa-arrow-right ml-1"></i>
                        </button>
                        <button type="submit" class="cursor-pointer px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold transition">
                            <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Jurnal
                        </button>
                    </div>
                </div>
            </section>

            <!-- SUB-MENU: SHOLAT -->
            <section id="view-sholat" class="app-view hidden bg-white rounded-2xl border border-emerald-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-teal-800 text-white flex items-center justify-between">
                    <button type="button" onclick="bukaMenu('home')" class="cursor-pointer text-xs font-bold text-amber-300 hover:text-amber-200 flex items-center gap-1.5">
                        <i class="fa-solid fa-chevron-left"></i> Menu Utama
                    </button>
                    <h2 class="text-sm font-extrabold"><i class="fa-solid fa-mosque mr-1.5 text-amber-300"></i> Sholat &amp; Tarawih</h2>
                </div>
                <div class="p-5 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach ($daftarIbadah as $key => $label)
                            @php
                                $rowIbadah   = $detailIbadah[$key] ?? [];
                                $pelaksanaan = old("ibadah.$key.pelaksanaan", $rowIbadah['pelaksanaan'] ?? 'tidak');
                                $tempat      = old("ibadah.$key.tempat", $rowIbadah['tempat'] ?? 'rumah');
                                $namaImam    = old("ibadah.$key.nama_imam", $rowIbadah['nama_imam'] ?? '');
                            @endphp
                            <div class="p-3.5 rounded-xl border border-emerald-200/80 bg-emerald-50/40 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-extrabold text-emerald-950">{{ $label }}</span>
                                    <select name="ibadah[{{ $key }}][pelaksanaan]"
                                        onchange="toggleImamField('{{ $key }}', this.value)"
                                        class="rounded-lg border border-emerald-300 bg-white px-2.5 py-1 text-xs font-semibold focus:outline-none focus:border-emerald-600">
                                        <option value="tidak" @selected($pelaksanaan === 'tidak')>Belum / Tidak</option>
                                        <option value="sendiri" @selected($pelaksanaan === 'sendiri')>Sendiri (Munfarid)</option>
                                        <option value="berjamaah" @selected($pelaksanaan === 'berjamaah')>Berjamaah</option>
                                    </select>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Tempat</label>
                                        <select name="ibadah[{{ $key }}][tempat]"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:outline-none focus:border-emerald-600">
                                            <option value="masjid" @selected($tempat === 'masjid')>Masjid</option>
                                            <option value="mushola" @selected($tempat === 'mushola')>Mushola</option>
                                            <option value="rumah" @selected($tempat === 'rumah')>Rumah</option>
                                        </select>
                                    </div>
                                    <div id="wrap-imam-{{ $key }}" class="{{ $pelaksanaan === 'berjamaah' ? '' : 'hidden' }}">
                                        <label class="block text-[10px] font-bold text-slate-500 mb-0.5">Nama Imam</label>
                                        <input type="text" name="ibadah[{{ $key }}][nama_imam]" value="{{ $namaImam }}"
                                            placeholder="Contoh: Ust. Ahmad"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:outline-none focus:border-emerald-600">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-between pt-2">
                        <button type="button" onclick="bukaMenu('tadarus')" class="cursor-pointer px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold transition">
                            Lanjut ke Tadarus <i class="fa-solid fa-arrow-right ml-1"></i>
                        </button>
                        <button type="submit" class="cursor-pointer px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold transition">
                            <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Jurnal
                        </button>
                    </div>
                </div>
            </section>

            <!-- SUB-MENU: TADARUS -->
            <section id="view-tadarus" class="app-view hidden bg-white rounded-2xl border border-emerald-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-amber-600 text-white flex items-center justify-between">
                    <button type="button" onclick="bukaMenu('home')" class="cursor-pointer text-xs font-bold text-amber-100 hover:text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-chevron-left"></i> Menu Utama
                    </button>
                    <h2 class="text-sm font-extrabold"><i class="fa-solid fa-book-quran mr-1.5"></i> Tadarus Al-Qur'an</h2>
                </div>
                <div class="p-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-emerald-900 mb-1.5">
                                Nama Surat
                            </label>
                            <input type="text" name="tadarus_surat" value="{{ old('tadarus_surat', $jurnal->tadarus_surat ?? '') }}"
                                placeholder="Contoh: Al-Baqarah / Juz Amma"
                                class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs focus:bg-white focus:border-emerald-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-emerald-900 mb-1.5">
                                Jumlah Ayat Dibaca
                            </label>
                            <input type="number" min="0" name="tadarus_ayat" value="{{ old('tadarus_ayat', $jurnal->tadarus_ayat ?? 0) }}"
                                placeholder="0"
                                class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs focus:bg-white focus:border-emerald-600 focus:outline-none">
                        </div>
                    </div>
                    <div class="flex justify-between pt-2">
                        <button type="button" onclick="bukaMenu('kebaikan')" class="cursor-pointer px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold transition">
                            Lanjut ke Kebaikan <i class="fa-solid fa-arrow-right ml-1"></i>
                        </button>
                        <button type="submit" class="cursor-pointer px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold transition">
                            <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Jurnal
                        </button>
                    </div>
                </div>
            </section>

            <!-- SUB-MENU: KEBAIKAN -->
            <section id="view-kebaikan" class="app-view hidden bg-white rounded-2xl border border-emerald-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-rose-600 text-white flex items-center justify-between">
                    <button type="button" onclick="bukaMenu('home')" class="cursor-pointer text-xs font-bold text-rose-100 hover:text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-chevron-left"></i> Menu Utama
                    </button>
                    <h2 class="text-sm font-extrabold"><i class="fa-solid fa-hand-holding-heart mr-1.5"></i> Catatan Kebaikan</h2>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-emerald-900 mb-1.5">
                            Amal Kebaikan / Ringkasan Kultum Hari Ini
                        </label>
                        <textarea name="catatan_kebaikan" rows="4"
                            placeholder="Tuliskan amal kebaikan yang dilakukan hari ini (misal: membantu orang tua, bersedekah, ringkasan kultum)..."
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs focus:bg-white focus:border-emerald-600 focus:outline-none">{{ old('catatan_kebaikan', $jurnal->catatan_kebaikan ?? '') }}</textarea>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="w-full sm:w-auto cursor-pointer px-6 py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-extrabold transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Semua Jurnal Ramadhan</span>
                        </button>
                    </div>
                </div>
            </section>
        </form>

        <!-- ===================================================== -->
        <!-- SUB-MENU: MATERI PAI                                  -->
        <!-- ===================================================== -->
        <section id="view-materi" class="app-view hidden space-y-4">
            <div class="px-5 py-3.5 bg-sky-700 text-white rounded-2xl flex items-center justify-between shadow-sm">
                <button type="button" onclick="bukaMenu('home')" class="cursor-pointer text-xs font-bold text-sky-100 hover:text-white flex items-center gap-1.5">
                    <i class="fa-solid fa-chevron-left"></i> Menu Utama
                </button>
                <h2 class="text-sm font-extrabold"><i class="fa-solid fa-book-open-reader mr-1.5"></i> Materi &amp; Kultum PAI</h2>
            </div>

            @if ($listMateri->isEmpty())
                <div class="bg-white rounded-2xl border border-dashed border-emerald-300 p-10 text-center">
                    <i class="fa-solid fa-book-open text-3xl text-emerald-500 mb-2"></i>
                    <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Materi Ramadhan</h3>
                    <p class="text-xs text-slate-500 mt-1">Guru PAI belum mempublikasikan materi atau kultum Ramadhan.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($listMateri as $materi)
                        @php
                            $gambarMateri = !empty($materi->gambar_url)
                                ? $materi->gambar_url
                                : (!empty($materi->gambar) ? asset($materi->gambar) : null);
                        @endphp
                        <article class="bg-white rounded-2xl border border-emerald-200 shadow-sm overflow-hidden flex flex-col">
                            @if ($gambarMateri)
                                <img src="{{ $gambarMateri }}" alt="{{ $materi->judul }}" class="w-full h-44 object-cover border-b border-emerald-100">
                            @endif
                            <div class="p-5 flex-1 flex flex-col gap-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-bold text-amber-800 bg-amber-50 border border-amber-200 px-2.5 py-0.5 rounded-full">
                                        {{ optional($materi->tanggal_publish ?? $materi->created_at)->format('d M Y') }}
                                    </span>
                                    <span class="text-[11px] text-slate-400">{{ $materi->penulis ?? 'Guru PAI' }}</span>
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-900">{{ $materi->judul }}</h3>
                                @if (!empty($materi->ringkasan))
                                    <p class="text-xs text-emerald-800 bg-emerald-50 border border-emerald-100 rounded-lg px-3 py-2 font-medium">
                                        {{ $materi->ringkasan }}
                                    </p>
                                @endif
                                <div class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $materi->isi }}</div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- ===================================================== -->
        <!-- SUB-MENU: RIWAYAT                                     -->
        <!-- ===================================================== -->
        <section id="view-riwayat" class="app-view hidden bg-white rounded-2xl border border-emerald-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-indigo-700 text-white flex items-center justify-between">
                <button type="button" onclick="bukaMenu('home')" class="cursor-pointer text-xs font-bold text-indigo-100 hover:text-white flex items-center gap-1.5">
                    <i class="fa-solid fa-chevron-left"></i> Menu Utama
                </button>
                <h2 class="text-sm font-extrabold"><i class="fa-solid fa-clock-rotate-left mr-1.5"></i> Riwayat Jurnal</h2>
            </div>

            @if ($listRiwayat->isEmpty())
                <div class="p-10 text-center text-xs text-slate-500">
                    Belum ada riwayat jurnal. Yuk mulai isi dari <b>Menu Utama</b>!
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase text-slate-500">
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3 text-center">Puasa</th>
                                <th class="px-4 py-3">Tadarus</th>
                                <th class="px-4 py-3 text-center">Poin</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($listRiwayat as $item)
                                <tr class="hover:bg-emerald-50/40">
                                    <td class="px-4 py-3 font-bold text-slate-800">{{ \Carbon\Carbon::parse($item->tanggal)->format('d M Y') }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">{{ $item->puasa }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item->tadarus_surat ?: '-' }} ({{ $item->tadarus_ayat ?? 0 }} ayat)</td>
                                    <td class="px-4 py-3 text-center font-extrabold text-emerald-700">+{{ $item->total_poin }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('siswa.ramadhan.index', ['tanggal' => $item->tanggal]) }}"
                                            onclick="try{localStorage.setItem('ramadhan_menu_aktif','puasa')}catch(e){}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold transition">
                                            <i class="fa-solid fa-pen text-[10px]"></i> Edit
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

    </main>

    <!-- BOTTOM NAVIGATION BAR (KHUSUS ALA HP) -->
    <nav class="fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-emerald-200 px-2 py-1.5 shadow-[0_-4px_15px_rgba(0,0,0,0.06)]">
        <div class="max-w-4xl mx-auto grid grid-cols-4 gap-1">
            <button type="button" onclick="bukaMenu('home')" id="nav-home"
                class="nav-item cursor-pointer flex flex-col items-center justify-center py-1.5 rounded-xl text-[10px] font-bold text-emerald-700 bg-emerald-50 transition">
                <i class="fa-solid fa-grip text-base mb-0.5"></i>
                <span>Menu</span>
            </button>
            <button type="button" onclick="bukaMenu('sholat')" id="nav-sholat"
                class="nav-item cursor-pointer flex flex-col items-center justify-center py-1.5 rounded-xl text-[10px] font-bold text-slate-500 hover:bg-slate-50 transition">
                <i class="fa-solid fa-mosque text-base mb-0.5"></i>
                <span>Sholat</span>
            </button>
            <button type="button" onclick="bukaMenu('materi')" id="nav-materi"
                class="nav-item cursor-pointer relative flex flex-col items-center justify-center py-1.5 rounded-xl text-[10px] font-bold text-slate-500 hover:bg-slate-50 transition">
                <i class="fa-solid fa-book-open-reader text-base mb-0.5"></i>
                <span>Materi</span>
                @if ($listMateri->count() > 0)
                    <span class="absolute top-1 right-4 w-2 h-2 rounded-full bg-amber-400"></span>
                @endif
            </button>
            <button type="button" onclick="bukaMenu('riwayat')" id="nav-riwayat"
                class="nav-item cursor-pointer flex flex-col items-center justify-center py-1.5 rounded-xl text-[10px] font-bold text-slate-500 hover:bg-slate-50 transition">
                <i class="fa-solid fa-clock-rotate-left text-base mb-0.5"></i>
                <span>Riwayat</span>
            </button>
        </div>
    </nav>

    <script>
        function bukaMenu(namaMenu) {
            document.querySelectorAll('.app-view').forEach(el => el.classList.add('hidden'));

            const target = document.getElementById('view-' + namaMenu) || document.getElementById('view-home');
            if (target) target.classList.remove('hidden');

            // Reset & aktifkan indikator bottom nav
            document.querySelectorAll('.nav-item').forEach(btn => {
                btn.classList.remove('text-emerald-700', 'bg-emerald-50');
                btn.classList.add('text-slate-500');
            });

            const activeNav = document.getElementById('nav-' + namaMenu);
            if (activeNav) {
                activeNav.classList.add('text-emerald-700', 'bg-emerald-50');
                activeNav.classList.remove('text-slate-500');
            }

            window.scrollTo({ top: 0, behavior: 'smooth' });
            try { localStorage.setItem('ramadhan_menu_aktif', namaMenu); } catch (e) {}
        }

        function toggleImamField(key, value) {
            const wrap = document.getElementById('wrap-imam-' + key);
            if (!wrap) return;
            wrap.classList.toggle('hidden', value !== 'berjamaah');
        }

        document.addEventListener('DOMContentLoaded', () => {
            let menu = 'home';
            try {
                const saved = localStorage.getItem('ramadhan_menu_aktif');
                if (saved && document.getElementById('view-' + saved)) {
                    menu = saved;
                }
            } catch (e) {}
            bukaMenu(menu);
        });
    </script>
</body>

</html>