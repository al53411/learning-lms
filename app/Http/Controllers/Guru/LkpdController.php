<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Materi;
use App\Models\Tugas;
use App\Services\SiswaPushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class LkpdController extends Controller
{
    private function resolveGuruProfile(): ?Guru
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        if ($user instanceof Guru) {
            return $user;
        }

        if (method_exists($user, 'guru') && $user->guru) {
            return $user->guru;
        }

        return Guru::where('user_id', $user->id)->first();
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $filterKelasId = $request->query('kelas_id');
        $filterMapelId = $request->query('mapel_id');

        $daftarKelas = Kelas::when($sekolahId && Schema::hasColumn('kelas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->orderBy('nama_kelas')
            ->get();

        $daftarMapel = Mapel::when($sekolahId && Schema::hasColumn('mapels', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->orderBy('nama_mapel')
            ->get();

        $daftarMateri = Materi::when($sekolahId && Schema::hasColumn('materis', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->orderBy('judul')
            ->get();

        $daftarLkpd = Tugas::with(['kelas', 'mapel'])
            ->when($sekolahId && Schema::hasColumn('tugas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(Schema::hasColumn('tugas', 'guru_id') && !empty($guru?->id), fn($q) => $q->where('guru_id', $guru->id))
            ->when(!empty($filterKelasId), fn($q) => $q->where('kelas_id', $filterKelasId))
            ->when(!empty($filterMapelId), fn($q) => $q->where('mapel_id', $filterMapelId))
            ->orderByDesc('id')
            ->get();

        $editLkpd = $request->filled('edit')
            ? Tugas::find((int) $request->query('edit'))
            : null;

        return view('guru.lkpd.index', compact(
            'guru',
            'daftarKelas',
            'daftarMapel',
            'daftarMateri',
            'daftarLkpd',
            'editLkpd',
            'filterKelasId',
            'filterMapelId'
        ));
    }

    public function create()
    {
        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $daftarKelas = Kelas::when($sekolahId && Schema::hasColumn('kelas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->orderBy('nama_kelas')
            ->get();

        $daftarMapel = Mapel::when($sekolahId && Schema::hasColumn('mapels', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->orderBy('nama_mapel')
            ->get();

        $daftarMateri = Materi::when($sekolahId && Schema::hasColumn('materis', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->orderBy('judul')
            ->get();

        return view('guru.lkpd.create', compact('guru', 'daftarKelas', 'daftarMapel', 'daftarMateri'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $validated = $request->validate([
            'kelas_id'      => 'required|integer',
            'mapel_id'      => 'required|integer',
            'materi_id'     => 'nullable|integer',
            'judul'         => 'required|string|max:255',
            'tujuan'        => 'nullable|string',
            'petunjuk'      => 'required|string',
            'deadline'      => 'nullable|date',
            'skor_maksimal' => 'nullable|integer|min:1|max:1000',
            'status'        => 'nullable|in:aktif,draft',
            'file_lkpd'     => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'items'         => 'nullable|array',
        ]);

        $filePath = null;
        if ($request->hasFile('file_lkpd')) {
            $filePath = $request->file('file_lkpd')->store(
                'lkpd/kelas_' . $validated['kelas_id'],
                'public'
            );
        }

        $itemsBersih = collect($request->input('items', []))
            ->filter(fn($item) => !empty(trim((string) ($item['pertanyaan'] ?? ''))))
            ->values()
            ->all();

        $data = [
            'kelas_id'      => $validated['kelas_id'],
            'mapel_id'      => $validated['mapel_id'],
            'judul'         => $validated['judul'],
            'deskripsi'     => $validated['petunjuk'],
            'tujuan'        => $validated['tujuan'] ?? null,
            'petunjuk'      => $validated['petunjuk'],
            'deadline'      => $validated['deadline'] ?? null,
            'skor_maksimal' => $validated['skor_maksimal'] ?? 100,
            'status'        => $validated['status'] ?? 'aktif',
            'jenis'         => 'lkpd',
            'butir_lkpd'    => json_encode($itemsBersih, JSON_UNESCAPED_UNICODE),
            'created_at'    => now(),
            'updated_at'    => now(),
        ];

        if ($filePath) {
            $data['file_path'] = $filePath;
        }
        if (Schema::hasColumn('tugas', 'materi_id')) {
            $data['materi_id'] = $validated['materi_id'] ?? null;
        }
        if (Schema::hasColumn('tugas', 'sekolah_id') && !empty($sekolahId)) {
            $data['sekolah_id'] = $sekolahId;
        }
        if (Schema::hasColumn('tugas', 'guru_id') && !empty($guru?->id)) {
            $data['guru_id'] = $guru->id;
        }

        $filteredData = collect($data)
            ->filter(fn($val, $col) => Schema::hasColumn('tugas', $col))
            ->all();

        $tugasId = DB::table('tugas')->insertGetId($filteredData);

        if (($filteredData['status'] ?? 'aktif') === 'aktif') {
            try {
                app(SiswaPushNotificationService::class)->notifyNewTugas(
                    array_merge($filteredData, ['id' => $tugasId])
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('guru.lkpd.index')
            ->with('success', 'LKPD berhasil disimpan dan diterbitkan ke dashboard siswa!');
    }

    public function destroy(int $id)
    {
        $tugas = Tugas::findOrFail($id);
        if (!empty($tugas->file_path) && Storage::disk('public')->exists($tugas->file_path)) {
            Storage::disk('public')->delete($tugas->file_path);
        }
        $tugas->delete();

        return back()->with('success', 'LKPD berhasil dihapus.');
    }
}
