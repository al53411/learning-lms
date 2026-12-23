@extends($meta['layout'])

@section('title', 'Kelola Berita & Pengumuman')
@section('header', 'Berita & Pengumuman Siswa')

@section('content')
    @php
        $currentUser = Auth::user();
        $isSuperUser = in_array(strtolower(trim($currentUser->role ?? '')), ['superadmin', 'super_admin'], true);
        $userSekolahId = $currentUser->sekolah_id ?? null;
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Berita, Ucapan &amp; Pengumuman</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                @if ($isSuperUser)
                    Kelola berita global di halaman login siswa serta ucapan khusus lembaga.
                @else
                    Kelola berita &amp; ucapan lembaga Anda yang tampil sebagai popup setelah siswa login.
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if ($isSuperUser && Route::has('siswa.login'))
                <a href="{{ route('siswa.login') }}" target="_blank" rel="noopener"
                    class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-lg transition">
                    <i class="fa-solid fa-arrow-up-right-from-square text-slate-500"></i>
                    <span>Lihat Login Siswa</span>
                </a>
            @endif
            <button type="button" onclick="openBeritaFormModal()"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Berita</span>
            </button>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="flat-card p-3.5 mb-4">
        <form method="GET" action="{{ route($meta['routePrefix'] . '.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-3">
                <select name="kategori" onchange="this.form.submit()" class="flat-input w-full px-3 py-2">
                    <option value="">-- Semua Kategori --</option>
                    <option value="Pengumuman" @selected(request('kategori') === 'Pengumuman')>Pengumuman</option>
                    <option value="Jadwal" @selected(request('kategori') === 'Jadwal')>Jadwal</option>
                    <option value="Tips" @selected(request('kategori') === 'Tips')>Tips</option>
                    <option value="Ucapan" @selected(request('kategori') === 'Ucapan')>Ucapan</option>
                    <option value="Ramadhan" @selected(request('kategori') === 'Ramadhan')>Ramadhan</option>
                </select>
            </div>
            <div class="sm:col-span-7">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul atau isi berita..."
                    class="flat-input w-full px-3 py-2">
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-md cursor-pointer">
                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Cari
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Berita -->
    <div class="flat-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase text-slate-500">
                        <th class="px-4 py-3 w-12 text-center">No</th>
                        <th class="px-4 py-3 w-24 text-center">Gambar</th>
                        <th class="px-4 py-3">Judul &amp; Ringkasan</th>
                        <th class="px-4 py-3 w-32 text-center">Kategori</th>
                        <th class="px-4 py-3 w-28 text-center">Status</th>
                        <th class="px-4 py-3 w-32">Tanggal</th>
                        <th class="px-4 py-3 w-32 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm bg-white">
                    @forelse ($beritas as $berita)
                        @php
                            $bisaKelola = $isSuperUser || (
                                !is_null($berita->sekolah_id) &&
                                !is_null($userSekolahId) &&
                                (int) $berita->sekolah_id === (int) $userSekolahId
                            );
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-4 py-3 text-center text-slate-500">
                                {{ ($beritas->currentPage() - 1) * $beritas->perPage() + $loop->iteration }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($berita->gambar_url)
                                    <img src="{{ $berita->gambar_url }}" alt="{{ $berita->judul }}"
                                        class="w-16 h-11 object-cover rounded-md border border-slate-200 mx-auto">
                                @else
                                    <div class="w-16 h-11 rounded-md bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-300 mx-auto">
                                        <i class="fa-regular fa-image"></i>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 flex flex-wrap items-center gap-1.5">
                                    <span>{{ $berita->judul }}</span>
                                    @if (is_null($berita->sekolah_id))
                                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                            Global
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5 line-clamp-1">{{ $berita->ringkasan_pendek }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded border text-[10px] font-bold uppercase {{ $berita->badge_color }}">
                                    {{ $berita->kategori }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($berita->is_published)
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">Tayang</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-200 text-[11px] font-bold">Draft</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ optional($berita->tanggal_publish ?? $berita->created_at)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($bisaKelola)
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button"
                                            onclick='editBerita(@json($berita), "{{ route($meta['routePrefix'] . '.update', $berita->id) }}", @json($berita->gambar_url))'
                                            class="px-2.5 py-1 bg-amber-50 border border-amber-300 text-amber-700 rounded text-xs font-semibold hover:bg-amber-100 cursor-pointer">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form action="{{ route($meta['routePrefix'] . '.destroy', $berita->id) }}" method="POST"
                                            onsubmit="return confirm('Hapus berita ini?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1 bg-rose-50 border border-rose-300 text-rose-700 rounded text-xs font-semibold hover:bg-rose-100 cursor-pointer">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 border border-slate-200 text-[10px] font-bold">
                                        Global
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-10 text-center text-slate-400">
                                <i class="fa-solid fa-newspaper text-3xl mb-2 block"></i>
                                Belum ada berita. Klik <b>Tambah Berita</b> untuk membuat pengumuman pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($beritas->hasPages())
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
                {{ $beritas->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tambah / Edit Berita -->
    <div id="modalFormBerita" class="hidden fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-sm items-center justify-center p-4">
        <div class="bg-white w-full max-w-xl max-h-[92vh] overflow-y-auto rounded-xl border border-slate-300 shadow-2xl">
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between sticky top-0 z-10">
                <h3 id="modalFormBeritaTitle" class="text-sm font-bold">Tambah Berita Baru</h3>
                <button type="button" onclick="closeBeritaFormModal()" class="text-slate-400 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formBerita" action="{{ route($meta['routePrefix'] . '.store') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                <input type="hidden" name="_method" id="formBeritaMethod" value="POST">

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Judul Berita / Ucapan *</label>
                    <input type="text" name="judul" id="beritaJudul" required class="flat-input w-full px-3 py-2"
                        placeholder="Contoh: Marhaban Ya Ramadhan / Jadwal Pesantren Kilat">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kategori *</label>
                        <select name="kategori" id="beritaKategori" class="flat-input w-full px-3 py-2">
                            <option value="Pengumuman">Pengumuman</option>
                            <option value="Jadwal">Jadwal</option>
                            <option value="Tips">Tips</option>
                            <option value="Ucapan">Ucapan</option>
                            <option value="Ramadhan">Ramadhan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Penulis</label>
                        <input type="text" name="penulis" id="beritaPenulis" class="flat-input w-full px-3 py-2"
                            value="{{ $currentUser->name ?? 'Admin Sekolah' }}">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Gambar / Poster Ucapan (Opsional, Max 2MB)</label>
                    <input type="file" name="gambar" id="beritaGambar" accept="image/*"
                        class="flat-input w-full px-3 py-2 text-xs">
                    <div id="previewGambarWrapper" class="hidden mt-2">
                        <img id="previewGambarImg" src="" alt="Preview Gambar"
                            class="max-h-40 rounded-lg border border-slate-200 object-cover">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Ringkasan Singkat (Opsional)</label>
                    <textarea name="ringkasan" id="beritaRingkasan" rows="2" class="flat-input w-full px-3 py-2"
                        placeholder="Jika dikosongkan, akan diambil otomatis dari isi berita."></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Isi Lengkap Berita *</label>
                    <textarea name="isi" id="beritaIsi" rows="5" required class="flat-input w-full px-3 py-2"
                        placeholder="Tulis pengumuman, ucapan, atau rincian kegiatan bulan Ramadhan..."></textarea>
                </div>

                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_published" id="beritaPublished" value="1" checked
                        class="w-4 h-4 rounded text-blue-600">
                    <span>
                        @if ($isSuperUser)
                            Tayangkan langsung di halaman login siswa
                        @else
                            Tayangkan langsung sebagai popup setelah siswa login
                        @endif
                    </span>
                </label>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button type="button" onclick="closeBeritaFormModal()"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg cursor-pointer">
                        <i class="fa-solid fa-save mr-1"></i> Simpan Berita
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const modalFormBerita = document.getElementById('modalFormBerita');
        const storeUrl = "{{ route($meta['routePrefix'] . '.store') }}";
        const inputGambar = document.getElementById('beritaGambar');
        const previewWrapper = document.getElementById('previewGambarWrapper');
        const previewImg = document.getElementById('previewGambarImg');

        inputGambar?.addEventListener('change', function () {
            const file = this.files?.[0];
            if (file) {
                previewImg.src = URL.createObjectURL(file);
                previewWrapper.classList.remove('hidden');
            } else {
                previewImg.src = '';
                previewWrapper.classList.add('hidden');
            }
        });

        function openBeritaFormModal() {
            document.getElementById('modalFormBeritaTitle').textContent = 'Tambah Berita Baru';
            document.getElementById('formBerita').action = storeUrl;
            document.getElementById('formBeritaMethod').value = 'POST';
            document.getElementById('beritaJudul').value = '';
            document.getElementById('beritaKategori').value = 'Pengumuman';
            document.getElementById('beritaPenulis').value = @json($currentUser->name ?? 'Admin Sekolah');
            document.getElementById('beritaRingkasan').value = '';
            document.getElementById('beritaIsi').value = '';
            document.getElementById('beritaPublished').checked = true;
            if (inputGambar) inputGambar.value = '';
            previewImg.src = '';
            previewWrapper.classList.add('hidden');

            modalFormBerita.classList.remove('hidden');
            modalFormBerita.classList.add('flex');
        }

        function editBerita(item, updateUrl, gambarUrl = null) {
            document.getElementById('modalFormBeritaTitle').textContent = 'Edit Berita';
            document.getElementById('formBerita').action = updateUrl;
            document.getElementById('formBeritaMethod').value = 'PUT';
            document.getElementById('beritaJudul').value = item.judul || '';
            document.getElementById('beritaKategori').value = item.kategori || 'Pengumuman';
            document.getElementById('beritaPenulis').value = item.penulis || '';
            document.getElementById('beritaRingkasan').value = item.ringkasan || '';
            document.getElementById('beritaIsi').value = item.isi || '';
            document.getElementById('beritaPublished').checked = !!item.is_published;
            if (inputGambar) inputGambar.value = '';

            if (gambarUrl) {
                previewImg.src = gambarUrl;
                previewWrapper.classList.remove('hidden');
            } else {
                previewImg.src = '';
                previewWrapper.classList.add('hidden');
            }

            modalFormBerita.classList.remove('hidden');
            modalFormBerita.classList.add('flex');
        }

        function closeBeritaFormModal() {
            modalFormBerita.classList.add('hidden');
            modalFormBerita.classList.remove('flex');
        }

        modalFormBerita?.addEventListener('click', function (e) {
            if (e.target === modalFormBerita) closeBeritaFormModal();
        });
    </script>
@endpush