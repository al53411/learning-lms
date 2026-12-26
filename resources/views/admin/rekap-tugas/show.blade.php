@extends('layouts.admin')

@section('title', 'Detail Tugas — ' . $tugas->judul)
@section('header', 'Detail Rekap Tugas')

@push('styles')
<style>
    @media print {
        aside, header, .no-print { display: none !important; }
        main { padding: 0 !important; background: #fff !important; }
        .flat-card { border-color: #94a3b8 !important; }
    }
</style>
@endpush

@section('content')
<div class="space-y-5">

    <!-- TOMBOL KEMBALI & INFO TUGAS -->
    <div class="flat-card p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 no-print">
            <a href="{{ route('admin.rekap-tugas.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-sm bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Rekap Tugas</span>
            </a>

            <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-sm bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                <i class="fa-solid fa-print"></i>
                <span>Cetak</span>
            </button>
        </div>

        <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 border-t border-slate-200 pt-4">
            <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2 py-0.5 rounded-sm text-[10px] font-bold uppercase {{ strtolower($tugas->status ?? 'aktif') === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                        {{ ucfirst($tugas->status ?? 'aktif') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-sm bg-blue-100 text-blue-700 text-[10px] font-bold uppercase">
                        {{ $tugas->mapel->nama_mapel ?? '-' }}
                    </span>
                    <span class="px-2 py-0.5 rounded-sm bg-indigo-100 text-indigo-700 text-[10px] font-bold">
                        Kelas: {{ $tugas->kelas->nama_kelas ?? '-' }}
                    </span>
                </div>
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-800">{{ $tugas->judul }}</h1>
                <div class="text-xs text-slate-600 flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span><i class="fa-solid fa-chalkboard-user text-indigo-500 mr-1"></i>Guru: <strong>{{ $namaGuru }}</strong></span>
                    <span>
                        <i class="fa-regular fa-clock text-amber-600 mr-1"></i>Deadline:
                        <strong>
                            {{ $tugas->deadline ? \Carbon\Carbon::parse($tugas->deadline, 'Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') . ' WIB' : 'Tidak ada batas waktu' }}
                        </strong>
                    </span>
                    <span><i class="fa-solid fa-star text-emerald-600 mr-1"></i>Skor Maks: <strong>{{ $tugas->skor_maksimal ?? 100 }}</strong></span>
                </div>
                @if(!empty($tugas->petunjuk ?? $tugas->deskripsi))
                    <p class="text-xs text-slate-600 bg-slate-100 border border-slate-200 rounded-sm p-3 mt-2 leading-relaxed whitespace-pre-line">{{ $tugas->petunjuk ?? $tugas->deskripsi }}</p>
                @endif
            </div>

            @if(!empty($tugas->file_path))
                <a href="{{ asset('storage/' . $tugas->file_path) }}" target="_blank"
                    class="no-print shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-sm bg-blue-50 hover:bg-blue-100 border border-blue-200 text-blue-700 text-xs font-bold transition">
                    <i class="fa-solid fa-paperclip"></i>
                    <span>Lihat Lampiran</span>
                </a>
            @endif
        </div>
    </div>

    <!-- KPI RINGKAS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="flat-card p-4">
            <span class="text-[11px] font-bold text-slate-500 uppercase">Total Siswa Kelas</span>
            <div class="mt-1 text-2xl font-extrabold text-slate-800">{{ $totalSiswa }}</div>
        </div>
        <div class="flat-card p-4">
            <span class="text-[11px] font-bold text-slate-500 uppercase">Sudah Mengumpulkan</span>
            <div class="mt-1 text-2xl font-extrabold text-emerald-700">{{ $totalKumpul }}</div>
            <p class="text-[11px] text-slate-500">{{ $totalBelum }} belum mengumpulkan</p>
        </div>
        <div class="flat-card p-4">
            <span class="text-[11px] font-bold text-slate-500 uppercase">Status Penilaian</span>
            <div class="mt-1 text-2xl font-extrabold text-blue-700">{{ $totalDinilai }}</div>
            <p class="text-[11px] text-slate-500">{{ $totalMenunggu }} menunggu nilai guru</p>
        </div>
        <div class="flat-card p-4">
            <span class="text-[11px] font-bold text-slate-500 uppercase">Rata-rata Nilai</span>
            <div class="mt-1 text-2xl font-extrabold text-slate-800">{{ $rataNilai !== null ? $rataNilai : '-' }}</div>
        </div>
    </div>

    <!-- FILTER STATUS SISWA -->
    <div class="flex flex-wrap items-center gap-2 no-print">
        @php
            $statusTabs = [
                'semua'    => 'Semua',
                'dinilai'  => 'Sudah Dinilai',
                'menunggu' => 'Menunggu Nilai',
                'draft'    => 'Draft',
                'belum'    => 'Belum Kumpul',
            ];
        @endphp
        @foreach($statusTabs as $key => $label)
            <a href="{{ route('admin.rekap-tugas.show', ['id' => $tugas->id, 'status_siswa' => $key]) }}"
                class="px-3 py-1.5 rounded-sm text-xs font-bold border transition {{ $filterStatusSiswa === $key ? 'bg-blue-600 text-white border-blue-700' : 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-blue-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- TABEL DETAIL PER SISWA -->
    <div class="flat-card overflow-hidden">
        <div class="px-4 py-3 bg-slate-100 border-b border-slate-300 flex items-center justify-between">
            <h2 class="text-xs sm:text-sm font-extrabold text-slate-800 uppercase tracking-wide">
                <i class="fa-solid fa-users text-blue-600 mr-1.5"></i> Status Pengumpulan Siswa
            </h2>
            <span class="text-[11px] text-slate-500">{{ $siswaRows->count() }} siswa</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-200/70 text-slate-700 uppercase text-[10px] tracking-wider border-b border-slate-300">
                    <tr>
                        <th class="px-4 py-2.5 w-10 text-center">No</th>
                        <th class="px-4 py-2.5">NISN</th>
                        <th class="px-4 py-2.5">Nama Siswa</th>
                        <th class="px-4 py-2.5 text-center">Status</th>
                        <th class="px-4 py-2.5">Waktu Kumpul</th>
                        <th class="px-4 py-2.5 text-center">Nilai</th>
                        <th class="px-4 py-2.5">Catatan Guru</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse($siswaRows as $i => $row)
                        @php
                            $badgeClass = match($row->status_key) {
                                'dinilai'  => 'bg-emerald-100 text-emerald-800',
                                'menunggu' => 'bg-blue-100 text-blue-800',
                                'draft'    => 'bg-amber-100 text-amber-800',
                                default    => 'bg-rose-100 text-rose-700',
                            };
                        @endphp
                        <tr class="hover:bg-blue-50/40 transition">
                            <td class="px-4 py-3 text-center text-slate-500 font-semibold">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 font-mono text-slate-600">{{ $row->siswa->nisn ?? '-' }}</td>
                            <td class="px-4 py-3 font-bold text-slate-800">{{ $row->siswa->nama_siswa ?? $row->siswa->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex px-2 py-0.5 rounded-sm text-[10px] font-bold uppercase {{ $badgeClass }}">
                                    {{ $row->status_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $row->waktu_kumpul }}</td>
                            <td class="px-4 py-3 text-center font-extrabold text-slate-800">
                                {{ $row->nilai !== null ? number_format($row->nilai, 0) : '-' }}
                            </td>
                            <td class="px-4 py-3 text-slate-600 max-w-xs">
                                {{ !empty($row->catatan_guru) ? $row->catatan_guru : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                                Tidak ada data siswa pada filter status ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
