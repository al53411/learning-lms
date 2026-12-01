@extends('layouts.guru')

@section('title', 'Soal Post-Test Materi')
@section('page_title', 'Soal Post-Test')

@section('content')
    <div class="space-y-6">
        <!-- Header -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200 text-[11px] font-bold uppercase tracking-wider mb-1.5">
                    <i class="fa-solid fa-circle-question"></i> Evaluasi Pemahaman Materi
                </span>
                <h1 class="text-xl font-extrabold text-slate-900">Kelola Soal Post-Test Guru</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Buat soal pilihan ganda per materi. Post-Test akan otomatis terbuka di halaman siswa setelah materi selesai dipelajari.
                </p>
            </div>
            @if ($editPostTest)
                <a href="{{ route('guru.posttest.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700">
                    <i class="fa-solid fa-plus"></i> Buat Post-Test Baru
                </a>
            @endif
        </div>

        <!-- Form Tambah / Edit Post-Test -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6">
            <h2 class="text-base font-extrabold text-slate-800 border-b border-slate-100 pb-3 mb-4">
                {{ $editPostTest ? 'Edit Post-Test: ' . $editPostTest->judul : 'Tambah Post-Test Baru' }}
            </h2>

            @if ($errors->any())
                <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs space-y-1">
                    <div class="font-bold">Periksa kembali isian Post-Test:</div>
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ $editPostTest ? route('guru.posttest.update', $editPostTest->id) : route('guru.posttest.store') }}"
                method="POST" class="space-y-5">
                @csrf
                @if ($editPostTest)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Materi Pembelajaran <span class="text-rose-500">*</span></label>
                        <select name="materi_id" required
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2 text-xs text-slate-800">
                            <option value="">-- Pilih Materi --</option>
                            @foreach ($daftarMateri as $m)
                                <option value="{{ $m->id }}"
                                    {{ (string) old('materi_id', $editPostTest->materi_id ?? '') === (string) $m->id ? 'selected' : '' }}>
                                    {{ $m->judul }} ({{ $m->mapel->nama_mapel ?? 'Mapel' }} - {{ $m->kelas->nama_kelas ?? 'Kelas' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Judul Post-Test <span class="text-rose-500">*</span></label>
                        <input type="text" name="judul" required
                            value="{{ old('judul', $editPostTest->judul ?? '') }}"
                            placeholder="Contoh: Post-Test Bab 1"
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2 text-xs text-slate-800">
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">KKM</label>
                            <input type="number" name="kkm" min="1" max="100"
                                value="{{ old('kkm', $editPostTest->kkm ?? 75) }}"
                                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Menit</label>
                            <input type="number" name="durasi" min="1" max="180"
                                value="{{ old('durasi', $editPostTest->durasi ?? 15) }}"
                                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Status</label>
                            <select name="status" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-2 py-2 text-xs">
                                <option value="aktif" {{ old('status', $editPostTest->status ?? 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                <option value="draft" {{ old('status', $editPostTest->status ?? '') === 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Daftar Butir Soal -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Daftar Butir Soal Pilihan Ganda</h3>
                        <button type="button" onclick="tambahSoalPostTest()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 text-xs font-bold transition cursor-pointer">
                            <i class="fa-solid fa-plus"></i> Tambah Soal
                        </button>
                    </div>

                    @php
                        $initialSoals = old('soal', $editPostTest->soal_list ?? [
                            ['pertanyaan' => '', 'opsi_a' => '', 'opsi_b' => '', 'opsi_c' => '', 'opsi_d' => '', 'kunci' => 'A', 'pembahasan' => ''],
                        ]);
                    @endphp

                    <div id="container-soal-posttest" class="space-y-4">
                        @foreach ($initialSoals as $i => $s)
                            <div class="soal-item p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="soal-nomor text-xs font-extrabold text-blue-700">Soal #{{ $i + 1 }}</span>
                                    <button type="button" onclick="hapusSoalPostTest(this)"
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">
                                        <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                                    </button>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pertanyaan <span class="text-rose-500">*</span></label>
                                    <textarea name="soal[{{ $i }}][pertanyaan]" rows="2" required
                                        placeholder="Tulis pertanyaan Post-Test..."
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">{{ $s['pertanyaan'] ?? '' }}</textarea>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Opsi A <span class="text-rose-500">*</span></label>
                                        <input type="text" name="soal[{{ $i }}][opsi_a]" required
                                            value="{{ $s['opsi_a'] ?? '' }}" placeholder="Pilihan A"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Opsi B <span class="text-rose-500">*</span></label>
                                        <input type="text" name="soal[{{ $i }}][opsi_b]" required
                                            value="{{ $s['opsi_b'] ?? '' }}" placeholder="Pilihan B"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Opsi C</label>
                                        <input type="text" name="soal[{{ $i }}][opsi_c]"
                                            value="{{ $s['opsi_c'] ?? '' }}" placeholder="Pilihan C (opsional)"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Opsi D</label>
                                        <input type="text" name="soal[{{ $i }}][opsi_d]"
                                            value="{{ $s['opsi_d'] ?? '' }}" placeholder="Pilihan D (opsional)"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Kunci Jawaban <span class="text-rose-500">*</span></label>
                                        <select name="soal[{{ $i }}][kunci]" required
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold">
                                            @foreach (['A', 'B', 'C', 'D'] as $opt)
                                                <option value="{{ $opt }}" {{ strtoupper($s['kunci'] ?? 'A') === $opt ? 'selected' : '' }}>
                                                    Kunci: {{ $opt }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Pembahasan Singkat (Opsional)</label>
                                        <input type="text" name="soal[{{ $i }}][pembahasan]"
                                            value="{{ $s['pembahasan'] ?? '' }}" placeholder="Penjelasan jawaban benar..."
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="submit"
                        class="px-5 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                        <i class="fa-solid fa-floppy-disk mr-1.5"></i>
                        {{ $editPostTest ? 'Perbarui Soal Post-Test' : 'Simpan Soal Post-Test' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Daftar Post-Test Tersedia -->
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-800">Daftar Post-Test Materi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px]">
                            <th class="px-5 py-3">Judul Post-Test</th>
                            <th class="px-5 py-3">Materi Terkait</th>
                            <th class="px-5 py-3 text-center">Jumlah Soal</th>
                            <th class="px-5 py-3 text-center">KKM</th>
                            <th class="px-5 py-3 text-center">Peserta</th>
                            <th class="px-5 py-3 text-center">Status</th>
                            <th class="px-5 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarPostTest as $pt)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-bold text-slate-800">{{ $pt->judul }}</td>
                                <td class="px-5 py-3.5 text-slate-600">
                                    {{ $pt->materi->judul ?? 'Materi #' . $pt->materi_id }}
                                </td>
                                <td class="px-5 py-3.5 text-center font-bold">{{ count($pt->soal_list) }}</td>
                                <td class="px-5 py-3.5 text-center">{{ $pt->kkm }}</td>
                                <td class="px-5 py-3.5 text-center">{{ $pt->jumlah_peserta }} Siswa</td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $pt->status === 'aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $pt->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('guru.posttest.index', ['edit' => $pt->id]) }}"
                                            class="px-2.5 py-1 rounded bg-amber-50 text-amber-700 hover:bg-amber-100 font-semibold">
                                            Edit
                                        </a>
                                        <form action="{{ route('guru.posttest.destroy', $pt->id) }}" method="POST"
                                            onsubmit="return confirm('Hapus Post-Test ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1 rounded bg-rose-50 text-rose-700 hover:bg-rose-100 font-semibold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-slate-400 italic">
                                    Belum ada soal Post-Test yang dibuat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function reindexSoalPostTest() {
        const items = document.querySelectorAll('#container-soal-posttest .soal-item');
        items.forEach((item, idx) => {
            const label = item.querySelector('.soal-nomor');
            if (label) label.textContent = 'Soal #' + (idx + 1);
            item.querySelectorAll('[name]').forEach(el => {
                el.name = el.name.replace(/soal\[\d+\]/, 'soal[' + idx + ']');
            });
        });
    }

    function tambahSoalPostTest() {
        const container = document.getElementById('container-soal-posttest');
        const idx = container.querySelectorAll('.soal-item').length;
        const html = `
            <div class="soal-item p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="soal-nomor text-xs font-extrabold text-blue-700">Soal #${idx + 1}</span>
                    <button type="button" onclick="hapusSoalPostTest(this)" class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">
                        <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                    </button>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pertanyaan <span class="text-rose-500">*</span></label>
                    <textarea name="soal[${idx}][pertanyaan]" rows="2" required placeholder="Tulis pertanyaan Post-Test..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Opsi A <span class="text-rose-500">*</span></label>
                        <input type="text" name="soal[${idx}][opsi_a]" required placeholder="Pilihan A" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Opsi B <span class="text-rose-500">*</span></label>
                        <input type="text" name="soal[${idx}][opsi_b]" required placeholder="Pilihan B" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Opsi C</label>
                        <input type="text" name="soal[${idx}][opsi_c]" placeholder="Pilihan C (opsional)" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Opsi D</label>
                        <input type="text" name="soal[${idx}][opsi_d]" placeholder="Pilihan D (opsional)" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Kunci Jawaban <span class="text-rose-500">*</span></label>
                        <select name="soal[${idx}][kunci]" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold">
                            <option value="A">Kunci: A</option>
                            <option value="B">Kunci: B</option>
                            <option value="C">Kunci: C</option>
                            <option value="D">Kunci: D</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Pembahasan Singkat (Opsional)</label>
                        <input type="text" name="soal[${idx}][pembahasan]" placeholder="Penjelasan jawaban benar..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                </div>
            </div>`;
        container.insertAdjacentHTML('beforeend', html);
    }

    function hapusSoalPostTest(btn) {
        const container = document.getElementById('container-soal-posttest');
        if (container.querySelectorAll('.soal-item').length <= 1) {
            alert('Minimal harus ada 1 soal.');
            return;
        }
        btn.closest('.soal-item').remove();
        reindexSoalPostTest();
    }
</script>
@endpush
