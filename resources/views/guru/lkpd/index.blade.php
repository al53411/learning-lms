@extends('layouts.guru')

@section('title', 'Kelola Tugas & LKPD - Portal LMS Guru')
@section('page_title', 'LKPD & Penugasan')

@section('content')
    @php
        $editLkpd      = $editLkpd ?? null;
        $filterKelasId = $filterKelasId ?? request('kelas_id');
        $filterMapelId = $filterMapelId ?? request('mapel_id');
        $daftarMateri  = $daftarMateri ?? collect();
        $existingItems = [];

        if ($editLkpd && !empty($editLkpd->butir_lkpd)) {
            $decoded = is_array($editLkpd->butir_lkpd)
                ? $editLkpd->butir_lkpd
                : json_decode((string) $editLkpd->butir_lkpd, true);
            if (is_array($decoded)) {
                $existingItems = array_values($decoded);
            }
        }
    @endphp

    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Header Ringkas Halaman -->
        <div class="flat-card p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white">
            <div>
                <h1
                    class="text-base sm:text-lg font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                    <i class="fa-solid fa-file-pen text-emerald-600"></i>
                    <span>Manajemen Tugas &amp; LKPD</span>
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Buat Lembar Kerja Peserta Didik (LKPD), penugasan esai, pilihan ganda, maupun unggah hasil karya siswa
                    secara terstruktur.
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('guru.monitoring.index', ['tab' => 'lkpd']) }}"
                    class="px-3 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold inline-flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-chart-line text-[11px]"></i>
                    <span>Monitoring &amp; Nilai</span>
                </a>
                <span class="px-3 py-1.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                    Total Tugas &amp; LKPD: {{ $daftarLkpd->count() }}
                </span>
            </div>
        </div>

        <!-- Alert Validasi Form -->
        @if ($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-300 text-rose-800 rounded-md text-xs space-y-1">
                <p class="font-extrabold"><i class="fa-solid fa-circle-exclamation mr-1"></i> Periksa kembali isian Tugas / LKPD:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- KOLOM KIRI (5 Kolom): Form Buat / Edit Tugas & LKPD -->
            <section class="lg:col-span-5 flat-card bg-white p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                            <i
                                class="fa-solid {{ $editLkpd ? 'fa-pen-to-square text-amber-600' : 'fa-plus-circle text-emerald-600' }}"></i>
                            <span>{{ $editLkpd ? 'Edit Tugas / LKPD' : 'Buat Tugas / LKPD Baru' }}</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Tugas &amp; LKPD langsung tampil di kelas siswa sesuai urutan materi.
                        </p>
                    </div>
                    @if ($editLkpd)
                        <a href="{{ route('guru.lkpd.index') }}"
                            class="px-2.5 py-1 rounded bg-slate-200 hover:bg-slate-300 text-slate-700 text-[11px] font-bold">
                            Batal Edit
                        </a>
                    @endif
                </div>

                <form action="{{ $editLkpd ? route('guru.lkpd.update', $editLkpd->id) : route('guru.lkpd.store') }}"
                    method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @if ($editLkpd)
                        @method('PUT')
                    @endif

                    <!-- Pilih Kelas & Mata Pelajaran -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Kelas Tujuan <span class="text-rose-500">*</span>
                            </label>
                            <select name="kelas_id" id="select_kelas" required class="flat-input w-full px-3 py-2 text-xs font-semibold">
                                <option value="">-- Pilih Kelas --</option>
                                @foreach ($daftarKelas as $kelas)
                                    <option value="{{ $kelas->id }}" {{ (string) old('kelas_id', $editLkpd->kelas_id ?? $filterKelasId) === (string) $kelas->id ? 'selected' : '' }}>
                                        {{ $kelas->nama_kelas }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Mata Pelajaran <span class="text-rose-500">*</span>
                            </label>
                            <select name="mapel_id" id="select_mapel" required class="flat-input w-full px-3 py-2 text-xs font-semibold">
                                <option value="">-- Pilih Mapel --</option>
                                @foreach ($daftarMapel as $mapel)
                                    <option value="{{ $mapel->id }}" {{ (string) old('mapel_id', $editLkpd->mapel_id ?? $filterMapelId) === (string) $mapel->id ? 'selected' : '' }}>
                                        {{ $mapel->nama_mapel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Tautan Materi Terkait (Opsional) -->
                    @if ($daftarMateri->isNotEmpty())
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Tautkan ke Materi / Modul (Opsional)
                            </label>
                            <select name="materi_id" id="select_materi" class="flat-input w-full px-3 py-2 text-xs font-medium">
                                <option value="">-- Umum / Semua Materi Mapel --</option>
                                @foreach ($daftarMateri as $materi)
                                    <option value="{{ $materi->id }}"
                                        data-mapel-id="{{ $materi->mapel_id ?? '' }}"
                                        data-kelas-id="{{ $materi->kelas_id ?? '' }}"
                                        {{ (string) old('materi_id', $editLkpd->materi_id ?? '') === (string) $materi->id ? 'selected' : '' }}>
                                        {{ $materi->judul ?? $materi->nama_materi }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <!-- Judul Tugas / LKPD -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Judul Tugas / LKPD <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="judul" required value="{{ old('judul', $editLkpd->judul ?? '') }}"
                            placeholder="Contoh: LKPD 1 - Identifikasi Hukum Bacaan Iqlab"
                            class="flat-input w-full px-3 py-2 text-xs sm:text-sm">
                    </div>

                    <!-- Tujuan / Capaian Singkat -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Tujuan Pembelajaran LKPD
                        </label>
                        <textarea name="tujuan" rows="2" placeholder="Tujuan pembelajaran yang dicapai pada LKPD ini..."
                            class="flat-input w-full px-3 py-2 text-xs">{{ old('tujuan', $editLkpd->tujuan ?? '') }}</textarea>
                    </div>

                    <!-- Petunjuk Pengerjaan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Petunjuk &amp; Instruksi Pengerjaan <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="petunjuk" rows="4" required
                            placeholder="Tuliskan langkah-langkah pengerjaan tugas atau LKPD untuk siswa di sini..."
                            class="flat-input w-full px-3 py-2 text-xs sm:text-sm">{{ old('petunjuk', $editLkpd->petunjuk ?? $editLkpd->deskripsi ?? '') }}</textarea>
                    </div>

                    <!-- Deadline & Skor Maksimal -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                <i class="fa-regular fa-calendar-xmark text-rose-600 mr-1"></i> Batas Waktu (Deadline)
                            </label>
                            <input type="datetime-local" name="deadline"
                                value="{{ old('deadline', !empty($editLkpd->deadline) ? \Carbon\Carbon::parse($editLkpd->deadline)->format('Y-m-d\TH:i') : '') }}"
                                class="flat-input w-full px-3 py-2 text-xs">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                <i class="fa-solid fa-star text-amber-500 mr-1"></i> Skor Maksimal
                            </label>
                            <input type="number" name="skor_maksimal" min="1" max="1000"
                                value="{{ old('skor_maksimal', $editLkpd->skor_maksimal ?? 100) }}"
                                class="flat-input w-full px-3 py-2 text-xs font-bold">
                        </div>
                    </div>

                    <!-- Penyusun Butir Aktivitas / Soal LKPD (Dinamis) -->
                    <div class="pt-2 border-t border-slate-200 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs font-extrabold text-slate-800">
                                <i class="fa-solid fa-list-check text-emerald-600 mr-1"></i> Butir Pertanyaan / Aktivitas LKPD
                            </label>
                            <div class="flex items-center gap-1">
                                <button type="button" onclick="tambahButirLkpd('uraian')"
                                    class="px-2 py-1 rounded bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-300 text-[10px] font-bold transition cursor-pointer">
                                    + Uraian
                                </button>
                                <button type="button" onclick="tambahButirLkpd('pilihan_ganda')"
                                    class="px-2 py-1 rounded bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-300 text-[10px] font-bold transition cursor-pointer">
                                    + PG
                                </button>
                                <button type="button" onclick="tambahButirLkpd('upload')"
                                    class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-600 text-amber-700 hover:text-white border border-amber-300 text-[10px] font-bold transition cursor-pointer">
                                    + Foto/File
                                </button>
                            </div>
                        </div>

                        <div id="containerButirLkpd" class="space-y-2.5"></div>
                        <p id="hintButirKosong" class="text-[11px] text-slate-400 italic">
                            Opsional: Tambahkan butir soal di atas jika siswa mengisi LKPD langsung per nomor, atau biarkan kosong untuk penugasan umum.
                        </p>
                    </div>

                    <!-- Upload Lampiran Lembar Kerja PDF / DOCX / Gambar -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            <i class="fa-solid fa-paperclip text-indigo-600 mr-1"></i> Unggah File LKPD Cetak / Lampiran (Opsional)
                        </label>
                        <input type="file" name="file_lkpd"
                            accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                            class="flat-input w-full p-2 text-xs file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700">
                        <p class="text-[10px] text-slate-400 mt-1">Maksimal 15 MB (PDF, DOCX, XLSX, atau Gambar).</p>

                        @if ($editLkpd && !empty($editLkpd->file_path))
                            <div
                                class="mt-2 p-2.5 rounded bg-indigo-50 border border-indigo-200 flex items-center justify-between text-[11px]">
                                <a href="{{ asset('storage/' . $editLkpd->file_path) }}" target="_blank"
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

                    <button type="submit" name="status" value="aktif"
                        class="w-full py-2.5 px-5 rounded {{ $editLkpd ? 'bg-amber-600 hover:bg-amber-700' : 'bg-emerald-600 hover:bg-emerald-700' }} text-white text-xs font-extrabold uppercase tracking-wide transition flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid {{ $editLkpd ? 'fa-save' : 'fa-paper-plane' }}"></i>
                        <span>{{ $editLkpd ? 'Simpan Perubahan LKPD' : 'Terbitkan Tugas & LKPD ke Siswa' }}</span>
                    </button>
                </form>
            </section>

            <!-- KOLOM KANAN (7 Kolom): Daftar Tugas & LKPD yang Sudah Dibuat -->
            <section class="lg:col-span-7 flat-card bg-white p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide flex items-center gap-2">
                            <i class="fa-solid fa-clipboard-list text-emerald-600"></i>
                            <span>Daftar Tugas &amp; LKPD Terbit ({{ $daftarLkpd->count() }})</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Kelola lembar kerja dan penugasan yang telah dibagikan ke kelas</p>
                    </div>

                    <!-- Filter Cepat Kelas & Mapel -->
                    <form method="GET" action="{{ route('guru.lkpd.index') }}" data-no-loader="true"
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

                <!-- List Kartu Tugas & LKPD -->
                <div class="space-y-3">
                    @forelse ($daftarLkpd as $item)
                        @php
                            $ext       = strtolower(pathinfo((string) ($item->file_path ?? ''), PATHINFO_EXTENSION));
                            $butirList = is_array($item->butir_lkpd)
                                ? $item->butir_lkpd
                                : (json_decode((string) ($item->butir_lkpd ?? '[]'), true) ?: []);
                            $jumlahButir = count($butirList);
                            $isOverdue   = !empty($item->deadline) && \Carbon\Carbon::now()->gt(\Carbon\Carbon::parse($item->deadline));
                        @endphp
                        <div
                            class="p-4 rounded border border-slate-300 hover:border-emerald-400 bg-slate-50 transition space-y-2.5">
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
                                        @if ($jumlahButir > 0)
                                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                                <i class="fa-solid fa-list-ol"></i> {{ $jumlahButir }} Butir Soal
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
                                        {{ $item->judul }}
                                    </h3>

                                    @if (!empty($item->petunjuk ?? $item->deskripsi))
                                        <p class="text-xs text-slate-600 line-clamp-2">{{ $item->petunjuk ?? $item->deskripsi }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a href="{{ route('guru.monitoring.index', ['tab' => 'lkpd', 'tugas_id' => $item->id, 'kelas_id' => $item->kelas_id, 'mapel_id' => $item->mapel_id]) }}" title="Monitoring &amp; Penilaian LKPD"
                                        class="w-8 h-8 rounded bg-emerald-50 hover:bg-emerald-600 text-emerald-600 hover:text-white border border-emerald-300 flex items-center justify-center text-xs transition">
                                        <i class="fa-solid fa-chart-line"></i>
                                    </a>

                                    <a href="{{ route('guru.lkpd.index', ['edit' => $item->id]) }}" title="Edit Tugas / LKPD"
                                        class="w-8 h-8 rounded bg-amber-50 hover:bg-amber-500 text-amber-600 hover:text-white border border-amber-300 flex items-center justify-center text-xs transition">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    <form action="{{ route('guru.lkpd.destroy', $item->id) }}" method="POST"
                                        onsubmit="return confirm('Hapus Tugas / LKPD ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus Tugas / LKPD"
                                            class="w-8 h-8 rounded bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-300 flex items-center justify-center text-xs transition cursor-pointer">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div
                                class="pt-2 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span>
                                        <i class="fa-regular fa-clock mr-1"></i>
                                        Dibuat {{ \Carbon\Carbon::parse($item->created_at)->locale('id')->diffForHumans() }}
                                    </span>

                                    @if (!empty($item->deadline))
                                        <span class="{{ $isOverdue ? 'text-rose-600 font-bold' : 'text-slate-600 font-semibold' }}">
                                            <i class="fa-regular fa-calendar-xmark mr-1"></i>
                                            Deadline: {{ \Carbon\Carbon::parse($item->deadline)->format('d M Y, H:i') }}
                                        </span>
                                    @endif
                                </div>

                                <div class="flex items-center gap-3">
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
                            <i class="fa-solid fa-file-circle-question text-2xl text-slate-300 mb-1"></i>
                            <p class="font-bold text-slate-600">Belum Ada Tugas atau LKPD</p>
                            <p class="text-[11px] text-slate-400">Gunakan formulir di sebelah kiri untuk membuat tugas atau LKPD pertama Anda.</p>
                        </div>
                    @endforelse
                </div>
            </section>

        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let lkpdItemCounter = 0;
        const initialLkpdItems = @json(array_values((array) old('items', $existingItems)));

        function filterMateriOptions() {
            const selectKelas  = document.getElementById('select_kelas');
            const selectMapel  = document.getElementById('select_mapel');
            const selectMateri = document.getElementById('select_materi');

            if (!selectMapel || !selectMateri) return;

            const kelasId = selectKelas ? selectKelas.value : '';
            const mapelId = selectMapel.value;
            const options = selectMateri.querySelectorAll('option[data-mapel-id]');
            let selectedMasihCocok = false;

            options.forEach(opt => {
                const cocokMapel = !mapelId || opt.dataset.mapelId === mapelId;
                const cocokKelas = !kelasId || !opt.dataset.kelasId || opt.dataset.kelasId === kelasId;

                if (cocokMapel && cocokKelas) {
                    opt.hidden = false;
                    opt.disabled = false;
                    if (opt.selected) selectedMasihCocok = true;
                } else {
                    opt.hidden = true;
                    opt.disabled = true;
                    opt.selected = false;
                }
            });

            if (!selectedMasihCocok) {
                selectMateri.value = '';
            }
        }

        function updateNomorButir() {
            const cards = document.querySelectorAll('.lkpd-butir-card');
            const hint = document.getElementById('hintButirKosong');
            cards.forEach((card, i) => {
                const label = card.querySelector('.label-nomor-butir');
                if (label) label.textContent = `Butir #${i + 1}`;
            });
            if (hint) {
                hint.classList.toggle('hidden', cards.length > 0);
            }
        }

        function hapusButirLkpd(btn) {
            const card = btn.closest('.lkpd-butir-card');
            if (card) {
                card.remove();
                updateNomorButir();
            }
        }

        function tambahButirLkpd(tipe = 'uraian', preset = null) {
            const idx = lkpdItemCounter++;
            const container = document.getElementById('containerButirLkpd');
            const pertanyaanVal = preset?.pertanyaan ?? '';
            const bobotVal = preset?.bobot ?? 10;
            const kunciVal = preset?.kunci_jawaban ?? '';
            const opsi = preset?.opsi ?? {};

            let badge = '<span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 text-[10px] font-bold">Uraian</span>';
            let extraFields = `
                <input type="text" name="items[${idx}][kunci_jawaban]" value="${escapeHtml(kunciVal)}"
                    placeholder="Kunci / pedoman penilaian (opsional)..."
                    class="flat-input w-full px-2.5 py-1.5 text-[11px]">
            `;

            if (tipe === 'pilihan_ganda') {
                badge = '<span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[10px] font-bold">Pilihan Ganda</span>';
                extraFields = `
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="text" name="items[${idx}][opsi][A]" value="${escapeHtml(opsi.A ?? '')}" required placeholder="Opsi A" class="flat-input px-2 py-1 text-[11px]">
                        <input type="text" name="items[${idx}][opsi][B]" value="${escapeHtml(opsi.B ?? '')}" required placeholder="Opsi B" class="flat-input px-2 py-1 text-[11px]">
                        <input type="text" name="items[${idx}][opsi][C]" value="${escapeHtml(opsi.C ?? '')}" placeholder="Opsi C" class="flat-input px-2 py-1 text-[11px]">
                        <input type="text" name="items[${idx}][opsi][D]" value="${escapeHtml(opsi.D ?? '')}" placeholder="Opsi D" class="flat-input px-2 py-1 text-[11px]">
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-bold text-slate-600">Kunci:</span>
                        <select name="items[${idx}][kunci_jawaban]" class="flat-input px-2 py-1 text-[11px] font-bold">
                            <option value="A" ${kunciVal === 'A' ? 'selected' : ''}>A</option>
                            <option value="B" ${kunciVal === 'B' ? 'selected' : ''}>B</option>
                            <option value="C" ${kunciVal === 'C' ? 'selected' : ''}>C</option>
                            <option value="D" ${kunciVal === 'D' ? 'selected' : ''}>D</option>
                        </select>
                    </div>
                `;
            } else if (tipe === 'upload') {
                badge = '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[10px] font-bold">Unggah Foto/File</span>';
                extraFields = `
                    <p class="text-[10px] text-amber-700 bg-amber-50 border border-amber-200 rounded px-2 py-1">
                        <i class="fa-solid fa-camera mr-1"></i> Siswa mengunggah foto buku tulis atau hasil karya.
                    </p>
                `;
            }

            const html = `
                <div class="lkpd-butir-card p-3 rounded border border-slate-300 bg-slate-50 space-y-2">
                    <input type="hidden" name="items[${idx}][tipe]" value="${tipe}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="label-nomor-butir text-[11px] font-extrabold text-slate-800">Butir #1</span>
                            ${badge}
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-[10px] text-slate-500">Bobot:</span>
                            <input type="number" name="items[${idx}][bobot]" value="${bobotVal}" min="1" max="100"
                                class="flat-input w-12 px-1.5 py-0.5 text-[11px] font-bold text-center">
                            <button type="button" onclick="hapusButirLkpd(this)"
                                class="w-6 h-6 rounded bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-300 flex items-center justify-center text-[10px] cursor-pointer">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                    <textarea name="items[${idx}][pertanyaan]" rows="2" required
                        placeholder="Tulis pertanyaan atau instruksi aktivitas..."
                        class="flat-input w-full px-2.5 py-1.5 text-xs">${escapeHtml(pertanyaanVal)}</textarea>
                    ${extraFields}
                </div>
            `;

            container.insertAdjacentHTML('beforeend', html);
            updateNomorButir();
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (Array.isArray(initialLkpdItems) && initialLkpdItems.length > 0) {
                initialLkpdItems.forEach(item => tambahButirLkpd(item.tipe || 'uraian', item));
            }

            const selectKelas = document.getElementById('select_kelas');
            const selectMapel = document.getElementById('select_mapel');

            if (selectMapel) {
                selectMapel.addEventListener('change', filterMateriOptions);
            }
            if (selectKelas) {
                selectKelas.addEventListener('change', filterMateriOptions);
            }

            filterMateriOptions();
        });
    </script>
@endpush