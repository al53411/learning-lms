<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KelasController extends Controller
{
    public function index()
    {
        $sekolahId = Auth::user()->sekolah_id;

        // Load relasi siswas, waliKelas, dan gurus sesuai yang dipanggil di Blade
        $kelas = Kelas::with(['siswas', 'waliKelas', 'gurus'])
            ->when($sekolahId, fn($q) => $q->where('sekolah_id', $sekolahId))
            ->orderBy('nama_kelas', 'asc')
            ->get();

        $siswas = Siswa::with('kelas')->latest()->get();

        $gurus = User::where('role', 'guru')
            ->when($sekolahId, fn($q) => $q->where('sekolah_id', $sekolahId))
            ->orderBy('name', 'asc')
            ->get();

        $profilSekolah = Auth::user()->sekolah ?? null;

        return view('admin.kelas.index', compact('kelas', 'siswas', 'gurus', 'profilSekolah'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:255',
            'guru_id'    => 'nullable|exists:users,id',
            'guru_ids'   => 'nullable|array',
            'guru_ids.*' => 'exists:users,id',
        ], [
            'nama_kelas.required' => 'Nama kelas wajib diisi.',
        ]);

        $kelas = Kelas::create([
            'sekolah_id' => Auth::user()->sekolah_id ?? 1,
            'nama_kelas' => $validated['nama_kelas'],
            'guru_id'    => $validated['guru_id'] ?? null,
        ]);

        // Simpan relasi checkbox guru pengampu jika model Kelas memiliki relasi gurus()
        if (method_exists($kelas, 'gurus') && !empty($validated['guru_ids'])) {
            $kelas->gurus()->sync($validated['guru_ids']);
        }

        return redirect()->back()->with('success', 'Data kelas berhasil ditambahkan.');
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:255',
            'guru_id'    => 'nullable|exists:users,id',
            'guru_ids'   => 'nullable|array',
            'guru_ids.*' => 'exists:users,id',
        ], [
            'nama_kelas.required' => 'Nama kelas wajib diisi.',
        ]);

        $kelas = Kelas::findOrFail($id);
        $kelas->update([
            'nama_kelas' => $validated['nama_kelas'],
            'guru_id'    => $validated['guru_id'] ?? null,
        ]);

        if (method_exists($kelas, 'gurus')) {
            $kelas->gurus()->sync($validated['guru_ids'] ?? []);
        }

        return redirect()->route('admin.kelas.index')->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $kelas = Kelas::findOrFail($id);

        if ($kelas->siswas()->count() > 0) {
            return redirect()->back()->with('error', 'Kelas tidak bisa dihapus karena masih memiliki data siswa!');
        }

        if (method_exists($kelas, 'gurus')) {
            $kelas->gurus()->detach();
        }

        $kelas->delete();

        return redirect()->back()->with('success', 'Data kelas berhasil dihapus.');
    }
}
