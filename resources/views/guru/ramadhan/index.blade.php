@extends('layouts.guru')

@section('title', 'Materi & Jurnal Ramadhan — Panel Guru PAI')
@section('page_title', 'Materi & Jurnal Ramadhan')

@section('content')
    <div class="space-y-6">

        <!-- Header Flat -->
        <div class="flat-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-l-4 border-l-emerald-600">
            <div>
                <h1 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-moon text-emerald-600"></i>
                    <span>Panel Guru PAI — Kegiatan Ramadhan</span>
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    Kelola materi, kultum, dan pantau rekap jurnal ibadah harian siswa selama bulan Ramadhan.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="px-3 py-1.5 rounded-sm bg-emerald-100/80 border border-emerald-300 text-emerald-800 text-xs font-semibold">
                    <i class="fa-solid fa-book-quran mr-1"></i> {{ $materiRamadhan->count() }} Materi
                </span>
                <span class="px-3 py-1.5 rounded-sm bg-blue-100/80 border border-blue-300 text-blue-800 text-xs font-semibold">
                    <i class="fa-solid fa-users mr-1"></i> {{ $rekapJurnal->count() }} Jurnal Hari Ini
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- KOLOM KIRI: FORM TAMBAH MATERI / KEGIATAN RAMADHAN -->
            <section class="lg:col-span-5 flat-card overflow-hidden">
                <div class="px-5 py-3 bg-slate-100 border-b border-slate-300 font-bold text-xs uppercase tracking-wider text-slate-700 flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-emerald-600"></i>
                    <span>Input Materi / Kultum / Kegiatan</span>
                </div>
                <form action="{{ route('guru.ramadhan.materi.store') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Judul Materi / Kegiatan *
                        </label>
                        <input type="text" name="judul" required placeholder="Contoh: Kultum Hari ke-1: Keutamaan Puasa"
                            class="flat-input w-full px-3 py-2">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Ringkasan Singkat (Opsional)
                        </label>
                        <textarea name="ringkasan" rows="2" placeholder="Ringkasan yang tampil di kartu depan..."
                            class="flat-input w-full px-3 py-2"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Isi Materi / Panduan Siswa *
                        </label>
                        <textarea name="isi" rows="5" required placeholder="Tulis materi, bacaan doa, atau instruksi kegiatan Ramadhan..."
                            class="flat-input w-full px-3 py-2"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Poster / Gambar Pendukung (Max 2MB)
                        </label>
                        <input type="file" name="gambar" accept="image/*"
                            class="flat-input w-full px-3 py-1.5 text-xs">
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer transition">
                        <i class="fa-solid fa-paper-plane mr-1.5"></i> Publikasikan ke Portal Siswa
                    </button>
                </form>
            </section>

            <!-- KOLOM KANAN: DAFTAR MATERI YANG SUDAH DIPOSTING -->
            <section class="lg:col-span-7 flat-card overflow-hidden">
                <div class="px-5 py-3 bg-slate-100 border-b border-slate-300 font-bold text-xs uppercase tracking-wider text-slate-700 flex items-center justify-between">
                    <span><i class="fa-solid fa-book-quran text-emerald-600 mr-1.5"></i> Daftar Materi Ramadhan Aktif</span>
                    <span class="px-2 py-0.5 rounded-sm bg-slate-200 text-slate-700 text-[11px] font-bold">
                        {{ $materiRamadhan->count() }} Materi
                    </span>
                </div>

                <div class="divide-y divide-slate-200 max-h-[480px] overflow-y-auto">
                    @forelse ($materiRamadhan as $materi)
                        <div class="p-4 flex items-start justify-between gap-4 hover:bg-slate-100/80 transition">
                            <div class="flex items-start gap-3">
                                @if (!empty($materi->gambar_url))
                                    <img src="{{ $materi->gambar_url }}" alt="{{ $materi->judul }}"
                                        class="w-14 h-14 object-cover rounded-sm border border-slate-300 shrink-0">
                                @else
                                    <div class="w-12 h-12 rounded-sm bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-moon"></i>
                                    </div>
                                @endif
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">{{ $materi->judul }}</h3>
                                    <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ $materi->ringkasan_pendek ?? $materi->ringkasan }}</p>
                                    <span class="inline-block text-[10px] text-slate-400 mt-1">
                                        {{ optional($materi->tanggal_publish ?? $materi->created_at)->format('d M Y') }} &bull; Oleh {{ $materi->penulis }}
                                    </span>
                                </div>
                            </div>

                            <form action="{{ route('guru.ramadhan.materi.destroy', $materi->id) }}" method="POST"
                                onsubmit="return confirm('Hapus materi Ramadhan ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="px-2.5 py-1.5 rounded-sm bg-rose-50 hover:bg-rose-600 hover:text-white border border-rose-300 text-rose-700 text-xs font-semibold cursor-pointer transition"
                                    title="Hapus Materi">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-400">
                            Belum ada materi Ramadhan yang dipublikasikan.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <!-- REKAP JURNAL IBADAH SISWA HARI INI -->
        <section class="flat-card overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-100 border-b border-slate-300 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                        <i class="fa-solid fa-list-check text-emerald-600"></i>
                        <span>Rekap Jurnal Ibadah Siswa</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Pantau pengisian puasa, sholat berjamaah, tempat, nama imam &amp; tadarus.
                    </p>
                </div>
                <form method="GET" action="{{ route('guru.ramadhan.index') }}" class="flex flex-wrap items-center gap-2" data-no-loader="true">
                    <select name="kelas_id" onchange="this.form.submit()" class="flat-input px-3 py-1.5 text-xs">
                        <option value="">Semua Kelas</option>
                        @foreach ($daftarKelas as $kls)
                            <option value="{{ $kls->id }}" @selected($kelasId == $kls->id)>{{ $kls->nama_kelas }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()"
                        class="flat-input px-3 py-1.5 text-xs font-semibold">
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-200/60 border-b border-slate-300 text-[11px] font-bold uppercase text-slate-600">
                            <th class="px-4 py-3">Siswa &amp; Kelas</th>
                            <th class="px-4 py-3 text-center">Puasa</th>
                            <th class="px-4 py-3">Ringkasan Sholat (Berjamaah / Imam)</th>
                            <th class="px-4 py-3">Tadarus</th>
                            <th class="px-4 py-3 text-center">Poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($rekapJurnal as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-800">{{ $row->siswa->nama_siswa ?? $row->siswa->nama ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $row->siswa->kelas->nama_kelas ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-sm bg-emerald-50 text-emerald-700 border border-emerald-300 uppercase font-bold text-[10px]">
                                        {{ $row->puasa }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-[11px] text-slate-600">
                                    @php $ibadah = $row->detail_ibadah ?? []; @endphp
                                    @foreach (['subuh' => 'Subuh', 'dzuhur' => 'Dzuhur', 'ashar' => 'Ashar', 'maghrib' => 'Maghrib', 'isya' => 'Isya', 'tarawih' => 'Tarawih'] as $k => $lbl)
                                        @if (($ibadah[$k]['pelaksanaan'] ?? 'tidak') !== 'tidak')
                                            <span class="inline-block mr-1.5 mb-1 px-2 py-0.5 rounded-sm bg-slate-100 border border-slate-300">
                                                <b>{{ $lbl }}:</b> {{ ucfirst($ibadah[$k]['pelaksanaan']) }} ({{ ucfirst($ibadah[$k]['tempat'] ?? 'rumah') }})
                                                @if (!empty($ibadah[$k]['nama_imam']))
                                                    — Imam: {{ $ibadah[$k]['nama_imam'] }}
                                                @endif
                                            </span>
                                        @endif
                                    @endforeach
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $row->tadarus_surat ?: '-' }} ({{ $row->tadarus_ayat ?? 0 }} ayat)
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-emerald-700">
                                    +{{ $row->total_poin }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-400">
                                    Belum ada siswa yang mengisi jurnal pada tanggal {{ $tanggal }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </div>
@endsection