<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SekolahController extends Controller
{
    public function index(Request $request)
    {
        $totalSekolah = Sekolah::count();

        $totalKepsek = User::whereIn('role', ['kepsek', 'Kepsek', 'KEPSEK', 'kepala_sekolah'])->count();
        $totalGuru   = User::whereIn('role', ['guru', 'Guru', 'GURU'])->count();
        $totalTendik = User::whereIn('role', ['tendik', 'Tendik', 'TENDIK', 'teknis'])->count();

        if ($totalKepsek === 0) {
            $totalKepsek = Sekolah::whereNotNull('nama_kepsek')
                ->where('nama_kepsek', '!=', '')
                ->count();
        }

        $query = Sekolah::with('users');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_sekolah', 'like', "%{$search}%")
                    ->orWhere('npsn', 'like', "%{$search}%");
            });
        }

        $sekolahs = $query->latest()->paginate(10);

        return view('superadmin.sekolah.index', compact(
            'sekolahs',
            'totalSekolah',
            'totalKepsek',
            'totalGuru',
            'totalTendik'
        ));
    }

    public function create()
    {
        return view('superadmin.sekolah.create');
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'npsn'           => 'required|numeric|unique:sekolahs,npsn',
            'nama_sekolah'   => 'required|string|max:255',
            'jenjang'        => 'required|in:SD,SMP,SMA,SMK,TK,PAUD',
            'status'         => 'required|in:Negeri,Swasta',
            'alamat'         => 'nullable|string',
            'desa_kelurahan' => 'nullable|string|max:100',
            'kecamatan'      => 'nullable|string|max:100',
            'kabupaten_kota' => 'nullable|string|max:100',
            'provinsi'       => 'nullable|string|max:100',
            'kode_pos'       => 'nullable|string|max:10',
            'nama_kepsek'    => 'nullable|string|max:255',
            'nip_kepsek'     => 'nullable|string|max:50',
            'telepon'        => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:255',
        ], [
            'npsn.required'         => 'NPSN wajib diisi.',
            'npsn.numeric'          => 'NPSN harus berupa angka.',
            'npsn.unique'           => 'NPSN sudah terdaftar di sistem.',
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            'jenjang.required'      => 'Pilih jenjang sekolah.',
            'status.required'       => 'Pilih status sekolah.',
        ]);

        Sekolah::create($this->filterSekolahColumns($validatedData));

        return redirect()->route('superadmin.sekolah.index')
            ->with('success', 'Data sekolah berhasil ditambahkan!');
    }

    public function show($id)
    {
        $sekolah = Sekolah::with('users')->findOrFail($id);
        return view('superadmin.sekolah.show', compact('sekolah'));
    }

    public function edit($id)
    {
        $sekolah = Sekolah::findOrFail($id);
        return view('superadmin.sekolah.edit', compact('sekolah'));
    }

    public function update(Request $request, $id)
    {
        $sekolah = Sekolah::findOrFail($id);

        $validatedData = $request->validate([
            'npsn'           => 'required|numeric|unique:sekolahs,npsn,' . $id,
            'nama_sekolah'   => 'required|string|max:255',
            'jenjang'        => 'required|in:SD,SMP,SMA,SMK,TK,PAUD',
            'status'         => 'required|in:Negeri,Swasta',
            'alamat'         => 'nullable|string',
            'desa_kelurahan' => 'nullable|string|max:100',
            'kecamatan'      => 'nullable|string|max:100',
            'kabupaten_kota' => 'nullable|string|max:100',
            'provinsi'       => 'nullable|string|max:100',
            'kode_pos'       => 'nullable|string|max:10',
            'nama_kepsek'    => 'nullable|string|max:255',
            'nip_kepsek'     => 'nullable|string|max:50',
            'telepon'        => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:255',
        ], [
            'npsn.required'         => 'NPSN wajib diisi.',
            'npsn.unique'           => 'NPSN sudah terdaftar pada sekolah lain.',
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            'jenjang.required'      => 'Pilih jenjang sekolah.',
            'status.required'       => 'Pilih status sekolah.',
        ]);

        $sekolah->update($this->filterSekolahColumns($validatedData));

        return redirect()->route('superadmin.sekolah.index')
            ->with('success', 'Data sekolah berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $sekolah = Sekolah::findOrFail($id);
        $sekolah->delete();

        return redirect()->route('superadmin.sekolah.index')
            ->with('success', 'Data sekolah berhasil dihapus!');
    }

    private function filterSekolahColumns(array $data): array
    {
        if (!Schema::hasTable('sekolahs')) {
            return $data;
        }

        return collect($data)
            ->filter(fn($value, $column) => Schema::hasColumn('sekolahs', $column))
            ->all();
    }
}
