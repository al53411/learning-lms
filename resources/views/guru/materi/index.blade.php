@extends('layouts.guru')

@section('title', 'Kelola Materi Pembelajaran - Portal LMS Guru')
@section('page_title', 'Tambah & Kelola Materi')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Header Ringkas Halaman -->
        <div class="flat-card p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white">
            <div>
                <h1
                    class="text-base sm:text-lg font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                    <i class="fa-solid fa-book-medical text-blue-600"></i>
                    <span>Manajemen Materi Pembelajaran</span>
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Buat dan bagikan modul bacaan, tautan video YouTube/MP4, PDF, maupun gambar infografis langsung ke ruang
                    belajar siswa.
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('guru.monitoring.index', ['tab' => 'modul']) }}"
                    class="px-3 py-1.5 rounded-md bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold inline-flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-chart-line text-[11px]"></i>
                    <span>Monitoring</span>
                </a>
                <span class="px-3 py-1.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 text-xs font-bold">
                    Total Materi: {{ $daftarMateri->count() }}
                </span>
            </div>
        </div>

        <!-- Alert Validasi Form -->
        @if ($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-300 text-rose-800 rounded-md text-xs space-y-1">
                <p class="font-extrabold"><i class="fa-solid fa-circle-exclamation mr-1"></i> Periksa kembali isian materi:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- KOLOM KIRI (5 Kolom): Form Buat / Edit Materi -->
            <section class="lg:col-span-5 flat-card bg-white p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                            <i
                                class="fa-solid {{ $editMateri ? 'fa-pen-to-square text-amber-600' : 'fa-plus-circle text-blue-600' }}"></i>
                            <span>{{ $editMateri ? 'Edit Materi Pembelajaran' : 'Buat Materi Baru' }}</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Materi langsung tampil di kelas siswa yang dipilih.
                        </p>
                    </div>
                    @if ($editMateri)
                        <a href="{{ route('guru.materi.index') }}"
                            class="px-2.5 py-1 rounded bg-slate-200 hover:bg-slate-300 text-slate-700 text-[11px] font-bold">
                            Batal Edit
                        </a>
                    @endif
                </div>

                <form action="{{ $editMateri ? route('guru.materi.update', $editMateri->id) : route('guru.materi.store') }}"
                    method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @if ($editMateri)
                        @method('PUT')
                    @endif

                    <!-- Pilih Kelas & Mata Pelajaran -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Kelas Tujuan <span class="text-rose-500">*</span>
                            </label>
                            <select name="kelas_id" required class="flat-input w-full px-3 py-2 text-xs font-semibold">
                                <option value="">-- Pilih Kelas --</option>
                                @foreach ($daftarKelas as $kelas)
                                    <option value="{{ $kelas->id }}" {{ (string) old('kelas_id', $editMateri->kelas_id ?? $filterKelasId) === (string) $kelas->id ? 'selected' : '' }}>
                                        {{ $kelas->nama_kelas }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Mata Pelajaran <span class="text-rose-500">*</span>
                            </label>
                            <select name="mapel_id" required class="flat-input w-full px-3 py-2 text-xs font-semibold">
                                <option value="">-- Pilih Mapel --</option>
                                @foreach ($daftarMapel as $mapel)
                                    <option value="{{ $mapel->id }}" {{ (string) old('mapel_id', $editMateri->mapel_id ?? $filterMapelId) === (string) $mapel->id ? 'selected' : '' }}>
                                        {{ $mapel->nama_mapel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Judul Materi -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Judul Materi / Topik Pembelajaran <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="judul" required value="{{ old('judul', $editMateri->judul ?? '') }}"
                            placeholder="Contoh: Bab 1 - Operasi Hitung Bilangan Cacah"
                            class="flat-input w-full px-3 py-2 text-xs sm:text-sm">
                    </div>

                    <!-- Ringkasan Singkat -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Tujuan / Ringkasan Singkat
                        </label>
                        <textarea name="deskripsi" rows="2" placeholder="Deskripsi singkat atau tujuan pembelajaran..."
                            class="flat-input w-full px-3 py-2 text-xs">{{ old('deskripsi', $editMateri->deskripsi ?? '') }}</textarea>
                    </div>

                    <!-- Isi Materi Lengkap -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Isi Bacaan / Penjelasan Materi
                        </label>
                        <textarea name="konten" rows="5"
                            placeholder="Tulis uraian materi pelajaran, rangkuman, atau langkah belajar siswa di sini..."
                            class="flat-input w-full px-3 py-2 text-xs sm:text-sm">{{ old('konten', $editMateri->konten ?? '') }}</textarea>
                    </div>

                    <!-- Link Video YouTube / MP4 -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            <i class="fa-brands fa-youtube text-rose-600 mr-1"></i> Tautan Video Pembelajaran (Opsional)
                        </label>
                        <input type="url" name="video_url" value="{{ old('video_url', $editMateri->video_url ?? '') }}"
                            placeholder="https://www.youtube.com/watch?v=..." class="flat-input w-full px-3 py-2 text-xs">
                        <p class="text-[10px] text-slate-400 mt-1">Video YouTube akan otomatis tampil sebagai pemutar video
                            di layar siswa.</p>
                    </div>

                    <!-- Upload File PDF / Gambar / PPTX / Video -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            <i class="fa-solid fa-paperclip text-indigo-600 mr-1"></i> Unggah Modul PDF / Gambar / PPTX
                            (Opsional)
                        </label>
                        <input type="file" name="file_materi"
                            accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.mp4,.webm"
                            class="flat-input w-full p-2 text-xs file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700">
                        <p class="text-[10px] text-slate-400 mt-1">Maksimal 25 MB. File PDF dan Gambar akan langsung terbuka
                            di halaman siswa.</p>

                        @if ($editMateri && !empty($editMateri->file_path))
                            <div
                                class="mt-2 p-2.5 rounded bg-indigo-50 border border-indigo-200 flex items-center justify-between text-[11px]">
                                <a href="{{ asset('storage/' . $editMateri->file_path) }}" target="_blank"
                                    class="font-bold text-indigo-700 hover:underline truncate">
                                    <i class="fa-solid fa-file mr-1"></i> Lihat lampiran saat ini
                                </a>
                                <label
                                    class="inline-flex items-center gap-1 text-rose-600 font-semibold cursor-pointer shrink-0 ml-2">
                                    <input type="checkbox" name="hapus_file_lama" value="1" class="rounded">
                                    <span>Hapus file</span>
                                </label>
                            </div>
                        @endif
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-5 rounded {{ $editMateri ? 'bg-amber-600 hover:bg-amber-700' : 'bg-blue-600 hover:bg-blue-700' }} text-white text-xs font-extrabold uppercase tracking-wide transition flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid {{ $editMateri ? 'fa-save' : 'fa-paper-plane' }}"></i>
                        <span>{{ $editMateri ? 'Simpan Perubahan Materi' : 'Terbitkan Materi ke Siswa' }}</span>
                    </button>
                </form>
            </section>

            <!-- KOLOM KANAN (7 Kolom): Daftar Materi yang Sudah Dibuat -->
            <section class="lg:col-span-7 flat-card bg-white p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                            <i class="fa-solid fa-book-open text-indigo-600"></i>
                            <span>Daftar Materi Terbit ({{ $daftarMateri->count() }})</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Kelola materi pembelajaran yang sudah dibagikan ke
                            kelas</p>
                    </div>

                    <!-- Filter Cepat Kelas & Mapel -->
                    <form method="GET" action="{{ route('guru.materi.index') }}" data-no-loader="true"
                        class="flex flex-wrap items-center gap-2">
                        <select name="kelas_id" onchange="this.form.submit()"
                            class="flat-input px-2.5 py-1.5 text-xs font-semibold">
                            <option value="">Semua Kelas</option>
                            @foreach ($daftarKelas as $kelas)
                                <option value="{{ $kelas->id }}" {{ (string) $filterKelasId === (string) $kelas->id ? 'selected' : '' }}>
                                    {{ $kelas->nama_kelas }}
                                </option>
                            @endforeach
                        </select>

                        <select name="mapel_id" onchange="this.form.submit()"
                            class="flat-input px-2.5 py-1.5 text-xs font-semibold">
                            <option value="">Semua Mapel</option>
                            @foreach ($daftarMapel as $mapel)
                                <option value="{{ $mapel->id }}" {{ (string) $filterMapelId === (string) $mapel->id ? 'selected' : '' }}>
                                    {{ $mapel->nama_mapel }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <!-- List Kartu Materi -->
                <div class="space-y-3">
                    @forelse ($daftarMateri as $item)
                        @php
                            $ext = strtolower(pathinfo((string) ($item->file_path ?? ''), PATHINFO_EXTENSION));
                        @endphp
                        <div
                            class="p-4 rounded border border-slate-300 hover:border-blue-400 bg-slate-50 transition space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-extrabold">
                                            {{ $item->kelas->nama_kelas ?? 'Kelas #' . $item->kelas_id }}
                                        </span>
                                        <span
                                            class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[10px] font-extrabold">
                                            {{ $item->mapel->nama_mapel ?? 'Mapel #' . $item->mapel_id }}
                                        </span>
                                        @if (!empty($item->video_url))
                                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">
                                                <i class="fa-brands fa-youtube"></i> Video
                                            </span>
                                        @endif
                                        @if (!empty($item->file_path))
                                            <span
                                                class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold uppercase">
                                                <i class="fa-solid fa-file"></i> {{ $ext ?: 'File' }}
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="text-sm font-extrabold text-slate-900">
                                        {{ $item->judul ?? $item->nama_materi }}
                                    </h3>

                                    @if (!empty($item->deskripsi))
                                        <p class="text-xs text-slate-600 line-clamp-2">{{ $item->deskripsi }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a href="{{ route('guru.monitoring.index', ['tab' => 'modul', 'materi_id' => $item->id, 'kelas_id' => $item->kelas_id, 'mapel_id' => $item->mapel_id]) }}" title="Monitoring Progres Siswa"
                                        class="w-8 h-8 rounded bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white border border-blue-300 flex items-center justify-center text-xs transition">
                                        <i class="fa-solid fa-chart-line"></i>
                                    </a>

                                    <a href="{{ route('guru.materi.index', ['edit' => $item->id]) }}" title="Edit Materi"
                                        class="w-8 h-8 rounded bg-amber-50 hover:bg-amber-500 text-amber-600 hover:text-white border border-amber-300 flex items-center justify-center text-xs transition">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    <form action="{{ route('guru.materi.destroy', $item->id) }}" method="POST"
                                        onsubmit="return confirm('Hapus materi pembelajaran ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus Materi"
                                            class="w-8 h-8 rounded bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-300 flex items-center justify-center text-xs transition cursor-pointer">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div
                                class="pt-2 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                                <span>
                                    <i class="fa-regular fa-clock mr-1"></i>
                                    Diterbitkan {{ \Carbon\Carbon::parse($item->created_at)->locale('id')->diffForHumans() }}
                                </span>

                                <div class="flex items-center gap-3">
                                    @if (!empty($item->video_url))
                                        <a href="{{ $item->video_url }}" target="_blank"
                                            class="text-rose-600 font-bold hover:underline">
                                            <i class="fa-solid fa-play mr-0.5"></i> Cek Video
                                        </a>
                                    @endif
                                    @if (!empty($item->file_path))
                                        <a href="{{ asset('storage/' . $item->file_path) }}" target="_blank"
                                            class="text-indigo-600 font-bold hover:underline">
                                            <i class="fa-solid fa-up-right-from-square mr-0.5"></i> Buka Lampiran
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div
                            class="py-12 px-4 text-center text-slate-500 text-xs bg-slate-50 rounded border border-dashed border-slate-300 space-y-1">
                            <i class="fa-solid fa-folder-open text-2xl text-slate-300 mb-1"></i>
                            <p class="font-bold text-slate-600">Belum Ada Materi Pembelajaran</p>
                            <p class="text-[11px] text-slate-400">Gunakan formulir di sebelah kiri untuk membuat materi ajar
                                pertama Anda.</p>
                        </div>
                    @endforelse
                </div>
            </section>

        </div>
    </div>
@endsection