<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Profil Saya — Portal E-Learning</title>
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
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>

@php
    $namaSiswa   = $siswa->nama_siswa ?? $siswa->nama ?? $siswa->nama_lengkap ?? $siswa->name ?? 'Siswa';
    $namaKelas   = $siswa->kelas->nama_kelas ?? $siswa->nama_kelas ?? 'Kelas Aktif';
    $namaSekolah = $siswa->sekolah->nama_sekolah ?? 'E-Learning Sekolah';
    $nisnSiswa   = $siswa->nisn ?? '-';
    $dashUrl     = Route::has('siswa.dashboard') ? route('siswa.dashboard') : url('/siswa/dashboard');

    $inisial = collect(explode(' ', trim($namaSiswa)))
        ->filter()
        ->take(2)
        ->map(fn($w) => strtoupper(substr($w, 0, 1)))
        ->implode('') ?: 'S';
@endphp

<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col antialiased pb-24">

    <!-- TOP BAR -->
    <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3 sticky top-0 z-30">
        <div class="max-w-3xl mx-auto flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ $dashUrl }}"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span>Menu</span>
                </a>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span class="text-xs sm:text-sm font-extrabold text-slate-800">Profil Siswa</span>
            </div>

            <form action="{{ route('siswa.logout') }}" method="POST"
                onsubmit="return confirm('Keluar dari portal E-Learning?')">
                @csrf
                <button type="submit"
                    class="px-3 py-1.5 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-200 transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-power-off text-[11px]"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </header>

    <main class="flex-1 max-w-3xl w-full mx-auto px-4 sm:px-6 py-5 sm:py-6 space-y-5">

        <!-- Alerts -->
        @if (session('success'))
            <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold space-y-1">
                <div class="flex items-center gap-2 font-bold">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                    <span>Gagal menyimpan perubahan</span>
                </div>
                <ul class="list-disc list-inside pl-1 space-y-0.5 font-medium">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- KARTU IDENTITAS UTAMA -->
        <section class="bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 rounded-2xl p-5 sm:p-6 text-white shadow-sm border border-slate-800">
            <div class="flex items-center gap-4">
                <div class="relative shrink-0">
                    @if (!empty($fotoUrl))
                        <img src="{{ $fotoUrl }}" alt="Foto {{ $namaSiswa }}"
                            class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border-2 border-white/30 shadow-md bg-white">
                    @else
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 border-2 border-white/30 shadow-md flex items-center justify-center text-xl sm:text-2xl font-extrabold text-white">
                            {{ $inisial }}
                        </div>
                    @endif
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-blue-500/20 border border-blue-400/30 text-blue-200 text-[10px] font-bold uppercase tracking-wider">
                        <i class="fa-solid fa-user-graduate"></i>
                        <span>{{ $namaKelas }}</span>
                    </span>
                    <h1 class="text-lg sm:text-xl font-extrabold tracking-tight truncate">{{ $namaSiswa }}</h1>
                    <p class="text-xs text-slate-300 truncate">
                        NISN: <b class="text-white">{{ $nisnSiswa }}</b> &bull; {{ $namaSekolah }}
                    </p>
                </div>
            </div>

            <!-- Ringkasan Belajar -->
            <div class="grid grid-cols-3 gap-2.5 mt-5 pt-4 border-t border-white/10">
                <div class="bg-white/10 rounded-xl p-3 text-center">
                    <p class="text-lg sm:text-xl font-extrabold text-white leading-none">{{ $materiSelesai }}</p>
                    <p class="text-[10px] text-blue-200 font-semibold mt-1">Modul Selesai</p>
                </div>
                <div class="bg-white/10 rounded-xl p-3 text-center">
                    <p class="text-lg sm:text-xl font-extrabold text-white leading-none">{{ $tugasSelesai }}</p>
                    <p class="text-[10px] text-blue-200 font-semibold mt-1">LKPD Selesai</p>
                </div>
                <div class="bg-white/10 rounded-xl p-3 text-center">
                    <p class="text-lg sm:text-xl font-extrabold text-emerald-300 leading-none">{{ $rataRataNilai ?? '-' }}</p>
                    <p class="text-[10px] text-blue-200 font-semibold mt-1">Rata-rata Nilai</p>
                </div>
            </div>
        </section>

        <!-- INFORMASI AKUN & EDIT PROFIL -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-id-card"></i>
                </div>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Data Diri Siswa</h2>
                    <p class="text-[11px] text-slate-500">Data akademik dikelola oleh admin sekolah.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Nama Lengkap</span>
                    <span class="font-bold text-slate-800 mt-0.5 block">{{ $namaSiswa }}</span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">NISN</span>
                    <span class="font-bold text-slate-800 mt-0.5 block">{{ $nisnSiswa }}</span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Kelas</span>
                    <span class="font-bold text-slate-800 mt-0.5 block">{{ $namaKelas }}</span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Sekolah</span>
                    <span class="font-bold text-slate-800 mt-0.5 block">{{ $namaSekolah }}</span>
                </div>
                @if (!empty($siswa->ruang) || !empty($siswa->sesi))
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 sm:col-span-2">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Ruang / Sesi</span>
                        <span class="font-bold text-slate-800 mt-0.5 block">
                            {{ $siswa->ruang ?: '-' }} / {{ $siswa->sesi ?: '-' }}
                        </span>
                    </div>
                @endif
            </div>

            <form action="{{ route('siswa.profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 pt-2 border-t border-slate-100">
                @csrf
                <div>
                    <label for="foto" class="block text-xs font-bold text-slate-700 mb-1.5">Foto Profil (Opsional)</label>
                    <input type="file" id="foto" name="foto" accept="image/png,image/jpeg,image/webp"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-slate-200 rounded-xl bg-slate-50 p-1.5 cursor-pointer">
                    <p class="text-[10px] text-slate-400 mt-1">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                </div>

                <div>
                    <label for="alamat" class="block text-xs font-bold text-slate-700 mb-1.5">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="2" placeholder="Masukkan alamat tempat tinggal..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 text-xs text-slate-800 p-3 outline-none transition">{{ old('alamat', $siswa->alamat ?? '') }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Profil</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- UBAH PASSWORD -->
        <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Ganti Password</h2>
                    <p class="text-[11px] text-slate-500">Gunakan password yang mudah diingat namun aman.</p>
                </div>
            </div>

            <form action="{{ route('siswa.profil.password') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label for="password_lama" class="block text-xs font-bold text-slate-700 mb-1.5">Password Saat Ini</label>
                    <input type="password" id="password_lama" name="password_lama" required
                        placeholder="Masukkan password saat ini"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 text-xs text-slate-800 px-3.5 py-2.5 outline-none transition">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="password_baru" class="block text-xs font-bold text-slate-700 mb-1.5">Password Baru</label>
                        <input type="password" id="password_baru" name="password_baru" required minlength="6"
                            placeholder="Minimal 6 karakter"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 text-xs text-slate-800 px-3.5 py-2.5 outline-none transition">
                    </div>
                    <div>
                        <label for="password_baru_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Password Baru</label>
                        <input type="password" id="password_baru_confirmation" name="password_baru_confirmation" required minlength="6"
                            placeholder="Ulangi password baru"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 text-xs text-slate-800 px-3.5 py-2.5 outline-none transition">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-amber-600 text-white text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-key"></i>
                        <span>Ubah Password</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- TOMBOL KELUAR (MOBILE FRIENDLY) -->
        <section class="bg-white rounded-2xl border border-rose-200 p-4 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-xs font-extrabold text-rose-700">Keluar dari Akun</h2>
                <p class="text-[11px] text-slate-500">Akhiri sesi belajar di perangkat ini.</p>
            </div>
            <form action="{{ route('siswa.logout') }}" method="POST"
                onsubmit="return confirm('Keluar dari portal E-Learning?')">
                @csrf
                <button type="submit"
                    class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </section>

    </main>

    <footer class="py-3.5 text-center text-[11px] text-slate-500 border-t border-slate-200 bg-white mt-auto">
        &copy; {{ date('Y') }} Portal E-Learning - {{ $namaSekolah }}.
    </footer>

    @include('layouts.siswa-navbar')

</body>

</html>
