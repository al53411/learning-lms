@extends('layouts.guru')

@section('title', 'Monitoring Kegiatan Ramadhan Siswa')
@section('page_title', 'Monitoring Kegiatan Ramadhan')

@section('content')
    <div class="space-y-5">

        <!-- HEADER FLAT MODERN -->
        <div class="bg-white border border-slate-200 rounded-lg p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-lg bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-chart-column text-base"></i>
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">
                        Monitoring &amp; Hasil Kegiatan Ramadhan
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Rekap puasa, sholat berjamaah, tadarus, dan catatan kebaikan siswa.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0 print:hidden">
                <a href="{{ route('guru.ramadhan.index') }}"
                    class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-semibold transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left text-[11px]"></i>
                    <span>Kelola Materi</span>
                </a>
                <button type="button" onclick="window.print()"
                    class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-print text-[11px]"></i>
                    <span>Cetak Laporan</span>
                </button>
            </div>
        </div>

        <!-- RINGKASAN STATISTIK -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white border border-slate-200 rounded-lg p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Siswa Mengisi</span>
                    <span class="text-2xl font-bold text-slate-900 mt-0.5 block">{{ $totalPengisi }}</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-users text-sm"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Puasa Penuh</span>
                    <span class="text-2xl font-bold text-emerald-700 mt-0.5 block">{{ $totalPuasaPenuh }}</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-moon text-sm"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Total Ayat</span>
                    <span class="text-2xl font-bold text-amber-600 mt-0.5 block">{{ $totalAyat }}</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-book-quran text-sm"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Total Poin</span>
                    <span class="text-2xl font-bold text-blue-700 mt-0.5 block">{{ $totalPoin }}</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-star text-sm"></i>
                </div>
            </div>
        </div>

        <!-- FILTER & PENCARIAN -->
        <section class="bg-white border border-slate-200 rounded-lg p-4 print:hidden">
            <form method="GET" action="{{ route('guru.ramadhan.monitoring') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3" data-no-loader="true">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="{{ $tanggal }}"
                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-1">Kelas</label>
                    <select name="kelas_id"
                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                        <option value="">Semua Kelas</option>
                        @foreach ($daftarKelas as $kls)
                            <option value="{{ $kls->id }}" @selected($kelasId == $kls->id)>{{ $kls->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-1">Cari Siswa</label>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Nama atau NISN..."
                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit"
                        class="flex-1 py-2 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer transition inline-flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                        <span>Tampilkan</span>
                    </button>
                    <a href="{{ route('guru.ramadhan.monitoring') }}"
                        class="py-2 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-600 text-xs font-semibold transition"
                        title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </section>

        <!-- TABEL HASIL KEGIATAN SISWA -->
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-2">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-emerald-600"></i>
                    <span>Hasil Jurnal — {{ \Carbon\Carbon::parse($tanggal)->format('d M Y') }}</span>
                </h2>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-semibold">
                    {{ $rekapJurnal->count() }} Data
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-4 py-3 w-10 text-center">No</th>
                            <th class="px-4 py-3">Siswa &amp; Kelas</th>
                            <th class="px-4 py-3 text-center">Puasa</th>
                            <th class="px-4 py-3">Detail Sholat &amp; Tarawih</th>
                            <th class="px-4 py-3">Tadarus</th>
                            <th class="px-4 py-3">Catatan Kebaikan</th>
                            <th class="px-4 py-3 text-center">Poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($rekapJurnal as $i => $row)
                            @php
                                $ibadah = is_array($row->detail_ibadah)
                                    ? $row->detail_ibadah
                                    : (json_decode((string) ($row->detail_ibadah ?? '[]'), true) ?: []);
                                $daftarSholat = [
                                    'subuh'   => 'Subuh',
                                    'dzuhur'  => 'Dzuhur',
                                    'ashar'   => 'Ashar',
                                    'maghrib' => 'Maghrib',
                                    'isya'    => 'Isya',
                                    'tarawih' => 'Tarawih',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition align-top">
                                <td class="px-4 py-3.5 text-center text-slate-400 font-medium">{{ $i + 1 }}</td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $row->siswa->nama_siswa ?? $row->siswa->nama ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $row->siswa->kelas->nama_kelas ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if ($row->puasa === 'penuh')
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold text-[10px]">Penuh</span>
                                    @elseif ($row->puasa === 'setengah')
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-semibold text-[10px]">Setengah</span>
                                    @else
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 font-semibold text-[10px]">Halangan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-[11px]">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($daftarSholat as $k => $lbl)
                                            @php
                                                $pel = $ibadah[$k]['pelaksanaan'] ?? 'tidak';
                                            @endphp
                                            @if ($pel !== 'tidak')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md border {{ $pel === 'berjamaah' ? 'bg-emerald-50/70 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-600' }}">
                                                    <b class="mr-1">{{ $lbl }}:</b> {{ ucfirst($pel) }} ({{ ucfirst($ibadah[$k]['tempat'] ?? 'rumah') }})
                                                    @if (!empty($ibadah[$k]['nama_imam']))
                                                        &bull; Imam: {{ $ibadah[$k]['nama_imam'] }}
                                                    @endif
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-slate-700">
                                    <div class="font-medium">{{ $row->tadarus_surat ?: '-' }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $row->tadarus_ayat ?? 0 }} ayat</div>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 max-w-[210px] leading-relaxed">
                                    {{ $row->catatan_kebaikan ?: '-' }}
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-md bg-blue-50 border border-blue-200 text-blue-700 font-bold text-[11px]">
                                        +{{ $row->total_poin }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-12 text-center">
                                    <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5">
                                        <i class="fa-regular fa-folder-open text-lg"></i>
                                    </div>
                                    <p class="text-xs font-semibold text-slate-600">Belum ada data jurnal siswa</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        Tanggal {{ \Carbon\Carbon::parse($tanggal)->format('d M Y') }}
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </div>
@endsection