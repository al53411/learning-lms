<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard LMS Guru')</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @php
        $logoPath = public_path('logo.png');
        $logoUrl = file_exists($logoPath) ? asset('logo.png') . '?v=' . filemtime($logoPath) : asset('favicon.png');
        $currentUser = Auth::user();

        // Cek status Guru PAI dari tabel gurus (kolom mata_pelajaran & jenis_guru)
        $userRole = strtolower($currentUser->role ?? '');
        $dataGuru = $currentUser ? \App\Models\Guru::where('user_id', $currentUser->id)->first() : null;
        $mapelGuru = strtolower(($dataGuru->mata_pelajaran ?? '') . ' ' . ($dataGuru->jenis_guru ?? ''));

        $isGuruPai = in_array($userRole, ['admin', 'superadmin', 'super_admin'], true)
            || str_contains($mapelGuru, 'agama islam')
            || str_contains($mapelGuru, 'pai');
    @endphp
    <link rel="icon" type="image/png" href="{{ $logoUrl }}">

    <style>
        .flat-card {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 0.375rem;
        }

        .flat-input {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 0.25rem;
            font-size: 0.875rem;
            color: #1e293b;
            outline: none;
            transition: all 0.15s ease-in-out;
        }

        .flat-input:focus {
            background-color: #ffffff;
            border-color: #2563eb;
        }

        .color-spinner {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: conic-gradient(from 0deg, #3b82f6, #6366f1, #10b981, #f59e0b, #3b82f6);
            -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 5px), #000 0);
            mask: radial-gradient(farthest-side, transparent calc(100% - 5px), #000 0);
            animation: spinRing 0.85s linear infinite;
        }

        @keyframes spinRing {
            to {
                transform: rotate(360deg);
            }
        }

        .top-loader-bar {
            background: linear-gradient(90deg, #6d7a8f, #3c3c5c, #10b981, #f59e0b);
            background-size: 200% 100%;
            animation: shimmerBar 1.2s linear infinite;
        }

        @keyframes shimmerBar {
            0% {
                background-position: 200% 0;
            }

            100% {
                background-position: -200% 0;
            }
        }

        ::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }

        ::-webkit-scrollbar-track {
            background: #e2e8f0;
        }

        ::-webkit-scrollbar-thumb {
            background: #798597;
            border-radius: 2px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #5b6676;
        }
    </style>
    @stack('styles')
</head>

<body class="bg-slate-200/75 font-sans antialiased text-slate-800">

    <!-- Top Loading Progress Bar -->
    <div id="topProgressBar" class="fixed top-0 left-0 right-0 h-1 top-loader-bar z-50 hidden"></div>

    <!-- Global Page Transition Color Spinner Overlay -->
    <div id="globalPageLoader"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 transition-opacity">
        <div class="bg-slate-100 border border-slate-300 rounded-md px-6 py-5 flex flex-col items-center gap-3">
            <div class="color-spinner"></div>
            <span id="globalLoaderText" class="text-xs font-bold text-slate-700 tracking-wide">Memuat halaman...</span>
        </div>
    </div>

    <div class="flex h-screen overflow-hidden relative">

        <!-- SIDEBAR KHUSUS GURU LMS -->
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 w-64 bg-slate-100 text-slate-700 flex flex-col border-r border-slate-300 z-30 transform -translate-x-full md:translate-x-0 md:static transition-transform duration-300 ease-in-out h-full shrink-0">

            <!-- Header Sidebar -->
            <div
                class="h-16 flex items-center justify-between bg-blue-600 px-4 border-b border-blue-700 shadow-md relative z-10 shrink-0">
                <div class="flex items-center space-x-3 overflow-hidden">
                    <div class="w-9 h-9 rounded-md bg-slate-100 p-1 flex items-center justify-center shrink-0">
                        <img src="{{ $logoUrl }}" alt="Logo" class="w-full h-full object-contain">
                    </div>
                    <div class="flex flex-col truncate">
                        <span class="text-white font-bold text-sm tracking-wide truncate">
                            {{ $currentUser->sekolah->nama_sekolah ?? 'LMS Sekolah' }}
                        </span>
                        <span class="text-[10px] text-blue-100 font-medium uppercase">
                            Portal LMS Guru
                        </span>
                    </div>
                </div>
                <button type="button" onclick="toggleSidebar()"
                    class="md:hidden text-blue-100 hover:text-white focus:outline-none p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Navigasi Menu Guru -->
            <div class="flex-1 overflow-y-auto px-3 py-4 space-y-5 bg-slate-100">

                <!-- KELOMPOK 1: MENU UTAMA -->
                <div>
                    <p class="px-3 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">Menu Utama</p>
                    <div class="space-y-1">
                        <a href="{{ Route::has('guru.dashboard') ? route('guru.dashboard') : url('/guru/dashboard') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('guru.dashboard') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-chart-pie w-5 text-center {{ request()->routeIs('guru.dashboard') ? 'text-white' : 'text-blue-600' }}"></i>
                            <span>Dashboard Guru</span>
                        </a>

                        @php
                            $isAkademikActive = request()->routeIs('guru.siswa.*', 'admin.siswa.*', 'guru.sekolah.*', 'guru.profil.*');
                            $urlDataSiswa = Route::has('guru.siswa.index')
                                ? route('guru.siswa.index')
                                : (Route::has('admin.siswa.index') ? route('admin.siswa.index') : '#');
                        @endphp
                        <div class="space-y-1">
                            <button type="button" onclick="toggleDropdown('dropdown-akademik', 'arrow-akademik')"
                                class="w-full flex items-center justify-between px-3 py-2.5 rounded-md text-sm transition focus:outline-none cursor-pointer {{ $isAkademikActive ? 'bg-blue-100/80 text-blue-800 font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                <div class="flex items-center space-x-3">
                                    <i class="fa-solid fa-server w-5 text-center text-blue-600"></i>
                                    <span>Data Akademik</span>
                                </div>
                                <i id="arrow-akademik"
                                    class="fa-solid fa-chevron-down text-xs text-slate-500 transition-transform duration-200 {{ $isAkademikActive ? 'rotate-180' : '' }}"></i>
                            </button>

                            <div id="dropdown-akademik"
                                class="{{ $isAkademikActive ? '' : 'hidden' }} pl-4 space-y-1 border-l-2 border-blue-200 ml-5">
                                <a href="{{ $urlDataSiswa }}"
                                    class="nav-link-loader flex items-center space-x-2.5 py-2 px-3 text-xs rounded-md transition {{ request()->routeIs('guru.siswa.*', 'admin.siswa.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-600 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                    <i
                                        class="fa-solid fa-user-graduate w-4 text-center {{ request()->routeIs('guru.siswa.*', 'admin.siswa.*') ? 'text-white' : 'text-emerald-600' }}"></i>
                                    <span>Data Siswa</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KELOMPOK 2: MATERI & EVALUASI -->
                <div>
                    <p class="px-3 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">Materi &amp;
                        Evaluasi</p>
                    <div class="space-y-1">
                        <a href="{{ Route::has('guru.materi.index') ? route('guru.materi.index') : url('/guru/materi') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('guru.materi.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-book-medical w-5 text-center {{ request()->routeIs('guru.materi.*') ? 'text-white' : 'text-indigo-600' }}"></i>
                            <span>Tambah &amp; Kelola Materi</span>
                        </a>

                        <a href="{{ Route::has('guru.lkpd.index') ? route('guru.lkpd.index') : url('/guru/lkpd') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('guru.lkpd.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-file-pen w-5 text-center {{ request()->routeIs('guru.lkpd.*') ? 'text-white' : 'text-emerald-600' }}"></i>
                            <span>LKPD &amp; Penugasan</span>
                        </a>

                        <a href="{{ Route::has('guru.posttest.index') ? route('guru.posttest.index') : url('/guru/posttest') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('guru.posttest.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-circle-question w-5 text-center {{ request()->routeIs('guru.posttest.*') ? 'text-white' : 'text-purple-600' }}"></i>
                            <span>Soal Post-Test</span>
                        </a>

                        @if(Route::has('admin.soal.paket'))
                            <a href="#"
                                class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('admin.soal.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                <i
                                    class="fa-solid fa-layer-group w-5 text-center {{ request()->routeIs('admin.soal.*') ? 'text-white' : 'text-amber-600' }}"></i>
                                <span>Bank Paket Soal</span>
                            </a>
                        @endif

                        @if ($isGuruPai && ($isRamadhanActive ?? true))
                            <a href="{{ Route::has('guru.ramadhan.index') ? route('guru.ramadhan.index') : url('/guru/ramadhan') }}"
                                class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('guru.ramadhan.index') || request()->is('guru/ramadhan') ? 'bg-emerald-700 text-white font-semibold' : 'text-slate-700 hover:bg-emerald-100/80 hover:text-emerald-900' }}">
                                <i
                                    class="fa-solid fa-moon w-5 text-center {{ request()->routeIs('guru.ramadhan.index') || request()->is('guru/ramadhan') ? 'text-amber-300' : 'text-emerald-600' }}"></i>
                                <span>Materi &amp; Jurnal Ramadhan</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- KELOMPOK 3: HASIL & LAPORAN -->
                <div>
                    <p class="px-3 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">Hasil &amp;
                        Laporan</p>
                    <div class="space-y-1">
                        <a href="{{ Route::has('guru.monitoring.index') ? route('guru.monitoring.index') : url('/guru/monitoring-belajar') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('guru.monitoring.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-chart-line w-5 text-center {{ request()->routeIs('guru.monitoring.*') ? 'text-white' : 'text-blue-600' }}"></i>
                            <span>Monitoring Modul &amp; LKPD</span>
                        </a>

                        @if(Route::has('admin.ujian.rekap'))
                            <a href="#"
                                class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('admin.ujian.rekap*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                <i
                                    class="fa-solid fa-clipboard-check w-5 text-center {{ request()->routeIs('admin.ujian.rekap*') ? 'text-white' : 'text-emerald-600' }}"></i>
                                <span>Rekap Hasil Belajar</span>
                            </a>
                        @endif

                        @if ($isGuruPai)
                            <a href="{{ Route::has('guru.ramadhan.monitoring') ? route('guru.ramadhan.monitoring') : url('/guru/ramadhan/monitoring') }}"
                                class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('guru.ramadhan.monitoring') || request()->is('guru/ramadhan/monitoring*') ? 'bg-emerald-700 text-white font-semibold' : 'text-slate-700 hover:bg-emerald-100/80 hover:text-emerald-900' }}">
                                <i
                                    class="fa-solid fa-chart-column w-5 text-center {{ request()->routeIs('guru.ramadhan.monitoring') || request()->is('guru/ramadhan/monitoring*') ? 'text-amber-300' : 'text-emerald-600' }}"></i>
                                <span>Monitoring Ramadhan</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- KELOMPOK 4: AKUN -->
                @if(Route::has('profile.edit'))
                    <div>
                        <p class="px-3 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">Pengaturan Akun
                        </p>
                        <div class="space-y-1">
                            <a href="{{ route('profile.edit') }}"
                                class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('profile.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                <i
                                    class="fa-solid fa-user-gear w-5 text-center {{ request()->routeIs('profile.*') ? 'text-white' : 'text-slate-600' }}"></i>
                                <span>Profil Saya</span>
                            </a>
                        </div>
                    </div>
                @endif

            </div>

            <!-- Footer Sidebar -->
            <div class="p-3 border-t border-slate-300 bg-slate-200/70 shrink-0">
                <form method="POST" action="{{ route('logout') }}" onsubmit="showPageLoader('Keluar dari sistem...')">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center justify-center space-x-2 px-3 py-2 rounded-md text-xs font-semibold text-rose-700 bg-slate-100 border border-rose-300 hover:bg-rose-600 hover:text-white hover:border-rose-600 transition duration-150 cursor-pointer">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>

        </aside>

        <!-- Sidebar Overlay (Mobile) -->
        <div id="sidebar-overlay" onclick="toggleSidebar()"
            class="fixed inset-0 bg-slate-900/40 z-20 hidden md:hidden transition-opacity"></div>

        <!-- MAIN CONTENT AREA -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

            <!-- Navbar Top -->
            <header
                class="h-16 bg-slate-100 border-b border-slate-300 flex items-center justify-between px-4 sm:px-6 z-10 shrink-0">
                <div class="flex items-center space-x-3">
                    <button type="button" onclick="toggleSidebar()"
                        class="p-2 rounded-md text-blue-600 hover:bg-blue-100 focus:outline-none md:hidden">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>

                    <div class="flex items-center space-x-2 text-xs sm:text-sm text-slate-600 truncate">
                        <span class="font-semibold text-blue-600 hidden sm:inline">Guru LMS</span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 hidden sm:inline"></i>
                        <span
                            class="text-slate-800 font-semibold truncate">@yield('page_title', 'Dashboard Guru')</span>
                    </div>
                </div>

                <!-- User Info & Tahun Ajaran -->
                <div class="flex items-center space-x-2 sm:space-x-3">
                    @php
                        $taAktif = class_exists(\App\Models\TahunAjaran::class)
                            ? \App\Models\TahunAjaran::getAktif(auth()->user()->sekolah_id ?? null)
                            : null;
                    @endphp

                    @if($taAktif)
                        <span
                            class="inline-flex items-center px-2.5 py-1 rounded-sm text-[11px] sm:text-xs font-semibold bg-blue-100/80 text-blue-800 border border-blue-300 shrink-0">
                            <i class="fa-solid fa-calendar-days mr-1.5 text-blue-600"></i>
                            <span class="hidden sm:inline">TP: </span>{{ $taAktif->tahun }} ({{ $taAktif->semester }})
                        </span>
                    @endif

                    <a href="{{ route('profile.edit') }}" title="Lihat Profil"
                        class="flex items-center space-x-2 border-l border-slate-300 pl-2 sm:pl-3 py-1 pr-1.5 rounded-md hover:bg-slate-200/80 transition cursor-pointer">
                        <span
                            class="text-xs sm:text-sm font-bold text-slate-700 hidden md:inline truncate max-w-[140px]">
                            {{ $currentUser->name ?? 'Guru' }}
                        </span>
                        <div
                            class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs shrink-0">
                            {{ strtoupper(substr($currentUser->name ?? 'G', 0, 1)) }}
                        </div>
                    </a>
                </div>
            </header>

            <!-- Content Area -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 bg-slate-200/75">
                @yield('content')
            </main>
        </div>

    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const globalLoader = document.getElementById('globalPageLoader');
        const globalLoaderText = document.getElementById('globalLoaderText');
        const topProgressBar = document.getElementById('topProgressBar');

        function toggleDropdown(menuId, arrowId) {
            const menu = document.getElementById(menuId);
            const arrow = document.getElementById(arrowId);
            if (menu) menu.classList.toggle('hidden');
            if (arrow) arrow.classList.toggle('rotate-180');
        }

        function showPageLoader(text = 'Memuat halaman...') {
            if (globalLoaderText) globalLoaderText.textContent = text;
            if (topProgressBar) topProgressBar.classList.remove('hidden');
            if (globalLoader) {
                globalLoader.classList.remove('hidden');
                globalLoader.classList.add('flex');
            }
        }

        function hidePageLoader() {
            if (topProgressBar) topProgressBar.classList.add('hidden');
            if (globalLoader) {
                globalLoader.classList.add('hidden');
                globalLoader.classList.remove('flex');
            }
        }

        document.querySelectorAll('.nav-link-loader').forEach(link => {
            link.addEventListener('click', function () {
                const href = this.getAttribute('href');
                if (!href || href === '#' || href.startsWith('javascript:') || this.target === '_blank') return;
                showPageLoader('Membuka ' + this.textContent.trim() + '...');
            });
        });

        document.querySelectorAll('main form').forEach(form => {
            form.addEventListener('submit', function () {
                if (this.dataset.noLoader === 'true' || this.dataset.swalConfirmed === 'true') return;
                if (this.dataset.noConfirm !== 'true') {
                    const methodInput = this.querySelector('input[name="_method"]');
                    const m = (methodInput ? methodInput.value : (this.getAttribute('method') || 'GET')).toUpperCase();
                    if (['POST', 'PUT', 'PATCH', 'DELETE'].includes(m)) return;
                }
                showPageLoader('Memproses data...');
            });
        });

        window.addEventListener('pageshow', () => hidePageLoader());

        function toggleSidebar() {
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        }

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.add('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
            }
        });

        @if(session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: @json(session('success')),
                showConfirmButton: false,
                timer: 2200,
                timerProgressBar: true,
                customClass: { popup: 'rounded-md swal-crud-anim' },
                showClass: { popup: 'animate__animated animate__zoomIn animate__faster' },
                hideClass: { popup: 'animate__animated animate__fadeOutUp animate__faster' }
            });
        @endif

        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Terjadi Kesalahan',
                text: @json(session('error')),
                customClass: { popup: 'rounded-md swal-crud-anim' },
                showClass: { popup: 'animate__animated animate__shakeX animate__faster' },
                hideClass: { popup: 'animate__animated animate__zoomOut animate__faster' }
            });
        @endif
    </script>
    @include('layouts.partials.swal-crud')
    @stack('scripts')
</body>

</html>