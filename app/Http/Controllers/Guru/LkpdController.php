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

    /**
     * Ambil semua ID Kelas yang diampu oleh guru (dari gurus.kelas_id, pivot guru_kelas, atau kelas.guru_id/wali_kelas_id)
     */
    private function resolveKelasIdsByGuru(?Guru $guru, $user): array
    {
        $kelasIds = [];

        if (!$guru && !$user) {
            return $kelasIds;
        }

        // 1. Cek kolom kelas_id langsung di tabel gurus
        if (!empty($guru?->kelas_id)) {
            $kelasIds[] = (int) $guru->kelas_id;
        }

        // 2. Cek tabel pivot guru_kelas
        if (!empty($guru?->id) && Schema::hasTable('guru_kelas')) {
            $pivotIds = DB::table('guru_kelas')
                ->where('guru_id', $guru->id)
                ->pluck('kelas_id')
                ->map(fn($id) => (int) $id)
                ->toArray();
            $kelasIds = array_merge($kelasIds, $pivotIds);
        }

        // 3. Cek kolom guru_id, wali_kelas_id, atau wali_kelas di tabel kelas (Wali Kelas)
        if (Schema::hasColumn('kelas', 'guru_id')) {
            $idsToCheck = array_filter([$guru?->id, $user?->id]);
            if (!empty($idsToCheck)) {
                $waliIds = Kelas::whereIn('guru_id', $idsToCheck)->pluck('id')->map(fn($id) => (int) $id)->toArray();
                $kelasIds = array_merge($kelasIds, $waliIds);
            }
        }
        if (Schema::hasColumn('kelas', 'wali_kelas_id')) {
            $idsToCheck = array_filter([$user?->id, $guru?->id]);
            if (!empty($idsToCheck)) {
                $waliIds = Kelas::whereIn('wali_kelas_id', $idsToCheck)->pluck('id')->map(fn($id) => (int) $id)->toArray();
                $kelasIds = array_merge($kelasIds, $waliIds);
            }
        }
        if (Schema::hasColumn('kelas', 'wali_kelas')) {
            $valsToCheck = array_filter([$guru?->id, $user?->id, $guru?->nama_lengkap]);
            if (!empty($valsToCheck)) {
                $waliIds = Kelas::whereIn('wali_kelas', $valsToCheck)->pluck('id')->map(fn($id) => (int) $id)->toArray();
                $kelasIds = array_merge($kelasIds, $waliIds);
            }
        }

        return array_values(array_unique(array_filter($kelasIds)));
    }

    /**
     * Ambil semua ID Mapel yang diampu oleh guru (dari gurus.mapel_id, gurus.mata_pelajaran, pivot guru_mapel, atau guru_kelas.mapel_id)
     */
    private function resolveMapelIdsByGuru(?Guru $guru, ?int $sekolahId = null): array
    {
        $mapelIds = [];

        if (!$guru) {
            return $mapelIds;
        }

        // 1. Cek kolom mapel_id langsung di tabel gurus
        if (!empty($guru->mapel_id)) {
            $mapelIds[] = (int) $guru->mapel_id;
        }

        // 2. Cek kolom mata_pelajaran (string nama mapel dari settings admin)
        if (!empty($guru->mata_pelajaran)) {
            $namaMapels = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', (string) $guru->mata_pelajaran))));
            if (!empty($namaMapels)) {
                $matchedIds = Mapel::when($sekolahId && Schema::hasColumn('mapels', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
                    ->where(function ($q) use ($namaMapels) {
                        foreach ($namaMapels as $nama) {
                            $q->orWhere('nama_mapel', 'like', $nama);
                        }
                    })
                    ->pluck('id')
                    ->map(fn($id) => (int) $id)
                    ->toArray();
                $mapelIds = array_merge($mapelIds, $matchedIds);
            }
        }

        // 2. Cek tabel pivot guru_mapel (jika ada)
        if (!empty($guru->id) && Schema::hasTable('guru_mapel')) {
            $pivotIds = DB::table('guru_mapel')
                ->where('guru_id', $guru->id)
                ->pluck('mapel_id')
                ->map(fn($id) => (int) $id)
                ->toArray();
            $mapelIds = array_merge($mapelIds, $pivotIds);
        }

        // 3. Cek apakah tabel pivot guru_kelas juga menyimpan mapel_id
        if (!empty($guru->id) && Schema::hasTable('guru_kelas') && Schema::hasColumn('guru_kelas', 'mapel_id')) {
            $gkMapelIds = DB::table('guru_kelas')
                ->where('guru_id', $guru->id)
                ->whereNotNull('mapel_id')
                ->pluck('mapel_id')
                ->map(fn($id) => (int) $id)
                ->toArray();
            $mapelIds = array_merge($mapelIds, $gkMapelIds);
        }

        return array_values(array_unique(array_filter($mapelIds)));
    }

    /**
     * Filter query Materi berdasarkan sekolah, kelas, mapel, dan guru yang login
     */
    private function queryMateriByGuru(?Guru $guru, $user, ?int $sekolahId, array $kelasIds, array $mapelIds)
    {
        return Materi::query()
            ->when($sekolahId && Schema::hasColumn('materis', 'sekolah_id'), function ($q) use ($sekolahId) {
                $q->where('sekolah_id', $sekolahId);
            })
            ->when(!empty($kelasIds) && Schema::hasColumn('materis', 'kelas_id'), function ($q) use ($kelasIds) {
                $q->whereIn('kelas_id', $kelasIds);
            })
            ->when(!empty($mapelIds) && Schema::hasColumn('materis', 'mapel_id'), function ($q) use ($mapelIds) {
                $q->whereIn('mapel_id', $mapelIds);
            })
            ->when(empty($kelasIds) && empty($mapelIds) && Schema::hasColumn('materis', 'guru_id') && !empty($guru?->id), function ($q) use ($guru) {
                $q->where('guru_id', $guru->id);
            })
            ->when(empty($kelasIds) && empty($mapelIds) && !Schema::hasColumn('materis', 'guru_id') && Schema::hasColumn('materis', 'user_id') && !empty($user?->id), function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->orderBy('judul');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $kelasIds = $this->resolveKelasIdsByGuru($guru, $user);
        $mapelIds = $this->resolveMapelIdsByGuru($guru, $sekolahId);

        $filterKelasId = $request->query('kelas_id');
        $filterMapelId = $request->query('mapel_id');

        $daftarKelas = Kelas::when($sekolahId && Schema::hasColumn('kelas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($kelasIds), fn($q) => $q->whereIn('id', $kelasIds), fn($q) => $q->whereRaw('1 = 0'))
            ->orderBy('nama_kelas')
            ->get();

        $daftarMapel = Mapel::when($sekolahId && Schema::hasColumn('mapels', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($mapelIds), fn($q) => $q->whereIn('id', $mapelIds))
            ->orderBy('nama_mapel')
            ->get();

        $daftarMateri = $this->queryMateriByGuru($guru, $user, $sekolahId, $kelasIds, $mapelIds)
            ->when(!empty($filterKelasId) && Schema::hasColumn('materis', 'kelas_id'), fn($q) => $q->where('kelas_id', $filterKelasId))
            ->when(!empty($filterMapelId) && Schema::hasColumn('materis', 'mapel_id'), fn($q) => $q->where('mapel_id', $filterMapelId))
            ->get();

        $daftarLkpd = Tugas::with(['kelas', 'mapel'])
            ->when($sekolahId && Schema::hasColumn('tugas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($kelasIds) && Schema::hasColumn('tugas', 'kelas_id'), fn($q) => $q->whereIn('kelas_id', $kelasIds))
            ->when(!empty($mapelIds) && Schema::hasColumn('tugas', 'mapel_id'), fn($q) => $q->whereIn('mapel_id', $mapelIds))
            ->when(Schema::hasColumn('tugas', 'guru_id') && !empty($guru?->id), fn($q) => $q->where('guru_id', $guru->id))
            ->when(!Schema::hasColumn('tugas', 'guru_id') && Schema::hasColumn('tugas', 'user_id') && !empty($user?->id), fn($q) => $q->where('user_id', $user->id))
            ->when(!empty($filterKelasId), fn($q) => $q->where('kelas_id', $filterKelasId))
            ->when(!empty($filterMapelId), fn($q) => $q->where('mapel_id', $filterMapelId))
            ->orderByDesc('id')
            ->get();

        $editLkpd = $request->filled('edit')
            ? Tugas::when($sekolahId && Schema::hasColumn('tugas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
                ->when(!empty($kelasIds) && Schema::hasColumn('tugas', 'kelas_id'), fn($q) => $q->whereIn('kelas_id', $kelasIds))
                ->when(!empty($mapelIds) && Schema::hasColumn('tugas', 'mapel_id'), fn($q) => $q->whereIn('mapel_id', $mapelIds))
                ->when(Schema::hasColumn('tugas', 'guru_id') && !empty($guru?->id), fn($q) => $q->where('guru_id', $guru->id))
                ->find((int) $request->query('edit'))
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

        $kelasIds = $this->resolveKelasIdsByGuru($guru, $user);
        $mapelIds = $this->resolveMapelIdsByGuru($guru, $sekolahId);

        $daftarKelas = Kelas::when($sekolahId && Schema::hasColumn('kelas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($kelasIds), fn($q) => $q->whereIn('id', $kelasIds), fn($q) => $q->whereRaw('1 = 0'))
            ->orderBy('nama_kelas')
            ->get();

        $daftarMapel = Mapel::when($sekolahId && Schema::hasColumn('mapels', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($mapelIds), fn($q) => $q->whereIn('id', $mapelIds))
            ->orderBy('nama_mapel')
            ->get();

        $daftarMateri = $this->queryMateriByGuru($guru, $user, $sekolahId, $kelasIds, $mapelIds)->get();

        return view('guru.lkpd.create', compact('guru', 'daftarKelas', 'daftarMapel', 'daftarMateri'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $kelasIds = $this->resolveKelasIdsByGuru($guru, $user);
        $mapelIds = $this->resolveMapelIdsByGuru($guru, $sekolahId);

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

        // Validasi hak akses kelas
        if (!empty($kelasIds) && !in_array((int) $validated['kelas_id'], $kelasIds, true)) {
            return back()->withInput()->withErrors(['kelas_id' => 'Anda tidak memiliki akses ke kelas ini.']);
        }

        // Validasi hak akses mapel
        if (!empty($mapelIds) && !in_array((int) $validated['mapel_id'], $mapelIds, true)) {
            return back()->withInput()->withErrors(['mapel_id' => 'Anda tidak memiliki akses ke mata pelajaran ini.']);
        }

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
        if (Schema::hasColumn('tugas', 'user_id') && !empty($user?->id)) {
            $data['user_id'] = $user->id;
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
        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $kelasIds = $this->resolveKelasIdsByGuru($guru, $user);
        $mapelIds = $this->resolveMapelIdsByGuru($guru, $sekolahId);

        $tugas = Tugas::when($sekolahId && Schema::hasColumn('tugas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($kelasIds) && Schema::hasColumn('tugas', 'kelas_id'), fn($q) => $q->whereIn('kelas_id', $kelasIds))
            ->when(!empty($mapelIds) && Schema::hasColumn('tugas', 'mapel_id'), fn($q) => $q->whereIn('mapel_id', $mapelIds))
            ->when(Schema::hasColumn('tugas', 'guru_id') && !empty($guru?->id), fn($q) => $q->where('guru_id', $guru->id))
            ->findOrFail($id);

        if (!empty($tugas->file_path) && Storage::disk('public')->exists($tugas->file_path)) {
            Storage::disk('public')->delete($tugas->file_path);
        }
        $tugas->delete();

        return back()->with('success', 'LKPD berhasil dihapus.');
    }
}