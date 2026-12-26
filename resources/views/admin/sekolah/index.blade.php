@extends('layouts.admin')

@section('title', 'Profil Sekolah')
@section('page_title', 'Profil Sekolah')

@section('content')
    <div class="mb-5 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Identitas &amp; Profil Sekolah</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Kelola data identitas, kontak resmi, proktor, dan pengawas ujian CAT unit sekolah.
            </p>
        </div>
        <span
            class="inline-flex items-center px-3 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-300 self-start sm:self-auto">
            <span class="w-2 h-2 mr-1.5 bg-emerald-600 rounded-full"></span> Status: Aktif
        </span>
    </div>

    @if(session('success'))
        <div
            class="mb-5 p-3.5 bg-emerald-50 border-l-4 border-l-emerald-600 border border-emerald-200 text-emerald-800 text-xs sm:text-sm rounded-r-md flex items-center">
            <i class="fa-solid fa-circle-check mr-2 text-emerald-600"></i> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div
            class="mb-5 p-3.5 bg-rose-50 border-l-4 border-l-rose-600 border border-rose-200 text-rose-800 text-xs sm:text-sm rounded-r-md flex items-center">
            <i class="fa-solid fa-triangle-exclamation mr-2 text-rose-600"></i> {{ session('error') }}
        </div>
    @endif

    @if(isset($warning))
        <div
            class="mb-5 p-3.5 bg-amber-50 border-l-4 border-l-amber-500 border border-amber-200 text-amber-800 text-xs sm:text-sm rounded-r-md flex items-center">
            <i class="fa-solid fa-circle-exclamation mr-2 text-amber-600"></i> {{ $warning }}
        </div>
    @endif

    @php
        $isNotSuperadmin = auth()->user()->role !== 'superadmin';
    @endphp

    <div class="flat-card overflow-hidden">
        <form action="{{ route('admin.sekolah.update', $sekolah->id ?? 0) }}" method="POST" enctype="multipart/form-data"
            class="p-5 sm:p-6 space-y-6">
            @csrf
            @method('PUT')

            <!-- SECTION 1: IDENTITAS UTAMA -->
            <div>
                <div
                    class="flex items-center text-xs font-bold text-slate-800 uppercase tracking-wider pb-2 mb-4 border-b border-slate-200">
                    <span class="w-1.5 h-4 bg-emerald-600 mr-2 inline-block"></span>
                    <span>Identitas Utama Sekolah</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">NPSN</label>
                        <input type="text" name="npsn" value="{{ old('npsn', $sekolah->npsn ?? '') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                        @if($isNotSuperadmin)
                            <small class="text-[11px] text-slate-400 mt-1 block">* NPSN diatur oleh Superadmin</small>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">Nama
                            Sekolah</label>
                        <input type="text" name="nama_sekolah"
                            value="{{ old('nama_sekolah', $sekolah->nama_sekolah ?? '') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">Jenjang
                            Sekolah</label>
                        <input type="text" name="jenjang" value="{{ old('jenjang', $sekolah->jenjang ?? '-') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">Status
                            Sekolah</label>
                        <input type="text" name="status" value="{{ old('status', $sekolah->status ?? '-') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: ALAMAT & LOKASI -->
            <div>
                <div
                    class="flex items-center text-xs font-bold text-slate-800 uppercase tracking-wider pb-2 mb-4 border-b border-slate-200">
                    <span class="w-1.5 h-4 bg-emerald-600 mr-2 inline-block"></span>
                    <span>Alamat &amp; Lokasi</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">Alamat
                            Lengkap</label>
                        <textarea name="alamat" rows="2"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>{{ old('alamat', $sekolah->alamat ?? '') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">Desa /
                            Kelurahan</label>
                        <input type="text" name="desa_kelurahan"
                            value="{{ old('desa_kelurahan', $sekolah->desa_kelurahan ?? '') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">Kecamatan</label>
                        <input type="text" name="kecamatan" value="{{ old('kecamatan', $sekolah->kecamatan ?? '') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">Kabupaten /
                            Kota</label>
                        <input type="text" name="kabupaten_kota"
                            value="{{ old('kabupaten_kota', $sekolah->kabupaten_kota ?? '') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">Provinsi</label>
                        <input type="text" name="provinsi" value="{{ old('provinsi', $sekolah->provinsi ?? '') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                    </div>
                </div>
            </div>

            <!-- SECTION 3: PENANGGUNG JAWAB & KONTAK -->
            <div>
                <div
                    class="flex items-center text-xs font-bold text-slate-800 uppercase tracking-wider pb-2 mb-4 border-b border-slate-200">
                    <span class="w-1.5 h-4 bg-emerald-600 mr-2 inline-block"></span>
                    <span>Penanggung Jawab &amp; Kontak</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">
                            Nama Kepala Sekolah &amp; Gelar
                        </label>
                        <input type="text" name="nama_kepsek" value="{{ old('nama_kepsek', $sekolah->nama_kepsek ?? '') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1">NIP Kepala
                            Sekolah</label>
                        <input type="text" name="nip_kepsek" value="{{ old('nip_kepsek', $sekolah->nip_kepsek ?? '') }}"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 outline-none {{ $isNotSuperadmin ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-slate-50 focus:bg-white focus:border-emerald-600' }}"
                            {{ $isNotSuperadmin ? 'readonly' : '' }}>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1 flex items-center">
                            No. Telepon / WhatsApp
                            <span
                                class="ml-1.5 text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-300 px-1.5 py-0.5 rounded-xs font-semibold normal-case">
                                Dapat Diubah
                            </span>
                        </label>
                        <input type="text" name="telepon" value="{{ old('telepon', $sekolah->telepon ?? '') }}"
                            placeholder="Contoh: 08123456789"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 bg-white focus:border-emerald-600 outline-none transition">
                        @error('telepon')
                            <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1 flex items-center">
                            Email Resmi
                            <span
                                class="ml-1.5 text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-300 px-1.5 py-0.5 rounded-xs font-semibold normal-case">
                                Dapat Diubah
                            </span>
                        </label>
                        <input type="email" name="email" value="{{ old('email', $sekolah->email ?? '') }}"
                            placeholder="sekolah@email.com"
                            class="w-full px-3 py-2 text-sm rounded-md border border-slate-300 bg-white focus:border-emerald-600 outline-none transition">
                        @error('email')
                            <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        function previewLogo(input) {
            const box = document.getElementById('preview-logo-box');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    box.innerHTML = `<img src="${e.target.result}" alt="Preview Logo" class="w-full h-full object-contain">`;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
@endsection