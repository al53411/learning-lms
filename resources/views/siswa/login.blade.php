<!DOCTYPE html>
<html lang="id" class="h-full">

@php
    $finalLogo = asset('logo.png');

    if (!empty($logoUrl)) {
        $parsedPath = ltrim((string) parse_url($logoUrl, PHP_URL_PATH), '/');
        if ($parsedPath !== '' && file_exists(public_path($parsedPath))) {
            $finalLogo = $logoUrl;
        }
    }
@endphp

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Siswa — Portal E-Learning</title>

    <!-- Google Fonts & Font Awesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ $finalLogo }}">

    <!-- Tailwind CSS -->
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
            background-image: radial-gradient(rgba(255, 255, 255, 0.16) 1px, transparent 1px);
            background-size: 24px 24px;
        }
    </style>
</head>

<body
    class="min-h-screen min-h-[100dvh] w-full bg-slate-50 text-slate-800 font-sans antialiased selection:bg-blue-600 selection:text-white">

    <div class="min-h-screen min-h-[100dvh] grid grid-cols-1 lg:grid-cols-12">

        <!-- KIRI: Branding & Panduan Singkat Siswa (Desktop) -->
        <div
            class="hidden lg:flex lg:col-span-6 relative bg-gradient-to-br from-blue-900 via-blue-800 to-indigo-950 text-white p-12 xl:p-16 flex-col justify-between overflow-hidden">
            <div class="absolute inset-0 bg-grid-pattern opacity-60 pointer-events-none"></div>
            <div class="absolute -top-24 -left-24 w-96 h-96 bg-sky-400/20 rounded-full blur-3xl pointer-events-none">
            </div>
            <div
                class="absolute -bottom-28 -right-24 w-[26rem] h-[26rem] bg-indigo-500/25 rounded-full blur-3xl pointer-events-none">
            </div>

            <!-- Header Brand -->
            <div class="relative z-10 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div
                        class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur border border-white/20 p-2 flex items-center justify-center">
                        <img src="{{ $finalLogo }}" onerror="this.onerror=null;this.src='{{ asset('logo.png') }}';"
                            alt="Logo E-Learning" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <span class="font-extrabold text-lg tracking-tight block leading-none">Portal E-Learning</span>
                        <span class="text-[11px] font-medium text-blue-200 tracking-wider uppercase">Ruang Belajar
                            Siswa</span>
                    </div>
                </div>
                <span
                    class="px-3 py-1 rounded-full bg-white/15 border border-white/25 text-[11px] font-bold tracking-wider uppercase">
                    Akun Siswa
                </span>
            </div>

            <!-- Konten Utama Kiri -->
            <div class="relative z-10 my-auto py-8 max-w-lg">
                <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-3xl p-7 mb-8 shadow-2xl">
                    <img src="{{ $finalLogo }}" onerror="this.onerror=null;this.src='{{ asset('logo.png') }}';"
                        alt="Ruang Belajar Siswa"
                        class="w-full max-w-[240px] mx-auto h-auto object-contain drop-shadow-lg">
                </div>

                <span
                    class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-400/20 border border-sky-300/30 text-sky-100 text-xs font-semibold mb-4">
                    <i class="fa-solid fa-sparkles text-amber-300"></i>
                    Siap Belajar Hari Ini
                </span>

                <h2 class="text-2xl xl:text-3xl font-extrabold leading-tight tracking-tight text-white mb-3">
                    Akses Materi Pelajaran dan Kerjakan LKPD Secara Mandiri.
                </h2>
                <p class="text-sm text-blue-100/90 leading-relaxed mb-7">
                    Gunakan NISN dan kata sandi yang diberikan oleh wali kelas untuk membaca modul pembelajaran,
                    menyimak video materi, dan mengumpulkan tugas.
                </p>

                <div class="grid grid-cols-3 gap-3">
                    <div class="bg-white/10 border border-white/15 rounded-2xl p-3.5">
                        <i class="fa-solid fa-book-open-reader text-sky-300 text-sm mb-1.5 block"></i>
                        <div class="text-xs font-bold text-white">Modul Kelas</div>
                        <div class="text-[11px] text-blue-200 mt-0.5">Materi terstruktur</div>
                    </div>
                    <div class="bg-white/10 border border-white/15 rounded-2xl p-3.5">
                        <i class="fa-solid fa-clipboard-check text-emerald-300 text-sm mb-1.5 block"></i>
                        <div class="text-xs font-bold text-white">LKPD &amp; Tugas</div>
                        <div class="text-[11px] text-blue-200 mt-0.5">Kirim langsung</div>
                    </div>
                    <div class="bg-white/10 border border-white/15 rounded-2xl p-3.5">
                        <i class="fa-solid fa-award text-amber-300 text-sm mb-1.5 block"></i>
                        <div class="text-xs font-bold text-white">Capaian Belajar</div>
                        <div class="text-[11px] text-blue-200 mt-0.5">Pantau progres</div>
                    </div>
                </div>
            </div>

            <!-- Footer Kiri -->
            <div
                class="relative z-10 flex items-center justify-between text-xs text-blue-200/80 border-t border-white/15 pt-5">
                <span>&copy; {{ date('Y') }} Portal E-Learning Sekolah</span>
                <span>Ruang Belajar Digital</span>
            </div>
        </div>

        <!-- KANAN: Form Login Siswa -->
        <div class="lg:col-span-6 flex flex-col items-center justify-center p-5 sm:p-10 bg-slate-50">
            <div class="w-full max-w-[420px]">

                <!-- Header Mobile -->
                <div class="flex lg:hidden flex-col items-center text-center mb-6">
                    <div
                        class="w-16 h-16 rounded-2xl bg-white border border-slate-200 shadow-sm p-2.5 flex items-center justify-center mb-3">
                        <img src="{{ $finalLogo }}" onerror="this.onerror=null;this.src='{{ asset('logo.png') }}';"
                            alt="Logo E-Learning" class="w-full h-full object-contain">
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-[11px] font-bold uppercase tracking-wider">
                        Portal E-Learning • Siswa
                    </span>
                </div>

                <!-- Card Form Login -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/60 p-7 sm:p-9">

                    <div class="mb-6">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <h1 class="text-2xl sm:text-[26px] font-extrabold text-slate-900 tracking-tight">
                                Masuk Kelas
                            </h1>
                            <span
                                class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold">
                                Siswa
                            </span>
                        </div>
                        <p class="text-slate-500 text-xs sm:text-sm">
                            Masukkan NISN dan kata sandi untuk mengakses materi &amp; LKPD.
                        </p>
                    </div>

                    <!-- Alert Error Validasi -->
                    @if ($errors->any())
                        <div
                            class="mb-5 bg-rose-50 border border-rose-200 text-rose-700 text-xs p-3.5 rounded-2xl space-y-1">
                            @foreach ($errors->all() as $error)
                                <div class="flex items-start gap-2 font-medium">
                                    <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5 shrink-0"></i>
                                    <span>{{ $error }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <!-- Alert Session Error -->
                    @if (session('error'))
                        <div
                            class="mb-5 bg-rose-50 border border-rose-200 text-rose-700 text-xs p-3.5 rounded-2xl flex items-start gap-2 font-medium">
                            <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5 shrink-0"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    <form id="formLoginSiswa" action="{{ route('siswa.login.post') }}" method="POST" class="space-y-4">
                        @csrf

                        <!-- Input NISN -->
                        <div>
                            <label for="nisn" class="block text-xs font-bold text-slate-700 mb-1.5">
                                NISN Siswa
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-slate-400 text-sm pointer-events-none">
                                    <i class="fa-solid fa-id-badge"></i>
                                </span>
                                <input type="text" id="nisn" name="nisn" value="{{ old('nisn') }}" required autofocus
                                    inputmode="numeric" placeholder="Contoh: 0146752372" autocomplete="username"
                                    class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition font-medium">
                            </div>
                        </div>

                        <!-- Input Password -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-xs font-bold text-slate-700">
                                    Kata Sandi
                                </label>
                                <span class="text-[11px] font-semibold text-blue-600">
                                    Bawaan: NISN + *
                                </span>
                            </div>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-slate-400 text-sm pointer-events-none">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                                <input type="password" id="password" name="password" required
                                    placeholder="Masukkan kata sandi" autocomplete="current-password"
                                    class="w-full pl-10 pr-11 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition font-medium">
                                <button type="button" onclick="togglePasswordVisibility()"
                                    aria-label="Tampilkan kata sandi"
                                    class="absolute right-3.5 text-slate-400 hover:text-blue-600 transition p-1">
                                    <i id="eye-icon" class="fa-solid fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Tombol Submit -->
                        <button type="submit" id="btnSubmitSiswa"
                            class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-bold rounded-xl shadow-lg shadow-blue-600/25 transition duration-150 text-sm flex items-center justify-center gap-2 cursor-pointer mt-2">
                            <span>Masuk Kelas</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </form>

                    <!-- Bantuan & Link Login Guru/Admin -->
                    <div
                        class="mt-6 pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                        <span>Lupa sandi? <strong class="text-slate-700">Hubungi Wali Kelas</strong></span>
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="text-blue-600 hover:text-blue-700 font-semibold">
                                Login Guru / Admin →
                            </a>
                        @endif
                    </div>

                </div>
            </div>
        </div>

    </div>

    <!-- Overlay Animasi Saat Form Login Dikirim -->
    <div id="loadingLoginOverlay"
        class="hidden fixed inset-0 bg-slate-950/85 backdrop-blur-sm z-50 flex flex-col items-center justify-center text-white px-4 text-center">
        <div
            class="w-16 h-16 rounded-2xl bg-blue-600 text-white flex items-center justify-center animate-bounce mb-4 shadow-xl shadow-blue-500/30 border border-blue-400/30">
            <i class="fa-solid fa-book-open-reader text-2xl"></i>
        </div>
        <h3 class="text-sm font-extrabold tracking-wide uppercase">Memverifikasi Akun Siswa...</h3>
        <p class="text-xs text-slate-300 mt-1">Menyiapkan ruang belajar dan materi kelas Anda.</p>
    </div>

    <script>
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

        document.getElementById('formLoginSiswa').addEventListener('submit', function () {
            const btn = document.getElementById('btnSubmitSiswa');
            if (btn) btn.disabled = true;
            document.getElementById('loadingLoginOverlay').classList.remove('hidden');
        });
    </script>
</body>

</html>