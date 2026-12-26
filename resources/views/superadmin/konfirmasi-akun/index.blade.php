@extends('layouts.superadmin')

@section('title', 'Konfirmasi Akun Baru')
@section('header', 'Konfirmasi Akun Baru')

@section('content')
    <div class="space-y-6">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Konfirmasi Pendaftaran Akun Baru</h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                    Setujui akun yang baru mendaftar agar aktif dan otomatis mengirimkan email konfirmasi ke pengguna.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold {{ ($totalPending ?? 0) > 0 ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                    <i class="fa-solid {{ ($totalPending ?? 0) > 0 ? 'fa-clock' : 'fa-circle-check' }}"></i>
                    <span>{{ $totalPending ?? 0 }} Menunggu Konfirmasi</span>
                </span>
            </div>
        </div>

        @if(!($hasIsActive ?? true))
            <div class="p-4 bg-amber-50 border-l-4 border-l-amber-500 border border-amber-200 rounded-r-md text-amber-900 text-xs sm:text-sm flex items-start gap-3">
                <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5"></i>
                <div>
                    <p class="font-bold">Migrasi database belum dijalankan.</p>
                    <p class="mt-0.5">Jalankan <code class="px-1.5 py-0.5 bg-amber-100 rounded font-mono">php artisan migrate</code> agar kolom status aktivasi akun tersedia di tabel <code class="font-mono">users</code>.</p>
                </div>
            </div>
        @endif

        <!-- Form Pencarian -->
        <div class="flat-card p-4">
            <form method="GET" action="{{ route('superadmin.konfirmasi-akun.index') }}" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama, email, NIP, nama sekolah, atau NPSN..."
                        class="w-full pl-9 pr-3 py-2 flat-input text-xs sm:text-sm">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-md transition cursor-pointer">
                        Cari
                    </button>
                    @if(request()->filled('search'))
                        <a href="{{ route('superadmin.konfirmasi-akun.index') }}"
                            class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-md transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Akun Menunggu Konfirmasi -->
        <div class="flat-card overflow-hidden">
            <div class="px-5 py-3.5 bg-white border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-user-clock text-amber-600"></i>
                    <span>Daftar Akun Menunggu Konfirmasi</span>
                </h2>
            </div>

            <div class="overflow-x-auto bg-white">
                <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 uppercase text-[11px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3 w-12">No</th>
                            <th class="px-5 py-3">Pengguna</th>
                            <th class="px-5 py-3">Peran</th>
                            <th class="px-5 py-3">Lembaga / Sekolah</th>
                            <th class="px-5 py-3">Tanggal Daftar</th>
                            <th class="px-5 py-3 text-center w-64">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($pendingUsers as $index => $item)
                            @php
                                $roleText = match (strtolower(trim((string) ($item->role ?? '')))) {
                                    'kepsek', 'kepala_sekolah' => 'Kepala Sekolah',
                                    'admin_sekolah', 'admin'   => 'Admin Sekolah',
                                    'guru'                     => 'Guru',
                                    'proktor'                  => 'Proktor',
                                    default                    => ucfirst((string) ($item->role ?? 'Pengguna')),
                                };
                                $rowNumber = method_exists($pendingUsers, 'firstItem')
                                    ? (($pendingUsers->firstItem() ?? 1) + $index)
                                    : ($index + 1);
                            @endphp
                            <tr class="hover:bg-blue-50/40 transition">
                                <td class="px-5 py-4 font-semibold text-slate-400">{{ $rowNumber }}</td>
                                <td class="px-5 py-4">
                                    <div class="font-bold text-slate-900">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->email }}</div>
                                    @if(!empty($item->nip))
                                        <div class="text-[11px] font-mono text-slate-400 mt-0.5">NIP: {{ $item->nip }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        {{ $roleText }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @if($item->sekolah)
                                        <div class="font-semibold text-slate-800">{{ $item->sekolah->nama_sekolah }}</div>
                                        <div class="text-[11px] text-slate-500 font-mono">
                                            NPSN: {{ $item->sekolah->npsn ?? '-' }}
                                            @if(!empty($item->sekolah->jenjang))
                                                &bull; {{ $item->sekolah->jenjang }}
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-xs">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600 whitespace-nowrap">
                                    {{ $item->created_at ? $item->created_at->locale('id')->translatedFormat('d M Y, H:i') : '-' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <form action="{{ route('superadmin.konfirmasi-akun.approve', $item->id) }}" method="POST"
                                            onsubmit="return confirm('Konfirmasi dan aktifkan akun {{ addslashes($item->name) }}? Email pemberitahuan akan dikirim ke {{ addslashes($item->email) }}.');">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-md transition cursor-pointer whitespace-nowrap">
                                                <i class="fa-solid fa-check"></i>
                                                <span>Konfirmasi &amp; Aktifkan</span>
                                            </button>
                                        </form>

                                        <form action="{{ route('superadmin.konfirmasi-akun.reject', $item->id) }}" method="POST"
                                            onsubmit="return confirm('Tolak dan hapus pendaftaran akun {{ addslashes($item->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 hover:border-rose-600 text-xs font-bold rounded-md transition cursor-pointer whitespace-nowrap"
                                                title="Tolak &amp; Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                                <span>Tolak</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                                    <i class="fa-solid fa-circle-check text-3xl text-emerald-400 mb-2 block"></i>
                                    <p class="text-sm font-semibold text-slate-600">Tidak ada akun yang menunggu konfirmasi.</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Pendaftaran akun baru akan muncul di halaman ini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($pendingUsers, 'hasPages') && $pendingUsers->hasPages())
                <div class="px-5 py-3 border-t border-slate-200 bg-slate-50">
                    {{ $pendingUsers->links() }}
                </div>
            @endif
        </div>

        <!-- Riwayat Akun yang Baru Dikonfirmasi -->
        @if(collect($approvedUsers)->isNotEmpty())
            <div class="flat-card overflow-hidden">
                <div class="px-5 py-3.5 bg-white border-b border-slate-200">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-user-check text-emerald-600"></i>
                        <span>Terakhir Diaktifkan</span>
                    </h2>
                </div>
                <div class="overflow-x-auto bg-white">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-bold border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-2.5">Pengguna</th>
                                <th class="px-5 py-2.5">Email</th>
                                <th class="px-5 py-2.5">Lembaga</th>
                                <th class="px-5 py-2.5">Waktu Aktif</th>
                                <th class="px-5 py-2.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($approvedUsers as $approved)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3 font-semibold text-slate-800">{{ $approved->name }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $approved->email }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $approved->sekolah?->nama_sekolah ?? '-' }}</td>
                                    <td class="px-5 py-3 text-slate-500 whitespace-nowrap">
                                        {{ $approved->approved_at ? $approved->approved_at->locale('id')->translatedFormat('d M Y, H:i') : ($approved->updated_at ? $approved->updated_at->locale('id')->translatedFormat('d M Y, H:i') : '-') }}
                                    </td>
                                    <td class="px-5 py-3 text-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fa-solid fa-check text-[9px]"></i> Aktif
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
