@extends('layouts.admin')

@section('title', 'Dashboard LMS Sekolah')
@section('page_title', 'Dashboard LMS Sekolah')

@section('content')
    @php
        $hour = date('H');
        $salam = $hour < 11 ? 'Pagi' : ($hour < 15 ? 'Siang' : ($hour < 19 ? 'Sore' : 'Malam'));
        $namaSekolah = Auth::user()?->sekolah?->nama_sekolah ?? $profilSekolah?->nama_sekolah ?? 'Sekolah';
    @endphp

    {{-- Header & Salam Dinamis --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold uppercase tracking-wider mb-2">
                <i class="fa-solid fa-graduation-cap"></i> LMS Manajemen Sekolah
            </span>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                Selamat {{ $salam }}, {{ Auth::user()?->name ?? 'Admin Sekolah' }}!
            </h1>
            <p class="text-slate-500 mt-1 text-sm">
                Pusat pengelolaan pembelajaran digital, rombel, pendidik, dan evaluasi di
                <span class="font-semibold text-slate-700">{{ $namaSekolah }}</span>.
            </p>
        </div>
        <div
            class="flex items-center gap-2 text-xs font-medium text-slate-600 bg-white px-4 py-2.5 rounded-xl border border-slate-200 shadow-sm self-start md:self-auto">
            <i class="fa-regular fa-calendar-days text-blue-600 font-bold"></i>
            <span>{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
        </div>
    </div>

    {{-- Ringkasan Statistik LMS Sekolah --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">

        {{-- Total Peserta Didik --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex items-center justify-between hover:shadow-md transition">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Peserta Didik</p>
                <h3 class="text-3xl font-bold text-slate-900">{{ number_format($total_siswa ?? 0) }}</h3>
                <p class="text-xs text-blue-600 font-medium flex items-center gap-1">
                    <i class="fa-solid fa-circle-check"></i> Siswa Aktif LMS
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center text-blue-600 text-xl shrink-0">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
        </div>

        {{-- Tenaga Pendidik --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex items-center justify-between hover:shadow-md transition">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Tenaga Pendidik</p>
                <h3 class="text-3xl font-bold text-slate-900">{{ number_format($total_guru ?? 0) }}</h3>
                <p class="text-xs text-indigo-600 font-medium">Guru Pengampu Mapel</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600 text-xl shrink-0">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
        </div>

        {{-- Rombel & Mata Pelajaran --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex items-center justify-between hover:shadow-md transition">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Kelas &amp; Mapel</p>
                <h3 class="text-3xl font-bold text-slate-900">{{ number_format($total_kelas ?? 0) }}</h3>
                <p class="text-xs text-amber-600 font-medium">
                    {{ number_format($total_mapel ?? 0) }} Mata Pelajaran
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 flex items-center justify-center text-amber-600 text-xl shrink-0">
                <i class="fa-solid fa-book-open"></i>
            </div>
        </div>

        {{-- Evaluasi & Token Pembelajaran --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex items-center justify-between hover:shadow-md transition">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Evaluasi &amp; Kuis</p>
                <h3 class="text-xl font-bold text-emerald-600 flex items-center gap-2 mt-1">
                    <span class="relative flex h-3 w-3">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                    </span>
                    {{ number_format($ujian_aktif_count ?? 0) }} Aktif
                </h3>
                <p class="text-xs text-slate-500 font-medium">
                    Token: <span class="font-mono font-bold text-amber-600">{{ $token_aktif ?? 'READY' }}</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600 text-xl shrink-0">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>
        </div>
    </div>

    {{-- Konten Utama --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        {{-- Fitur Akses Cepat Manajemen LMS & Sesi Evaluasi Terbaru --}}
        <div class="lg:col-span-2 space-y-6">

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-5">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Akses Cepat Admin LMS</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Kelola data akademik, rombongan belajar, materi soal, dan evaluasi siswa</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    {{-- Data Siswa --}}
                    @if(Route::has('admin.siswa.index'))
                        <a href="{{ route('admin.siswa.index') }}"
                            class="p-4 border border-slate-200 rounded-xl hover:bg-blue-50/50 hover:border-blue-200 transition group flex items-start space-x-4">
                            <div class="p-3 bg-blue-50 text-blue-600 rounded-lg group-hover:bg-blue-600 group-hover:text-white transition shrink-0">
                                <i class="fa-solid fa-user-graduate text-lg"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm group-hover:text-blue-600 transition">Data Peserta Didik</h4>
                                <p class="text-xs text-slate-400 mt-1 leading-relaxed">Kelola akun siswa, kelas, dan kartu akses pembelajaran.</p>
                            </div>
                        </a>
                    @endif

                    {{-- Data Guru --}}
                    @if(Route::has('admin.guru.index'))
                        <a href="{{ route('admin.guru.index') }}"
                            class="p-4 border border-slate-200 rounded-xl hover:bg-indigo-50/50 hover:border-indigo-200 transition group flex items-start space-x-4">
                            <div class="p-3 bg-indigo-50 text-indigo-600 rounded-lg group-hover:bg-indigo-600 group-hover:text-white transition shrink-0">
                                <i class="fa-solid fa-chalkboard-user text-lg"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm group-hover:text-indigo-600 transition">Data Pendidik / Guru</h4>
                                <p class="text-xs text-slate-400 mt-1 leading-relaxed">Atur daftar guru pengampu mata pelajaran dan wali kelas.</p>
                            </div>
                        </a>
                    @endif

                    {{-- Daftar Paket Soal & Materi --}}
                    @if(Route::has('admin.soal.paket'))
                        <a href="{{ route('admin.soal.paket') }}"
                            class="p-4 border border-slate-200 rounded-xl hover:bg-amber-50/50 hover:border-amber-200 transition group flex items-start space-x-4">
                            <div class="p-3 bg-amber-50 text-amber-600 rounded-lg group-hover:bg-amber-600 group-hover:text-white transition shrink-0">
                                <i class="fa-solid fa-layer-group text-lg"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm group-hover:text-amber-600 transition">Bank Paket Soal</h4>
                                <p class="text-xs text-slate-400 mt-1 leading-relaxed">Lihat koleksi soal evaluasi dan kuis per mata pelajaran.</p>
                            </div>
                        </a>
                    @endif

                    {{-- Sesi & Jadwal Evaluasi --}}
                    @if(Route::has('admin.sesi.index'))
                        <a href="{{ route('admin.sesi.index') }}"
                            class="p-4 border border-slate-200 rounded-xl hover:bg-purple-50/50 hover:border-purple-200 transition group flex items-start space-x-4">
                            <div class="p-3 bg-purple-50 text-purple-600 rounded-lg group-hover:bg-purple-600 group-hover:text-white transition shrink-0">
                                <i class="fa-solid fa-clock-rotate-left text-lg"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm group-hover:text-purple-600 transition">Ruang &amp; Sesi Evaluasi</h4>
                                <p class="text-xs text-slate-400 mt-1 leading-relaxed">Atur pembagian ruang dan jadwal sesi evaluasi belajar.</p>
                            </div>
                        </a>
                    @endif

                    {{-- Monitoring Evaluasi Live --}}
                    @if(Route::has('admin.ujian.index'))
                        <a href="{{ route('admin.ujian.index') }}"
                            class="p-4 border border-slate-200 rounded-xl hover:bg-emerald-50/50 hover:border-emerald-200 transition group flex items-start space-x-4">
                            <div class="p-3 bg-emerald-50 text-emerald-600 rounded-lg group-hover:bg-emerald-600 group-hover:text-white transition shrink-0">
                                <i class="fa-solid fa-desktop text-lg"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm group-hover:text-emerald-600 transition">Monitoring Pembelajaran</h4>
                                <p class="text-xs text-slate-400 mt-1 leading-relaxed">Pantau aktivitas siswa saat mengerjakan kuis &amp; evaluasi.</p>
                            </div>
                        </a>
                    @endif

                    {{-- Rekap Hasil Belajar --}}
                    @if(Route::has('admin.ujian.rekap'))
                        <a href="{{ route('admin.ujian.rekap') }}"
                            class="p-4 border border-slate-200 rounded-xl hover:bg-rose-50/50 hover:border-rose-200 transition group flex items-start space-x-4">
                            <div class="p-3 bg-rose-50 text-rose-600 rounded-lg group-hover:bg-rose-600 group-hover:text-white transition shrink-0">
                                <i class="fa-solid fa-clipboard-check text-lg"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm group-hover:text-rose-600 transition">Rekap Hasil Belajar</h4>
                                <p class="text-xs text-slate-400 mt-1 leading-relaxed">Tinjau nilai akhir, ketuntasan KKM, dan laporan belajar.</p>
                            </div>
                        </a>
                    @endif

                </div>
            </div>

            {{-- Evaluasi Pembelajaran Terbaru --}}
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Evaluasi Pembelajaran Terbaru</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Daftar evaluasi/ujian terbaru yang dijadwalkan</p>
                    </div>
                    @if(Route::has('admin.ujian.rekap'))
                        <a href="{{ route('admin.ujian.rekap') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                            Semua Hasil <i class="fa-solid fa-arrow-right ml-1"></i>
                        </a>
                    @endif
                </div>

                <div class="space-y-3">
                    @forelse($ujian_terbaru ?? [] as $uj)
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-white hover:border-blue-200 transition flex items-center justify-between gap-3">
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm">{{ $uj->nama_ujian ?? 'Evaluasi Pembelajaran' }}</h4>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    <span class="text-emerald-700 font-medium">{{ $uj->mapel->nama_mapel ?? '-' }}</span>
                                    <span class="mx-1">•</span>
                                    <span>{{ $uj->kelas->nama_kelas ?? 'Semua Rombel' }}</span>
                                    <span class="mx-1">•</span>
                                    <span>{{ $uj->durasi ?? '-' }} Menit</span>
                                </p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase {{ ($uj->status ?? '') === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ $uj->status ?? 'Terjadwal' }}
                            </span>
                        </div>
                    @empty
                        <div class="py-6 text-center text-slate-400 text-xs italic bg-slate-50 rounded-xl border border-dashed border-slate-200">
                            Belum ada jadwal evaluasi yang dibuat.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- Log Aktivitas Pembelajaran --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
                    <h2 class="text-lg font-bold text-slate-800">Aktivitas LMS Terakhir</h2>
                    <span class="text-xs bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full font-medium">Log Sistem</span>
                </div>

                <div class="space-y-4">
                    @forelse($aktivitas ?? [] as $item)
                        <div class="flex items-start space-x-3 text-sm">
                            <div class="w-2.5 h-2.5 rounded-full bg-blue-500 mt-1.5 shrink-0"></div>
                            <div class="flex-1">
                                <p class="text-slate-700 font-medium leading-snug">
                                    {{ $item?->keterangan ?? $item?->deskripsi ?? 'Aktivitas Pembelajaran LMS' }}
                                </p>
                                <span class="text-xs text-slate-400 mt-0.5 inline-block">
                                    {{ isset($item?->created_at) ? \Carbon\Carbon::parse($item->created_at)->diffForHumans() : 'Baru saja' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="flex items-start space-x-3 text-sm">
                            <div class="w-2.5 h-2.5 rounded-full bg-emerald-500 mt-1.5 shrink-0"></div>
                            <div>
                                <p class="text-slate-700 font-medium">Sistem LMS Sekolah siap digunakan</p>
                                <span class="text-xs text-slate-400">Baru saja</span>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3 text-sm">
                            <div class="w-2.5 h-2.5 rounded-full bg-blue-500 mt-1.5 shrink-0"></div>
                            <div>
                                <p class="text-slate-700 font-medium">Data siswa, guru, dan rombel tersinkronisasi</p>
                                <span class="text-xs text-slate-400">Hari ini</span>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3 text-sm">
                            <div class="w-2.5 h-2.5 rounded-full bg-amber-500 mt-1.5 shrink-0"></div>
                            <div>
                                <p class="text-slate-700 font-medium">Token evaluasi aktif: {{ $token_aktif ?? 'READY' }}</p>
                                <span class="text-xs text-slate-400">Hari ini</span>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            @if(Route::has('admin.sekolah.index'))
                <div class="mt-6 pt-4 border-t border-slate-100">
                    <a href="{{ route('admin.sekolah.index') }}"
                        class="text-xs text-blue-600 hover:text-blue-700 font-semibold flex items-center justify-center gap-1">
                        Kelola Profil Sekolah <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            @endif
        </div>

    </div>
@endsection
