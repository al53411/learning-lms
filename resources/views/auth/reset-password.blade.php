<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Kata Sandi Baru — Portal E-Learning</title>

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

@php
    $isCodeMode = ($mode ?? 'token') === 'code';
    $formAction = $isCodeMode ? route('password.new.store') : route('password.store');
@endphp

<body
    class="min-h-screen min-h-[100dvh] w-full bg-slate-50 text-slate-800 font-sans antialiased selection:bg-blue-600 selection:text-white">

    <div class="min-h-screen min-h-[100dvh] grid grid-cols-1 lg:grid-cols-12">

        <!-- KIRI: Branding & Panduan Reset -->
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
                    <span class="text-[11px] font-medium text-blue-200/80 tracking-wider uppercase">Pemulihan Akun</span>
                </div>
            </div>

            <!-- Konten Utama Kiri -->
            <div class="relative z-10 my-auto py-8 max-w-lg">
                <div class="w-16 h-16 rounded-2xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center mb-6">
                    <i class="fa-solid fa-lock-open text-emerald-300 text-2xl"></i>
                </div>

                <h2 class="text-2xl xl:text-3xl font-extrabold leading-tight tracking-tight text-white mb-3">
                    Langkah Terakhir: Buat Kata Sandi Baru Anda.
                </h2>
                <p class="text-sm text-slate-300 leading-relaxed mb-8">
                    Gunakan minimal 8 karakter dengan kombinasi huruf dan angka agar akun Anda lebih aman.
                </p>

                <!-- Step Indicator -->
                <div class="space-y-4">
                    <div class="flex items-start gap-3.5 bg-white/5 border border-white/10 rounded-2xl p-4">
                        <div class="w-7 h-7 rounded-full bg-emerald-500 text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <div>
                            <div class="text-sm font-bold text-white">Email Terverifikasi</div>
                            <div class="text-xs text-slate-300 mt-0.5">Identitas akun Anda telah dikonfirmasi.</div>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5 bg-white/5 border border-white/10 rounded-2xl p-4">
                        <div class="w-7 h-7 rounded-full bg-emerald-500 text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <div>
                            <div class="text-sm font-bold text-white">Kode Verifikasi Valid</div>
                            <div class="text-xs text-slate-300 mt-0.5">Anda diizinkan mengganti kata sandi baru.</div>
                        </div>
                    </div>
                    <div class="flex items-start gap-3.5 bg-white/10 border border-white/15 rounded-2xl p-4">
                        <div class="w-7 h-7 rounded-full bg-blue-500 text-white text-xs font-extrabold flex items-center justify-center shrink-0">3</div>
                        <div>
                            <div class="text-sm font-bold text-white">Buat Kata Sandi Baru</div>
                            <div class="text-xs text-slate-300 mt-0.5">Simpan dan masuk kembali ke portal.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Kiri -->
            <div class="relative z-10 flex items-center justify-between text-xs text-slate-400 border-t border-white/10 pt-5">
                <span>&copy; {{ date('Y') }} Portal E-Learning</span>
                <span>Keamanan Akun</span>
            </div>
        </div>

        <!-- KANAN: Form Reset Password -->
        <div class="lg:col-span-6 flex flex-col items-center justify-center p-5 sm:p-8 lg:p-12 bg-slate-50 relative">
            <div class="w-full max-w-[440px]">

                <!-- Logo Mobile -->
                <div class="flex lg:hidden flex-col items-center text-center mb-5">
                    <img src="{{ asset('logo.png') }}" alt="Logo E-Learning" class="w-20 h-auto object-contain mb-2">
                    <span class="text-xs font-bold uppercase tracking-widest text-blue-600">Portal E-Learning</span>
                </div>

                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/60 p-6 sm:p-8">

                    <div class="flex items-center gap-2 mb-5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100 text-[11px] font-bold">
                            <i class="fa-solid fa-check-circle text-[10px]"></i>
                            Langkah 3 dari 3
                        </span>
                    </div>

                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mb-1.5">
                        Buat Kata Sandi Baru
                    </h1>
                    <p class="text-xs text-slate-500 leading-relaxed mb-6">
                        Silakan masukkan kata sandi baru untuk akun <strong class="text-slate-700">{{ $email ?? old('email', $request->email ?? '') }}</strong>.
                    </p>

                    <!-- Alert Sukses -->
                    @if (session('status'))
                        <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-sm mt-0.5 shrink-0"></i>
                            <div class="font-medium leading-relaxed">{{ session('status') }}</div>
                        </div>
                    @endif

                    <!-- Alert Error -->
                    @if ($errors->any())
                        <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm mt-0.5 shrink-0"></i>
                            <ul class="space-y-1 font-medium leading-relaxed">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ $formAction }}" id="resetForm" class="space-y-4">
                        @csrf

                        @if (!$isCodeMode)
                            <input type="hidden" name="token" value="{{ $request->route('token') }}">

                            <div>
                                <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                                    Email Akun
                                </label>
                                <div class="relative flex items-center">
                                    <span class="absolute left-3.5 text-slate-400 text-sm pointer-events-none">
                                        <i class="fa-regular fa-envelope"></i>
                                    </span>
                                    <input type="email" id="email" name="email" value="{{ old('email', $request->email ?? '') }}"
                                        required autocomplete="username"
                                        class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition-all"
                                        placeholder="nama@gmail.com">
                                </div>
                            </div>
                        @endif

                        <!-- Kata Sandi Baru -->
                        <div>
                            <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Kata Sandi Baru
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-slate-400 text-sm pointer-events-none">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                                <input type="password" id="password" name="password" required autofocus
                                    autocomplete="new-password"
                                    class="w-full pl-10 pr-11 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition-all"
                                    placeholder="Minimal 8 karakter">
                                <button type="button" data-toggle="password" aria-label="Tampilkan kata sandi"
                                    class="absolute right-3 text-slate-400 hover:text-slate-600 focus:outline-none p-1.5 cursor-pointer">
                                    <i class="fa-solid fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Konfirmasi Kata Sandi Baru -->
                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Konfirmasi Kata Sandi Baru
                            </label>
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-slate-400 text-sm pointer-events-none">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                                <input type="password" id="password_confirmation" name="password_confirmation" required
                                    autocomplete="new-password"
                                    class="w-full pl-10 pr-11 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 focus:bg-white transition-all"
                                    placeholder="Ulangi kata sandi baru">
                                <button type="button" data-toggle="password_confirmation" aria-label="Tampilkan konfirmasi kata sandi"
                                    class="absolute right-3 text-slate-400 hover:text-slate-600 focus:outline-none p-1.5 cursor-pointer">
                                    <i class="fa-solid fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" id="btnReset"
                            class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-bold rounded-xl shadow-lg shadow-blue-600/25 transition-all duration-150 text-sm flex items-center justify-center gap-2 cursor-pointer">
                            <span id="btnResetText">Simpan Kata Sandi Baru</span>
                            <i class="fa-solid fa-check text-xs" id="btnResetIcon"></i>
                        </button>
                    </form>

                    <div class="mt-6 pt-5 border-t border-slate-100 text-center">
                        <a href="{{ route('login') }}"
                            class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 hover:text-blue-600 transition-colors">
                            <i class="fa-solid fa-arrow-left text-[11px]"></i>
                            <span>Kembali ke halaman masuk</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const target = document.getElementById(button.dataset.toggle);
                    const icon = button.querySelector('i');
                    if (!target || !icon) return;

                    const isPassword = target.getAttribute('type') === 'password';
                    target.setAttribute('type', isPassword ? 'text' : 'password');
                    icon.classList.toggle('fa-eye', !isPassword);
                    icon.classList.toggle('fa-eye-slash', isPassword);
                });
            });

            const form = document.getElementById('resetForm');
            const btn = document.getElementById('btnReset');
            const btnText = document.getElementById('btnResetText');
            const btnIcon = document.getElementById('btnResetIcon');

            if (form && btn) {
                form.addEventListener('submit', function () {
                    btn.disabled = true;
                    btn.classList.add('opacity-80', 'cursor-not-allowed');
                    if (btnText) btnText.textContent = 'Menyimpan...';
                    if (btnIcon) btnIcon.className = 'fa-solid fa-circle-notch fa-spin text-xs';
                });
            }
        });
    </script>
</body>

</html>
