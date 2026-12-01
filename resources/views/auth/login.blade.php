<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Portal E-Learning</title>

    <!-- Font Awesome & Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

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

    <!-- ================= SPLASH SCREEN ================= -->
    <div id="splash-screen"
        class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-slate-950/95 backdrop-blur-md transition-opacity duration-300 text-white opacity-100">
        <div class="flex flex-col items-center">
            <div
                class="w-16 h-16 bg-gradient-to-tr from-blue-600 to-indigo-500 rounded-2xl flex items-center justify-center mb-4 shadow-xl shadow-blue-500/30 ring-1 ring-white/20">
                <i class="fa-solid fa-book-open-reader text-2xl text-white"></i>
            </div>
            <h2 class="text-xl font-extrabold tracking-wide mb-3">E-Learning</h2>
            <div class="w-7 h-7 border-[3px] border-blue-400 border-t-transparent rounded-full animate-spin"></div>
        </div>
    </div>

    <!-- ================= MAIN LAYOUT ================= -->
    <div class="min-h-screen min-h-[100dvh] grid grid-cols-1 lg:grid-cols-12">

        <!-- KIRI: Branding & Highlight E-Learning (Desktop) -->
        <div
            class="hidden lg:flex lg:col-span-6 xl:col-span-6 relative bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 text-white p-12 xl:p-16 flex-col justify-between overflow-hidden">
            <!-- Dekorasi Cahaya & Pola -->
            <div class="absolute inset-0 bg-grid-pattern opacity-60 pointer-events-none"></div>
            <div class="absolute -top-24 -left-24 w-96 h-96 bg-blue-500/20 rounded-full blur-3xl pointer-events-none">
            </div>
            <div
                class="absolute -bottom-32 -right-24 w-[28rem] h-[28rem] bg-indigo-500/20 rounded-full blur-3xl pointer-events-none">
            </div>

            <!-- Header Brand -->
            <div class="relative z-10 flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-xl bg-white/10 backdrop-blur border border-white/15 flex items-center justify-center">
                    <i class="fa-solid fa-graduation-cap text-blue-300 text-lg"></i>
                </div>
                <div>
                    <span class="font-extrabold text-lg tracking-tight block leading-none">Portal E-Learning</span>
                    <span class="text-[11px] font-medium text-blue-200/80 tracking-wider uppercase">Learning Management
                        System</span>
                </div>
            </div>

            <!-- Konten Utama Kiri -->
            <div class="relative z-10 my-auto py-8 max-w-lg">
                <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-3xl p-7 mb-8 shadow-2xl">
                    <img src="{{ asset('logo.png') }}" alt="Logo E-Learning"
                        class="w-full max-w-[260px] mx-auto h-auto object-contain drop-shadow-lg">
                </div>

                <span
                    class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/30 text-blue-200 text-xs font-semibold mb-4">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Ruang Belajar Digital Terpadu
                </span>

                <h2 class="text-2xl xl:text-3xl font-extrabold leading-tight tracking-tight text-white mb-3">
                    Belajar Lebih Terarah dengan Modul Digital dan LKPD Interaktif.
                </h2>
                <p class="text-sm text-slate-300 leading-relaxed mb-7">
                    Akses materi pembelajaran, panduan belajar bertahap, lembar kerja peserta didik (LKPD), dan
                    pemantauan progres kelas dalam satu portal sekolah.
                </p>

                <!-- 3 Poin Keunggulan Ringkas -->
                <div class="grid grid-cols-3 gap-3">
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-3.5">
                        <i class="fa-solid fa-book-open text-blue-400 text-sm mb-1.5 block"></i>
                        <div class="text-xs font-bold text-white">Modul &amp; Materi</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Belajar bertahap</div>
                    </div>
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-3.5">
                        <i class="fa-solid fa-file-pen text-emerald-400 text-sm mb-1.5 block"></i>
                        <div class="text-xs font-bold text-white">LKPD Digital</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Tugas &amp; penilaian</div>
                    </div>
                    <div class="bg-white/5 border border-white/10 rounded-2xl p-3.5">
                        <i class="fa-solid fa-chart-line text-amber-400 text-sm mb-1.5 block"></i>
                        <div class="text-xs font-bold text-white">Progres Belajar</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Pantau capaian</div>
                    </div>
                </div>
            </div>

            <!-- Footer Kiri -->
            <div
                class="relative z-10 flex items-center justify-between text-xs text-slate-400 border-t border-white/10 pt-5">
                <span>&copy; {{ date('Y') }} Portal E-Learning</span>
                <span>Sistem Pembelajaran Sekolah</span>
            </div>
        </div>

        <!-- KANAN: Form Login -->
        <div
            class="lg:col-span-6 xl:col-span-6 flex flex-col items-center justify-center p-5 sm:p-10 lg:p-12 bg-slate-50 relative">

            <div class="w-full max-w-[420px]">

                <!-- Logo Mobile -->
                <div class="flex lg:hidden flex-col items-center text-center mb-6">
                    <img src="{{ asset('logo.png') }}" alt="Logo E-Learning" class="w-28 h-auto object-contain mb-2">
                    <span class="text-xs font-bold uppercase tracking-widest text-blue-600">Portal E-Learning</span>
                </div>

                <!-- Card Form Login -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/60 p-7 sm:p-9">

                    <!-- Header Form -->
                    <div class="mb-7">
                        <h1 class="text-2xl sm:text-[26px] font-extrabold text-slate-900 tracking-tight">
                            Selamat Datang di E-Learning
                        </h1>
                        <p class="text-slate-500 text-sm mt-1">
                            Masuk menggunakan Email, NIP, atau NISN terdaftar.
                        </p>
                    </div>

                    <!-- Alert Error Laravel -->
                    @if ($errors->any())
                        <div
                            class="mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm mt-0.5 shrink-0"></i>
                            <ul class="space-y-1 font-medium">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Form Login -->
                    <form method="POST" action="{{ route('login') }}" id="loginForm" class="space-y-4">
                        @csrf

                        <!-- Input Email / NIP / NISN -->
                        <div>
                            <label for="login" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Email / NIP / NISN
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-slate-400 text-sm pointer-events-none">
                                    <i class="fa-regular fa-id-card"></i>
                                </span>
                                <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus
                                    autocomplete="username"
                                    class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition-all"
                                    placeholder="Masukkan Email, NIP, atau NISN">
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
                                <button type="button" id="togglePassword" aria-label="Tampilkan password"
                                    class="absolute right-3.5 text-slate-400 hover:text-slate-600 focus:outline-none p-1">
                                    <i class="fa-solid fa-eye text-sm" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Remember Me -->
                        <div class="flex items-center justify-between pt-0.5">
                            <label
                                class="inline-flex items-center text-xs font-medium text-slate-600 cursor-pointer select-none">
                                <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}
                                    class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 mr-2">
                                Ingat sesi saya
                            </label>
                        </div>

                        <!-- Tombol Submit -->
                        <button type="submit" id="btnSubmitLogin"
                            class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-bold rounded-xl shadow-lg shadow-blue-600/25 transition-all duration-150 text-sm flex items-center justify-center gap-2 mt-2">
                            <span id="btnLoginText">Masuk ke Ruang Belajar</span>
                            <i class="fa-solid fa-arrow-right text-xs" id="btnLoginIcon"></i>
                        </button>
                    </form>

                    <!-- Footer Include di Dalam Card -->
                    <div class="mt-6 pt-4 border-t border-slate-100 text-center">
                        @include('partials.footer')
                    </div>

                </div>

            </div>
        </div>

    </div>

    <!-- Script Splash Screen, Toggle Password & Submit State -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const splash = document.getElementById('splash-screen');
            if (splash) {
                setTimeout(() => {
                    splash.classList.add('opacity-0', 'pointer-events-none');
                    setTimeout(() => {
                        splash.style.display = 'none';
                    }, 300);
                }, 350);
            }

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