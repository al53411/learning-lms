@extends('layouts.admin')

@section('title', 'Edit Data Guru')
@section('page_title', 'Edit Guru')

@section('content')
<div class="w-full bg-white rounded-xl shadow-sm border p-4 sm:p-6 md:p-8">
    <!-- Header Form -->
    <div class="mb-6 sm:mb-8 border-b pb-4">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Edit Data Guru</h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">Perbarui data pendidik, akun login LMS, dan penugasan mata pelajaran.</p>
    </div>

    @if ($errors->any())
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl text-xs sm:text-sm">
            <div class="font-bold flex items-center gap-2 mb-1">
                <i class="fa-solid fa-circle-exclamation text-red-600"></i>
                <span>Gagal menyimpan perubahan! Periksa kembali isian berikut:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.guru.update', $guru->id) }}" method="POST" class="space-y-6 sm:space-y-8">
        @csrf
        @method('PUT')

        <!-- SECTION 1: IDENTITAS PRIBADI & AKUN LMS -->
        <div>
            <div class="flex items-center space-x-2 mb-3 sm:mb-4">
                <span class="w-2 sm:w-2.5 h-5 sm:h-6 bg-blue-600 rounded-full inline-block"></span>
                <h2 class="text-base sm:text-lg font-bold text-gray-800">1. Identitas Pribadi &amp; Akun LMS</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 bg-gray-50/50 p-4 sm:p-6 rounded-xl border">
                <!-- Nama Lengkap -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Nama Lengkap <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $guru->nama_lengkap) }}"
                        placeholder="Contoh: Ahmad Subagja, S.Pd."
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('nama_lengkap') border-red-500 @enderror"
                        required>
                    @error('nama_lengkap') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Email Akun Login -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Email Akun Login
                    </label>
                    <input type="email" name="email" value="{{ old('email', $guru->user?->email) }}"
                        placeholder="Contoh: ahmad.subagja@sekolah.id"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('email') border-red-500 @enderror">
                    @error('email') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- NIK -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        NIK (16 Digit)
                    </label>
                    <input type="text" name="nik" value="{{ old('nik', $guru->nik) }}" maxlength="16" inputmode="numeric"
                        placeholder="320XXXXXXXXXXXXXXXX"
                        onkeypress="return event.charCode >= 48 && event.charCode <= 57"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('nik') border-red-500 @enderror">
                    @error('nik') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Jenis Kelamin -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Jenis Kelamin
                    </label>
                    <select name="jenis_kelamin"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('jenis_kelamin') border-red-500 @enderror">
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        <option value="L" {{ old('jenis_kelamin', $guru->jenis_kelamin) == 'L' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="P" {{ old('jenis_kelamin', $guru->jenis_kelamin) == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                    @error('jenis_kelamin') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Tempat Lahir -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Tempat Lahir
                    </label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $guru->tempat_lahir) }}"
                        placeholder="Contoh: Jakarta"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('tempat_lahir') border-red-500 @enderror">
                    @error('tempat_lahir') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Tanggal Lahir -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Tanggal Lahir
                    </label>
                    <input type="date" name="tanggal_lahir"
                        value="{{ old('tanggal_lahir', $guru->tanggal_lahir ? \Carbon\Carbon::parse($guru->tanggal_lahir)->format('Y-m-d') : '') }}"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('tanggal_lahir') border-red-500 @enderror">
                    @error('tanggal_lahir') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Nama Ibu Kandung -->
                <div class="md:col-span-2">
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Nama Ibu Kandung
                    </label>
                    <input type="text" name="nama_ibu_kandung"
                        value="{{ old('nama_ibu_kandung', $guru->nama_ibu_kandung) }}"
                        placeholder="Sesuai Akta Kelahiran (opsional)"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('nama_ibu_kandung') border-red-500 @enderror">
                    @error('nama_ibu_kandung') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- SECTION 2: TUGAS MENGAJAR & JABATAN -->
        <div>
            <div class="flex items-center space-x-2 mb-3 sm:mb-4">
                <span class="w-2 sm:w-2.5 h-5 sm:h-6 bg-amber-500 rounded-full inline-block"></span>
                <h2 class="text-base sm:text-lg font-bold text-gray-800">2. Tugas Utama &amp; Mata Pelajaran</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 bg-gray-50/50 p-4 sm:p-6 rounded-xl border">
                <!-- Jenis Guru -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Jenis Penugasan Guru
                    </label>
                    <select name="jenis_guru"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('jenis_guru') border-red-500 @enderror">
                        <option value="">-- Pilih Jenis Guru --</option>
                        <option value="Guru Mapel" {{ old('jenis_guru', $guru->jenis_guru) == 'Guru Mapel' ? 'selected' : '' }}>Guru Mata Pelajaran</option>
                        <option value="Guru Kelas" {{ old('jenis_guru', $guru->jenis_guru) == 'Guru Kelas' ? 'selected' : '' }}>Guru Kelas</option>
                        <option value="Wali Kelas" {{ old('jenis_guru', $guru->jenis_guru) == 'Wali Kelas' ? 'selected' : '' }}>Wali Kelas</option>
                        <option value="korektor" {{ old('jenis_guru', $guru->jenis_guru) == 'korektor' ? 'selected' : '' }}>Guru &amp; Korektor</option>
                    </select>
                    @error('jenis_guru') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Mata Pelajaran Utama -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Mata Pelajaran / Tugas Mengajar
                    </label>
                    <input type="text" name="mata_pelajaran" list="daftar-mapel-list"
                        value="{{ old('mata_pelajaran', $guru->mata_pelajaran) }}"
                        placeholder="Pilih atau ketik mata pelajaran..."
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('mata_pelajaran') border-red-500 @enderror">
                    <datalist id="daftar-mapel-list">
                        @foreach($mapels ?? [] as $m)
                            <option value="{{ $m->nama_mapel }}"></option>
                        @endforeach
                        <option value="Guru Kelas 1"></option>
                        <option value="Guru Kelas 2"></option>
                        <option value="Guru Kelas 3"></option>
                        <option value="Guru Kelas 4"></option>
                        <option value="Guru Kelas 5"></option>
                        <option value="Guru Kelas 6"></option>
                        <option value="Pendidikan Agama Islam"></option>
                        <option value="PJOK"></option>
                        <option value="Bahasa Inggris"></option>
                    </datalist>
                    @error('mata_pelajaran') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Jabatan Struktural / Tambahan -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Jabatan / Tugas Tambahan
                    </label>
                    <input type="text" name="jabatan" value="{{ old('jabatan', $guru->jabatan) }}"
                        placeholder="Contoh: Wali Kelas / Koordinator Mapel"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('jabatan') border-red-500 @enderror">
                    @error('jabatan') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- SECTION 3: STATUS KEPEGAWAIAN (BKN) -->
        <div>
            <div class="flex items-center space-x-2 mb-3 sm:mb-4">
                <span class="w-2 sm:w-2.5 h-5 sm:h-6 bg-green-600 rounded-full inline-block"></span>
                <h2 class="text-base sm:text-lg font-bold text-gray-800">3. Status Kepegawaian</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 bg-gray-50/50 p-4 sm:p-6 rounded-xl border">
                <!-- NIP -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">NIP (18 Digit)</label>
                    <input type="text" name="nip" value="{{ old('nip', $guru->nip) }}" maxlength="18" inputmode="numeric"
                        placeholder="1992XXXXXXXXXXXXXXXX"
                        onkeypress="return event.charCode >= 48 && event.charCode <= 57"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('nip') border-red-500 @enderror">
                    @error('nip') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Status Kepegawaian -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Status Kepegawaian <span class="text-red-500">*</span>
                    </label>
                    <select name="status_kepegawaian"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('status_kepegawaian') border-red-500 @enderror"
                        required>
                        <option value="PNS" {{ old('status_kepegawaian', $guru->status_kepegawaian) == 'PNS' ? 'selected' : '' }}>PNS</option>
                        <option value="PPPK" {{ old('status_kepegawaian', $guru->status_kepegawaian) == 'PPPK' ? 'selected' : '' }}>PPPK</option>
                        <option value="GTT" {{ old('status_kepegawaian', $guru->status_kepegawaian) == 'GTT' ? 'selected' : '' }}>GTT (Guru Tidak Tetap)</option>
                        <option value="GTY" {{ old('status_kepegawaian', $guru->status_kepegawaian) == 'GTY' ? 'selected' : '' }}>GTY (Guru Tetap Yayasan)</option>
                    </select>
                    @error('status_kepegawaian') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Golongan / Ruang -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">Golongan / Ruang</label>
                    <input type="text" name="golongan" value="{{ old('golongan', $guru->golongan) }}"
                        placeholder="Contoh: III/a atau IX"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('golongan') border-red-500 @enderror">
                    @error('golongan') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- TMT SK -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">TMT SK Berjalan</label>
                    <input type="date" name="tmt_sk"
                        value="{{ old('tmt_sk', $guru->tmt_sk ? \Carbon\Carbon::parse($guru->tmt_sk)->format('Y-m-d') : '') }}"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('tmt_sk') border-red-500 @enderror">
                    @error('tmt_sk') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Masa Kerja Golongan (MKG) -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">Masa Kerja Golongan (MKG)</label>
                    <div class="grid grid-cols-2 gap-2 sm:gap-3">
                        <div>
                            <input type="number" name="mkg_tahun" value="{{ old('mkg_tahun', $guru->mkg_tahun ?? 0) }}"
                                min="0" placeholder="Tahun"
                                class="w-full px-3 py-2 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm">
                            <span class="text-[10px] sm:text-xs text-gray-500 mt-0.5 block">Tahun</span>
                        </div>
                        <div>
                            <input type="number" name="mkg_bulan" value="{{ old('mkg_bulan', $guru->mkg_bulan ?? 0) }}"
                                min="0" max="11" placeholder="Bulan"
                                class="w-full px-3 py-2 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm">
                            <span class="text-[10px] sm:text-xs text-gray-500 mt-0.5 block">Bulan</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 4: KUALIFIKASI & SERTIFIKASI -->
        <div>
            <div class="flex items-center space-x-2 mb-3 sm:mb-4">
                <span class="w-2 sm:w-2.5 h-5 sm:h-6 bg-purple-600 rounded-full inline-block"></span>
                <h2 class="text-base sm:text-lg font-bold text-gray-800">4. Kualifikasi &amp; Sertifikasi</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 bg-gray-50/50 p-4 sm:p-6 rounded-xl border">
                <!-- Pendidikan Terakhir -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">
                        Pendidikan Terakhir <span class="text-red-500">*</span>
                    </label>
                    <select name="pendidikan_terakhir"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('pendidikan_terakhir') border-red-500 @enderror"
                        required>
                        <option value="S-1" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) == 'S-1' ? 'selected' : '' }}>S-1 / D-4</option>
                        <option value="S-2" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) == 'S-2' ? 'selected' : '' }}>S-2</option>
                        <option value="S-3" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) == 'S-3' ? 'selected' : '' }}>S-3</option>
                        <option value="D-3" {{ old('pendidikan_terakhir', $guru->pendidikan_terakhir) == 'D-3' ? 'selected' : '' }}>D-3</option>
                    </select>
                    @error('pendidikan_terakhir') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- NUPTK -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">NUPTK (16 Digit)</label>
                    <input type="text" name="nuptk" value="{{ old('nuptk', $guru->nuptk) }}" maxlength="16" inputmode="numeric"
                        placeholder="16 Digit Nomor NUPTK"
                        onkeypress="return event.charCode >= 48 && event.charCode <= 57"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('nuptk') border-red-500 @enderror">
                    @error('nuptk') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Nomor Serdik -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">Nomor Sertifikat Pendidik (Serdik)</label>
                    <input type="text" name="no_serdik" value="{{ old('no_serdik', $guru->no_serdik) }}"
                        placeholder="Nomor Serdik"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('no_serdik') border-red-500 @enderror">
                    @error('no_serdik') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- NRG -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1.5 sm:mb-2">NRG (Nomor Register Guru)</label>
                    <input type="text" name="nrg" value="{{ old('nrg', $guru->nrg) }}" placeholder="Nomor Register Guru"
                        class="w-full px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-xs sm:text-sm @error('nrg') border-red-500 @enderror">
                    @error('nrg') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <!-- BUTTON ACTION -->
        <div class="pt-4 sm:pt-6 border-t flex flex-col-reverse sm:flex-row justify-end gap-2 sm:gap-3">
            <a href="{{ route('admin.guru.index') }}"
                class="w-full sm:w-auto text-center px-5 py-2.5 border border-gray-300 rounded-lg text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-100 transition">
                Batal
            </a>
            <button type="submit"
                class="w-full sm:w-auto px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-sm transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
