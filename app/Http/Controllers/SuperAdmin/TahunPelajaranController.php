<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TahunPelajaranController extends Controller
{
    public function index(Request $request)
    {
        $daftarSekolah = Sekolah::orderBy('nama_sekolah')->get();

        $query = TahunAjaran::with('sekolah')
            ->orderByDesc('is_aktif')
            ->orderByDesc('tahun')
            ->orderByDesc('id');

        if ($request->filled('sekolah_id')) {
            $query->where('sekolah_id', $request->sekolah_id);
        }

        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('tahun', 'like', "%{$search}%");
        }

        $tahunPelajarans = $query->get();

        $ringkasan = [
            'total' => TahunAjaran::count(),
            'aktif' => TahunAjaran::whereRaw('is_aktif IS TRUE')->count(),
            'sekolah' => $daftarSekolah->count(),
        ];

        return view('superadmin.tahun-pelajaran.index', compact(
            'tahunPelajarans',
            'daftarSekolah',
            'ringkasan'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'sekolah_id' => 'required|exists:sekolahs,id',
            'tahun' => 'required|string|max:50',
            'semester' => 'required|in:Ganjil,Genap',
            'is_aktif' => 'nullable|boolean',
        ]);

        $aktifkan = $request->boolean('is_aktif');

        if ($aktifkan) {
            TahunAjaran::where('sekolah_id', $request->sekolah_id)->update([
                'is_aktif' => DB::raw('false'),
            ]);
        }

        TahunAjaran::create([
            'sekolah_id' => $request->sekolah_id,
            'tahun' => trim($request->tahun),
            'semester' => $request->semester,
            'is_aktif' => DB::raw($aktifkan ? 'true' : 'false'),
        ]);

        return redirect()->route('superadmin.tahun-pelajaran.index')
            ->with('success', 'Tahun pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'sekolah_id' => 'required|exists:sekolahs,id',
            'tahun' => 'required|string|max:50',
            'semester' => 'required|in:Ganjil,Genap',
        ]);

        $tahunPelajaran = TahunAjaran::findOrFail($id);
        $tahunPelajaran->update([
            'sekolah_id' => $request->sekolah_id,
            'tahun' => trim($request->tahun),
            'semester' => $request->semester,
        ]);

        return redirect()->route('superadmin.tahun-pelajaran.index')
            ->with('success', 'Tahun pelajaran berhasil diperbarui.');
    }

    public function setAktif($id)
    {
        $tahunPelajaran = TahunAjaran::findOrFail($id);

        TahunAjaran::where('sekolah_id', $tahunPelajaran->sekolah_id)->update([
            'is_aktif' => DB::raw('false'),
        ]);

        TahunAjaran::where('id', $tahunPelajaran->id)->update([
            'is_aktif' => DB::raw('true'),
        ]);

        return redirect()->route('superadmin.tahun-pelajaran.index')
            ->with('success', 'Tahun pelajaran aktif berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $tahunPelajaran = TahunAjaran::findOrFail($id);
        $tahunPelajaran->delete();

        return redirect()->route('superadmin.tahun-pelajaran.index')
            ->with('success', 'Tahun pelajaran berhasil dihapus.');
    }
}
