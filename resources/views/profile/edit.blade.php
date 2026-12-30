@php
    $profileRole = strtolower(trim(Auth::user()->role ?? 'guru'));
    $profileLayout = match (true) {
        in_array($profileRole, ['superadmin', 'super_admin'], true) => 'layouts.superadmin',
        in_array($profileRole, ['admin', 'admin_sekolah', 'kepsek', 'proktor', 'pengawas', 'korektor'], true) => 'layouts.admin',
        default => 'layouts.guru',
    };
@endphp

@extends($profileLayout)

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')

@section('content')
    @php
        $user = Auth::user();
        $guru = $user ? \App\Models\Guru::where('user_id', $user->id)->first() : null;
    @endphp

    <div class="space-y-5 max-w-4xl">

        <!-- HEADER PROFIL -->
        <div class="bg-white border border-slate-200 rounded-lg p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-lg shrink-0">
                {{ strtoupper(substr($user->name ?? 'G', 0, 1)) }}
            </div>
            <div class="min-w-0">
                <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">
                    {{ $guru->nama ?? $user->name ?? 'Pengguna' }}
                </h1>
                <p class="text-xs text-slate-500 truncate">
                    {{ $user->email ?? '-' }}
                    @if (!empty($user->role))
                        &bull; <span class="uppercase font-semibold text-blue-600">{{ $user->role }}</span>
                    @endif
                </p>
            </div>
        </div>

        <!-- DATA PEGAWAI / GURU -->
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex items-center gap-2">
                <i class="fa-solid fa-id-card text-blue-600 text-sm"></i>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Data Pegawai / Guru</h2>
            </div>

            @if ($guru)
                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Nama Lengkap</span>
                        <span class="font-semibold text-slate-900 mt-0.5 block">{{ $guru->nama ?? $user->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">NIP / NUPTK</span>
                        <span class="font-semibold text-slate-900 mt-0.5 block">{{ $guru->nip ?? $guru->nuptk ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Mata Pelajaran</span>
                        <span class="font-semibold text-slate-900 mt-0.5 block">{{ $guru->mata_pelajaran ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Jenis Guru / Jabatan</span>
                        <span class="font-semibold text-slate-900 mt-0.5 block">{{ $guru->jenis_guru ?? $guru->jabatan ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Unit Kerja / Sekolah</span>
                        <span class="font-semibold text-slate-900 mt-0.5 block">{{ $user->sekolah->nama_sekolah ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">No. HP / Email</span>
                        <span class="font-semibold text-slate-900 mt-0.5 block">{{ $guru->no_hp ?? $guru->telepon ?? $user->email ?? '-' }}</span>
                    </div>
                </div>
            @else
                <div class="p-5 text-xs text-slate-500">
                    Data kepegawaian belum terhubung dengan akun ini.
                </div>
            @endif
        </section>

        <!-- 1. INFORMASI PROFIL -->
        <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </section>

        <!-- 2. UBAH PASSWORD -->
        <section class="bg-white border border-slate-200 rounded-lg p-5 sm:p-6">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </section>

    </div>
@endsection