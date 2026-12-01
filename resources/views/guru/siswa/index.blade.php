@extends('layouts.guru')

@section('title', 'Data Peserta Didik - Portal LMS Guru')
@section('page_title', 'Data Peserta Didik')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        <!-- Header -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-user-graduate text-emerald-600"></i>
                    <span>Daftar Peserta Didik</span>
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Siswa pada rombongan belajar yang Anda ampu.
                </p>
            </div>
            <span class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold self-start sm:self-auto">
                Total: {{ $siswas->total() }} Siswa
            </span>
        </div>

        <!-- Filter & Pencarian -->
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <form method="GET" action="{{ route('guru.siswa.index') }}" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" name="q" value="{{ $search ?? request('q') }}"
                        placeholder="Cari nama siswa atau NISN..."
                        class="w-full pl-9 pr-4 py-2 border border-slate-300 rounded-lg text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div class="w-full sm:w-56">
                    <select name="kelas_id" onchange="this.form.submit()"
                        class="w-full border border-slate-300 rounded-lg text-xs px-3 py-2 bg-white focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Semua Kelas --</option>
                        @foreach ($daftarKelas ?? [] as $kls)
                            <option value="{{ $kls->id }}" @selected((string) ($filterKelasId ?? request('kelas_id')) === (string) $kls->id)>
                                {{ $kls->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit"
                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition cursor-pointer">
                    Cari
                </button>
            </form>
        </div>

        <!-- Tabel Siswa -->
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px]">
                            <th class="px-5 py-3 w-12 text-center">No</th>
                            <th class="px-5 py-3">Nama Siswa</th>
                            <th class="px-5 py-3">NISN / NIS</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3 text-center">L/P</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($siswas as $idx => $siswa)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-center font-semibold text-slate-400">
                                    {{ ($siswas->firstItem() ?? 1) + $idx }}
                                </td>
                                <td class="px-5 py-3 font-bold text-slate-800">
                                    {{ $siswa->nama_siswa ?? $siswa->nama ?? '-' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-slate-600">
                                    {{ $siswa->nisn ?? $siswa->nis ?? '-' }}
                                </td>
                                <td class="px-5 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-semibold">
                                        {{ $siswa->kelas->nama_kelas ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-center font-semibold text-slate-600">
                                    {{ $siswa->jenis_kelamin ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-slate-400 italic">
                                    Belum ada data peserta didik untuk kelas yang Anda ampu.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($siswas->hasPages())
                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">
                    {{ $siswas->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
