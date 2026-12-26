<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Lembaga — Portal E-Learning</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        .bg-grid-pattern {
            background-image: radial-gradient(rgba(255, 255, 255, 0.14) 1px, transparent 1px);
            background-size: 24px 24px;
        }
        .berita-scroll::-webkit-scrollbar {
            width: 4px;
        }
        .berita-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .berita-scroll::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.25);
            border-radius: 9999px;
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 font-sans antialiased selection:bg-blue-600 selection:text-white overflow-x-hidden">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">

        <!-- KIRI: Branding, Berita SuperAdmin & Panduan Singkat (Desktop) -->
        <div
            class="hidden lg:flex lg:col-span-4 xl:col-span-4 relative bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 text-white p-8 xl:p-12 flex-col justify-between overflow-hidden">
            <div class="absolute inset-0 bg-grid-pattern opacity-60 pointer-events-none"></div>
            <div class="absolute -top-24 -left-24 w-80 h-80 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -right-24 w-80 h-80 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Brand -->
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/10 backdrop-blur border border-white/15 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-graduation-cap text-blue-300 text-lg"></i>
                </div>
                <div>
                    <span class="font-extrabold text-lg tracking-tight block leading-none">Portal E-Learning</span>
                    <span class="text-[11px] font-medium text-blue-200/80 tracking-wider uppercase">Registrasi Lembaga</span>
                </div>
            </div>

            <!-- Berita / Fallback Logo & Panduan -->
            <div class="relative z-10 my-auto py-8 space-y-6">
                @php
                    $listBerita = collect($beritas ?? $daftarBerita ?? []);
                @endphp

                @if ($listBerita->isNotEmpty())
                    <!-- Daftar Berita / Pengumuman dari SuperAdmin -->
                    <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl p-4 shadow-2xl space-y-3">
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-white/15">
                            <span class="inline-flex items-center gap-1.5 text-xs font-extrabold text-amber-300 uppercase tracking-wider">
                                <i class="fa-solid fa-bullhorn"></i>
                                <span>Berita &amp; Info Terbaru</span>
                            </span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white/15 text-blue-100 shrink-0">
                                {{ $listBerita->count() }} Info
                            </span>
                        </div>

                        <div class="space-y-2.5 max-h-60 overflow-y-auto pr-1 berita-scroll">
                            @foreach ($listBerita as $b)
                                @php
                                    $gambarBerita = (string) ($b->gambar ?? '');
                                    $gambarUrl = $gambarBerita !== ''
                                        ? (preg_match('/^https?:\/\//i', $gambarBerita) ? $gambarBerita : asset('storage/' . ltrim($gambarBerita, '/')))
                                        : '';
                                @endphp
                                <div class="bg-white/5 hover:bg-white/10 border border-white/10 rounded-xl p-3 transition">
                                    <div class="flex items-start gap-2.5">
                                        @if ($gambarUrl !== '')
                                            <img src="{{ $gambarUrl }}" alt="{{ $b->judul ?? $b->title ?? 'Berita' }}"
                                                class="w-12 h-12 rounded-lg object-cover shrink-0 border border-white/15">
                                        @else
                                            <div class="w-10 h-10 rounded-lg bg-blue-500/25 border border-blue-400/30 flex items-center justify-center shrink-0 text-blue-200">
                                                <i class="fa-regular fa-newspaper text-sm"></i>
                                            </div>
                                        @endif

                                        <div class="min-w-0 flex-1">
                                            <h3 class="text-xs font-bold text-white leading-snug line-clamp-2">
                                                {{ $b->judul ?? $b->title ?? 'Pengumuman' }}
                                            </h3>
                                            <p class="text-[11px] text-slate-300/90 mt-1 line-clamp-2 leading-relaxed">
                                                {{ \Illuminate\Support\Str::limit(strip_tags((string) ($b->isi ?? $b->konten ?? $b->deskripsi ?? '')), 85) }}
                                            </p>
                                            @if (!empty($b->created_at))
                                                <div class="text-[10px] text-blue-200/70 mt-1.5 flex items-center gap-1">
                                                    <i class="fa-regular fa-calendar"></i>
                                                    <span>{{ \Carbon\Carbon::parse($b->created_at)->locale('id')->translatedFormat('d M Y') }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <!-- Fallback Logo jika belum ada berita -->
                    <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl p-5 shadow-2xl w-fit">
                        <img src="{{ asset('logo.png') }}" alt="Logo E-Learning"
                            class="w-full max-w-[140px] h-auto object-contain drop-shadow-lg">
                    </div>
                @endif

                <div>
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-xs font-semibold mb-3">
                        <i class="fa-solid fa-building-circle-check text-[11px]"></i>
                        Pendaftaran Mandiri Lembaga
                    </span>
                    <h2 class="text-2xl font-extrabold leading-tight tracking-tight text-white mb-2.5">
                        Daftarkan Sekolah Anda dalam Hitungan Menit.
                    </h2>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        Jika lembaga Anda belum ditambahkan oleh SuperAdmin, silakan isi formulir pendaftaran untuk membuat akun Admin / Kepala Sekolah secara langsung.
                    </p>
                </div>

                <div class="space-y-3">
                    <div class="flex items-start gap-3 bg-white/5 border border-white/10 rounded-2xl p-3.5">
                        <span class="w-6 h-6 rounded-lg bg-blue-500/30 text-blue-200 text-xs font-extrabold flex items-center justify-center shrink-0">1</span>
                        <div>
                            <div class="text-xs font-bold text-white">Lengkapi Identitas Lembaga</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Masukkan NPSN, nama sekolah, jenjang, status, dan alamat.</div>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 bg-white/5 border border-white/10 rounded-2xl p-3.5">
                        <span class="w-6 h-6 rounded-lg bg-blue-500/30 text-blue-200 text-xs font-extrabold flex items-center justify-center shrink-0">2</span>
                        <div>
                            <div class="text-xs font-bold text-white">Buat Akun Admin / KS</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Gunakan email Google aktif agar bisa login 1-klik dengan Google.</div>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 bg-white/5 border border-white/10 rounded-2xl p-3.5">
                        <span class="w-6 h-6 rounded-lg bg-blue-500/30 text-blue-200 text-xs font-extrabold flex items-center justify-center shrink-0">3</span>
                        <div>
                            <div class="text-xs font-bold text-white">Langsung Kelola Portal</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Tambahkan guru, kelas, dan siswa dari dashboard sekolah Anda.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative z-10 text-xs text-slate-400 border-t border-white/10 pt-5">
                &copy; {{ date('Y') }} Portal E-Learning
            </div>
        </div>

        <!-- KANAN: Form Pendaftaran Lembaga -->
        <div class="lg:col-span-8 xl:col-span-8 flex flex-col items-center justify-center p-4 sm:p-8 lg:p-10 bg-slate-50">
            <div class="w-full max-w-2xl">

                <!-- Header Mobile -->
                <div class="flex lg:hidden items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ asset('logo.png') }}" alt="Logo E-Learning" class="w-10 h-10 object-contain shrink-0">
                        <div class="min-w-0">
                            <div class="font-extrabold text-sm text-slate-900 leading-tight truncate">Portal E-Learning</div>
                            <div class="text-[11px] text-blue-600 font-semibold truncate">Pendaftaran Lembaga Baru</div>
                        </div>
                    </div>
                    <a href="{{ route('login') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 bg-white border border-slate-200 px-3 py-1.5 rounded-xl transition shrink-0">
                        <i class="fa-solid fa-arrow-left text-[10px]"></i>
                        <span>Login</span>
                    </a>
                </div>

                <!-- Card Form -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/60 p-5 sm:p-8">

                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-6">
                        <div class="min-w-0">
                            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                                Daftar Lembaga Baru
                            </h1>
                            <p class="text-slate-500 text-xs sm:text-sm mt-1">
                                Buat profil lembaga dan akun Kepala Sekolah / Admin Sekolah Anda.
                            </p>
                        </div>
                        <a href="{{ route('login') }}"
                            class="hidden lg:inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 bg-slate-100 hover:bg-blue-50 px-3.5 py-2 rounded-xl transition shrink-0">
                            <i class="fa-solid fa-arrow-left text-[10px]"></i>
                            <span>Kembali ke Login</span>
                        </a>
                    </div>

                    <!-- Info Tautan Google Otomatis -->
                    @if (!empty($googlePending['email']))
                        <div class="mb-5 p-3.5 bg-blue-50 border border-blue-200 text-blue-800 rounded-2xl text-xs flex items-start gap-2.5">
                            <i class="fa-brands fa-google text-blue-600 text-sm mt-0.5 shrink-0"></i>
                            <div class="leading-relaxed">
                                Akun Google <span class="font-bold">{{ $googlePending['email'] }}</span> terdeteksi. Email tersebut akan otomatis ditautkan setelah pendaftaran selesai sehingga Anda bisa login menggunakan Google.
                            </div>
                        </div>
                    @endif

                    <!-- Error Summary -->
                    @if ($errors->any())
                        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm mt-0.5 shrink-0"></i>
                            <ul class="space-y-1 font-medium leading-relaxed">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Error Password Mismatch (Client-side) -->
                    <div id="pwdMismatchAlert" class="hidden mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm shrink-0"></i>
                        <span class="font-medium">Konfirmasi kata sandi tidak cocok dengan kata sandi.</span>
                    </div>

                    <form method="POST" action="{{ route('lembaga.register.store') }}" id="registerLembagaForm" class="space-y-6">
                        @csrf

                        <!-- BAGIAN 1: DATA LEMBAGA -->
                        <div>
                            <h2 class="text-xs font-extrabold text-blue-700 uppercase tracking-wider pb-2 border-b border-slate-200 flex items-center gap-2 mb-4">
                                <i class="fa-solid fa-school"></i>
                                1. Identitas Lembaga / Sekolah
                            </h2>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- NPSN -->
                                <div>
                                    <label for="npsn" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        NPSN <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" id="npsn" name="npsn" inputmode="numeric" value="{{ old('npsn') }}" required
                                        placeholder="Contoh: 20501234"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border @error('npsn') border-rose-400 @else border-slate-200 @enderror rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                    @error('npsn')
                                        <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Nama Sekolah -->
                                <div>
                                    <label for="nama_sekolah" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Nama Lembaga / Sekolah <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" id="nama_sekolah" name="nama_sekolah" value="{{ old('nama_sekolah') }}" required
                                        placeholder="Contoh: SDN Harapan Bangsa"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border @error('nama_sekolah') border-rose-400 @else border-slate-200 @enderror rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                    @error('nama_sekolah')
                                        <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Jenjang -->
                                <div>
                                    <label for="jenjang" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Jenjang <span class="text-rose-500">*</span>
                                    </label>
                                    <select id="jenjang" name="jenjang" required
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border @error('jenjang') border-rose-400 @else border-slate-200 @enderror rounded-xl text-base sm:text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                        <option value="" disabled {{ old('jenjang') ? '' : 'selected' }}>-- Pilih Jenjang --</option>
                                        <option value="PAUD" {{ old('jenjang') === 'PAUD' ? 'selected' : '' }}>PAUD</option>
                                        <option value="TK" {{ old('jenjang') === 'TK' ? 'selected' : '' }}>TK / RA</option>
                                        <option value="SD" {{ old('jenjang') === 'SD' ? 'selected' : '' }}>SD / MI</option>
                                        <option value="SMP" {{ old('jenjang') === 'SMP' ? 'selected' : '' }}>SMP / MTs</option>
                                        <option value="SMA" {{ old('jenjang') === 'SMA' ? 'selected' : '' }}>SMA / MA</option>
                                        <option value="SMK" {{ old('jenjang') === 'SMK' ? 'selected' : '' }}>SMK</option>
                                    </select>
                                    @error('jenjang')
                                        <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Status -->
                                <div>
                                    <label for="status" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Status Lembaga <span class="text-rose-500">*</span>
                                    </label>
                                    <select id="status" name="status" required
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border @error('status') border-rose-400 @else border-slate-200 @enderror rounded-xl text-base sm:text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                        <option value="" disabled {{ old('status') ? '' : 'selected' }}>-- Pilih Status --</option>
                                        <option value="Negeri" {{ old('status') === 'Negeri' ? 'selected' : '' }}>Negeri</option>
                                        <option value="Swasta" {{ old('status') === 'Swasta' ? 'selected' : '' }}>Swasta</option>
                                    </select>
                                    @error('status')
                                        <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Alamat -->
                                <div class="sm:col-span-2">
                                    <label for="alamat" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Alamat Lengkap <span class="text-rose-500">*</span>
                                    </label>
                                    <textarea id="alamat" name="alamat" rows="2" required
                                        placeholder="Jl. Raya Pendidikan No. 1, RT 01 / RW 02"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border @error('alamat') border-rose-400 @else border-slate-200 @enderror rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">{{ old('alamat') }}</textarea>
                                    @error('alamat')
                                        <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Kecamatan -->
                                <div>
                                    <label for="kecamatan" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Kecamatan
                                    </label>
                                    <input type="text" id="kecamatan" name="kecamatan" value="{{ old('kecamatan') }}"
                                        placeholder="Opsional"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                </div>

                                <!-- Kabupaten / Kota -->
                                <div>
                                    <label for="kabupaten_kota" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Kabupaten / Kota
                                    </label>
                                    <input type="text" id="kabupaten_kota" name="kabupaten_kota" value="{{ old('kabupaten_kota') }}"
                                        placeholder="Opsional"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                </div>

                                <!-- Provinsi -->
                                <div>
                                    <label for="provinsi" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Provinsi
                                    </label>
                                    <input type="text" id="provinsi" name="provinsi" value="{{ old('provinsi') }}"
                                        placeholder="Opsional"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                </div>

                                <!-- Telepon -->
                                <div>
                                    <label for="telepon" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        No. Telepon / WhatsApp
                                    </label>
                                    <input type="tel" id="telepon" name="telepon" value="{{ old('telepon') }}"
                                        placeholder="Contoh: 081234567890"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                </div>
                            </div>
                        </div>

                        <!-- BAGIAN 2: AKUN ADMIN / KEPALA SEKOLAH -->
                        <div>
                            <h2 class="text-xs font-extrabold text-blue-700 uppercase tracking-wider pb-2 border-b border-slate-200 flex items-center gap-2 mb-4">
                                <i class="fa-solid fa-user-shield"></i>
                                2. Akun Penanggung Jawab (Admin / Kepala Sekolah)
                            </h2>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Peran Akun -->
                                <div>
                                    <label for="role" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Peran Akun <span class="text-rose-500">*</span>
                                    </label>
                                    <select id="role" name="role" required
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border @error('role') border-rose-400 @else border-slate-200 @enderror rounded-xl text-base sm:text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                        <option value="kepsek" {{ old('role', 'kepsek') === 'kepsek' ? 'selected' : '' }}>Kepala Sekolah (KS)</option>
                                        <option value="admin_sekolah" {{ old('role') === 'admin_sekolah' ? 'selected' : '' }}>Admin Sekolah</option>
                                    </select>
                                    @error('role')
                                        <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Nama Lengkap -->
                                <div>
                                    <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Nama Lengkap <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" id="name" name="name" value="{{ old('name', $googlePending['name'] ?? '') }}" required
                                        placeholder="Nama lengkap &amp; gelar"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border @error('name') border-rose-400 @else border-slate-200 @enderror rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                    @error('name')
                                        <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Email Login (Google) -->
                                <div>
                                    <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Email Akun (Disarankan Google) <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="email" id="email" name="email" value="{{ old('email', $googlePending['email'] ?? '') }}" required
                                        placeholder="nama@gmail.com"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border @error('email') border-rose-400 @else border-slate-200 @enderror rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                    @error('email')
                                        <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- NIP -->
                                <div>
                                    <label for="nip" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        NIP (Opsional)
                                    </label>
                                    <input type="text" id="nip" name="nip" inputmode="numeric" value="{{ old('nip') }}"
                                        placeholder="Bisa dikosongkan"
                                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                </div>

                                <!-- Password -->
                                <div>
                                    <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Kata Sandi <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative flex items-center">
                                        <input type="password" id="password" name="password" required minlength="8"
                                            placeholder="Minimal 8 karakter"
                                            class="w-full px-3.5 pr-10 py-2.5 bg-slate-50 border @error('password') border-rose-400 @else border-slate-200 @enderror rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                        <button type="button" data-toggle-target="password"
                                            class="toggle-pwd absolute right-3 text-slate-400 hover:text-slate-600 p-1 cursor-pointer"
                                            aria-label="Tampilkan kata sandi">
                                            <i class="fa-solid fa-eye text-xs"></i>
                                        </button>
                                    </div>
                                    @error('password')
                                        <p class="text-[11px] text-rose-600 mt-1 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Konfirmasi Password -->
                                <div>
                                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Konfirmasi Kata Sandi <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative flex items-center">
                                        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8"
                                            placeholder="Ulangi kata sandi"
                                            class="w-full px-3.5 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-base sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition">
                                        <button type="button" data-toggle-target="password_confirmation"
                                            class="toggle-pwd absolute right-3 text-slate-400 hover:text-slate-600 p-1 cursor-pointer"
                                            aria-label="Tampilkan konfirmasi kata sandi">
                                            <i class="fa-solid fa-eye text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                            <p class="text-xs text-slate-500 text-center sm:text-left">
                                Sudah punya akun?
                                <a href="{{ route('login') }}" class="font-bold text-blue-600 hover:text-blue-700">Masuk di sini</a>
                            </p>
                            <button type="submit" id="btnSubmitRegister"
                                class="w-full sm:w-auto px-6 py-3 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-bold rounded-xl shadow-lg shadow-blue-600/25 transition-all text-sm flex items-center justify-center gap-2 cursor-pointer">
                                <span id="btnRegText">Daftarkan Lembaga &amp; Masuk</span>
                                <i class="fa-solid fa-arrow-right text-xs" id="btnRegIcon"></i>
                            </button>
                        </div>
                    </form>

                    <div class="mt-6 pt-4 border-t border-slate-100 text-center">
                        @include('partials.footer')
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.toggle-pwd').forEach(btn => {
                btn.addEventListener('click', function () {
                    const input = document.getElementById(this.dataset.toggleTarget);
                    const icon = this.querySelector('i');
                    if (!input || !icon) return;
                    const isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';
                    icon.classList.toggle('fa-eye', !isPassword);
                    icon.classList.toggle('fa-eye-slash', isPassword);
                });
            });

            const form = document.getElementById('registerLembagaForm');
            const submitBtn = document.getElementById('btnSubmitRegister');
            const text = document.getElementById('btnRegText');
            const icon = document.getElementById('btnRegIcon');
            const pwd = document.getElementById('password');
            const pwdConf = document.getElementById('password_confirmation');
            const mismatchAlert = document.getElementById('pwdMismatchAlert');

            if (form && submitBtn) {
                form.addEventListener('submit', function (e) {
                    if (pwd && pwdConf && pwd.value !== pwdConf.value) {
                        e.preventDefault();
                        if (mismatchAlert) mismatchAlert.classList.remove('hidden');
                        pwdConf.focus();
                        return;
                    }
                    if (mismatchAlert) mismatchAlert.classList.add('hidden');
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
                    if (text) text.textContent = 'Mendaftarkan...';
                    if (icon) icon.className = 'fa-solid fa-circle-notch fa-spin text-xs';
                });
            }
        });
    </script>
</body>

</html>