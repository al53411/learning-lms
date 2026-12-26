@extends('layouts.superadmin')
@section('title', 'Dashboard LMS Superadmin')
@section('header', 'Pusat Kendali LMS Pembelajaran')

@section('content')

    <!-- FLASH MESSAGES & VALIDATION ERRORS -->
    @if(session('success'))
        <div
            class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-xl flex items-center justify-between backdrop-blur-sm transition-all">
            <div class="flex items-center space-x-3">
                <div class="p-2 bg-emerald-500/20 text-emerald-600 rounded-lg">
                    <i class="fa-solid fa-circle-check text-lg"></i>
                </div>
                <span class="text-sm font-medium text-emerald-900">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()"
                class="p-1 text-emerald-600 hover:text-emerald-800 rounded-lg transition cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div
            class="mb-6 p-4 bg-rose-500/10 border border-rose-500/20 rounded-xl flex items-center justify-between backdrop-blur-sm transition-all">
            <div class="flex items-center space-x-3">
                <div class="p-2 bg-rose-500/20 text-rose-600 rounded-lg">
                    <i class="fa-solid fa-circle-exclamation text-lg"></i>
                </div>
                <span class="text-sm font-medium text-rose-900">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()"
                class="p-1 text-rose-600 hover:text-rose-800 rounded-lg transition cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div
            class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-xl flex items-start justify-between gap-3 transition-all">
            <div class="flex items-start space-x-3">
                <div class="p-2 bg-rose-100 text-rose-600 rounded-lg shrink-0">
                    <i class="fa-solid fa-triangle-exclamation text-base"></i>
                </div>
                <div class="text-xs text-rose-800 space-y-1">
                    <p class="font-bold">Konfirmasi gagal diproses:</p>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" onclick="this.parentElement.remove()"
                class="p-1 text-rose-600 hover:text-rose-800 rounded-lg transition cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
    @endif

    @if(($totalPendingAkun ?? 0) > 0)
        <div
            class="mb-6 p-4 bg-amber-50 border border-amber-300 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start sm:items-center gap-3">
                <div class="p-2.5 bg-amber-100 text-amber-700 rounded-lg shrink-0">
                    <i class="fa-solid fa-user-clock text-lg"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-amber-900">
                        {{ $totalPendingAkun }} akun baru menunggu konfirmasi Anda
                    </p>
                    <p class="text-xs text-amber-800/90 mt-0.5">
                        Aktifkan pendaftaran akun agar pengguna menerima email konfirmasi dan dapat masuk ke Portal E-Learning.
                    </p>
                </div>
            </div>
            <a href="{{ route('superadmin.konfirmasi-akun.index') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-lg transition shrink-0">
                <span>Konfirmasi Sekarang</span>
                <i class="fa-solid fa-arrow-right text-[11px]"></i>
            </a>
        </div>
    @endif

    <!-- BANNER RINGKASAN PLATFORM LMS -->
    <div
        class="mb-6 bg-gradient-to-r from-slate-900 via-blue-950 to-indigo-950 rounded-2xl p-6 text-white shadow-sm border border-slate-800 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-5">
        <div class="space-y-1.5">
            <span
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/30 text-blue-200 text-[11px] font-bold uppercase tracking-wider">
                <i class="fa-solid fa-graduation-cap"></i> Learning Management System
            </span>
            <h2 class="text-xl md:text-2xl font-extrabold tracking-tight">
                Selamat Datang, {{ Auth::user()->name ?? 'Superadmin' }}
            </h2>
            <p class="text-xs md:text-sm text-slate-300 max-w-2xl">
                Pantau ekosistem pembelajaran digital, kurikulum mata pelajaran, bank materi &amp; soal, serta evaluasi
                belajar di seluruh unit sekolah mitra.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <div class="px-4 py-2.5 rounded-xl bg-white/10 border border-white/15 backdrop-blur-xs">
                <span class="block text-[10px] uppercase tracking-wider text-blue-200 font-semibold">Keaktifan
                    Evaluasi</span>
                <span class="text-lg font-black text-emerald-400">{{ $persenSekolahAktif ?? 0 }}%</span>
                <span class="text-[11px] text-slate-300">({{ $sekolahAktifUjian ?? 0 }}/{{ $totalSekolah ?? 0 }}
                    Sekolah)</span>
            </div>
            <a href="{{ route('superadmin.sekolah.index') }}"
                class="inline-flex items-center gap-2 px-4 py-3 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-xl shadow-sm transition">
                <i class="fa-solid fa-school"></i> Kelola Sekolah Mitra
            </a>
            @if (auth()->check() && (auth()->user()->role ?? '') === 'super_admin')
                <button type="button" onclick="openModalResetSemuaData()"
                    class="inline-flex items-center gap-2 px-4 py-3 bg-rose-600/90 hover:bg-rose-600 border border-rose-400/30 text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Reset Data Pengguna</span>
                </button>
            @endif
        </div>
    </div>

    <!-- STATS CARDS GRID (LMS METRICS) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5 mb-8">

        <!-- Card 1: Sekolah Mitra -->
        <div
            class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all duration-200 group flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Sekolah Mitra</p>
                <h3 class="text-3xl font-black text-gray-900 mt-2 tracking-tight">{{ number_format($totalSekolah ?? 0) }}
                </h3>
                <p class="text-[11px] text-blue-600 font-medium mt-1">Unit Terdaftar</p>
            </div>
            <div
                class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center group-hover:scale-110 group-hover:bg-blue-600 group-hover:text-white transition-all duration-300 shadow-sm">
                <i class="fa-solid fa-school text-xl"></i>
            </div>
        </div>

        <!-- Card 2: Mata Pelajaran & Modul -->
        <div
            class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all duration-200 group flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Mata Pelajaran</p>
                <h3 class="text-3xl font-black text-indigo-600 mt-2 tracking-tight">{{ number_format($totalMapel ?? 0) }}
                </h3>
                <p class="text-[11px] text-slate-500 font-medium mt-1">
                    {{ number_format($totalBankSoal ?? 0) }} Bank Soal
                </p>
            </div>
            <div
                class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center group-hover:scale-110 group-hover:bg-indigo-600 group-hover:text-white transition-all duration-300 shadow-sm">
                <i class="fa-solid fa-book-open text-xl"></i>
            </div>
        </div>

        <!-- Card 3: Evaluasi Aktif -->
        <div
            class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all duration-200 group flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Evaluasi LMS</p>
                <h3 class="text-3xl font-black text-emerald-600 mt-2 tracking-tight">{{ number_format($totalUjian ?? 0) }}
                </h3>
                <p class="text-[11px] font-medium text-emerald-600 mt-1 flex items-center gap-1">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    {{ $totalUjianAktif ?? 0 }} Sedang Berlangsung
                </p>
            </div>
            <div
                class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center group-hover:scale-110 group-hover:bg-emerald-600 group-hover:text-white transition-all duration-300 shadow-sm">
                <i class="fa-solid fa-clipboard-check text-xl"></i>
            </div>
        </div>

        <!-- Card 4: Tenaga Pendidik / Guru -->
        <div
            class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all duration-200 group flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Pendidik / Guru</p>
                <h3 class="text-3xl font-black text-gray-900 mt-2 tracking-tight">{{ number_format($totalGuru ?? 0) }}</h3>
                <p class="text-[11px] text-amber-600 font-medium mt-1">Pengajar Aktif</p>
            </div>
            <div
                class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center group-hover:scale-110 group-hover:bg-amber-600 group-hover:text-white transition-all duration-300 shadow-sm">
                <i class="fa-solid fa-chalkboard-user text-xl"></i>
            </div>
        </div>

        <!-- Card 5: Peserta Didik / Siswa -->
        <div
            class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all duration-200 group flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Peserta Didik</p>
                <h3 class="text-3xl font-black text-gray-900 mt-2 tracking-tight">{{ number_format($totalSiswa ?? 0) }}</h3>
                <p class="text-[11px] text-purple-600 font-medium mt-1">Siswa Terdaftar</p>
            </div>
            <div
                class="w-12 h-12 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center group-hover:scale-110 group-hover:bg-purple-600 group-hover:text-white transition-all duration-300 shadow-sm">
                <i class="fa-solid fa-user-graduate text-xl"></i>
            </div>
        </div>

    </div>

    <!-- AKSES CEPAT MANAJEMEN LMS SUPERADMIN -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-8">
        <a href="{{ route('superadmin.sekolah.index') }}"
            class="bg-white p-4 rounded-xl border border-gray-100 shadow-xs hover:border-blue-300 hover:bg-blue-50/40 transition flex flex-col items-center text-center gap-2">
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center"><i
                    class="fa-solid fa-building-columns"></i></div>
            <span class="text-xs font-bold text-gray-700">Unit Sekolah</span>
        </a>
        <a href="{{ route('superadmin.kelas.index') }}"
            class="bg-white p-4 rounded-xl border border-gray-100 shadow-xs hover:border-indigo-300 hover:bg-indigo-50/40 transition flex flex-col items-center text-center gap-2">
            <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center"><i
                    class="fa-solid fa-layer-group"></i></div>
            <span class="text-xs font-bold text-gray-700">Master Kelas</span>
        </a>
        <a href="{{ route('superadmin.mapel.index') }}"
            class="bg-white p-4 rounded-xl border border-gray-100 shadow-xs hover:border-emerald-300 hover:bg-emerald-50/40 transition flex flex-col items-center text-center gap-2">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center"><i
                    class="fa-solid fa-book"></i></div>
            <span class="text-xs font-bold text-gray-700">Mata Pelajaran</span>
        </a>
        <a href="{{ route('superadmin.soal.index') }}"
            class="bg-white p-4 rounded-xl border border-gray-100 shadow-xs hover:border-amber-300 hover:bg-amber-50/40 transition flex flex-col items-center text-center gap-2">
            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center"><i
                    class="fa-solid fa-database"></i></div>
            <span class="text-xs font-bold text-gray-700">Bank Soal &amp; Materi</span>
        </a>
        <a href="{{ route('superadmin.jadwal.index') }}"
            class="bg-white p-4 rounded-xl border border-gray-100 shadow-xs hover:border-purple-300 hover:bg-purple-50/40 transition flex flex-col items-center text-center gap-2">
            <div class="w-10 h-10 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center"><i
                    class="fa-solid fa-calendar-days"></i></div>
            <span class="text-xs font-bold text-gray-700">Jadwal Evaluasi</span>
        </a>
        <a href="{{ route('superadmin.users.index') }}"
            class="bg-white p-4 rounded-xl border border-gray-100 shadow-xs hover:border-rose-300 hover:bg-rose-50/40 transition flex flex-col items-center text-center gap-2">
            <div class="w-10 h-10 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center"><i
                    class="fa-solid fa-users-gear"></i></div>
            <span class="text-xs font-bold text-gray-700">Manajemen Akun</span>
        </a>
    </div>

    <!-- MAIN DATA TABLE: MONITORING LMS PER SEKOLAH -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div
            class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-gray-50/30">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Monitoring Unit Pembelajaran Sekolah</h2>
                <p class="text-xs text-gray-500 mt-0.5">Pantau keaktifan LMS, jumlah pendidik &amp; siswa, serta status
                    evaluasi di setiap sekolah</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('superadmin.kepsek.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-semibold text-xs rounded-xl shadow-sm hover:shadow transition-all duration-200">
                    <i class="fa-solid fa-plus text-sm"></i> Tambah Sekolah / Akun
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr
                        class="bg-gray-50/70 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100">
                        <th class="px-6 py-4 w-16">No</th>
                        <th class="px-6 py-4">Unit Sekolah</th>
                        <th class="px-6 py-4">NPSN &amp; Populasi</th>
                        <th class="px-6 py-4">Penanggung Jawab / Admin</th>
                        <th class="px-6 py-4 text-center">Status Pembelajaran</th>
                        <th class="px-6 py-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse($sekolahs as $index => $sekolah)
                        <tr class="hover:bg-blue-50/30 transition-colors duration-150">
                            <td class="px-6 py-4 text-xs font-bold text-gray-400">
                                {{ \Illuminate\Support\Str::padLeft(($sekolahs->firstItem() ?? 1) + $index, 2, '0') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900">{{ $sekolah->nama_sekolah }}</div>
                                <div class="text-xs text-gray-500 truncate max-w-xs"
                                    title="{{ $sekolah->alamat_sekolah ?? $sekolah->alamat }}">
                                    {{ $sekolah->alamat_sekolah ?? $sekolah->alamat ?? 'Alamat Belum Diatur' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div
                                    class="inline-flex items-center px-2 py-0.5 rounded-md bg-gray-100 font-mono text-xs font-semibold text-gray-700 mb-1">
                                    NPSN: {{ $sekolah->npsn ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500 flex items-center gap-2">
                                    <span><i
                                            class="fa-solid fa-chalkboard-user text-amber-500 mr-1"></i>{{ $sekolah->total_guru ?? 0 }}
                                        Guru</span>
                                    <span>•</span>
                                    <span><i
                                            class="fa-solid fa-user-graduate text-purple-500 mr-1"></i>{{ $sekolah->total_siswa ?? 0 }}
                                        Siswa</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $kepsek = optional($sekolah->users)->firstWhere('role', 'kepsek')
                                        ?? optional($sekolah->users)->firstWhere('role', 'admin');
                                @endphp

                                @if($kepsek)
                                    <div class="flex items-center space-x-3">
                                        <div
                                            class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center text-xs">
                                            {{ strtoupper(substr($kepsek->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900 text-xs">{{ $kepsek->name }}</div>
                                            <div class="text-[11px] text-gray-400">{{ $kepsek->email }}</div>
                                        </div>
                                    </div>
                                @elseif($sekolah->nama_kepsek)
                                    <div class="flex items-center space-x-3">
                                        <div
                                            class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 font-bold flex items-center justify-center text-xs">
                                            {{ strtoupper(substr($sekolah->nama_kepsek, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900 text-xs">{{ $sekolah->nama_kepsek }}</div>
                                            <div class="text-[11px] text-gray-400">NIP: {{ $sekolah->nip_kepsek ?? '-' }}</div>
                                        </div>
                                    </div>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-600 border border-rose-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                        Belum Ada Penanggung Jawab
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @php
                                    $hasActiveExam = $sekolah->users && $sekolah->users->pluck('ujians')->flatten()->where('status', 'aktif')->count() > 0;
                                @endphp

                                @if($hasActiveExam)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                                        Evaluasi Aktif
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                        Pembelajaran Reguler
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center space-x-1">
                                    <a href="{{ route('superadmin.sekolah.edit', $sekolah->id) }}"
                                        class="w-8 h-8 flex items-center justify-center text-blue-600 hover:bg-blue-50 rounded-lg transition"
                                        title="Edit Data Sekolah">
                                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                                    </a>

                                    <form action="{{ route('superadmin.sekolah.destroy', $sekolah->id) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data sekolah ini? Semua data terkait akan terhapus.');"
                                        class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="w-8 h-8 flex items-center justify-center text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                                            title="Hapus Sekolah">
                                            <i class="fa-solid fa-trash-can text-sm"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center bg-gray-50/20">
                                <div
                                    class="w-16 h-16 bg-gray-100 text-gray-400 rounded-2xl flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-solid fa-graduation-cap text-2xl"></i>
                                </div>
                                <h4 class="text-sm font-bold text-gray-700">Belum Ada Unit Sekolah LMS</h4>
                                <p class="text-xs text-gray-400 mt-0.5">Silakan tambahkan unit sekolah baru terlebih dahulu.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sekolahs->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/30">
                {{ $sekolahs->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL KONFIRMASI KETAT RESET DATA PENGGUNA -->
    @if (auth()->check() && (auth()->user()->role ?? '') === 'super_admin')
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
                    class="p-5 space-y-4">
                    @csrf
                    @method('DELETE')

                    <div
                        class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1.5 leading-relaxed">
                        <p class="font-bold">Tindakan ini bersifat permanen dan tidak dapat dibatalkan!</p>
                        <ul class="list-disc pl-4 space-y-0.5 text-[11px]">
                            <li>Seluruh data <strong>Siswa</strong> beserta foto profilnya akan dihapus.</li>
                            <li>Seluruh data <strong>Guru</strong> beserta foto/TTD akan dihapus.</li>
                            <li>Seluruh akun <strong>User (Admin, Kepala Sekolah, Guru, Siswa)</strong> akan dihapus.</li>
                            <li>Hanya akun dengan role <strong>Super Admin</strong> yang dipertahankan.</li>
                        </ul>
                    </div>

                    <div>
                        <label for="resetSekolahId" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Cakupan Penghapusan
                        </label>
                        <select id="resetSekolahId" name="sekolah_id"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-rose-600 focus:ring-2 focus:ring-rose-500/20">
                            <option value="">-- Semua Unit Sekolah (Kecuali Super Admin) --</option>
                            @foreach($sekolahs as $skl)
                                <option value="{{ $skl->id }}">{{ $skl->nama_sekolah }} (NPSN: {{ $skl->npsn ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="inputKonfirmasiReset" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Ketik <span class="font-mono text-rose-600 select-all">HAPUS SEMUA DATA</span> untuk melanjutkan:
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

        <script>
            const modalResetSemuaData = document.getElementById('modalResetSemuaData');

            function openModalResetSemuaData() {
                if (!modalResetSemuaData) return;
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
        </script>
    @endif

@endsection