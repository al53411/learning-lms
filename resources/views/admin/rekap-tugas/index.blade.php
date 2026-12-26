@extends('layouts.admin')

@section('title', 'Rekap Tugas Guru — Monitoring KS / Admin')
@section('header', 'Rekap Tugas Guru')

@push('styles')
<style>
    @media print {
        aside, header, .no-print { display: none !important; }
        main { padding: 0 !important; background: #fff !important; }
        .flat-card { border-color: #94a3b8 !important; break-inside: avoid; }
    }
</style>
@endpush

@section('content')
<div class="space-y-5">

    <!-- HEADER RINGKAS -->
    <div class="flat-card p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-sm bg-blue-100 text-blue-700 text-[10px] font-bold uppercase tracking-wider mb-1.5">
                <i class="fa-solid fa-eye"></i> Monitoring Kepala Sekolah &amp; Admin
            </div>
            <h1 class="text-lg sm:text-xl font-extrabold text-slate-800">Rekap Semua Tugas &amp; LKPD Guru</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Pantau seluruh tugas yang diberikan guru kepada siswa, progres pengumpulan, dan status penilaiannya.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 no-print shrink-0">
            <a href="{{ route('admin.rekap-tugas.export', request()->query()) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-sm bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                <i class="fa-solid fa-file-excel"></i>
                <span>Export CSV</span>
            </a>
            <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-sm bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                <i class="fa-solid fa-print"></i>
                <span>Cetak</span>
            </button>
        </div>
    </div>

    <!-- 4 KARTU KPI RINGKASAN -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="flat-card p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">Total Tugas</span>
                <span class="w-8 h-8 rounded-sm bg-blue-100 text-blue-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-file-pen"></i>
                </span>
            </div>
            <div class="mt-2 text-2xl font-extrabold text-slate-800">{{ number_format($totalTugas) }}</div>
            <p class="text-[11px] text-slate-500 mt-0.5">
                <span class="text-emerald-700 font-semibold">{{ $totalTugasAktif }} aktif</span>
                @if($totalTugasDraft > 0)
                    &bull; <span class="text-amber-700 font-semibold">{{ $totalTugasDraft }} draft</span>
                @endif
            </p>
        </div>

        <div class="flat-card p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">Guru Aktif</span>
                <span class="w-8 h-8 rounded-sm bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </span>
            </div>
            <div class="mt-2 text-2xl font-extrabold text-slate-800">
                {{ $totalGuruAktif }}<span class="text-sm font-semibold text-slate-400"> / {{ $totalGuruSekolah }}</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-0.5">Guru yang sudah memberi tugas</p>
        </div>

        <div class="flat-card p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">Pengumpulan</span>
                <span class="w-8 h-8 rounded-sm bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-inbox"></i>
                </span>
            </div>
            <div class="mt-2 text-2xl font-extrabold text-slate-800">{{ $persenKumpulGlobal }}%</div>
            <p class="text-[11px] text-slate-500 mt-0.5">
                {{ number_format($totalTerkumpul) }} dari {{ number_format($totalTargetSiswa) }} target siswa
            </p>
        </div>

        <div class="flat-card p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">Penilaian</span>
                <span class="w-8 h-8 rounded-sm bg-amber-100 text-amber-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-award"></i>
                </span>
            </div>
            <div class="mt-2 text-2xl font-extrabold text-slate-800">
                {{ $rataNilaiGlobal !== null ? $rataNilaiGlobal : '-' }}
            </div>
            <p class="text-[11px] text-slate-500 mt-0.5">
                <span class="text-emerald-700 font-semibold">{{ $totalDinilai }} dinilai</span>
                @if($totalMenungguNilai > 0)
                    &bull; <span class="text-rose-600 font-semibold">{{ $totalMenungguNilai }} menunggu</span>
                @endif
            </p>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="flat-card p-4 no-print">
        <form method="GET" action="{{ route('admin.rekap-tugas.index') }}" data-no-loader="true"
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Guru</label>
                <select name="guru_id" class="flat-input w-full px-2.5 py-2 text-xs">
                    <option value="">Semua Guru</option>
                    @foreach($daftarGuru as $g)
                        <option value="{{ $g->id }}" {{ (string) $filterGuruId === (string) $g->id ? 'selected' : '' }}>
                            {{ $g->nama_lengkap ?? $g->user->name ?? 'Guru #' . $g->id }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Kelas / Rombel</label>
                <select name="kelas_id" class="flat-input w-full px-2.5 py-2 text-xs">
                    <option value="">Semua Kelas</option>
                    @foreach($daftarKelas as $k)
                        <option value="{{ $k->id }}" {{ (string) $filterKelasId === (string) $k->id ? 'selected' : '' }}>
                            {{ $k->nama_kelas }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Mata Pelajaran</label>
                <select name="mapel_id" class="flat-input w-full px-2.5 py-2 text-xs">
                    <option value="">Semua Mapel</option>
                    @foreach($daftarMapel as $m)
                        <option value="{{ $m->id }}" {{ (string) $filterMapelId === (string) $m->id ? 'selected' : '' }}>
                            {{ $m->nama_mapel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Status Tugas</label>
                <select name="status" class="flat-input w-full px-2.5 py-2 text-xs">
                    <option value="semua" {{ $filterStatus === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    <option value="aktif" {{ $filterStatus === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="draft" {{ $filterStatus === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="lewat_deadline" {{ $filterStatus === 'lewat_deadline' ? 'selected' : '' }}>Lewat Deadline</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Cari Judul</label>
                <input type="text" name="q" value="{{ $search }}" placeholder="Ketik judul tugas..."
                    class="flat-input w-full px-2.5 py-2 text-xs">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-sm bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition cursor-pointer">
                    <i class="fa-solid fa-filter"></i> Filter
                </button>
                <a href="{{ route('admin.rekap-tugas.index', ['tab' => $activeTab]) }}"
                    class="px-3 py-2 rounded-sm bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold transition"
                    title="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- TAB SWITCH: DAFTAR TUGAS VS REKAP PER GURU -->
    <div class="flex items-center gap-2 no-print">
        <a href="{{ route('admin.rekap-tugas.index', array_merge(request()->query(), ['tab' => 'tugas'])) }}"
            class="px-4 py-2 rounded-sm text-xs font-bold border transition inline-flex items-center gap-2 {{ $activeTab === 'tugas' ? 'bg-blue-600 text-white border-blue-700' : 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-blue-50' }}">
            <i class="fa-solid fa-list-check"></i>
            <span>Daftar Semua Tugas ({{ $rekapTugas->count() }})</span>
        </a>
        <a href="{{ route('admin.rekap-tugas.index', array_merge(request()->query(), ['tab' => 'guru'])) }}"
            class="px-4 py-2 rounded-sm text-xs font-bold border transition inline-flex items-center gap-2 {{ $activeTab === 'guru' ? 'bg-blue-600 text-white border-blue-700' : 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-blue-50' }}">
            <i class="fa-solid fa-user-tie"></i>
            <span>Rekap Per Guru ({{ $rekapGuru->count() }})</span>
        </a>
    </div>

    @if($activeTab === 'guru')
        <!-- TABEL REKAP PER GURU -->
        <div class="flat-card overflow-hidden">
            <div class="px-4 py-3 bg-slate-100 border-b border-slate-300 flex items-center justify-between">
                <h2 class="text-xs sm:text-sm font-extrabold text-slate-800 uppercase tracking-wide">
                    <i class="fa-solid fa-chalkboard-user text-indigo-600 mr-1.5"></i> Ringkasan Keaktifan Guru
                </h2>
                <span class="text-[11px] text-slate-500">{{ $rekapGuru->count() }} guru</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-200/70 text-slate-700 uppercase text-[10px] tracking-wider border-b border-slate-300">
                        <tr>
                            <th class="px-4 py-2.5 w-10 text-center">No</th>
                            <th class="px-4 py-2.5">Nama Guru</th>
                            <th class="px-4 py-2.5 text-center">Tugas</th>
                            <th class="px-4 py-2.5 text-center">Mapel / Kelas</th>
                            <th class="px-4 py-2.5 w-44">Progres Kumpul</th>
                            <th class="px-4 py-2.5 text-center">Dinilai</th>
                            <th class="px-4 py-2.5 text-center">Menunggu</th>
                            <th class="px-4 py-2.5 text-center">Rata-rata</th>
                            <th class="px-4 py-2.5 text-right no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($rekapGuru as $i => $row)
                            <tr class="hover:bg-blue-50/40 transition">
                                <td class="px-4 py-3 text-center text-slate-500 font-semibold">{{ $i + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-800">{{ $row->nama_guru }}</div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ $row->jumlah_aktif }} aktif &bull; {{ $row->jumlah_draft }} draft
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-sm bg-blue-100 text-blue-800 font-extrabold">
                                        {{ $row->jumlah_tugas }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center text-slate-600">
                                    {{ $row->jumlah_mapel }} mapel &bull; {{ $row->jumlah_kelas }} kelas
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-between text-[10px] font-bold mb-1">
                                        <span class="text-slate-600">{{ $row->total_terkumpul }}/{{ $row->total_target }}</span>
                                        <span class="{{ $row->persen_kumpul >= 75 ? 'text-emerald-700' : ($row->persen_kumpul >= 40 ? 'text-amber-700' : 'text-rose-600') }}">
                                            {{ $row->persen_kumpul }}%
                                        </span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full {{ $row->persen_kumpul >= 75 ? 'bg-emerald-500' : ($row->persen_kumpul >= 40 ? 'bg-amber-500' : 'bg-rose-500') }}"
                                            style="width: {{ $row->persen_kumpul }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-emerald-700">{{ $row->total_dinilai }}</td>
                                <td class="px-4 py-3 text-center font-bold {{ $row->menunggu_nilai > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                    {{ $row->menunggu_nilai }}
                                </td>
                                <td class="px-4 py-3 text-center font-extrabold text-slate-800">
                                    {{ $row->rata_nilai !== null ? $row->rata_nilai : '-' }}
                                </td>
                                <td class="px-4 py-3 text-right no-print">
                                    @if($row->guru_id)
                                        <a href="{{ route('admin.rekap-tugas.index', array_merge(request()->query(), ['tab' => 'tugas', 'guru_id' => $row->guru_id])) }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-sm bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold transition">
                                            <span>Lihat Tugas</span>
                                            <i class="fa-solid fa-arrow-right text-[9px]"></i>
                                        </a>
                                    @else
                                        <span class="text-[11px] text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center text-slate-500">
                                    <i class="fa-solid fa-folder-open text-2xl text-slate-300 mb-2 block"></i>
                                    Belum ada data tugas guru pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- TABEL DAFTAR SEMUA TUGAS GURU -->
        <div class="flat-card overflow-hidden">
            <div class="px-4 py-3 bg-slate-100 border-b border-slate-300 flex items-center justify-between">
                <h2 class="text-xs sm:text-sm font-extrabold text-slate-800 uppercase tracking-wide">
                    <i class="fa-solid fa-clipboard-list text-blue-600 mr-1.5"></i> Daftar Tugas yang Diberikan ke Siswa
                </h2>
                <span class="text-[11px] text-slate-500">{{ $rekapTugas->count() }} tugas</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-200/70 text-slate-700 uppercase text-[10px] tracking-wider border-b border-slate-300">
                        <tr>
                            <th class="px-4 py-2.5 w-10 text-center">No</th>
                            <th class="px-4 py-2.5">Judul Tugas &amp; Guru</th>
                            <th class="px-4 py-2.5">Mapel &amp; Kelas</th>
                            <th class="px-4 py-2.5">Deadline</th>
                            <th class="px-4 py-2.5 text-center">Status</th>
                            <th class="px-4 py-2.5 w-44">Pengumpulan Siswa</th>
                            <th class="px-4 py-2.5 text-center">Dinilai</th>
                            <th class="px-4 py-2.5 text-center">Rata-rata</th>
                            <th class="px-4 py-2.5 text-right no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse($rekapTugas as $i => $row)
                            <tr class="hover:bg-blue-50/40 transition">
                                <td class="px-4 py-3 text-center text-slate-500 font-semibold">{{ $i + 1 }}</td>
                                <td class="px-4 py-3 min-w-[210px]">
                                    <div class="font-bold text-slate-800 leading-snug">{{ $row->judul }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1.5">
                                        <i class="fa-solid fa-chalkboard-user text-indigo-500 text-[10px]"></i>
                                        <span>{{ $row->nama_guru }}</span>
                                        <span class="text-slate-300">&bull;</span>
                                        <span>{{ $row->created_formatted }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-semibold text-slate-700">{{ $row->nama_mapel }}</div>
                                    <div class="text-[10px] font-bold text-blue-700 mt-0.5">{{ $row->nama_kelas }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-semibold {{ $row->is_lewat_deadline ? 'text-rose-600' : ($row->is_deadline_dekat ? 'text-amber-700' : 'text-slate-700') }}">
                                        {{ $row->deadline_formatted }}
                                    </div>
                                    @if($row->is_lewat_deadline)
                                        <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded-sm bg-rose-100 text-rose-700 text-[9px] font-bold uppercase">
                                            Lewat Deadline
                                        </span>
                                    @elseif($row->is_deadline_dekat)
                                        <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded-sm bg-amber-100 text-amber-800 text-[9px] font-bold uppercase">
                                            Segera
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($row->status === 'aktif')
                                        <span class="inline-flex px-2 py-0.5 rounded-sm bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-sm bg-slate-200 text-slate-600 text-[10px] font-bold uppercase">
                                            Draft
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-between text-[10px] font-bold mb-1">
                                        <span class="text-slate-600">{{ $row->terkumpul }}/{{ $row->total_siswa }} siswa</span>
                                        <span class="{{ $row->persen_kumpul >= 75 ? 'text-emerald-700' : ($row->persen_kumpul >= 40 ? 'text-amber-700' : 'text-rose-600') }}">
                                            {{ $row->persen_kumpul }}%
                                        </span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full {{ $row->persen_kumpul >= 75 ? 'bg-emerald-500' : ($row->persen_kumpul >= 40 ? 'bg-amber-500' : 'bg-rose-500') }}"
                                            style="width: {{ $row->persen_kumpul }}%"></div>
                                    </div>
                                    @if($row->draft > 0)
                                        <div class="text-[10px] text-amber-700 mt-0.5">{{ $row->draft }} masih draft</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="font-bold text-emerald-700">{{ $row->dinilai }}</span>
                                    @if($row->menunggu_nilai > 0)
                                        <div class="text-[10px] font-semibold text-rose-600">{{ $row->menunggu_nilai }} menunggu</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center font-extrabold text-slate-800">
                                    {{ $row->rata_nilai !== null ? $row->rata_nilai : '-' }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap no-print">
                                    <a href="{{ route('admin.rekap-tugas.show', $row->id) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-sm bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold transition">
                                        <i class="fa-solid fa-eye text-[10px]"></i>
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center text-slate-500">
                                    <i class="fa-solid fa-folder-open text-2xl text-slate-300 mb-2 block"></i>
                                    Belum ada tugas guru yang cocok dengan filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>
@endsection
