@extends('layouts.superadmin')

@section('title', 'Settings Tahun Pelajaran')
@section('header', 'Settings Tahun Pelajaran')

@section('content')
    <div class="space-y-5">
        @if (session('success'))
            <div class="bg-emerald-50 border border-emerald-300 text-emerald-800 px-4 py-3 rounded-md text-sm flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-300 text-rose-800 px-4 py-3 rounded-md text-sm">
                <div class="font-semibold mb-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Terjadi kesalahan:</div>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header & Ringkasan -->
        <div class="flat-card p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-calendar-check text-blue-600"></i>
                        <span>Settings Tahun Pelajaran</span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Kelola tahun pelajaran dan semester aktif untuk setiap unit sekolah.
                    </p>
                </div>
                <button type="button" onclick="openModalTambah()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-md transition cursor-pointer shrink-0">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Tahun Pelajaran</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4 pt-4 border-t border-slate-200">
                <div class="bg-slate-100 border border-slate-200 rounded-md p-3 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 uppercase">Total Tahun Pelajaran</p>
                        <p class="text-xl font-bold text-slate-800 mt-0.5">{{ $ringkasan['total'] }}</p>
                    </div>
                    <i class="fa-solid fa-layer-group text-2xl text-blue-500/70"></i>
                </div>
                <div class="bg-emerald-50 border border-emerald-200 rounded-md p-3 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold text-emerald-700 uppercase">Status Aktif</p>
                        <p class="text-xl font-bold text-emerald-800 mt-0.5">{{ $ringkasan['aktif'] }}</p>
                    </div>
                    <i class="fa-solid fa-circle-check text-2xl text-emerald-500/70"></i>
                </div>
                <div class="bg-slate-100 border border-slate-200 rounded-md p-3 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500 uppercase">Unit Sekolah</p>
                        <p class="text-xl font-bold text-slate-800 mt-0.5">{{ $ringkasan['sekolah'] }}</p>
                    </div>
                    <i class="fa-solid fa-school text-2xl text-indigo-500/70"></i>
                </div>
            </div>
        </div>

        <!-- Filter -->
        <div class="flat-card p-4">
            <form method="GET" action="{{ route('superadmin.tahun-pelajaran.index') }}"
                class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Unit Sekolah</label>
                    <select name="sekolah_id" class="flat-input w-full px-3 py-2">
                        <option value="">Semua Sekolah</option>
                        @foreach ($daftarSekolah as $sekolah)
                            <option value="{{ $sekolah->id }}" {{ request('sekolah_id') == $sekolah->id ? 'selected' : '' }}>
                                {{ $sekolah->nama_sekolah }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Semester</label>
                    <select name="semester" class="flat-input w-full px-3 py-2">
                        <option value="">Semua Semester</option>
                        <option value="Ganjil" {{ request('semester') === 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                        <option value="Genap" {{ request('semester') === 'Genap' ? 'selected' : '' }}>Genap</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Tahun</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Contoh: 2026/2027"
                        class="flat-input w-full px-3 py-2">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="flex-1 px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-md transition cursor-pointer">
                        <i class="fa-solid fa-filter mr-1"></i> Filter
                    </button>
                    <a href="{{ route('superadmin.tahun-pelajaran.index') }}"
                        class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold rounded-md transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Tabel Data -->
        <div class="flat-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-200/80 border-b border-slate-300 text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                            <th class="px-4 py-3 w-12 text-center">No</th>
                            <th class="px-4 py-3">Unit Sekolah</th>
                            <th class="px-4 py-3">Tahun Pelajaran</th>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-sm">
                        @forelse ($tahunPelajarans as $index => $item)
                            <tr class="hover:bg-slate-100/80 transition">
                                <td class="px-4 py-3 text-center text-xs text-slate-500 font-medium">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-800">
                                    {{ $item->sekolah->nama_sekolah ?? '-' }}
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-700">
                                    {{ $item->tahun }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->semester === 'Ganjil' ? 'bg-sky-100 text-sky-800' : 'bg-indigo-100 text-indigo-800' }}">
                                        {{ $item->semester }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($item->is_aktif)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            <i class="fa-solid fa-circle-check text-[10px]"></i> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-600">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if (!$item->is_aktif)
                                            <form method="POST" action="{{ route('superadmin.tahun-pelajaran.set-aktif', $item->id) }}" class="inline">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit"
                                                    class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded transition cursor-pointer"
                                                    title="Jadikan Aktif">
                                                    <i class="fa-solid fa-check mr-1"></i> Aktifkan
                                                </button>
                                            </form>
                                        @endif

                                        <button type="button"
                                            onclick="openModalEdit({{ $item->id }}, {{ $item->sekolah_id }}, '{{ addslashes($item->tahun) }}', '{{ $item->semester }}')"
                                            class="px-2.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold rounded transition cursor-pointer"
                                            title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>

                                        <form method="POST" action="{{ route('superadmin.tahun-pelajaran.destroy', $item->id) }}"
                                            onsubmit="return confirmHapus(event, this)" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded transition cursor-pointer"
                                                title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500 text-sm">
                                    <i class="fa-solid fa-calendar-xmark text-3xl text-slate-300 mb-2 block"></i>
                                    Belum ada data tahun pelajaran.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div id="modalTambah" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-md border border-slate-300 w-full max-w-md shadow-xl overflow-hidden">
            <div class="bg-blue-600 px-4 py-3 flex items-center justify-between text-white">
                <h3 class="text-sm font-bold"><i class="fa-solid fa-plus-circle mr-1.5"></i> Tambah Tahun Pelajaran</h3>
                <button type="button" onclick="closeModal('modalTambah')" class="text-blue-100 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('superadmin.tahun-pelajaran.store') }}" class="p-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Unit Sekolah <span class="text-rose-500">*</span></label>
                    <select name="sekolah_id" required class="flat-input w-full px-3 py-2">
                        <option value="">-- Pilih Sekolah --</option>
                        @foreach ($daftarSekolah as $sekolah)
                            <option value="{{ $sekolah->id }}">{{ $sekolah->nama_sekolah }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Pelajaran <span class="text-rose-500">*</span></label>
                    <input type="text" name="tahun" required placeholder="Contoh: 2026/2027"
                        class="flat-input w-full px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Semester <span class="text-rose-500">*</span></label>
                    <select name="semester" required class="flat-input w-full px-3 py-2">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" id="tambah_is_aktif" name="is_aktif" value="1"
                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <label for="tambah_is_aktif" class="text-xs font-medium text-slate-700">
                        Langsung jadikan tahun pelajaran aktif untuk sekolah ini
                    </label>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button type="button" onclick="closeModal('modalTambah')"
                        class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold rounded cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded cursor-pointer">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div id="modalEdit" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-md border border-slate-300 w-full max-w-md shadow-xl overflow-hidden">
            <div class="bg-amber-500 px-4 py-3 flex items-center justify-between text-white">
                <h3 class="text-sm font-bold"><i class="fa-solid fa-pen-to-square mr-1.5"></i> Edit Tahun Pelajaran</h3>
                <button type="button" onclick="closeModal('modalEdit')" class="text-amber-100 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form id="formEdit" method="POST" action="" class="p-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Unit Sekolah <span class="text-rose-500">*</span></label>
                    <select id="edit_sekolah_id" name="sekolah_id" required class="flat-input w-full px-3 py-2">
                        @foreach ($daftarSekolah as $sekolah)
                            <option value="{{ $sekolah->id }}">{{ $sekolah->nama_sekolah }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Pelajaran <span class="text-rose-500">*</span></label>
                    <input type="text" id="edit_tahun" name="tahun" required class="flat-input w-full px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Semester <span class="text-rose-500">*</span></label>
                    <select id="edit_semester" name="semester" required class="flat-input w-full px-3 py-2">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button type="button" onclick="closeModal('modalEdit')"
                        class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold rounded cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold rounded cursor-pointer">
                        Perbarui
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function openModalTambah() {
            const modal = document.getElementById('modalTambah');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function openModalEdit(id, sekolahId, tahun, semester) {
            const form = document.getElementById('formEdit');
            form.action = "{{ url('superadmin/tahun-pelajaran') }}/" + id;
            document.getElementById('edit_sekolah_id').value = sekolahId;
            document.getElementById('edit_tahun').value = tahun;
            document.getElementById('edit_semester').value = semester;

            const modal = document.getElementById('modalEdit');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function confirmHapus(e, form) {
            e.preventDefault();
            Swal.fire({
                title: 'Hapus Tahun Pelajaran?',
                text: 'Data tahun pelajaran ini akan dihapus permanen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
            return false;
        }
    </script>
@endpush
