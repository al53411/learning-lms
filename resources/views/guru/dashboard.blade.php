@extends('layouts.guru')

@section('title', 'Dashboard LMS Guru')
@section('page_title', 'Dashboard Pembelajaran Guru')

@section('content')
    @php
        $hour = date('H');
        $salam = $hour < 11 ? 'Pagi' : ($hour < 15 ? 'Siang' : ($hour < 19 ? 'Sore' : 'Malam'));
        $namaGuru = $guru?->nama_lengkap ?? $user?->name ?? 'Guru';
        $mapelUtama = $guru?->mata_pelajaran ?? ($mapelDiampu->first()?->nama_mapel ?? 'Pengajar Mata Pelajaran');
    @endphp

    {{-- Banner Sambutan Guru LMS --}}
    <div class="mb-8 bg-gradient-to-r from-indigo-900 via-blue-900 to-slate-900 rounded-2xl p-6 md:p-7 text-white shadow-sm border border-indigo-800 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div class="space-y-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/30 text-blue-200 text-[11px] font-bold uppercase tracking-wider">
                <i class="fa-solid fa-chalkboard-user"></i> Portal Pendidik LMS
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight">
                Selamat {{ $salam }}, {{ $namaGuru }}!
            </h1>
            <p class="text-xs md:text-sm text-slate-300 flex flex-wrap items-center gap-2">
                <span><i class="fa-solid fa-book-open text-blue-300 mr-1"></i> {{ $mapelUtama }}</span>
                <span class="text-slate-500">•</span>
                <span><i class="fa-solid fa-school text-emerald-300 mr-1"></i> {{ $user?->sekolah?->nama_sekolah ?? 'Sekolah' }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <div class="px-4 py-2.5 rounded-xl bg-white/10 border border-white/15">
                <span class="block text-[10px] uppercase tracking-wider text-blue-200 font-semibold">Hari Ini</span>
                <span class="text-xs font-bold text-white">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
            </div>
            @if(Route::has('guru.materi.index'))
                <a href="{{ route('guru.materi.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-3 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    <i class="fa-solid fa-book-medical"></i> Kelola Materi &amp; Modul
                </a>
            @endif
        </div>
    </div>

    {{-- Statistik LMS Guru --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">

        {{-- Kelas Diampu --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex items-center justify-between hover:shadow-md transition">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Kelas Diampu</p>
                <h3 class="text-3xl font-bold text-slate-900">{{ number_format($kelasDiampu->count()) }}</h3>
                <p class="text-xs text-blue-600 font-medium">Rombongan Belajar</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center text-blue-600 text-xl shrink-0">
                <i class="fa-solid fa-chalkboard"></i>
            </div>
        </div>

        {{-- Siswa Binaan --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex items-center justify-between hover:shadow-md transition">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Siswa Binaan</p>
                <h3 class="text-3xl font-bold text-slate-900">{{ number_format($totalSiswaKelas ?? 0) }}</h3>
                <p class="text-xs text-emerald-600 font-medium">Peserta Didik Aktif</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600 text-xl shrink-0">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
        </div>

        {{-- Bank Soal & Modul --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex items-center justify-between hover:shadow-md transition">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Bank Soal &amp; Modul</p>
                <h3 class="text-3xl font-bold text-slate-900">{{ number_format($totalSoalGuru ?? 0) }}</h3>
                <p class="text-xs text-amber-600 font-medium">{{ number_format($totalModul ?? 0) }} Modul Ajar</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 flex items-center justify-center text-amber-600 text-xl shrink-0">
                <i class="fa-solid fa-book-bookmark"></i>
            </div>
        </div>

        {{-- Evaluasi / Kuis --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex items-center justify-between hover:shadow-md transition">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Evaluasi &amp; Kuis</p>
                <h3 class="text-3xl font-bold text-indigo-600">{{ number_format($ujiansGuru->count()) }}</h3>
                <p class="text-xs text-slate-500 font-medium">{{ number_format($totalJurnal ?? 0) }} Jurnal Mengajar</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600 text-xl shrink-0">
                <i class="fa-solid fa-file-pen"></i>
            </div>
        </div>

    </div>

    {{-- Konten Utama: Kelas & Evaluasi + Aksi Cepat Guru --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        {{-- Kolom Kiri (2/3): Kelas Diampu & Jadwal Evaluasi --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Daftar Kelas & Mata Pelajaran --}}
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Kelas &amp; Mata Pelajaran</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Daftar rombongan belajar dalam binaan Anda</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold">
                        {{ $kelasDiampu->count() }} Kelas
                    </span>
                </div>

                @if($kelasDiampu->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                        @foreach($kelasDiampu as $kls)
                            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-blue-50/40 hover:border-blue-200 transition">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="w-8 h-8 rounded-lg bg-blue-600 text-white text-xs font-bold flex items-center justify-center">
                                        {{ strtoupper(substr($kls->nama_kelas ?? 'K', 0, 2)) }}
                                    </span>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600">
                                        Tingkat {{ $kls->tingkat ?? '-' }}
                                    </span>
                                </div>
                                <h4 class="font-bold text-slate-800 text-sm">{{ $kls->nama_kelas ?? 'Kelas' }}</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $mapelUtama }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-slate-400 text-xs italic bg-slate-50 rounded-xl border border-dashed border-slate-200">
                        Belum ada rombongan belajar yang ditugaskan ke akun Anda.
                    </div>
                @endif
            </div>

            {{-- Daftar Evaluasi / Kuis Pembelajaran --}}
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Evaluasi &amp; Kuis Pembelajaran</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Jadwal evaluasi terbaru untuk peserta didik</p>
                    </div>
                    @if(Route::has('admin.ujian.rekap'))
                        <a href="{{ route('admin.ujian.rekap') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                            Lihat Rekap Nilai <i class="fa-solid fa-arrow-right ml-1"></i>
                        </a>
                    @endif
                </div>

                <div class="space-y-3">
                    @forelse($ujiansGuru as $ujian)
                        <div class="p-4 rounded-xl border border-slate-200 hover:border-blue-200 hover:bg-slate-50/60 transition flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="font-bold text-slate-800 text-sm">
                                        {{ $ujian->nama_ujian ?? ($ujian->mapel->nama_mapel ?? 'Evaluasi Pembelajaran') }}
                                    </h4>
                                    @if(($ujian->status ?? '') === 'aktif')
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold uppercase">Aktif</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold uppercase">{{ $ujian->status ?? 'Terjadwal' }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    <span class="font-medium text-emerald-700">{{ $ujian->mapel->nama_mapel ?? '-' }}</span>
                                    <span class="mx-1.5">•</span>
                                    <span>{{ $ujian->kelas->nama_kelas ?? 'Semua Kelas' }}</span>
                                    <span class="mx-1.5">•</span>
                                    <span>Durasi {{ $ujian->durasi ?? '-' }} Menit</span>
                                </p>
                            </div>
                            @if(Route::has('admin.ujian.monitoring'))
                                <a href="{{ route('admin.ujian.monitoring', $ujian->id) }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white text-xs font-semibold transition shrink-0">
                                    <i class="fa-solid fa-eye"></i> Pantau
                                </a>
                            @endif
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-400 text-xs italic bg-slate-50 rounded-xl border border-dashed border-slate-200">
                            Belum ada jadwal evaluasi atau kuis pembelajaran yang tercatat.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- Kolom Kanan (1/3): Aksi Cepat Guru LMS --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex flex-col justify-between">
            <div>
                <div class="border-b border-slate-100 pb-4 mb-4">
                    <h2 class="text-lg font-bold text-slate-800">Aksi Cepat Guru</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Navigasi cepat perangkat ajar &amp; evaluasi</p>
                </div>

                <div class="space-y-3">
                    @if(Route::has('guru.materi.index'))
                        <a href="{{ route('guru.materi.index') }}"
                            class="p-3.5 border border-slate-200 rounded-xl hover:bg-indigo-50/60 hover:border-indigo-200 transition flex items-center gap-3 group">
                            <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white flex items-center justify-center transition shrink-0">
                                <i class="fa-solid fa-book-medical"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Tambah &amp; Kelola Materi</h4>
                                <p class="text-[11px] text-slate-400">Upload modul, video, &amp; PDF ajar</p>
                            </div>
                        </a>
                    @endif

                    @if(Route::has('guru.lkpd.index'))
                        <a href="{{ route('guru.lkpd.index') }}"
                            class="p-3.5 border border-slate-200 rounded-xl hover:bg-emerald-50/60 hover:border-emerald-200 transition flex items-center gap-3 group">
                            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center transition shrink-0">
                                <i class="fa-solid fa-file-pen"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">LKPD &amp; Penugasan</h4>
                                <p class="text-[11px] text-slate-400">Buat lembar kerja &amp; tugas siswa</p>
                            </div>
                        </a>
                    @endif

                    @if(Route::has('guru.posttest.index'))
                        <a href="{{ route('guru.posttest.index') }}"
                            class="p-3.5 border border-slate-200 rounded-xl hover:bg-purple-50/60 hover:border-purple-200 transition flex items-center gap-3 group">
                            <div class="w-10 h-10 rounded-lg bg-purple-50 text-purple-600 group-hover:bg-purple-600 group-hover:text-white flex items-center justify-center transition shrink-0">
                                <i class="fa-solid fa-circle-question"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Soal Post-Test Materi</h4>
                                <p class="text-[11px] text-slate-400">Buat kuis evaluasi setelah materi</p>
                            </div>
                        </a>
                    @endif

                    @if(Route::has('admin.soal.paket'))
                        <a href="{{ route('admin.soal.paket') }}"
                            class="p-3.5 border border-slate-200 rounded-xl hover:bg-amber-50/60 hover:border-amber-200 transition flex items-center gap-3 group">
                            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 group-hover:bg-amber-600 group-hover:text-white flex items-center justify-center transition shrink-0">
                                <i class="fa-solid fa-layer-group"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Bank Paket Soal</h4>
                                <p class="text-[11px] text-slate-400">Kelola bank soal pembelajaran</p>
                            </div>
                        </a>
                    @endif

                    @if(Route::has('admin.ujian.rekap'))
                        <a href="{{ route('admin.ujian.rekap') }}"
                            class="p-3.5 border border-slate-200 rounded-xl hover:bg-blue-50/60 hover:border-blue-200 transition flex items-center gap-3 group">
                            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition shrink-0">
                                <i class="fa-solid fa-clipboard-check"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Hasil &amp; Rekap Nilai</h4>
                                <p class="text-[11px] text-slate-400">Analisis ketuntasan belajar siswa</p>
                            </div>
                        </a>
                    @endif

                    @if(Route::has('guru.siswa.index'))
                        <a href="{{ route('guru.siswa.index') }}"
                            class="p-3.5 border border-slate-200 rounded-xl hover:bg-sky-50/60 hover:border-sky-200 transition flex items-center gap-3 group">
                            <div class="w-10 h-10 rounded-lg bg-sky-50 text-sky-600 group-hover:bg-sky-600 group-hover:text-white flex items-center justify-center transition shrink-0">
                                <i class="fa-solid fa-users"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Daftar Peserta Didik</h4>
                                <p class="text-[11px] text-slate-400">Lihat data siswa per kelas</p>
                            </div>
                        </a>
                    @endif
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between">
                <span>Mata Pelajaran Terdaftar</span>
                <span class="font-bold text-slate-800">{{ $mapelDiampu->count() }} Mapel</span>
            </div>
        </div>

    </div>
@endsection
