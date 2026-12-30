@extends('layouts.superadmin')

@section('title', 'Data Sekolah')
@section('header', 'Daftar Sekolah')

@section('content')
<div class="w-full">

    <!-- Card Utama Flat Full Width -->
    <div class="flat-card w-full bg-white border border-slate-200 rounded-md overflow-hidden">

        <!-- Header Card Biru Konsisten dengan Layout Superadmin -->
        <div
            class="bg-white-600 px-6 py-4 border-b border-white-700 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-center space-x-3 text-black">
                <i class="fa-solid fa-school text-black-100 text-lg"></i>
                <div>
                    <h2 class="font-bold text-sm tracking-wide">Kelola Data Sekolah</h2>
                    <p class="text-xs text-black-100">Daftar seluruh sekolah yang terdaftar dalam sistem</p>
                </div>
            </div>

            <a href="{{ route('superadmin.sekolah.create') }}"
                class="nav-link-loader px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded transition flex items-center gap-2 shadow-sm">
                <i class="fa-solid fa-plus"></i> Tambah Sekolah Baru
            </a>
        </div>

        <!-- Filter & Search Bar -->
        <div
            class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col md:flex-row gap-3 justify-between items-center">
            <form action="{{ route('superadmin.sekolah.index') }}" method="GET"
                class="w-full md:w-auto flex flex-col md:flex-row gap-2">
                <div class="relative w-full md:w-64">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari NPSN atau Nama..."
                        class="w-full pl-9 pr-3 py-1.5 bg-white border border-slate-300 rounded text-xs focus:border-blue-600 focus:outline-none">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                </div>
                <button type="submit"
                    class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded transition cursor-pointer">
                    Filter
                </button>
                @if(request('search'))
                <a href="{{ route('superadmin.sekolah.index') }}"
                    class="nav-link-loader px-3 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-medium rounded transition text-center">
                    Reset
                </a>
                @endif
            </form>
        </div>

        <!-- Tabel Data Sekolah -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr
                        class="bg-slate-100 text-slate-700 uppercase text-[11px] font-bold tracking-wider border-b border-slate-200">
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4">NPSN</th>
                        <th class="py-3 px-4">Nama Sekolah</th>
                        <th class="py-3 px-4">Jenjang & Status</th>
                        <th class="py-3 px-4">Kepala Sekolah</th>
                        <th class="py-3 px-4">Kecamatan / Kab.</th>
                        <th class="py-3 px-4 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-xs text-slate-700">
                    @forelse($sekolahs as $index => $item)
                    <tr class="hover:bg-blue-50/40 transition">
                        <!-- Nomor Urut -->
                        <td class="py-3 px-4 text-center font-medium text-slate-500">
                            {{ method_exists($sekolahs, 'firstItem') ? (($sekolahs->firstItem() ?? 1) + $index) : ($index + 1) }}
                        </td>

                        <!-- NPSN -->
                        <td class="py-3 px-4 font-mono font-bold text-slate-800">
                            {{ $item->npsn ?? '-' }}
                        </td>

                        <!-- Nama Sekolah & Email -->
                        <td class="py-3 px-4 font-semibold text-slate-800">
                            {{ $item->nama_sekolah ?? '-' }}
                            @if(!empty($item->email))
                            <span class="block text-[11px] font-normal text-slate-500">{{ $item->email }}</span>
                            @endif
                        </td>

                        <!-- Jenjang & Status -->
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-1.5">
                                <span
                                    class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-600 text-white shadow-sm">
                                    {{ $item->jenjang ?? '-' }}
                                </span>
                                <span
                                    class="px-2 py-0.5 rounded text-[10px] font-semibold border {{ ($item->status ?? '') == 'Negeri' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-amber-500 text-white border-amber-500' }}">
                                    {{ $item->status ?? '-' }}
                                </span>
                            </div>
                        </td>

                        <!-- Kepala Sekolah & NIP -->
                        <td class="py-3 px-4 text-slate-800 font-medium">
                            {{ $item->nama_kepsek ?? $item->kepala_sekolah ?? '-' }}
                            @if(!empty($item->nip_kepsek))
                            <span class="block text-[10px] text-slate-500">NIP: {{ $item->nip_kepsek }}</span>
                            @endif
                        </td>

                        <!-- Wilayah (Kecamatan / Kabupaten) -->
                        <td class="py-3 px-4 text-slate-800">
                            {{ $item->kecamatan ?? '-' }}
                            @if(!empty($item->kabupaten_kota) || !empty($item->kabupaten))
                            <span
                                class="block text-[10px] text-slate-500">{{ $item->kabupaten_kota ?? $item->kabupaten }}</span>
                            @endif
                        </td>

                        <!-- Tombol Aksi -->
                        <td class="py-3 px-4 text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <a href="{{ route('superadmin.sekolah.edit', $item->id) }}" title="Edit Data"
                                    class="nav-link-loader p-1.5 bg-amber-50 hover:bg-amber-100 text-amber-600 rounded border border-amber-200 transition">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>

                                <form action="{{ route('superadmin.sekolah.destroy', $item->id) }}" method="POST"
                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus sekolah {{ addslashes($item->nama_sekolah ?? '') }}?');"
                                    class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus Sekolah"
                                        class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded border border-rose-200 transition cursor-pointer">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">
                            <i class="fa-solid fa-school-circle-xmark text-3xl mb-2 block text-slate-300"></i>
                            Belum ada data sekolah yang tersimpan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if(method_exists($sekolahs, 'hasPages') && $sekolahs->hasPages())
        <div class="p-4 border-t border-slate-200 bg-slate-50">
            {{ $sekolahs->links() }}
        </div>
        @endif

    </div>
</div>
@endsection