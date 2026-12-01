<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $lkpd->judul ?? 'Pengerjaan LKPD' }} — Portal E-Learning</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>

@php
    $namaSiswa = $siswa->nama_siswa ?? $siswa->nama ?? $siswa->nama_lengkap ?? $siswa->name ?? 'Siswa';
    $namaKelas = $siswa->kelas->nama_kelas ?? 'Kelas Aktif';
    $mapelName = $lkpd->mapel->nama_mapel ?? 'Mata Pelajaran';
    $butirList = is_array($lkpd->butir_lkpd)
        ? $lkpd->butir_lkpd
        : (json_decode((string) ($lkpd->butir_lkpd ?? '[]'), true) ?: []);

    $savedAnswers = !empty($jawabanSiswa->jawaban_json)
        ? (json_decode((string) $jawabanSiswa->jawaban_json, true) ?: [])
        : [];
    $savedUploads = !empty($jawabanSiswa->upload_json)
        ? (json_decode((string) $jawabanSiswa->upload_json, true) ?: [])
        : [];
    $statusSubmit = $jawabanSiswa->status ?? 'belum';
    $nilai = $jawabanSiswa->nilai ?? null;
    $catatanGuru = $jawabanSiswa->catatan_guru ?? null;
    $fileUtama = $jawabanSiswa->file_jawaban ?? ($jawabanSiswa->file_path ?? null);
@endphp

