<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LMS Pembelajaran')</title>

    <!-- CSS & Libraries -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @php
        $logoPath = public_path('logo.png');
        $logoUrl = file_exists($logoPath) ? asset('logo.png') . '?v=' . filemtime($logoPath) : asset('favicon.png');
        $isSuperadminUser = auth()->check() && in_array(strtolower(trim(auth()->user()->role ?? '')), ['superadmin', 'super_admin'], true);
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

        <!-- SIDEBAR SUPERADMIN CAT / CBT -->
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
                        <span class="text-sm font-bold text-white tracking-wide truncate">
                            {{ Auth::user()->name ?? 'Nama Pengguna' }}
                        </span>
                        <span class="text-[10px] text-blue-100 font-medium uppercase truncate">
                            {{ Auth::user()->role ?? 'Superadmin' }}
                        </span>
                    </div>
                </div>
                <button type="button" onclick="toggleSidebar()"
                    class="md:hidden text-blue-100 hover:text-white focus:outline-none p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Navigasi Menu Sidebar -->
            <div class="flex-1 overflow-y-auto px-3 py-4 space-y-5 bg-slate-100">

                <!-- KELOMPOK 1: PUSAT KENDALI LMS -->
                <div>
                    <p class="px-3 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">Pusat Kendali LMS
                    </p>
                    <div class="space-y-1">
                        <a href="{{ route('superadmin.dashboard') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('superadmin.dashboard') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-chart-pie w-5 text-center {{ request()->routeIs('superadmin.dashboard') ? 'text-white' : 'text-blue-600' }}"></i>
                            <span>Dashboard LMS</span>
                        </a>
                    </div>
                </div>

                <!-- KELOMPOK 2: INSTANSI & PENGGUNA -->
                <div>
                    <p class="px-3 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">Instansi
                        &amp; Pengguna</p>
                    <div class="space-y-1">

                        @php
                            $isSekolahActive = request()->routeIs('superadmin.sekolah.*', 'superadmin.kelas.*');
                        @endphp
                        <div>
                            <button type="button" onclick="toggleDropdown('dropdown-sekolah', 'arrow-sekolah')"
                                class="w-full flex items-center justify-between px-3 py-2.5 rounded-md text-sm transition group focus:outline-none {{ $isSekolahActive ? 'bg-blue-100/80 text-blue-800 font-semibold border border-blue-200' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                <div class="flex items-center space-x-3">
                                    <i
                                        class="fa-solid fa-school w-5 text-center {{ $isSekolahActive ? 'text-blue-700' : 'text-blue-600' }} transition"></i>
                                    <span>Sekolah &amp; Rombel</span>
                                </div>
                                <i id="arrow-sekolah"
                                    class="fa-solid fa-chevron-down text-[10px] text-slate-500 transition-transform duration-200 {{ $isSekolahActive ? 'rotate-180' : '' }}"></i>
                            </button>

                            <div id="dropdown-sekolah"
                                class="{{ $isSekolahActive ? '' : 'hidden' }} pl-8 pr-1 py-1.5 space-y-1 bg-slate-200/60 border border-slate-200 rounded-md mt-1">
                                <a href="{{ route('superadmin.sekolah.index') }}"
                                    class="nav-link-loader block py-2 px-3 text-xs rounded-md transition {{ request()->routeIs('superadmin.sekolah.index') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/80 hover:text-blue-800' }}">
                                    <i class="fa-solid fa-list-check text-[10px] mr-2"></i> Unit Sekolah
                                </a>
                                <a href="{{ route('superadmin.kelas.index') }}"
                                    class="nav-link-loader block py-2 px-3 text-xs rounded-md transition {{ request()->routeIs('superadmin.kelas.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/80 hover:text-blue-800' }}">
                                    <i class="fa-solid fa-layer-group text-[10px] mr-2"></i> Master Rombel / Kelas
                                </a>
                            </div>
                        </div>

                        @php
                            $isKepsekActive = request()->routeIs('superadmin.kepsek.*');
                            $pendingAkunCount = \Illuminate\Support\Facades\Schema::hasColumn('users', 'is_active')
                                ? \App\Models\User::where('is_active', false)->count()
                                : 0;
                        @endphp
                        <div>
                            <a href="{{ route('superadmin.konfirmasi-akun.index') }}"
                                class="nav-link-loader flex items-center justify-between px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('superadmin.konfirmasi-akun.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                <div class="flex items-center space-x-3">
                                    <i
                                        class="fa-solid fa-user-check w-5 text-center {{ request()->routeIs('superadmin.konfirmasi-akun.*') ? 'text-white' : 'text-amber-600' }}"></i>
                                    <span>Konfirmasi Akun</span>
                                </div>
                                @if($pendingAkunCount > 0)
                                    <span
                                        class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[10px] font-extrabold {{ request()->routeIs('superadmin.konfirmasi-akun.*') ? 'bg-white text-blue-700' : 'bg-amber-500 text-white' }}">
                                        {{ $pendingAkunCount }}
                                    </span>
                                @endif
                            </a>
                        </div>
                        <div>
                            <button type="button" onclick="toggleDropdown('dropdown-proktor', 'arrow-proktor')"
                                class="w-full flex items-center justify-between px-3 py-2.5 rounded-md text-sm transition group focus:outline-none {{ $isKepsekActive ? 'bg-blue-100/80 text-blue-800 font-semibold border border-blue-200' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                <div class="flex items-center space-x-3">
                                    <i
                                        class="fa-solid fa-user-shield w-5 text-center {{ $isKepsekActive ? 'text-blue-700' : 'text-blue-600' }} transition"></i>
                                    <span>Admin &amp; Kepsek</span>
                                </div>
                                <i id="arrow-proktor"
                                    class="fa-solid fa-chevron-down text-[10px] text-slate-500 transition-transform duration-200 {{ $isKepsekActive ? 'rotate-180' : '' }}"></i>
                            </button>

                            <div id="dropdown-proktor"
                                class="{{ $isKepsekActive ? '' : 'hidden' }} pl-8 pr-1 py-1.5 space-y-1 bg-slate-200/60 border border-slate-200 rounded-md mt-1">
                                <a href="{{ route('superadmin.kepsek.index') }}"
                                    class="nav-link-loader block py-2 px-3 text-xs rounded-md transition {{ request()->routeIs('superadmin.kepsek.index') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/80 hover:text-blue-800' }}">
                                    <i class="fa-solid fa-users text-[10px] mr-2"></i> Daftar Pengelola
                                </a>
                                <a href="{{ route('superadmin.kepsek.create') }}"
                                    class="nav-link-loader block py-2 px-3 text-xs rounded-md transition {{ request()->routeIs('superadmin.kepsek.create') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/80 hover:text-blue-800' }}">
                                    <i class="fa-solid fa-user-plus text-[10px] mr-2"></i> Tambah Akun Baru
                                </a>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- KELOMPOK 3: KURIKULUM & BANK SOAL -->
                <div>
                    <p class="px-3 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">Kurikulum &amp;
                        Materi</p>
                    <div class="space-y-1">
                        <a href="{{ route('superadmin.mapel.index') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('superadmin.mapel.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-book-bookmark w-5 text-center {{ request()->routeIs('superadmin.mapel.*') ? 'text-white' : 'text-sky-600' }}"></i>
                            <span>Mata Pelajaran</span>
                        </a>
                        <a href="{{ route('superadmin.soal.index') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('superadmin.soal.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-file-signature w-5 text-center {{ request()->routeIs('superadmin.soal.*') ? 'text-white' : 'text-indigo-600' }}"></i>
                            <span>Bank Soal &amp; Materi</span>
                        </a>
                    </div>
                </div>

                <!-- KELOMPOK 4: JADWAL & MANAJEMEN PENGGUNA -->
                <div>
                    <p class="px-3 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">Jadwal &amp;
                        Pengguna</p>
                    <div class="space-y-1">
                        @php
                            $isJadwalActive = request()->routeIs('superadmin.jadwal.*');
                        @endphp
                        <a href="{{ route('superadmin.jadwal.index') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ $isJadwalActive ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-calendar-days w-5 text-center {{ $isJadwalActive ? 'text-white' : 'text-sky-600' }}"></i>
                            <span>Jadwal Pembelajaran</span>
                        </a>

                        @if (Route::has('superadmin.berita.index'))
                            <a href="{{ route('superadmin.berita.index') }}"
                                class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('superadmin.berita.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                <i
                                    class="fa-solid fa-newspaper w-5 text-center {{ request()->routeIs('superadmin.berita.*') ? 'text-white' : 'text-amber-600' }}"></i>
                                <span>Tambah Berita</span>
                            </a>
                        @endif

                        <a href="{{ route('superadmin.users.index') }}"
                            class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('superadmin.users.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                            <i
                                class="fa-solid fa-users-gear w-5 text-center {{ request()->routeIs('superadmin.users.*') ? 'text-white' : 'text-emerald-600' }}"></i>
                            <span>Manajemen Pengguna</span>
                        </a>

                        @if (Route::has('superadmin.tahun-pelajaran.index'))
                            <a href="{{ route('superadmin.tahun-pelajaran.index') }}"
                                class="nav-link-loader flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm transition {{ request()->routeIs('superadmin.tahun-pelajaran.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 hover:bg-blue-100/70 hover:text-blue-800' }}">
                                <i
                                    class="fa-solid fa-calendar-check w-5 text-center {{ request()->routeIs('superadmin.tahun-pelajaran.*') ? 'text-white' : 'text-indigo-600' }}"></i>
                                <span>Tahun Pelajaran</span>
                            </a>
                        @endif

                        @if (Route::has('superadmin.ramadhan.toggle'))
                            <form method="POST" action="{{ route('superadmin.ramadhan.toggle') }}"
                                onsubmit="showPageLoader('Menyimpan pengaturan Ramadhan...')">
                                @csrf
                                <button type="submit"
                                    class="w-full flex items-center justify-between px-3 py-2.5 rounded-md text-sm transition cursor-pointer {{ ($isRamadhanActive ?? true) ? 'text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200' : 'text-slate-600 hover:bg-slate-200/70' }}">
                                    <div class="flex items-center space-x-3">
                                        <i class="fa-solid fa-moon w-5 text-center {{ ($isRamadhanActive ?? true) ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                                        <span>Kegiatan Ramadhan</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ ($isRamadhanActive ?? true) ? 'bg-emerald-600 text-white' : 'bg-slate-300 text-slate-700' }}">
                                        {{ ($isRamadhanActive ?? true) ? 'ON' : 'OFF' }}
                                    </span>
                                </button>
                            </form>
                        @endif

                        @if ($isSuperadminUser && Route::has('superadmin.resetAllData'))
                            <button type="button" onclick="openModalResetSemuaData()"
                                class="w-full flex items-center space-x-3 px-3 py-2.5 rounded-md text-sm text-rose-700 hover:bg-rose-100/80 hover:text-rose-800 font-medium transition cursor-pointer">
                                <i class="fa-solid fa-trash-can w-5 text-center text-rose-600"></i>
                                <span>Reset Data Pengguna</span>
                            </button>
                        @endif
                    </div>
                </div>

            </div>

            <!-- Footer Sidebar -->
            <div class="p-3 border-t border-slate-300 bg-slate-200/70 shrink-0">
                <form method="POST" action="{{ route('logout') }}" onsubmit="showPageLoader('Keluar dari sistem...')">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center justify-center space-x-2 px-3 py-2 rounded-md text-xs font-semibold text-rose-700 bg-slate-100 border border-rose-300 hover:bg-rose-600 hover:text-white hover:border-rose-600 transition duration-150 cursor-pointer">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Keluar dari LMS Pusat</span>
                    </button>
                </form>
            </div>

        </aside>

        <!-- Sidebar Overlay (Mobile) -->
        <div id="sidebar-overlay" onclick="toggleSidebar()"
            class="fixed inset-0 bg-slate-900/40 z-20 hidden md:hidden transition-opacity"></div>

        <!-- MAIN CONTENT AREA -->
        <div class="flex-1 flex flex-col overflow-hidden min-w-0">

            <!-- Top Header / Navbar -->
            <header
                class="h-16 bg-slate-100 border-b border-slate-300 flex items-center justify-between px-4 sm:px-6 z-10 shrink-0">
                <div class="flex items-center space-x-3">
                    <button type="button" onclick="toggleSidebar()"
                        class="p-2 rounded-md text-blue-600 hover:bg-blue-100 focus:outline-none md:hidden">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>

                    <div class="flex items-center space-x-2 text-xs sm:text-sm text-slate-600 truncate">
                        <span class="font-bold text-blue-600">LMS PEMBELAJARAN</span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
                        <span class="font-semibold text-slate-800 truncate">
                            @hasSection('header')
                                @yield('header')
                            @else
                                @yield('title', 'Dashboard LMS')
                            @endif
                        </span>
                    </div>
                </div>

                <!-- User Info -->
                <a href="{{ route('profile.edit') }}" title="Lihat Profil"
                    class="flex items-center space-x-3 px-2 py-1 rounded-md hover:bg-slate-200/80 transition cursor-pointer">
                    <div class="flex flex-col text-right hidden sm:block">
                        <span class="text-xs font-bold text-slate-800 leading-tight">
                            {{ Auth::user()->name ?? 'Super Admin' }}
                        </span>
                        <span class="text-[10px] font-bold text-blue-600 uppercase tracking-wider">Superadmin LMS
                            Pusat</span>
                    </div>
                    <div
                        class="w-9 h-9 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs shrink-0">
                        {{ strtoupper(substr(Auth::user()->name ?? 'S', 0, 1)) }}
                    </div>
                </a>
            </header>

            <!-- Main Content Section -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6 md:p-8 bg-slate-200/75">
                @yield('content')
            </main>
        </div>

    </div>

    <!-- MODAL KONFIRMASI KETAT RESET DATA PENGGUNA (DARI SIDEBAR) -->
    @if ($isSuperadminUser && Route::has('superadmin.resetAllData'))
        @php
            $daftarSekolahReset = \App\Models\Sekolah::orderBy('nama_sekolah', 'asc')->get(['id', 'nama_sekolah', 'npsn']);
        @endphp
        <div id="modalResetSemuaData"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/65 backdrop-blur-sm p-4">
            <div class="bg-white w-full max-w-md rounded-2xl border border-slate-200 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 bg-rose-600 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-skull-crossbones text-base"></i>
                        <h3 class="text-sm font-extrabold uppercase tracking-wide">Reset Seluruh Data Pengguna</h3>
                    </div>
                    <button type="button" onclick="closeModalResetSemuaData()"
                        class="text-white/80 hover:text-white cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form id="formResetSemuaData" action="{{ route('superadmin.resetAllData') }}" method="POST"
                    onsubmit="showPageLoader('Menghapus seluruh data pengguna...')" class="p-5 space-y-4">
                    @csrf
                    @method('DELETE')

                    <div
                        class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1.5 leading-relaxed">
                        <p class="font-bold">Tindakan ini bersifat permanen dan tidak dapat dibatalkan!</p>
                        <ul class="list-disc pl-4 space-y-0.5 text-[11px]">
                            <li>Seluruh data <strong>Siswa</strong> beserta foto profilnya akan dihapus.</li>
                            <li>Seluruh data <strong>Guru</strong> beserta foto/TTD akan dihapus.</li>
                            <li>Seluruh akun <strong>User (Admin, Kepala Sekolah, Guru, Siswa)</strong> akan dihapus.</li>
                            <li>Hanya akun dengan role <strong>Superadmin</strong> yang dipertahankan.</li>
                        </ul>
                    </div>

                    <div>
                        <label for="resetSekolahId" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Cakupan Penghapusan
                        </label>
                        <select id="resetSekolahId" name="sekolah_id"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-rose-600 focus:ring-2 focus:ring-rose-500/20">
                            <option value="">-- Semua Unit Sekolah (Kecuali Superadmin) --</option>
                            @foreach($daftarSekolahReset as $skl)
                                <option value="{{ $skl->id }}">{{ $skl->nama_sekolah }} (NPSN: {{ $skl->npsn ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="inputKonfirmasiReset" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Ketik <span class="font-mono text-rose-600 select-all">HAPUS SEMUA DATA</span> untuk
                            melanjutkan:
                        </label>
                        <input type="text" id="inputKonfirmasiReset" name="konfirmasi" required autocomplete="off"
                            placeholder="HAPUS SEMUA DATA"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-rose-600 focus:ring-2 focus:ring-rose-500/20">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" onclick="closeModalResetSemuaData()"
                            class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" id="btnSubmitResetSemuaData"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold cursor-pointer inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Eksekusi Hapus Semua</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- SCRIPT INTERAKTIF, LOADER & SWAL NOTIFICATION -->
    <script>
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const globalLoader = document.getElementById('globalPageLoader');
        const globalLoaderText = document.getElementById('globalLoaderText');
        const topProgressBar = document.getElementById('topProgressBar');
        const modalResetSemuaData = document.getElementById('modalResetSemuaData');

        function openModalResetSemuaData() {
            if (!modalResetSemuaData) return;
            if (window.innerWidth < 768 && sidebar && !sidebar.classList.contains('-translate-x-full')) {
                toggleSidebar();
            }
            modalResetSemuaData.classList.remove('hidden');
            modalResetSemuaData.classList.add('flex');
            setTimeout(() => document.getElementById('inputKonfirmasiReset')?.focus(), 50);
        }

        function closeModalResetSemuaData() {
            if (!modalResetSemuaData) return;
            modalResetSemuaData.classList.add('hidden');
            modalResetSemuaData.classList.remove('flex');
        }

        modalResetSemuaData?.addEventListener('click', function (e) {
            if (e.target === modalResetSemuaData) closeModalResetSemuaData();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modalResetSemuaData && !modalResetSemuaData.classList.contains('hidden')) {
                closeModalResetSemuaData();
            }
        });

        document.getElementById('formResetSemuaData')?.addEventListener('submit', function () {
            const btn = document.getElementById('btnSubmitResetSemuaData');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Menghapus Data...</span>';
            }
        });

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

        function toggleDropdown(id, arrowId) {
            const dropdown = document.getElementById(id);
            const arrow = document.getElementById(arrowId);

            if (dropdown.classList.contains('hidden')) {
                dropdown.classList.remove('hidden');
                arrow.classList.add('rotate-180');
            } else {
                dropdown.classList.add('hidden');
                arrow.classList.remove('rotate-180');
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

        @if($errors->any())
            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi Tidak Sesuai',
                text: @json($errors->first()),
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