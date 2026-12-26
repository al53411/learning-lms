<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Portal E-Learning</title>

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
    </style>
</head>

<body
    class="min-h-screen min-h-[100dvh] w-full bg-slate-50 text-slate-800 font-sans antialiased selection:bg-blue-600 selection:text-white">

    <div class="min-h-screen min-h-[100dvh] grid grid-cols-1 lg:grid-cols-12">

        <!-- KIRI: Branding & Informasi Portal (Desktop) -->
        <div
            class="hidden lg:flex lg:col-span-6 relative bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 text-white p-12 xl:p-16 flex-col justify-between overflow-hidden">
            <div class="absolute inset-0 bg-grid-pattern opacity-60 pointer-events-none"></div>
            <div class="absolute -top-24 -left-24 w-96 h-96 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-32 -right-24 w-[28rem] h-[28rem] bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Header Brand -->
            <div class="relative z-10 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/10 backdrop-blur border border-white/15 flex items-center justify-center">
                    <i class="fa-solid fa-graduation-cap text-blue-300 text-lg"></i>
                </div>
                <div>
                    <span class="font-extrabold text-lg tracking-tight block leading-none">Portal E-Learning</span>
                    <span class="text-[11px] font-medium text-blue-200/80 tracking-wider uppercase">Learning Management System</span>
                </div>
            </div>

            <!-- Konten Utama Kiri -->
            <div class="relative z-10 my-auto py-8 max-w-lg">
                <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-3xl p-7 mb-8 shadow-2xl">
                    <img src="{{ asset('logo.png') }}" alt="Logo E-Learning"
                        class="w-full max-w-[240px] mx-auto h-auto object-contain drop-shadow-lg">
                </div>

                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/30 text-blue-200 text-xs font-semibold mb-4">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Portal Admin, Kepala Sekolah &amp; Guru
                </span>

                <h2 class="text-2xl xl:text-3xl font-extrabold leading-tight tracking-tight text-white mb-3">
                    Kelola Pembelajaran Digital dan Pemantauan Kelas dalam Satu Portal.
                </h2>
                <p class="text-sm text-slate-300 leading-relaxed mb-7">
                    Akses mudah menggunakan Email, NIP, atau akun Google terdaftar untuk mengelola modul, LKPD, post-test, dan administrasi sekolah.
                </p>

                <div class="grid grid-cols-3 gap-3">
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-3.5">
                        <i class="fa-solid fa-book-open text-blue-400 text-sm mb-1.5 block"></i>
                        <div class="text-xs font-bold text-white">Modul &amp; Materi</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Kelola bahan ajar</div>
                    </div>
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-3.5">
                        <i class="fa-solid fa-file-pen text-emerald-400 text-sm mb-1.5 block"></i>
                        <div class="text-xs font-bold text-white">LKPD Digital</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Tugas &amp; penilaian</div>
                    </div>
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-3.5">
                        <i class="fa-solid fa-building-columns text-amber-400 text-sm mb-1.5 block"></i>
                        <div class="text-xs font-bold text-white">Multi Lembaga</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Daftar mandiri</div>
                    </div>
                </div>
            </div>

            <!-- Footer Kiri -->
            <div class="relative z-10 flex items-center justify-between text-xs text-slate-400 border-t border-white/10 pt-5">
                <span>&copy; {{ date('Y') }} Portal E-Learning</span>
                <span>Sistem Pembelajaran Sekolah</span>
            </div>
        </div>

        <!-- KANAN: Form Login -->
        <div class="lg:col-span-6 flex flex-col items-center justify-center p-5 sm:p-8 lg:p-12 bg-slate-50 relative">
            <div class="w-full max-w-[440px]">

                <!-- Logo Mobile -->
                <div class="flex lg:hidden flex-col items-center text-center mb-5">
                    <img src="{{ asset('logo.png') }}" alt="Logo E-Learning" class="w-24 h-auto object-contain mb-2">
                    <span class="text-xs font-bold uppercase tracking-widest text-blue-600">Portal E-Learning</span>
                </div>

                <!-- Card Form Login -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/60 p-6 sm:p-8">

                    <!-- Header Form -->
                    <div class="mb-6">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-100 text-[11px] font-bold mb-3">
                            <i class="fa-solid fa-user-shield text-[10px]"></i>
                            Login Admin / KS / Guru
                        </span>
                        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                            Selamat Datang Kembali
                        </h1>

                            <!-- Form Login Manual -->
                    <form method="POST" action="{{ route('login') }}" id="loginForm" class="space-y-4">
                        @csrf

                        <!-- Input Email / NIP / NIK -->
                        <div>
                            <label for="login" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Email / NIP / NIK
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-slate-400 text-sm pointer-events-none">
                                    <i class="fa-regular fa-id-card"></i>
                                </span>
                                <input type="text" id="login" name="login" value="{{ old('login', session('google_unregistered_email')) }}" required autofocus
                                    autocomplete="username"
                                    class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition-all"
                                    placeholder="nama@gmail.com atau NIP / NIK">
                            </div>
                        </div>

                        <!-- Input Password -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-xs font-bold text-slate-700">
                                    Kata Sandi
                                </label>
                                @if (Route::has('password.request'))
                                    <a href="{{ route('password.request') }}"
                                        class="text-xs text-blue-600 hover:text-blue-700 font-semibold transition-colors">
                                        Lupa kata sandi?
                                    </a>
                                @endif
                            </div>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-slate-400 text-sm pointer-events-none">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                                <input type="password" id="password" name="password" required
                                    autocomplete="current-password"
                                    class="w-full pl-10 pr-11 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition-all"
                                    placeholder="Masukkan kata sandi">
                                <button type="button" id="togglePassword" aria-label="Tampilkan kata sandi"
                                    class="absolute right-3 text-slate-400 hover:text-slate-600 focus:outline-none p-1.5 cursor-pointer">
                                    <i class="fa-solid fa-eye text-sm" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Remember Me -->
                        <div class="flex items-center justify-between pt-0.5">
                            <label class="inline-flex items-center text-xs font-medium text-slate-600 cursor-pointer select-none">
                                <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}
                                    class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 mr-2">
                                Ingat sesi saya
                            </label>
                        </div>

                        <!-- Tombol Submit -->
                        <button type="submit" id="btnSubmitLogin"
                            class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-bold rounded-xl shadow-lg shadow-blue-600/25 transition-all duration-150 text-sm flex items-center justify-center gap-2 cursor-pointer">
                            <span id="btnLoginText">Masuk ke Portal</span>
                            <i class="fa-solid fa-arrow-right text-xs" id="btnLoginIcon"></i>
                        </button>
                    </form>


                       
                    </div>

                    <!-- Alert Status / Sukses -->
                    @if (session('status') || session('success'))
                        <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-sm mt-0.5 shrink-0"></i>
                            <div class="font-medium leading-relaxed">
                                {{ session('success') ?? session('status') }}
                            </div>
                        </div>
                    @endif

                    <!-- Alert Error Laravel -->
                    @if ($errors->any())
                        <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs space-y-2">
                            <div class="flex items-start gap-2.5">
                                <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm mt-0.5 shrink-0"></i>
                                <ul class="space-y-1 font-medium leading-relaxed">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>

                            @if (session('google_unregistered_email'))
                                <div class="pl-6 pt-1">
                                    <a href="{{ route('lembaga.register') }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] transition">
                                        <i class="fa-solid fa-building-circle-check"></i>
                                        <span>Daftarkan Lembaga dengan Email Ini</span>
                                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Tombol Login Google -->
                    <a href="{{ route('auth.google.redirect') }}" id="btnGoogleLogin"
                        class="w-full py-3 px-4 bg-white hover:bg-slate-50 active:scale-[0.99] text-slate-700 border border-slate-300 hover:border-slate-400 font-bold rounded-xl shadow-sm transition-all duration-150 text-sm flex items-center justify-center gap-3">
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                        </svg>
                        <span>Masuk dengan Google</span>
                    </a>
                    <p class="text-[11px] text-slate-400 text-center mt-2">
                        Gunakan email Google Admin / Kepala Sekolah / Guru yang terdaftar.
                    </p>

                    <!-- Divider -->
                    <div class="relative my-5">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-slate-200"></div>
                        </div>
                    </div>

                    <!-- CTA Pendaftaran Lembaga -->
                    <div class="mt-6 p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800">Lembaga belum terdaftar?</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Daftarkan sekolah Anda secara mandiri.</div>
                        </div>
                        <a href="{{ route('lembaga.register') }}"
                            class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                            <i class="fa-solid fa-plus text-[10px]"></i>
                            <span>Daftar</span>
                        </a>
                    </div>

                    <!-- Link Portal Siswa -->
                    @if (Route::has('siswa.login'))
                        <div class="mt-4 text-center">
                            <a href="{{ route('siswa.login') }}"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-blue-600 transition-colors">
                                <i class="fa-solid fa-user-graduate text-[11px]"></i>
                                <span>Login sebagai Siswa (NISN)? Masuk di sini</span>
                            </a>
                        </div>
                    @endif

                    <!-- Footer Include di Dalam Card -->
                    <div class="mt-5 pt-4 border-t border-slate-100 text-center">
                        @include('partials.footer')
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');

            if (togglePassword && passwordInput && eyeIcon) {
                togglePassword.addEventListener('click', function () {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    eyeIcon.classList.toggle('fa-eye', !isPassword);
                    eyeIcon.classList.toggle('fa-eye-slash', isPassword);
                });
            }

            const loginForm = document.getElementById('loginForm');
            const btnSubmit = document.getElementById('btnSubmitLogin');
            const btnText = document.getElementById('btnLoginText');
            const btnIcon = document.getElementById('btnLoginIcon');

            if (loginForm && btnSubmit) {
                loginForm.addEventListener('submit', function () {
                    btnSubmit.disabled = true;
                    btnSubmit.classList.add('opacity-80', 'cursor-not-allowed');
                    if (btnText) btnText.textContent = 'Memproses...';
                    if (btnIcon) btnIcon.className = 'fa-solid fa-circle-notch fa-spin text-xs';
                });
            }
        });
    </script>
</body>

</html>
