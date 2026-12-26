@extends('layouts.superadmin')

@section('title', 'Data Kepala Sekolah')
@section('page_title', 'Data Kepala Sekolah')

@section('content')
<div class="space-y-5">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Data Kepala Sekolah</h1>
            <p class="text-slate-500 text-sm mt-0.5">Kelola akun Kepala Sekolah (Admin Sekolah) di seluruh unit sekolah.</p>
        </div>
        <a href="{{ route('superadmin.kepsek.create') }}"
           class="inline-flex items-center justify-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg transition shadow-sm shrink-0">
            <i class="fa-solid fa-user-plus mr-2"></i> Tambah Kepala Sekolah
        </a>
    </div>

    <!-- Notifikasi Sukses / Error -->
    @if(session('success'))
    <div id="alertSuccess" class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base shrink-0"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
        <button type="button" onclick="document.getElementById('alertSuccess').remove()" class="text-emerald-500 hover:text-emerald-700">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div id="alertError" class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-base shrink-0"></i>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
        <button type="button" onclick="document.getElementById('alertError').remove()" class="text-rose-500 hover:text-rose-700">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm">
        <div class="flex items-center gap-2 font-semibold mb-1">
            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
            <span>Terjadi kesalahan input:</span>
        </div>
        <ul class="list-disc list-inside space-y-0.5 pl-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Card Utama: Filter + Tabel (Hanya isi tabel yang scroll) -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
        <!-- Toolbar Filter Pencarian (Diam) -->
        <div class="p-4 border-b border-slate-100 bg-slate-50/60 shrink-0">
            <form method="GET" action="{{ url()->current() }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <div class="relative flex-1 max-w-md">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama, sekolah, email, atau NIP..."
                           class="w-full pl-10 pr-4 py-2 text-sm bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 transition">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 sm:flex-none px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-lg transition inline-flex items-center justify-center">
                        <i class="fa-solid fa-magnifying-glass mr-1.5 text-xs"></i> Cari
                    </button>
                    @if(request('search'))
                    <a href="{{ url()->current() }}"
                       class="flex-1 sm:flex-none px-3.5 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-sm font-medium rounded-lg transition inline-flex items-center justify-center">
                        <i class="fa-solid fa-rotate-left mr-1.5 text-xs"></i> Reset
                    </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Data (Sticky Header + Vertical Scroll) -->
        <div class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-300px)]">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="sticky top-0 z-10 bg-slate-50 text-slate-600 uppercase text-[11px] font-bold tracking-wider border-b border-slate-200 shadow-sm">
                    <tr>
                        <th class="px-5 py-3.5 w-14 text-center bg-slate-50">No</th>
                        <th class="px-5 py-3.5 bg-slate-50">Kepala Sekolah</th>
                        <th class="px-5 py-3.5 bg-slate-50">Unit Sekolah</th>
                        <th class="px-5 py-3.5 bg-slate-50">Username / Email</th>
                        <th class="px-5 py-3.5 text-center w-32 bg-slate-50">Keamanan</th>
                        <th class="px-5 py-3.5 text-center w-56 bg-slate-50">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kepseks as $index => $item)
                    <tr class="hover:bg-slate-50/90 transition">
                        <td class="px-5 py-3.5 text-center font-medium text-slate-400">
                            {{ method_exists($kepseks, 'firstItem') ? $kepseks->firstItem() + $index : $index + 1 }}
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-800 leading-snug">{{ $item->name }}</div>
                            <div class="text-xs text-slate-400 font-mono mt-0.5">
                                NIP: {{ $item->nip ?? '-' }}
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                <i class="fa-solid fa-school mr-1.5 text-[10px]"></i>
                                {{ $item->sekolah->nama_sekolah ?? '-' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs sm:text-sm text-slate-700">
                            {{ $item->email }}
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 text-slate-600">
                                <i class="fa-solid fa-shield-halved text-[10px] mr-1.5 text-slate-500"></i> Terenkripsi
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1.5">
                                <!-- Tombol Edit (Modal) -->
                                <button type="button"
                                        title="Edit Data"
                                        onclick="bukaModalEdit(
                                            '{{ $item->id }}',
                                            '{{ addslashes($item->name) }}',
                                            '{{ $item->sekolah_id }}',
                                            '{{ addslashes($item->email) }}',
                                            '{{ addslashes($item->nip ?? '') }}'
                                        )"
                                        class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 hover:border-blue-600 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                    <span class="hidden lg:inline">Edit</span>
                                </button>

                                <!-- Tombol Ganti Password (Modal) -->
                                <button type="button"
                                        title="Ganti Password"
                                        onclick="bukaModalPassword(
                                            '{{ $item->id }}',
                                            '{{ addslashes($item->name) }}',
                                            '{{ $item->sekolah_id }}',
                                            '{{ addslashes($item->email) }}',
                                            '{{ addslashes($item->nip ?? '') }}'
                                        )"
                                        class="px-2.5 py-1.5 bg-amber-50 hover:bg-amber-500 text-amber-700 hover:text-white border border-amber-200 hover:border-amber-500 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1">
                                    <i class="fa-solid fa-key"></i>
                                    <span class="hidden lg:inline">Password</span>
                                </button>

                                <!-- Tombol Hapus -->
                                <form action="{{ route('superadmin.users.destroy', $item->id) }}"
                                      method="POST"
                                      class="inline-block"
                                      onsubmit="return confirm('Yakin ingin menghapus akun {{ addslashes($item->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="Hapus Akun"
                                            class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 hover:border-rose-600 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1">
                                        <i class="fa-solid fa-trash"></i>
                                        <span class="hidden lg:inline">Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                            <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-slate-100 flex items-center justify-center">
                                <i class="fa-solid fa-user-slash text-2xl text-slate-400"></i>
                            </div>
                            @if(request('search'))
                                <p class="text-sm font-medium text-slate-600">Data tidak ditemukan</p>
                                <p class="text-xs text-slate-400 mt-1">Tidak ada hasil untuk kata kunci "<strong>{{ request('search') }}</strong>".</p>
                            @else
                                <p class="text-sm font-medium text-slate-600">Belum ada data kepala sekolah</p>
                                <p class="text-xs text-slate-400 mt-1">Klik tombol Tambah Kepala Sekolah untuk menambahkan akun baru.</p>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination (Diam di bawah) -->
        @if(method_exists($kepseks, 'links') && $kepseks->hasPages())
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/60 shrink-0">
            {{ $kepseks->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Modal Edit Data Kepala Sekolah -->
<div id="modalEditUser"
     onclick="if(event.target === this) tutupModalEdit()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden border border-slate-200">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 inline-flex items-center justify-center text-sm">
                    <i class="fa-solid fa-pen-to-square"></i>
                </span>
                Edit Data Kepala Sekolah
            </h3>
            <button type="button" onclick="tutupModalEdit()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 transition flex items-center justify-center">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="formEditUser" method="POST" action="">
            @csrf
            @method('PUT')

            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Unit Sekolah</label>
                    <select name="sekolah_id" id="edit_sekolah_id" required
                            class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 bg-white">
                        <option value="">-- Pilih Sekolah --</option>
                        @foreach($sekolahs ?? [] as $sekolah)
                            <option value="{{ $sekolah->id }}">{{ $sekolah->nama_sekolah }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" id="edit_name" required
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">NIP (Opsional)</label>
                        <input type="text" name="nip" id="edit_nip"
                               class="w-full px-3.5 py-2.5 text-sm font-mono border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Username / Email</label>
                        <input type="email" name="email" id="edit_email" required
                               class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500">
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                <button type="button"
                        onclick="tutupModalEdit()"
                        class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-sm font-medium rounded-lg transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ganti Password -->
<div id="modalGantiPassword"
     onclick="if(event.target === this) tutupModalPassword()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden border border-slate-200">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/60">
            <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 inline-flex items-center justify-center text-sm">
                    <i class="fa-solid fa-key"></i>
                </span>
                Ganti Password
            </h3>
            <button type="button" onclick="tutupModalPassword()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 transition flex items-center justify-center">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="formGantiPassword" method="POST" action="">
            @csrf
            @method('PUT')

            <!-- Hidden fields agar lolos validasi UserController@update -->
            <input type="hidden" name="sekolah_id" id="modal_sekolah_id">
            <input type="hidden" name="name" id="modal_name_input">
            <input type="hidden" name="email" id="modal_email">
            <input type="hidden" name="nip" id="modal_nip">

            <div class="p-6 space-y-4">
                <div class="p-3 rounded-lg bg-amber-50 border border-amber-200/70 text-xs text-amber-800">
                    Mengubah password untuk akun: <strong id="modal_nama_display" class="text-amber-950"></strong>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Password Baru</label>
                    <input type="password"
                           name="password"
                           id="input_password_baru"
                           required
                           minlength="8"
                           placeholder="Minimal 8 karakter"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500/40 focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Konfirmasi Password Baru</label>
                    <input type="password"
                           name="password_confirmation"
                           id="input_password_konfirmasi"
                           required
                           minlength="8"
                           placeholder="Ulangi password baru"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500/40 focus:border-amber-500">
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                    <input type="checkbox" onchange="togglePasswordModal(this.checked)" class="rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                    <span>Tampilkan password</span>
                </label>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                <button type="button"
                        onclick="tutupModalPassword()"
                        class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-sm font-medium rounded-lg transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold rounded-lg transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Password
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaModalEdit(id, name, sekolahId, email, nip) {
        const modal = document.getElementById('modalEditUser');
        const form = document.getElementById('formEditUser');

        form.action = `/superadmin/users/${id}`;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_sekolah_id').value = sekolahId;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_nip').value = nip;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalEdit() {
        const modal = document.getElementById('modalEditUser');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function bukaModalPassword(id, name, sekolahId, email, nip) {
        const modal = document.getElementById('modalGantiPassword');
        const form = document.getElementById('formGantiPassword');

        form.action = `/superadmin/users/${id}`;
        document.getElementById('modal_nama_display').textContent = name;
        document.getElementById('modal_name_input').value = name;
        document.getElementById('modal_sekolah_id').value = sekolahId;
        document.getElementById('modal_email').value = email;
        document.getElementById('modal_nip').value = nip;
        document.getElementById('input_password_baru').value = '';
        document.getElementById('input_password_konfirmasi').value = '';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalPassword() {
        const modal = document.getElementById('modalGantiPassword');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function togglePasswordModal(show) {
        const type = show ? 'text' : 'password';
        document.getElementById('input_password_baru').type = type;
        document.getElementById('input_password_konfirmasi').type = type;
    }
</script>
@endsection