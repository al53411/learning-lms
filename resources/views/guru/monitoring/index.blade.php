@extends('layouts.guru')

@section('title', 'Monitoring Hasil Belajar Modul & LKPD')
@section('page_title', 'Monitoring Modul & LKPD')

@section('content')
    <div class="space-y-5">

        <!-- HEADER FLAT MODERN -->
        <div class="bg-white border border-slate-200 rounded-lg p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-lg bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-chart-line text-base"></i>
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">
                        Monitoring Hasil Belajar Modul &amp; LKPD
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Pantau progres belajar modul, hasil post-test, pengumpulan tugas/LKPD, dan berikan nilai siswa secara langsung.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0 print:hidden">
                <a href="{{ route('guru.materi.index') }}"
                    class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-semibold transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-book-open text-[11px]"></i>
                    <span>Kelola Materi</span>
                </a>
                <a href="{{ route('guru.lkpd.index') }}"
                    class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-semibold transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-file-pen text-[11px]"></i>
                    <span>Kelola LKPD</span>
                </a>
                <button type="button" onclick="window.print()"
                    class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-print text-[11px]"></i>
                    <span>Cetak</span>
                </button>
            </div>
        </div>

        <!-- VALIDATION ALERT -->
        @if ($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs space-y-1 print:hidden">
                <p class="font-bold"><i class="fa-solid fa-circle-exclamation mr-1"></i> Gagal menyimpan penilaian:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- RINGKASAN STATISTIK -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white border border-slate-200 rounded-lg p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Total Siswa</span>
                    <span class="text-2xl font-bold text-slate-900 mt-0.5 block">{{ $totalSiswa }}</span>
                    <span class="text-[11px] text-slate-400">{{ $rekapMateri->count() }} Modul &bull; {{ $rekapTugas->count() }} LKPD</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-users text-sm"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Rata-rata Modul</span>
                    <span class="text-2xl font-bold text-blue-700 mt-0.5 block">{{ $rataProgresModul }}%</span>
                    <span class="text-[11px] text-slate-400">Progres baca siswa</span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-book-open-reader text-sm"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">LKPD Terkumpul</span>
                    <span class="text-2xl font-bold text-emerald-700 mt-0.5 block">{{ $totalLkpdTerkumpul }}</span>
                    <span class="text-[11px] {{ $totalLkpdMenungguNilai > 0 ? 'text-amber-600 font-semibold' : 'text-slate-400' }}">
                        {{ $totalLkpdSudahDinilai }} dinilai
                        @if ($totalLkpdMenungguNilai > 0)
                            &bull; {{ $totalLkpdMenungguNilai }} menunggu
                        @endif
                    </span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-file-circle-check text-sm"></i>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-lg p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 block">Rata-rata Nilai</span>
                    <span class="text-2xl font-bold text-indigo-700 mt-0.5 block">
                        {{ $rataNilaiLkpdAll !== null ? $rataNilaiLkpdAll : '-' }}
                    </span>
                    <span class="text-[11px] text-slate-400">
                        Post-Test: {{ $rataNilaiPtAll !== null ? $rataNilaiPtAll : '-' }}
                    </span>
                </div>
                <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-award text-sm"></i>
                </div>
            </div>
        </div>

        <!-- FILTER & PENCARIAN -->
        <section class="bg-white border border-slate-200 rounded-lg p-4 print:hidden">
            <form method="GET" action="{{ route('guru.monitoring.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3" data-no-loader="true">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                @if ($filterMateriId)
                    <input type="hidden" name="materi_id" value="{{ $filterMateriId }}">
                @endif
                @if ($filterTugasId)
                    <input type="hidden" name="tugas_id" value="{{ $filterTugasId }}">
                @endif

                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-1">Kelas</label>
                    <select name="kelas_id"
                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                        <option value="">Semua Kelas</option>
                        @foreach ($daftarKelas as $kls)
                            <option value="{{ $kls->id }}" @selected((string) $filterKelasId === (string) $kls->id)>{{ $kls->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide mb-1">Mata Pelajaran</label>
                    <select name="mapel_id"
                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 focus:bg-white focus:border-blue-500 focus:outline-none transition">
                        <option value="">Semua Mapel</option>
                        @foreach ($daftarMapel as $mpl)
                            <option value="{{ $mpl->id }}" @selected((string) $filterMapelId === (string) $mpl->id)>{{ $mpl->nama_mapel }}</option>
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
                    <a href="{{ route('guru.monitoring.index', ['tab' => $activeTab]) }}"
                        class="py-2 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-600 text-xs font-semibold transition"
                        title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </section>

        <!-- NAVIGASI TAB -->
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-300 pb-0 print:hidden">
            @php
                $baseQuery = array_filter([
                    'kelas_id' => $filterKelasId,
                    'mapel_id' => $filterMapelId,
                    'q'        => $search !== '' ? $search : null,
                ]);
            @endphp

            <a href="{{ route('guru.monitoring.index', array_merge($baseQuery, ['tab' => 'rekap'])) }}"
                class="px-4 py-2.5 text-xs font-bold rounded-t-lg border border-b-0 transition inline-flex items-center gap-2 {{ $activeTab === 'rekap' ? 'bg-white border-slate-200 text-blue-700 -mb-px' : 'bg-slate-100 border-transparent text-slate-600 hover:bg-slate-200/70' }}">
                <i class="fa-solid fa-table-list"></i>
                <span>Rekap Per Siswa</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'rekap' ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600' }}">{{ $totalSiswa }}</span>
            </a>

            <a href="{{ route('guru.monitoring.index', array_merge($baseQuery, ['tab' => 'modul'])) }}"
                class="px-4 py-2.5 text-xs font-bold rounded-t-lg border border-b-0 transition inline-flex items-center gap-2 {{ $activeTab === 'modul' ? 'bg-white border-slate-200 text-indigo-700 -mb-px' : 'bg-slate-100 border-transparent text-slate-600 hover:bg-slate-200/70' }}">
                <i class="fa-solid fa-book-open"></i>
                <span>Monitoring Modul &amp; Post-Test</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'modul' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200 text-slate-600' }}">{{ $rekapMateri->count() }}</span>
            </a>

            <a href="{{ route('guru.monitoring.index', array_merge($baseQuery, ['tab' => 'lkpd'])) }}"
                class="px-4 py-2.5 text-xs font-bold rounded-t-lg border border-b-0 transition inline-flex items-center gap-2 {{ $activeTab === 'lkpd' ? 'bg-white border-slate-200 text-emerald-700 -mb-px' : 'bg-slate-100 border-transparent text-slate-600 hover:bg-slate-200/70' }}">
                <i class="fa-solid fa-file-pen"></i>
                <span>Monitoring &amp; Penilaian LKPD</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'lkpd' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $rekapTugas->count() }}</span>
            </a>
        </div>

        <!-- ============================================================ -->
        <!-- TAB 1: REKAP PER SISWA                                       -->
        <!-- ============================================================ -->
        @if ($activeTab === 'rekap')
            <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-2">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                        <i class="fa-solid fa-graduation-cap text-blue-600"></i>
                        <span>Rekap Capaian Belajar Siswa</span>
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-semibold">
                        {{ $rekapSiswa->count() }} Siswa
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                <th class="px-4 py-3 w-10 text-center">No</th>
                                <th class="px-4 py-3">Siswa &amp; Kelas</th>
                                <th class="px-4 py-3 min-w-[150px]">Progres Modul</th>
                                <th class="px-4 py-3 text-center">Post-Test</th>
                                <th class="px-4 py-3 min-w-[150px]">Progres LKPD</th>
                                <th class="px-4 py-3 text-center">Rata-rata LKPD</th>
                                <th class="px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($rekapSiswa as $i => $row)
                                <tr class="hover:bg-slate-50/80 transition {{ $i >= 5 ? 'hidden print:table-row row-extra-rekap' : '' }}">
                                    <td class="px-4 py-3 text-center text-slate-400 font-medium">{{ $i + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900">{{ $row->siswa->nama_siswa ?? $row->siswa->name ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            {{ $row->siswa->kelas->nama_kelas ?? '-' }}
                                            @if (!empty($row->siswa->nisn))
                                                &bull; NISN: {{ $row->siswa->nisn }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-between text-[11px] mb-1">
                                            <span class="font-semibold text-slate-700">{{ $row->materi_selesai }}/{{ $row->total_materi }} Modul</span>
                                            <span class="font-bold text-blue-700">{{ $row->persen_modul }}%</span>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                            <div class="h-full bg-blue-600 rounded-full" style="width: {{ $row->persen_modul }}%"></div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($row->rata_post_test !== null)
                                            <span class="inline-flex px-2.5 py-0.5 rounded-md font-bold text-[11px] {{ $row->rata_post_test >= 75 ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-amber-50 border border-amber-200 text-amber-700' }}">
                                                {{ $row->rata_post_test }}
                                            </span>
                                            <div class="text-[10px] text-slate-400 mt-0.5">{{ $row->jumlah_post_test_lulus }}/{{ $row->jumlah_post_test }} lulus</div>
                                        @else
                                            <span class="text-slate-400 text-[11px]">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-between text-[11px] mb-1">
                                            <span class="font-semibold text-slate-700">
                                                {{ $row->lkpd_terkumpul }}/{{ $row->total_lkpd }} LKPD
                                                @if ($row->lkpd_draft > 0)
                                                    <span class="text-amber-600">({{ $row->lkpd_draft }} draf)</span>
                                                @endif
                                            </span>
                                            <span class="font-bold text-emerald-700">{{ $row->persen_lkpd }}%</span>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                            <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $row->persen_lkpd }}%"></div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($row->rata_lkpd !== null)
                                            <span class="inline-flex px-2.5 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold text-[11px]">
                                                {{ $row->rata_lkpd }}
                                            </span>
                                            <div class="text-[10px] text-slate-400 mt-0.5">{{ $row->lkpd_dinilai }} dinilai</div>
                                        @else
                                            <span class="text-slate-400 text-[11px]">Belum dinilai</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($row->status_key === 'selesai')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold text-[10px]">Selesai</span>
                                        @elseif ($row->status_key === 'berjalan')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 font-semibold text-[10px]">Berjalan ({{ $row->persen_total }}%)</span>
                                        @elseif ($row->status_key === 'belum')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 font-semibold text-[10px]">Belum Mulai</span>
                                        @else
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-slate-50 text-slate-400 border border-slate-200 font-semibold text-[10px]">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-12 text-center">
                                        <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5">
                                            <i class="fa-regular fa-folder-open text-lg"></i>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-600">Tidak ada data siswa yang cocok</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Ubah filter kelas atau kata kunci pencarian.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($rekapSiswa->count() > 5)
                    <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-xs print:hidden">
                        <span id="info-rekap" class="text-slate-500">
                            Menampilkan <b>5</b> dari <b>{{ $rekapSiswa->count() }}</b> siswa
                        </span>
                        <button type="button" onclick="toggleRows('rekap', {{ $rekapSiswa->count() }})" id="btn-toggle-rekap"
                            class="px-3.5 py-1.5 rounded-md bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-semibold cursor-pointer transition inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                            <span>Tampilkan Semua ({{ $rekapSiswa->count() }})</span>
                        </button>
                    </div>
                @endif
            </section>
        @endif

        <!-- ============================================================ -->
        <!-- TAB 2: MONITORING MODUL & POST-TEST                          -->
        <!-- ============================================================ -->
        @if ($activeTab === 'modul')
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Daftar Modul Kiri -->
                <aside class="lg:col-span-4 bg-white border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-200 bg-slate-50">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                            Daftar Modul ({{ $rekapMateri->count() }})
                        </h2>
                    </div>
                    <div class="divide-y divide-slate-100 max-h-[600px] overflow-y-auto">
                        @forelse ($rekapMateri as $item)
                            @php
                                $isSelected = $selectedMateriDetail && (int) $selectedMateriDetail->materi->id === (int) $item->materi->id;
                            @endphp
                            <a href="{{ route('guru.monitoring.index', array_merge($baseQuery, ['tab' => 'modul', 'materi_id' => $item->materi->id])) }}"
                                class="block p-3.5 transition {{ $isSelected ? 'bg-indigo-50/70 border-l-4 border-indigo-600' : 'hover:bg-slate-50' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-900 truncate">{{ $item->materi->judul ?? $item->materi->nama_materi }}</div>
                                        <div class="text-[10px] text-slate-500 mt-0.5">
                                            {{ $item->materi->kelas->nama_kelas ?? '-' }} &bull; {{ $item->materi->mapel->nama_mapel ?? '-' }}
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $item->persen >= 75 ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700' }}">
                                        {{ $item->persen }}%
                                    </span>
                                </div>
                                <div class="mt-2 w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $item->persen }}%"></div>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between text-[10px] text-slate-500">
                                    <span>{{ $item->selesai_count }}/{{ $item->jumlah_siswa }} selesai</span>
                                    @if ($item->post_test)
                                        <span class="text-purple-700 font-semibold">Post-Test: {{ $item->pt_rata !== null ? $item->pt_rata : '-' }}</span>
                                    @else
                                        <span class="text-slate-400">Tanpa Post-Test</span>
                                    @endif
                                </div>
                            </a>
                        @empty
                            <div class="p-8 text-center text-xs text-slate-400">
                                Belum ada modul untuk filter ini.
                            </div>
                        @endforelse
                    </div>
                </aside>

                <!-- Detail Progres Siswa pada Modul Terpilih -->
                <section class="lg:col-span-8 bg-white border border-slate-200 rounded-lg overflow-hidden">
                    @if ($selectedMateriDetail)
                        @php $m = $selectedMateriDetail->materi; @endphp
                        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold">
                                        {{ $m->kelas->nama_kelas ?? '-' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                        {{ $m->mapel->nama_mapel ?? '-' }}
                                    </span>
                                    @if ($selectedMateriDetail->post_test)
                                        <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 text-[10px] font-bold">
                                            KKM Post-Test: {{ $selectedMateriDetail->post_test->kkm ?? 75 }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $m->judul ?? $m->nama_materi }}</h3>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold text-indigo-700">{{ $selectedMateriDetail->selesai_count }}/{{ $selectedMateriDetail->jumlah_siswa }}</div>
                                <div class="text-[10px] text-slate-500">Siswa Selesai ({{ $selectedMateriDetail->persen }}%)</div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                        <th class="px-4 py-3 w-10 text-center">No</th>
                                        <th class="px-4 py-3">Siswa</th>
                                        <th class="px-4 py-3 text-center">Status Modul</th>
                                        <th class="px-4 py-3">Waktu Selesai</th>
                                        <th class="px-4 py-3 text-center">Post-Test</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($selectedMateriDetail->siswa_kelas->values() as $idx => $s)
                                        @php
                                            $read = $selectedMateriDetail->reads->get($s->id);
                                            $ptRes = $selectedMateriDetail->pt_results->get($s->id);
                                        @endphp
                                        <tr class="hover:bg-slate-50/80 transition {{ $idx >= 5 ? 'hidden print:table-row row-extra-modul' : '' }}">
                                            <td class="px-4 py-3 text-center text-slate-400">{{ $idx + 1 }}</td>
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-slate-900">{{ $s->nama_siswa ?? $s->name ?? '-' }}</div>
                                                <div class="text-[10px] text-slate-500">{{ $s->nisn ? 'NISN: ' . $s->nisn : '-' }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                @if ($read)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold text-[10px]">
                                                        <i class="fa-solid fa-check"></i> Selesai
                                                    </span>
                                                @else
                                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-500 border border-slate-200 font-semibold text-[10px]">
                                                        Belum Selesai
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-[11px] text-slate-600">
                                                {{ $read && !empty($read->dibaca_pada) ? \Carbon\Carbon::parse($read->dibaca_pada)->format('d M Y, H:i') : '-' }}
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                @if (!$selectedMateriDetail->post_test)
                                                    <span class="text-[11px] text-slate-400">-</span>
                                                @elseif ($ptRes)
                                                    <span class="inline-flex px-2.5 py-0.5 rounded-md font-bold text-[11px] {{ $ptRes->lulus ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-rose-50 border border-rose-200 text-rose-700' }}">
                                                        {{ number_format((float) $ptRes->nilai, 1) }}
                                                    </span>
                                                    <div class="text-[10px] text-slate-400 mt-0.5">{{ $ptRes->jumlah_benar }}/{{ $ptRes->total_soal }} benar</div>
                                                @else
                                                    <span class="text-[11px] text-slate-400">Belum</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="p-10 text-center text-xs text-slate-400">
                                                Belum ada siswa di kelas ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if ($selectedMateriDetail->siswa_kelas->count() > 5)
                            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-xs print:hidden">
                                <span id="info-modul" class="text-slate-500">
                                    Menampilkan <b>5</b> dari <b>{{ $selectedMateriDetail->siswa_kelas->count() }}</b> siswa
                                </span>
                                <button type="button" onclick="toggleRows('modul', {{ $selectedMateriDetail->siswa_kelas->count() }})" id="btn-toggle-modul"
                                    class="px-3.5 py-1.5 rounded-md bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-semibold cursor-pointer transition inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                    <span>Tampilkan Semua ({{ $selectedMateriDetail->siswa_kelas->count() }})</span>
                                </button>
                            </div>
                        @endif
                    @else
                        <div class="p-12 text-center text-xs text-slate-400">
                            Pilih modul di sebelah kiri untuk melihat detail progres siswa.
                        </div>
                    @endif
                </section>
            </div>
        @endif

        <!-- ============================================================ -->
        <!-- TAB 3: MONITORING & PENILAIAN LKPD                           -->
        <!-- ============================================================ -->
        @if ($activeTab === 'lkpd')
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Daftar LKPD Kiri -->
                <aside class="lg:col-span-4 bg-white border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-200 bg-slate-50">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                            Daftar LKPD / Tugas ({{ $rekapTugas->count() }})
                        </h2>
                    </div>
                    <div class="divide-y divide-slate-100 max-h-[600px] overflow-y-auto">
                        @forelse ($rekapTugas as $item)
                            @php
                                $isSelected = $selectedTugasDetail && (int) $selectedTugasDetail->tugas->id === (int) $item->tugas->id;
                            @endphp
                            <a href="{{ route('guru.monitoring.index', array_merge($baseQuery, ['tab' => 'lkpd', 'tugas_id' => $item->tugas->id])) }}"
                                class="block p-3.5 transition {{ $isSelected ? 'bg-emerald-50/70 border-l-4 border-emerald-600' : 'hover:bg-slate-50' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-900 truncate">{{ $item->tugas->judul }}</div>
                                        <div class="text-[10px] text-slate-500 mt-0.5">
                                            {{ $item->tugas->kelas->nama_kelas ?? '-' }} &bull; {{ $item->tugas->mapel->nama_mapel ?? '-' }}
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $item->persen >= 75 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ $item->persen }}%
                                    </span>
                                </div>
                                <div class="mt-2 w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $item->persen }}%"></div>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between text-[10px] text-slate-500">
                                    <span>{{ $item->terkumpul_count }}/{{ $item->jumlah_siswa }} kumpul</span>
                                    <span>Dinilai: {{ $item->dinilai_count }} | Rata: {{ $item->rata_nilai !== null ? $item->rata_nilai : '-' }}</span>
                                </div>
                            </a>
                        @empty
                            <div class="p-8 text-center text-xs text-slate-400">
                                Belum ada LKPD untuk filter ini.
                            </div>
                        @endforelse
                    </div>
                </aside>

                <!-- Detail Pengumpulan & Penilaian Siswa -->
                <section class="lg:col-span-8 bg-white border border-slate-200 rounded-lg overflow-hidden">
                    @if ($selectedTugasDetail)
                        @php
                            $t = $selectedTugasDetail->tugas;
                            $butirLkpd = is_array($t->butir_lkpd)
                                ? $t->butir_lkpd
                                : (json_decode((string) ($t->butir_lkpd ?? '[]'), true) ?: []);
                            $skorMaksTugas = (int) ($t->skor_maksimal ?? 100);
                        @endphp
                        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold">
                                        {{ $t->kelas->nama_kelas ?? '-' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                        {{ $t->mapel->nama_mapel ?? '-' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold">
                                        Skor Maks: {{ $skorMaksTugas }}
                                    </span>
                                    @if (!empty($t->deadline))
                                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
                                            Deadline: {{ \Carbon\Carbon::parse($t->deadline)->format('d M Y, H:i') }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $t->judul }}</h3>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold text-emerald-700">{{ $selectedTugasDetail->terkumpul_count }}/{{ $selectedTugasDetail->jumlah_siswa }}</div>
                                <div class="text-[10px] text-slate-500">Terkumpul &bull; {{ $selectedTugasDetail->dinilai_count }} Dinilai</div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                        <th class="px-4 py-3 w-10 text-center">No</th>
                                        <th class="px-4 py-3">Siswa</th>
                                        <th class="px-4 py-3 text-center">Status</th>
                                        <th class="px-4 py-3">Waktu Kumpul</th>
                                        <th class="px-4 py-3 text-center">Nilai</th>
                                        <th class="px-4 py-3 text-center print:hidden">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($selectedTugasDetail->siswa_kelas->values() as $idx => $s)
                                        @php
                                            $k = $selectedTugasDetail->kumpul_map->get($s->id);
                                            $statusKumpul = $k->status ?? null;
                                            $waktuKumpul = $k->dikumpulkan_at ?? $k->submitted_at ?? $k->updated_at ?? null;
                                            $nilaiAda = $k && isset($k->nilai) && is_numeric($k->nilai);
                                            $jawabanJson = $k && !empty($k->jawaban_json) ? (json_decode((string) $k->jawaban_json, true) ?: []) : [];
                                            $uploadJson = $k && !empty($k->upload_json) ? (json_decode((string) $k->upload_json, true) ?: []) : [];
                                            $fileUtamaUrl = ($k && !empty($k->file_jawaban)) ? asset('storage/' . ltrim($k->file_jawaban, '/')) : (($k && !empty($k->file_path)) ? asset('storage/' . ltrim($k->file_path, '/')) : null);
                                            $uploadUrls = collect($uploadJson)->map(fn($p) => $p ? asset('storage/' . ltrim($p, '/')) : null)->all();

                                            $modalPayload = $k ? [
                                                'id'           => $k->id,
                                                'siswa_nama'   => $s->nama_siswa ?? $s->name ?? '-',
                                                'siswa_nisn'   => $s->nisn ?? '',
                                                'judul_lkpd'   => $t->judul,
                                                'skor_maks'    => $skorMaksTugas,
                                                'status'       => $statusKumpul,
                                                'jawaban_teks' => $k->jawaban_teks ?? '',
                                                'jawaban_json' => $jawabanJson,
                                                'butir_lkpd'   => $butirLkpd,
                                                'file_utama'   => $fileUtamaUrl,
                                                'upload_urls'  => $uploadUrls,
                                                'nilai'        => $nilaiAda ? (float) $k->nilai : '',
                                                'catatan_guru' => $k->catatan_guru ?? '',
                                                'action_url'   => route('guru.monitoring.lkpd.nilai', $k->id),
                                            ] : null;
                                        @endphp
                                        <tr class="hover:bg-slate-50/80 transition {{ $idx >= 5 ? 'hidden print:table-row row-extra-lkpd' : '' }}">
                                            <td class="px-4 py-3 text-center text-slate-400">{{ $idx + 1 }}</td>
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-slate-900">{{ $s->nama_siswa ?? $s->name ?? '-' }}</div>
                                                <div class="text-[10px] text-slate-500">{{ $s->nisn ? 'NISN: ' . $s->nisn : '-' }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                @if (!$k)
                                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-500 border border-slate-200 font-semibold text-[10px]">Belum Kumpul</span>
                                                @elseif ($statusKumpul === 'draft')
                                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-semibold text-[10px]">Draf</span>
                                                @elseif ($nilaiAda)
                                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 font-semibold text-[10px]">Dinilai</span>
                                                @else
                                                    <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold text-[10px]">Terkumpul</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-[11px] text-slate-600">
                                                {{ $k && $waktuKumpul ? \Carbon\Carbon::parse($waktuKumpul)->format('d M Y, H:i') : '-' }}
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                @if ($nilaiAda)
                                                    <span class="inline-flex px-2.5 py-0.5 rounded-md bg-blue-50 border border-blue-200 text-blue-700 font-bold text-[11px]">
                                                        {{ number_format((float) $k->nilai, 1) }}
                                                    </span>
                                                @else
                                                    <span class="text-[11px] text-slate-400">-</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-center print:hidden">
                                                @if ($modalPayload)
                                                    <script>
                                                        window.lkpdPayloads = window.lkpdPayloads || {};
                                                        window.lkpdPayloads[{{ $k->id }}] = @json($modalPayload);
                                                    </script>
                                                    <button type="button"
                                                        onclick="bukaModalNilaiById({{ $k->id }})"
                                                        class="px-3 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer transition inline-flex items-center gap-1.5">
                                                        <i class="fa-solid {{ $nilaiAda ? 'fa-pen-to-square' : 'fa-check-to-slot' }} text-[10px]"></i>
                                                        <span>{{ $nilaiAda ? 'Lihat / Edit' : 'Periksa & Nilai' }}</span>
                                                    </button>
                                                @else
                                                    <span class="text-[11px] text-slate-300">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="p-10 text-center text-xs text-slate-400">
                                                Belum ada siswa di kelas ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if ($selectedTugasDetail->siswa_kelas->count() > 5)
                            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-xs print:hidden">
                                <span id="info-lkpd" class="text-slate-500">
                                    Menampilkan <b>5</b> dari <b>{{ $selectedTugasDetail->siswa_kelas->count() }}</b> siswa
                                </span>
                                <button type="button" onclick="toggleRows('lkpd', {{ $selectedTugasDetail->siswa_kelas->count() }})" id="btn-toggle-lkpd"
                                    class="px-3.5 py-1.5 rounded-md bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-semibold cursor-pointer transition inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-chevron-down text-[10px]"></i>
                                    <span>Tampilkan Semua ({{ $selectedTugasDetail->siswa_kelas->count() }})</span>
                                </button>
                            </div>
                        @endif
                    @else
                        <div class="p-12 text-center text-xs text-slate-400">
                            Pilih LKPD di sebelah kiri untuk melihat pengumpulan dan memberi nilai siswa.
                        </div>
                    @endif
                </section>
            </div>
        @endif

    </div>

    <!-- MODAL PERIKSA & PENILAIAN LKPD -->
    <div id="modalNilaiLkpd" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 print:hidden">
        <div class="bg-white border border-slate-200 rounded-lg w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden shadow-xl">
            <div class="px-5 py-4 border-b border-slate-200 flex items-start justify-between gap-3 bg-slate-50">
                <div>
                    <h3 id="modalTitle" class="text-sm font-bold text-slate-900">Periksa Jawaban LKPD</h3>
                    <p id="modalSubtitle" class="text-[11px] text-slate-500 mt-0.5">-</p>
                </div>
                <button type="button" onclick="tutupModalNilai()"
                    class="w-7 h-7 rounded-md bg-slate-200 hover:bg-slate-300 text-slate-700 flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-4 flex-1">
                <!-- Lampiran Utama -->
                <div id="modalFileUtamaWrap" class="hidden p-3 rounded-lg bg-indigo-50 border border-indigo-200 flex items-center justify-between gap-2 text-xs">
                    <span class="font-semibold text-indigo-800"><i class="fa-solid fa-paperclip mr-1"></i> File Jawaban Siswa</span>
                    <a id="modalFileUtamaLink" href="#" target="_blank"
                        class="px-3 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[11px]">
                        Buka File
                    </a>
                </div>

                <!-- Jawaban Teks Umum -->
                <div id="modalJawabanTeksWrap" class="hidden space-y-1">
                    <h4 class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Jawaban Teks / Catatan Siswa</h4>
                    <div id="modalJawabanTeks" class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"></div>
                </div>

                <!-- Jawaban Per Butir LKPD -->
                <div id="modalButirWrap" class="hidden space-y-2">
                    <h4 class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Jawaban Per Butir Aktivitas</h4>
                    <div id="modalButirList" class="space-y-2"></div>
                </div>

                <div id="modalKosongWrap" class="hidden p-6 text-center text-xs text-slate-400 bg-slate-50 rounded-lg border border-dashed border-slate-300">
                    Tidak ada teks atau lampiran jawaban yang ditampilkan.
                </div>

                <!-- Form Penilaian -->
                <form id="formNilaiLkpd" method="POST" action="#" class="pt-4 border-t border-slate-200 space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="inputNilai" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wide mb-1">
                                Nilai <span id="labelSkorMaks" class="text-slate-400 font-normal">(0-100)</span>
                            </label>
                            <input type="number" step="0.5" min="0" max="100" id="inputNilai" name="nilai" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-900 focus:border-emerald-500 focus:outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="inputCatatan" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wide mb-1">
                                Catatan / Umpan Balik Guru
                            </label>
                            <input type="text" id="inputCatatan" name="catatan_guru" placeholder="Bagus, pertahankan! Atau saran perbaikan..."
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-emerald-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" onclick="tutupModalNilai()"
                            class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Nilai</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function toggleRows(tipe, total) {
            const rows = document.querySelectorAll('.row-extra-' + tipe);
            const btn = document.getElementById('btn-toggle-' + tipe);
            const info = document.getElementById('info-' + tipe);
            if (!rows.length || !btn) return;

            const sedangTutup = rows[0].classList.contains('hidden');
            rows.forEach(tr => tr.classList.toggle('hidden', !sedangTutup));

            if (sedangTutup) {
                btn.innerHTML = '<i class="fa-solid fa-chevron-up text-[10px]"></i><span>Tampilkan 5 Saja</span>';
                if (info) info.innerHTML = `Menampilkan <b>${total}</b> dari <b>${total}</b> siswa`;
            } else {
                btn.innerHTML = `<i class="fa-solid fa-chevron-down text-[10px]"></i><span>Tampilkan Semua (${total})</span>`;
                if (info) info.innerHTML = `Menampilkan <b>5</b> dari <b>${total}</b> siswa`;
            }
        }

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function bukaModalNilaiById(id) {
            const data = (window.lkpdPayloads || {})[id];
            if (data) bukaModalNilai(data);
        }

        function bukaModalNilai(data) {
            const modal = document.getElementById('modalNilaiLkpd');
            document.getElementById('modalTitle').textContent = data.siswa_nama + (data.siswa_nisn ? ' (' + data.siswa_nisn + ')' : '');
            document.getElementById('modalSubtitle').textContent = data.judul_lkpd + ' • Status: ' + (data.status || 'terkumpul');

            const form = document.getElementById('formNilaiLkpd');
            form.action = data.action_url;

            const skorMaks = Number(data.skor_maks || 100);
            const inputNilai = document.getElementById('inputNilai');
            inputNilai.max = skorMaks;
            inputNilai.value = data.nilai ?? '';
            document.getElementById('labelSkorMaks').textContent = '(0-' + skorMaks + ')';
            document.getElementById('inputCatatan').value = data.catatan_guru ?? '';

            let hasContent = false;

            // File utama
            const fileWrap = document.getElementById('modalFileUtamaWrap');
            if (data.file_utama) {
                hasContent = true;
                document.getElementById('modalFileUtamaLink').href = data.file_utama;
                fileWrap.classList.remove('hidden');
            } else {
                fileWrap.classList.add('hidden');
            }

            // Jawaban teks umum
            const teksWrap = document.getElementById('modalJawabanTeksWrap');
            if (data.jawaban_teks && String(data.jawaban_teks).trim() !== '') {
                hasContent = true;
                document.getElementById('modalJawabanTeks').textContent = data.jawaban_teks;
                teksWrap.classList.remove('hidden');
            } else {
                teksWrap.classList.add('hidden');
            }

            // Jawaban per butir
            const butirWrap = document.getElementById('modalButirWrap');
            const butirListEl = document.getElementById('modalButirList');
            butirListEl.innerHTML = '';

            const butir = Array.isArray(data.butir_lkpd) ? data.butir_lkpd : [];
            const answers = data.jawaban_json || {};
            const uploads = data.upload_urls || {};

            if (butir.length > 0) {
                hasContent = true;
                butir.forEach((b, idx) => {
                    const jwb = answers[idx] ?? '';
                    const upl = uploads[idx] ?? null;
                    const kunci = b.kunci_jawaban ? String(b.kunci_jawaban).trim() : '';
                    const tipe = b.tipe || 'uraian';
                    const isPgBenar = tipe === 'pilihan_ganda' && kunci && String(jwb).toUpperCase() === kunci.toUpperCase();

                    let badge = '';
                    if (tipe === 'pilihan_ganda' && kunci) {
                        badge = isPgBenar
                            ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">Benar</span>'
                            : '<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Salah (Kunci: ' + escHtml(kunci) + ')</span>';
                    }

                    const card = `
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-semibold text-slate-800">${idx + 1}. ${escHtml(b.pertanyaan || 'Aktivitas #' + (idx + 1))}</div>
                                ${badge}
                            </div>
                            <div class="text-slate-700 bg-white border border-slate-200 rounded px-2.5 py-1.5 whitespace-pre-wrap">${escHtml(jwb || '(Tidak diisi)')}</div>
                            ${upl ? `<a href="${escHtml(upl)}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 hover:underline"><i class="fa-solid fa-image"></i> Buka File Unggahan</a>` : ''}
                        </div>
                    `;
                    butirListEl.insertAdjacentHTML('beforeend', card);
                });
                butirWrap.classList.remove('hidden');
            } else {
                butirWrap.classList.add('hidden');
            }

            document.getElementById('modalKosongWrap').classList.toggle('hidden', hasContent);

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function tutupModalNilai() {
            const modal = document.getElementById('modalNilaiLkpd');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('modalNilaiLkpd')?.addEventListener('click', function (e) {
            if (e.target === this) tutupModalNilai();
        });
    </script>
@endpush