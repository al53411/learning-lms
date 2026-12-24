<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $postTest->judul ?? 'Post-Test Materi' }} — Portal E-Learning</title>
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
@endphp

<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased pb-24">

    <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3 sticky top-0 z-30">
        <div class="max-w-4xl mx-auto flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('siswa.modul.show', $materi->id) }}"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span>Kembali ke Modul</span>
                </a>
                <span class="text-xs sm:text-sm font-extrabold text-slate-800 truncate">{{ $postTest->judul }}</span>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="bukaPopupPanduan()"
                    class="px-3 py-1.5 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-xl transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-circle-question"></i>
                    <span class="hidden sm:inline">Cara Mengerjakan</span>
                </button>
                <div class="flex items-center gap-2 text-xs bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl">
                    <i class="fa-solid fa-user-graduate text-blue-600"></i>
                    <span class="font-bold text-slate-800">{{ $namaSiswa }}</span>
                    <span class="hidden sm:inline text-slate-400">({{ $namaKelas }})</span>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">

        @if (session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Header Post-Test -->
        <section class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200 text-[11px] font-bold uppercase tracking-wider">
                    <i class="fa-solid fa-circle-question"></i> Post-Test Pemahaman Materi
                </span>
                <h1 class="text-xl font-extrabold text-slate-900">{{ $postTest->judul }}</h1>
                <p class="text-xs text-slate-500">
                    Materi: <b>{{ $materi->judul }}</b> • {{ count($soalList) }} Soal • KKM: <b>{{ $postTest->kkm }}</b>
                </p>
            </div>

            @if ($hasil)
                <div class="px-5 py-3 rounded-2xl border {{ $hasil->lulus ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800' }} text-center shrink-0">
                    <span class="block text-[10px] font-bold uppercase tracking-wider">Skor Anda</span>
                    <span class="text-2xl font-black">{{ number_format((float) $hasil->nilai, 0) }}</span>
                    <span class="block text-[11px] font-bold">{{ $hasil->lulus ? 'TUNTAS KKM' : 'PERLU REMEDIAL' }}</span>
                </div>
            @endif
        </section>

        <!-- Form Soal Post-Test -->
        <form action="{{ route('siswa.posttest.submit', $materi->id) }}" method="POST" class="space-y-4">
            @csrf

            @foreach ($soalList as $idx => $soal)
                @php
                    $kunci = strtoupper((string) ($soal['kunci'] ?? ''));
                    $jawabUser = strtoupper((string) ($jawabanSebelumnya[$idx] ?? ''));
                    $opsiMap = array_filter([
                        'A' => $soal['opsi_a'] ?? '',
                        'B' => $soal['opsi_b'] ?? '',
                        'C' => $soal['opsi_c'] ?? '',
                        'D' => $soal['opsi_d'] ?? '',
                    ], fn($v) => trim((string) $v) !== '');
                @endphp

                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-start gap-3">
                        <span class="w-7 h-7 rounded-lg bg-blue-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                            {{ $idx + 1 }}
                        </span>
                        <div class="text-sm font-semibold text-slate-800 leading-relaxed">
                            {!! nl2br(e($soal['pertanyaan'] ?? '')) !!}
                        </div>
                    </div>

                    <div class="space-y-2 pl-10">
                        @foreach ($opsiMap as $optKey => $optText)
                            <label class="flex items-center gap-3 p-3 rounded-xl border text-xs cursor-pointer transition {{ $jawabUser === $optKey ? 'border-blue-500 bg-blue-50/60 font-semibold text-blue-900' : 'border-slate-200 hover:border-blue-300 bg-slate-50/40' }}">
                                <input type="radio" name="jawaban[{{ $idx }}]" value="{{ $optKey }}"
                                    {{ $jawabUser === $optKey ? 'checked' : '' }} required
                                    class="text-blue-600 focus:ring-blue-500">
                                <span><b>{{ $optKey }}.</b> {{ $optText }}</span>
                            </label>
                        @endforeach
                    </div>

                    @if ($hasil)
                        <div class="pl-10 pt-2">
                            @if ($jawabUser === $kunci)
                                <p class="text-[11px] font-bold text-emerald-700">
                                    <i class="fa-solid fa-circle-check mr-1"></i> Jawaban Anda Benar ({{ $kunci }})
                                </p>
                            @else
                                <p class="text-[11px] font-bold text-rose-700">
                                    <i class="fa-solid fa-circle-xmark mr-1"></i> Jawaban Anda: {{ $jawabUser ?: '-' }} • Kunci Benar: {{ $kunci }}
                                </p>
                            @endif
                            @if (!empty($soal['pembahasan']))
                                <p class="text-[11px] text-slate-600 mt-1 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                                    <b>Pembahasan:</b> {{ $soal['pembahasan'] }}
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="flex items-center justify-between pt-2">
                <a href="{{ route('siswa.modul.show', $materi->id) }}"
                    class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-xs font-bold text-slate-700">
                    Kembali ke Modul
                </a>
                <button type="submit"
                    class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    <i class="fa-solid fa-paper-plane mr-1.5"></i>
                    {{ $hasil ? 'Kirim Ulang Jawaban Post-Test' : 'Kirim Jawaban Post-Test' }}
                </button>
            </div>
        </form>

    </main>

    @include('partials.siswa-panduan-modal', [
        'guideKey'   => 'posttest',
        'guideTitle' => 'Cara Mengerjakan Post-Test Materi',
        'guideSteps' => [
            ['icon' => 'fa-list-ol', 'title' => '1. Baca Setiap Pertanyaan Dengan Teliti', 'desc' => 'Pilih satu jawaban yang paling tepat (A, B, C, atau D) pada setiap nomor soal Post-Test.'],
            ['icon' => 'fa-paper-plane', 'title' => '2. Kirim Jawaban Post-Test', 'desc' => 'Setelah semua soal terjawab, klik tombol "Kirim Jawaban Post-Test" di bagian bawah halaman.'],
            ['icon' => 'fa-square-poll-vertical', 'title' => '3. Lihat Skor & Pembahasan Otomatis', 'desc' => 'Nilai dan status ketuntasan KKM beserta pembahasan jawaban akan langsung tampil setelah dikirim.'],
        ],
    ])

    @include('layouts.siswa-navbar')
</body>

</html>