<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">

    <!-- TOP BAR -->
    <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('siswa.lkpd.index') }}"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span>Daftar LKPD</span>
                </a>
                <span class="hidden sm:inline text-slate-300">|</span>
                <span class="text-xs sm:text-sm font-extrabold text-slate-800 truncate max-w-xs sm:max-w-md">
                    {{ $lkpd->judul }}
                </span>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="bukaPopupPanduan()"
                    class="px-3 py-1.5 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-xl transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-circle-question"></i>
                    <span class="hidden sm:inline">Cara Mengerjakan</span>
                </button>
                <div class="flex items-center gap-2 text-xs bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl shrink-0">
                    <i class="fa-solid fa-user-graduate text-blue-600"></i>
                    <span class="font-bold text-slate-800">{{ $namaSiswa }}</span>
                    <span class="hidden sm:inline text-slate-400">({{ $namaKelas }})</span>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">

        @if (session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs space-y-1">
                <div class="font-bold flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-600"></i> Periksa kembali isian Anda:
                </div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- INFO LKPD -->
        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-bold">
                            {{ $mapelName }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-bold">
                            {{ $lkpd->kelas->nama_kelas ?? $namaKelas }}
                        </span>
                        @if ($nilai !== null)
                            <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-extrabold">
                                Nilai: {{ $nilai }}
                            </span>
                        @elseif ($statusSubmit === 'terkumpul')
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">
                                <i class="fa-solid fa-check mr-1"></i> Terkumpul
                            </span>
                        @elseif ($statusSubmit === 'draft')
                            <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-bold">
                                Draf Tersimpan
                            </span>
                        @endif
                    </div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ $lkpd->judul }}</h1>
                    <p class="text-xs text-slate-500">
                        <i class="fa-regular fa-clock mr-1"></i>
                        Batas Waktu:
                        <b>{{ !empty($lkpd->deadline) ? \Carbon\Carbon::parse($lkpd->deadline)->locale('id')->translatedFormat('d M Y, H:i') . ' WIB' : 'Fleksibel' }}</b>
                    </p>
                </div>

                @if (!empty($lkpd->file_path))
                    <a href="{{ route('siswa.lkpd.file', $lkpd->id) }}" target="_blank"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 text-xs font-bold transition shrink-0">
                        <i class="fa-solid fa-file-arrow-down"></i> Unduh Lampiran Guru
                    </a>
                @endif
            </div>

            @if (!empty($lkpd->tujuan))
                <div class="p-4 rounded-xl bg-blue-50/50 border border-blue-100 text-xs text-slate-700 space-y-1">
                    <div class="font-bold text-blue-800 uppercase tracking-wider text-[11px]">Tujuan Pembelajaran</div>
                    <div class="leading-relaxed">{!! nl2br(e($lkpd->tujuan)) !!}</div>
                </div>
            @endif

            @if (!empty($lkpd->petunjuk))
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 space-y-1">
                    <div class="font-bold text-slate-800 uppercase tracking-wider text-[11px]">Petunjuk Pengerjaan</div>
                    <div class="leading-relaxed">{!! nl2br(e($lkpd->petunjuk)) !!}</div>
                </div>
            @endif

            @if (!empty($catatanGuru))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 space-y-1">
                    <div class="font-bold uppercase tracking-wider text-[11px]">Catatan Penilaian Guru</div>
                    <div>{{ $catatanGuru }}</div>
                </div>
            @endif
        </section>

        <!-- FORM PENGERJAAN LKPD & UPLOAD TUGAS OTOMATIS KOMPRES -->
        <form action="{{ route('siswa.lkpd.submit', $lkpd->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            @if (count($butirList) > 0)
                <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">
                            <i class="fa-solid fa-list-check text-blue-600 mr-1.5"></i> Lembar Aktivitas LKPD
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Jawablah setiap butir aktivitas di bawah ini dengan lengkap.</p>
                    </div>

                    <div class="space-y-5">
                        @foreach ($butirList as $idx => $butir)
                            @php
                                $pertanyaan = is_array($butir) ? ($butir['pertanyaan'] ?? ($butir['instruksi'] ?? ($butir['judul'] ?? 'Aktivitas #' . ($idx + 1)))) : (string) $butir;
                                $tipe = is_array($butir) ? strtolower((string) ($butir['tipe'] ?? 'uraian')) : 'uraian';
                                $opsi = is_array($butir) ? ($butir['opsi'] ?? []) : [];
                                $oldVal = old("answers.{$idx}", $savedAnswers[$idx] ?? '');
                                $existingUpload = $savedUploads[$idx] ?? null;
                            @endphp

                            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
                                <div class="flex items-start gap-2.5">
                                    <span class="w-6 h-6 rounded-lg bg-blue-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">
                                        {{ $idx + 1 }}
                                    </span>
                                    <div class="text-sm font-semibold text-slate-800 leading-relaxed">
                                        {!! nl2br(e($pertanyaan)) !!}
                                    </div>
                                </div>

                                @if ($tipe === 'pilihan_ganda' && is_array($opsi) && count($opsi) > 0)
                                    <div class="space-y-2 pl-8">
                                        @foreach ($opsi as $optKey => $optText)
                                            <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer p-2 rounded-lg bg-white border border-slate-200 hover:border-blue-400">
                                                <input type="radio" name="answers[{{ $idx }}]" value="{{ $optKey }}"
                                                    {{ (string) $oldVal === (string) $optKey ? 'checked' : '' }}
                                                    class="text-blue-600 focus:ring-blue-500">
                                                <span><b>{{ $optKey }}.</b> {{ $optText }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @elseif ($tipe === 'upload')
                                    <div class="pl-8 space-y-2">
                                        <input type="file" name="upload_answers[{{ $idx }}]"
                                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                        @if ($existingUpload)
                                            <p class="text-[11px] text-emerald-700 font-semibold">
                                                <i class="fa-solid fa-paperclip mr-1"></i> File tersimpan: {{ basename($existingUpload) }}
                                            </p>
                                        @endif
                                    </div>
                                @else
                                    <div class="pl-8">
                                        <textarea name="answers[{{ $idx }}]" rows="3"
                                            placeholder="Tuliskan jawaban Anda di sini..."
                                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs text-slate-800 focus:border-blue-600 focus:ring-1 focus:ring-blue-600">{{ $oldVal }}</textarea>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- JAWABAN RINGKASAN & UPLOAD FILE TUGAS (OTOMATIS KOMPRES) -->
            <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
                <div class="border-b border-slate-100 pb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">
                            <i class="fa-solid fa-cloud-arrow-up text-emerald-600 mr-1.5"></i> Jawaban &amp; Unggah Berkas Tugas
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">Tuliskan jawaban/kesimpulan serta unggah foto atau dokumen hasil kerja Anda.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                        <i class="fa-solid fa-compress"></i> Kompresi Otomatis Aktif
                    </span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Jawaban Teks / Catatan Siswa</label>
                    <textarea name="jawaban_teks" rows="4"
                        placeholder="Tuliskan uraian jawaban atau keterangan tambahan..."
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-xs text-slate-800 focus:border-blue-600 focus:ring-1 focus:ring-blue-600">{{ old('jawaban_teks', $jawabanSiswa->jawaban_teks ?? '') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Unggah File Tugas / Lampiran (PDF, JPG, PNG, WEBP, DOC, PPT, XLS, ZIP — Maks. 20 MB)
                    </label>
                    <input type="file" name="file_jawaban"
                        class="block w-full text-xs text-slate-600 border border-slate-300 rounded-xl bg-slate-50 p-2 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1.5">
                        <i class="fa-solid fa-circle-info text-blue-500 mr-1"></i>
                        Gambar dan dokumen yang diunggah akan <b>otomatis dikompres oleh sistem</b> agar hemat penyimpanan dan cepat terkirim.
                    </p>
                    @if (!empty($fileUtama))
                        <div class="mt-2 inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
                            <i class="fa-solid fa-file-circle-check"></i>
                            <span>File terunggah: {{ basename($fileUtama) }}</span>
                        </div>
                    @endif
                </div>

                <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-3">
                    <button type="submit" name="status" value="draft"
                        class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition cursor-pointer">
                        <i class="fa-regular fa-floppy-disk mr-1.5"></i> Simpan Draf
                    </button>
                    <button type="submit" name="status" value="terkumpul"
                        class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        <i class="fa-solid fa-paper-plane mr-1.5"></i> Kumpulkan LKPD
                    </button>
                </div>
            </section>
        </form>

    </main>

    @include('partials.siswa-panduan-modal', [
        'guideKey'   => 'lkpd_show',
        'guideTitle' => 'Cara Mengerjakan LKPD & Upload Tugas',
        'guideSteps' => [
            ['icon' => 'fa-book-reader', 'title' => '1. Baca Tujuan & Petunjuk Guru', 'desc' => 'Cermati tujuan pembelajaran, petunjuk pengerjaan, dan unduh lampiran dari guru jika tersedia.'],
            ['icon' => 'fa-pen-to-square', 'title' => '2. Isi Lembar Aktivitas & Jawaban', 'desc' => 'Jawab seluruh butir aktivitas LKPD serta tuliskan ringkasan jawaban pada kolom yang tersedia.'],
            ['icon' => 'fa-compress', 'title' => '3. Unggah Berkas & Kumpulkan', 'desc' => 'Unggah foto atau dokumen hasil kerja Anda (sistem otomatis mengompres file). Klik "Simpan Draf" atau "Kumpulkan LKPD".'],
        ],
    ])
</body>

</html>
