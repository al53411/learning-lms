@php
    $panduanKey   = $guideKey ?? 'umum';
    $panduanTitle = $guideTitle ?? 'Panduan Cara Mengerjakan';
    $panduanSteps = $guideSteps ?? [
        ['icon' => 'fa-book-open', 'title' => 'Pelajari Materi', 'desc' => 'Baca materi atau tonton video pembelajaran secara berurutan hingga selesai.'],
        ['icon' => 'fa-check-double', 'title' => 'Konfirmasi Selesai', 'desc' => 'Klik tombol selesai pada modul agar tugas dan Post-Test berikutnya terbuka.'],
        ['icon' => 'fa-paper-plane', 'title' => 'Kumpulkan Tugas', 'desc' => 'Kerjakan LKPD/tugas dan unggah file hasil belajar (otomatis dikompres sistem).'],
    ];
@endphp

<!-- POPUP PANDUAN CARA MENGERJAKAN (OTOMATIS PERTAMA KALI & BISA DIKLIK DI MENU) -->
<div id="modalPanduanSiswa"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
    role="dialog" aria-modal="true" aria-labelledby="judulPanduanSiswa">
    <div class="bg-white w-full max-w-lg rounded-2xl border border-slate-200 shadow-2xl overflow-hidden animate-fade-in">
        <!-- Header Modal -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-6 py-4 text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-circle-question text-lg"></i>
                </div>
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-blue-100">Panduan Siswa</span>
                    <h3 id="judulPanduanSiswa" class="text-sm sm:text-base font-extrabold leading-tight">
                        {{ $panduanTitle }}
                    </h3>
                </div>
            </div>
            <button type="button" onclick="tutupPopupPanduan()"
                class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition cursor-pointer"
                aria-label="Tutup panduan">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Daftar Langkah -->
        <div class="p-6 space-y-3.5 max-h-[65vh] overflow-y-auto">
            @foreach ($panduanSteps as $index => $step)
                <div class="flex items-start gap-3.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                    <div class="w-8 h-8 rounded-lg bg-blue-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">
                        {{ $index + 1 }}
                    </div>
                    <div class="space-y-0.5">
                        <h4 class="text-xs sm:text-sm font-extrabold text-slate-800 flex items-center gap-1.5">
                            <i class="fa-solid {{ $step['icon'] ?? 'fa-circle-info' }} text-blue-600 text-xs"></i>
                            <span>{{ $step['title'] }}</span>
                        </h4>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $step['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Footer Modal -->
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                <input type="checkbox" id="chkJanganTampilkanPanduan" checked
                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Jangan tampilkan otomatis lagi</span>
            </label>

            <button type="button" onclick="tutupPopupPanduan()"
                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                <i class="fa-solid fa-check mr-1.5"></i> Saya Mengerti
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const storageKey = 'lms_panduan_seen_' + @json($panduanKey);
        const modal = document.getElementById('modalPanduanSiswa');

        window.bukaPopupPanduan = function () {
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.tutupPopupPanduan = function () {
            if (!modal) return;
            const chk = document.getElementById('chkJanganTampilkanPanduan');
            if (chk && chk.checked) {
                try {
                    localStorage.setItem(storageKey, '1');
                } catch (e) {}
            }
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    window.tutupPopupPanduan();
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (window.__suppressPanduanAutoOpen) return;
            try {
                if (!localStorage.getItem(storageKey)) {
                    window.bukaPopupPanduan();
                }
            } catch (e) {
                window.bukaPopupPanduan();
            }
        });
    })();
</script>
