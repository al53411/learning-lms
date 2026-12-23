<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Mapel;
use App\Models\Materi;
use App\Models\Tugas;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    private string $timezone = 'Asia/Jakarta';

    /**
     * Halaman Dashboard Utama Siswa (Menu Utama & Progres Belajar)
     */
    public function index()
    {
        $this->ensureTablesReady();

        $siswa = Auth::guard('siswa')->user() ?? Auth::user();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $this->loadRelasiSiswa($siswa);

        $kelasId = $siswa->kelas_id ?? null;
        $tingkatKelas = $siswa->kelas->tingkat ?? null;
        $sekolahId = $siswa->sekolah_id ?? null;
        $sekarang = Carbon::now($this->timezone);

        // 1. Daftar Mata Pelajaran Kelas
        $daftarMapel = $this->getDaftarMapel($kelasId, $tingkatKelas, $sekolahId);
        $mapelIdsKelas = $daftarMapel->pluck('id')->filter()->values();

        // 2. Daftar Materi Pembelajaran Berurutan Per Mapel
        [$materiTerbaru, $statusSelesaiMateriPerMapel] = $this->getMateriBerurutan(
            (int) $siswa->id,
            $kelasId,
            $sekolahId,
            $mapelIdsKelas
        );

        // 3. Daftar Tugas / LKPD Berurutan Per Mapel
        [$tugasAktif, $pengumpulanMap] = $this->getTugasBerurutan(
            (int) $siswa->id,
            $kelasId,
            $sekolahId,
            $mapelIdsKelas,
            $statusSelesaiMateriPerMapel,
            $sekarang
        );

        // 4. Statistik Progres Belajar & Nilai Tugas
        $totalMateri = $materiTerbaru->count();
        $materiSelesai = $materiTerbaru->where('is_completed', true)->count();

        $totalTugas = $tugasAktif->count();
        $tugasSelesai = $tugasAktif->where('is_completed', true)->count();

        $totalItemBelajar = $totalMateri + $totalTugas;
        $persenProgres = $totalItemBelajar > 0
            ? (int) round((($materiSelesai + $tugasSelesai) / $totalItemBelajar) * 100)
            : 0;

        $progresPerMapel = $daftarMapel->mapWithKeys(function ($mapel) use ($materiTerbaru, $tugasAktif) {
            $mList = $materiTerbaru->where('mapel_id', $mapel->id);
            $tList = $tugasAktif->where('mapel_id', $mapel->id);
            $total = $mList->count() + $tList->count();
            $selesai = $mList->where('is_completed', true)->count() + $tList->where('is_completed', true)->count();

            return [
                $mapel->id => [
                    'total'   => $total,
                    'selesai' => $selesai,
                    'persen'  => $total > 0 ? (int) round(($selesai / $total) * 100) : 0,
                ],
            ];
        });

        $riwayatNilais = $pengumpulanMap->filter(fn($row) => isset($row->nilai) && is_numeric($row->nilai))->values();
        $rataRataNilai = $riwayatNilais->isNotEmpty()
            ? round($riwayatNilais->avg(fn($row) => (float) $row->nilai), 1)
            : null;

        $jumlahTuntas = $riwayatNilais->filter(fn($row) => (float) $row->nilai >= 75)->count();

        // 5. Post-Test yang terbuka (khusus materi yang sudah diselesaikan siswa)
        $postTestsTersedia = collect();
        if (Schema::hasTable('post_tests')) {
            $materiSelesaiIds = $materiTerbaru->where('is_completed', true)->pluck('id')->filter()->values();
            if ($materiSelesaiIds->isNotEmpty()) {
                $hasilMap = Schema::hasTable('post_test_results')
                    ? DB::table('post_test_results')
                        ->where('siswa_id', $siswa->id)
                        ->get()
                        ->keyBy('post_test_id')
                    : collect();

                $postTestsTersedia = DB::table('post_tests')
                    ->whereIn('materi_id', $materiSelesaiIds)
                    ->where('status', 'aktif')
                    ->orderByDesc('id')
                    ->get()
                    ->map(function ($pt) use ($materiTerbaru, $hasilMap) {
                        $pt->materi = $materiTerbaru->firstWhere('id', $pt->materi_id);
                        $pt->hasil  = $hasilMap->get($pt->id);
                        return $pt;
                    });
            }
        }

        // 6. Berita / Ucapan Terbaru untuk Popup Setelah Login
        $beritaPopup = $this->getBeritaPopup($sekolahId);

        return view('siswa.dashboard', compact(
            'siswa',
            'daftarMapel',
            'materiTerbaru',
            'tugasAktif',
            'totalMateri',
            'materiSelesai',
            'totalTugas',
            'tugasSelesai',
            'persenProgres',
            'progresPerMapel',
            'riwayatNilais',
            'rataRataNilai',
            'jumlahTuntas',
            'postTestsTersedia',
            'beritaPopup',
            'sekarang'
        ));
    }

    private function getBeritaPopup(mixed $sekolahId): ?Berita
    {
        if (!class_exists(Berita::class) || !Schema::hasTable('beritas')) {
            return null;
        }

        $beritaQuery = Berita::query();

        if (method_exists(Berita::class, 'sekolah')) {
            $beritaQuery->with('sekolah');
        }

        if (Schema::hasColumn('beritas', 'is_published')) {
            $beritaQuery->where('is_published', true);
        }

        if (Schema::hasColumn('beritas', 'sekolah_id')) {
            $beritaQuery->where(function ($q) use ($sekolahId) {
                if (!empty($sekolahId)) {
                    $q->where('sekolah_id', $sekolahId)
                        ->orWhereNull('sekolah_id');
                } else {
                    $q->whereNull('sekolah_id');
                }
            })->orderByRaw(
                'CASE WHEN sekolah_id = ? THEN 0 WHEN sekolah_id IS NULL THEN 1 ELSE 2 END',
                [$sekolahId ?? 0]
            );
        }

        if (Schema::hasColumn('beritas', 'tanggal_publish')) {
            $beritaQuery->orderByDesc('tanggal_publish');
        }

        return $beritaQuery->orderByDesc('id')->first();
    }

    /**
     * Halaman Lembar Kerja Modul Belajar (resources/views/siswa/modul.blade.php)
     */
    public function modul(int|string|null $id = null)
    {
        $this->ensureTablesReady();

        $siswa = Auth::guard('siswa')->user() ?? Auth::user();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $this->loadRelasiSiswa($siswa);

        $kelasId = $siswa->kelas_id ?? null;
        $tingkatKelas = $siswa->kelas->tingkat ?? null;
        $sekolahId = $siswa->sekolah_id ?? null;

        $daftarMapel = $this->getDaftarMapel($kelasId, $tingkatKelas, $sekolahId);
        $mapelIdsKelas = $daftarMapel->pluck('id')->filter()->values();

        [$semuaMateriKelas] = $this->getMateriBerurutan(
            (int) $siswa->id,
            $kelasId,
            $sekolahId,
            $mapelIdsKelas
        );

        // Jika ID tidak ada di koleksi atau kosong, fallback ke materi pertama yang terbuka
        $selectedMateri = !empty($id)
            ? ($semuaMateriKelas->firstWhere('id', (int) $id)
                ?? $semuaMateriKelas->firstWhere(fn($m) => ($m->is_unlocked ?? false) && !($m->is_completed ?? false))
                ?? $semuaMateriKelas->firstWhere(fn($m) => $m->is_unlocked ?? false)
                ?? $semuaMateriKelas->first())
            : ($semuaMateriKelas->firstWhere(fn($m) => ($m->is_unlocked ?? false) && !($m->is_completed ?? false))
                ?? $semuaMateriKelas->firstWhere(fn($m) => $m->is_unlocked ?? false)
                ?? $semuaMateriKelas->first());

        if (!$selectedMateri) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Belum ada modul pembelajaran yang tersedia untuk kelas Anda.');
        }

        if (!$selectedMateri->is_unlocked) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Modul masih terkunci! Selesaikan modul sebelumnya terlebih dahulu.');
        }

        $daftarModulMapel = $semuaMateriKelas
            ->where('mapel_id', $selectedMateri->mapel_id)
            ->values();

        if ($daftarModulMapel->isEmpty()) {
            $daftarModulMapel = collect([$selectedMateri]);
        }

        $postTest = null;
        $postTestHasil = null;
        if (Schema::hasTable('post_tests')) {
            $postTest = DB::table('post_tests')
                ->where('materi_id', $selectedMateri->id)
                ->where('status', 'aktif')
                ->orderByDesc('id')
                ->first();

            if ($postTest && Schema::hasTable('post_test_results')) {
                $postTestHasil = DB::table('post_test_results')
                    ->where('post_test_id', $postTest->id)
                    ->where('siswa_id', $siswa->id)
                    ->orderByDesc('id')
                    ->first();
            }
        }

        return view('siswa.modul', compact(
            'siswa',
            'daftarMapel',
            'selectedMateri',
            'daftarModulMapel',
            'postTest',
            'postTestHasil'
        ));
    }

    /**
     * Simpan Progres Selesai Belajar Modul & Buka Kunci Modul/Tugas Berikutnya
     */
    public function selesaiModul(Request $request, int|string $id)
    {
        $this->ensureTablesReady();

        $siswa = Auth::guard('siswa')->user() ?? Auth::user();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $this->loadRelasiSiswa($siswa);

        $kelasId = $siswa->kelas_id ?? null;
        $tingkatKelas = $siswa->kelas->tingkat ?? null;
        $sekolahId = $siswa->sekolah_id ?? null;

        $daftarMapel = $this->getDaftarMapel($kelasId, $tingkatKelas, $sekolahId);
        $mapelIdsKelas = $daftarMapel->pluck('id')->filter()->values();

        [$semuaMateriKelas] = $this->getMateriBerurutan(
            (int) $siswa->id,
            $kelasId,
            $sekolahId,
            $mapelIdsKelas
        );

        $selectedMateri = $semuaMateriKelas->firstWhere('id', (int) $id);

        if (!$selectedMateri) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Modul pembelajaran tidak ditemukan.');
        }

        if (!$selectedMateri->is_unlocked) {
            return redirect()->route('siswa.dashboard')
                ->with('error', 'Modul masih terkunci! Selesaikan modul sebelumnya terlebih dahulu.');
        }

        DB::table('materi_reads')->updateOrInsert(
            ['siswa_id' => $siswa->id, 'materi_id' => $selectedMateri->id],
            [
                'dibaca_pada' => Carbon::now($this->timezone),
                'updated_at'  => now(),
                'created_at'  => now(),
            ]
        );

        $modulBerikutnya = $semuaMateriKelas
            ->where('mapel_id', $selectedMateri->mapel_id)
            ->firstWhere(fn($m) => (int) $m->id > (int) $selectedMateri->id);

        if ($modulBerikutnya) {
            return redirect()->route('siswa.modul.show', $modulBerikutnya->id)
                ->with('success', 'Modul selesai 100%! Modul berikutnya sekarang sudah terbuka.');
        }

        return redirect()->route('siswa.dashboard')
            ->with('success', 'Selamat! Seluruh modul pada mata pelajaran ini telah selesai. Tugas kelas kini terbuka.');
    }

    /**
     * Streaming Langsung Berkas Lampiran Materi (Anti-403 Forbidden)
     */
    public function fileMateri(int|string $id)
    {
        $siswa = Auth::guard('siswa')->user() ?? Auth::user();
        if (!$siswa) {
            abort(403);
        }

        $materi = Materi::findOrFail((int) $id);
        $rawFile = trim((string) ($materi->file_path ?? $materi->file ?? $materi->lampiran ?? $materi->dokumen ?? ''));

        if ($rawFile === '') {
            abort(404);
        }

        if (str_starts_with($rawFile, 'http://') || str_starts_with($rawFile, 'https://')) {
            return redirect()->away($rawFile);
        }

        $cleanPath = ltrim(str_replace('\\', '/', $rawFile), '/');
        $cleanPath = preg_replace('/^(public\/|storage\/)/i', '', $cleanPath);

        if (Storage::disk('public')->exists($cleanPath)) {
            return response()->file(Storage::disk('public')->path($cleanPath));
        }

        if (file_exists(public_path($cleanPath))) {
            return response()->file(public_path($cleanPath));
        }

        abort(404, 'Berkas materi tidak ditemukan di server.');
    }

    private function loadRelasiSiswa(mixed $siswa): void
    {
        $relasiSiswa = [];
        if (method_exists($siswa, 'kelas') && !$siswa->relationLoaded('kelas')) {
            $relasiSiswa[] = 'kelas';
        }
        if (method_exists($siswa, 'sekolah') && !$siswa->relationLoaded('sekolah')) {
            $relasiSiswa[] = 'sekolah';
        }
        if (!empty($relasiSiswa)) {
            $siswa->load($relasiSiswa);
        }
    }

    private function getDaftarMapel(mixed $kelasId, mixed $tingkatKelas, mixed $sekolahId): Collection
    {
        if (!class_exists(Mapel::class) || !Schema::hasTable('mapels') || empty($kelasId)) {
            return collect();
        }

        $mapelIds = collect();

        if (Schema::hasTable('kelas_mapel')) {
            $mapelIds = $mapelIds->merge(
                DB::table('kelas_mapel')->where('kelas_id', $kelasId)->pluck('mapel_id')
            );
        }

        if (Schema::hasColumn('mapels', 'kelas_id')) {
            $mapelIds = $mapelIds->merge(
                DB::table('mapels')->where('kelas_id', $kelasId)->pluck('id')
            );
        } elseif (!empty($tingkatKelas) && Schema::hasColumn('mapels', 'tingkat')) {
            $mapelIds = $mapelIds->merge(
                DB::table('mapels')->where('tingkat', $tingkatKelas)->pluck('id')
            );
        }

        if (Schema::hasTable('materis') && Schema::hasColumn('materis', 'kelas_id') && Schema::hasColumn('materis', 'mapel_id')) {
            $mapelIds = $mapelIds->merge(
                DB::table('materis')->where('kelas_id', $kelasId)->pluck('mapel_id')
            );
        }

        if (Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'kelas_id') && Schema::hasColumn('tugas', 'mapel_id')) {
            $mapelIds = $mapelIds->merge(
                DB::table('tugas')->where('kelas_id', $kelasId)->pluck('mapel_id')
            );
        }

        $mapelIds = $mapelIds->filter()->unique()->values();

        $mapelQuery = Mapel::query();

        if (method_exists(Mapel::class, 'guru')) {
            $mapelQuery->with('guru');
        }

        if (!empty($sekolahId) && Schema::hasColumn('mapels', 'sekolah_id')) {
            $mapelQuery->where('sekolah_id', $sekolahId);
        }

        if ($mapelIds->isNotEmpty()) {
            $mapelQuery->whereIn('id', $mapelIds);
        }

        return $mapelQuery->orderBy('nama_mapel')->get();
    }

    private function getMateriBerurutan(int $siswaId, mixed $kelasId, mixed $sekolahId, Collection $mapelIdsKelas): array
    {
        $materiDibacaMap = Schema::hasTable('materi_reads')
            ? DB::table('materi_reads')
                ->where('siswa_id', $siswaId)
                ->get()
                ->keyBy(fn($row) => (int) $row->materi_id)
            : collect();

        $statusSelesaiMateriPerMapel = [];
        $nomorUrutMateriPerMapel = [];

        if (!class_exists(Materi::class) || !Schema::hasTable('materis') || empty($kelasId)) {
            return [collect(), $statusSelesaiMateriPerMapel];
        }

        $materiQuery = Materi::query();

        if (method_exists(Materi::class, 'mapel')) {
            $materiQuery->with('mapel');
        }
        if (method_exists(Materi::class, 'guru')) {
            $materiQuery->with('guru');
        }

        if (!empty($sekolahId) && Schema::hasColumn('materis', 'sekolah_id')) {
            $materiQuery->where(function ($q) use ($sekolahId) {
                $q->where('sekolah_id', $sekolahId)
                    ->orWhereNull('sekolah_id');
            });
        }

        if (Schema::hasColumn('materis', 'kelas_id')) {
            $materiQuery->where('kelas_id', $kelasId);
        } elseif (Schema::hasTable('kelas_materi')) {
            $materiQuery->whereHas('kelases', function ($q) use ($kelasId) {
                $q->where('kelas.id', $kelasId);
            });
        } elseif ($mapelIdsKelas->isNotEmpty() && Schema::hasColumn('materis', 'mapel_id')) {
            $materiQuery->whereIn('mapel_id', $mapelIdsKelas);
        } else {
            $materiQuery->whereRaw('1 = 0');
        }

        $materiList = $materiQuery->orderBy('id', 'asc')->get()->map(function ($item) use (
            $materiDibacaMap,
            &$statusSelesaiMateriPerMapel,
            &$nomorUrutMateriPerMapel
        ) {
            $keyMapel = (int) ($item->mapel_id ?? 0);

            if (!array_key_exists($keyMapel, $statusSelesaiMateriPerMapel)) {
                $statusSelesaiMateriPerMapel[$keyMapel] = true;
                $nomorUrutMateriPerMapel[$keyMapel] = 0;
            }

            $nomorUrutMateriPerMapel[$keyMapel]++;
            $readRecord = $materiDibacaMap->get((int) $item->id);
            $sudahDibaca = !is_null($readRecord);
            $terbuka = $statusSelesaiMateriPerMapel[$keyMapel];

            $item->media_resolved = $this->resolveMediaInfo($item);
            $item->nomor_urut     = $nomorUrutMateriPerMapel[$keyMapel];
            $item->is_unlocked    = $terbuka;
            $item->is_completed   = $sudahDibaca;
            $item->dibaca_pada    = $readRecord->dibaca_pada ?? null;
            $item->persen_item    = $sudahDibaca ? 100 : ($terbuka ? 25 : 0);

            $statusSelesaiMateriPerMapel[$keyMapel] = $sudahDibaca;

            return $item;
        });

        return [$materiList, $statusSelesaiMateriPerMapel];
    }

    private function getTugasBerurutan(
        int $siswaId,
        mixed $kelasId,
        mixed $sekolahId,
        Collection $mapelIdsKelas,
        array $statusSelesaiMateriPerMapel,
        Carbon $sekarang
    ): array {
        $pengumpulanMap = Schema::hasTable('pengumpulan_tugas')
            ? DB::table('pengumpulan_tugas')
                ->where('siswa_id', $siswaId)
                ->get()
                ->keyBy(fn($row) => (int) $row->tugas_id)
            : collect();

        if (!class_exists(Tugas::class) || !Schema::hasTable('tugas') || empty($kelasId)) {
            return [collect(), $pengumpulanMap];
        }

        $tugasQuery = Tugas::query();

        if (method_exists(Tugas::class, 'mapel')) {
            $tugasQuery->with('mapel');
        }

        if (!empty($sekolahId) && Schema::hasColumn('tugas', 'sekolah_id')) {
            $tugasQuery->where('sekolah_id', $sekolahId);
        }

        if (Schema::hasColumn('tugas', 'kelas_id')) {
            $tugasQuery->where('kelas_id', $kelasId);
        } elseif (Schema::hasTable('kelas_tugas')) {
            $tugasQuery->whereHas('kelases', function ($q) use ($kelasId) {
                $q->where('kelas.id', $kelasId);
            });
        } elseif ($mapelIdsKelas->isNotEmpty() && Schema::hasColumn('tugas', 'mapel_id')) {
            $tugasQuery->whereIn('mapel_id', $mapelIdsKelas);
        } else {
            $tugasQuery->whereRaw('1 = 0');
        }

        $statusSelesaiTugasPerMapel = $statusSelesaiMateriPerMapel;
        $nomorUrutTugasPerMapel = [];

        $tugasList = $tugasQuery->orderBy('id', 'asc')->get()->map(function ($item) use (
            $pengumpulanMap,
            $sekarang,
            &$statusSelesaiTugasPerMapel,
            &$nomorUrutTugasPerMapel
        ) {
            $keyMapel = (int) ($item->mapel_id ?? 0);

            if (!array_key_exists($keyMapel, $statusSelesaiTugasPerMapel)) {
                $statusSelesaiTugasPerMapel[$keyMapel] = true;
            }
            if (!array_key_exists($keyMapel, $nomorUrutTugasPerMapel)) {
                $nomorUrutTugasPerMapel[$keyMapel] = 0;
            }

            $nomorUrutTugasPerMapel[$keyMapel]++;
            $kumpulan = $pengumpulanMap->get((int) $item->id);
            $sudahKumpul = !is_null($kumpulan);
            $terbuka = $statusSelesaiTugasPerMapel[$keyMapel];

            $item->media_resolved = $this->resolveMediaInfo($item);
            $item->nomor_urut     = $nomorUrutTugasPerMapel[$keyMapel];
            $item->is_unlocked    = $terbuka;
            $item->is_completed   = $sudahKumpul;
            $item->pengumpulan    = $kumpulan;
            $item->nilai_tugas    = $kumpulan->nilai ?? null;
            $item->persen_item    = $sudahKumpul ? 100 : ($terbuka ? 25 : 0);
            $item->is_overdue     = !empty($item->deadline)
                ? $sekarang->gt(Carbon::parse($item->deadline, $this->timezone))
                : false;

            $statusSelesaiTugasPerMapel[$keyMapel] = $sudahKumpul;

            return $item;
        });

        return [$tugasList, $pengumpulanMap];
    }

    private function resolveMediaInfo(mixed $item): array
    {
        $rawVideo = trim((string) ($item->video_url ?? $item->link_video ?? $item->youtube_url ?? ''));
        $rawFile  = trim((string) ($item->file_path ?? $item->file ?? $item->lampiran ?? $item->dokumen ?? ''));
        $rawUrl   = trim((string) ($item->file_url ?? $item->link ?? $item->url ?? ''));

        $fileUrl = '';
        $fileExists = false;

        if ($rawFile !== '') {
            if (str_starts_with($rawFile, 'http://') || str_starts_with($rawFile, 'https://')) {
                $fileUrl = $rawFile;
                $fileExists = true;
            } else {
                $cleanPath = ltrim(str_replace('\\', '/', $rawFile), '/');
                $cleanPath = preg_replace('/^(public\/|storage\/)/i', '', $cleanPath);

                if (Storage::disk('public')->exists($cleanPath)) {
                    $fileUrl = asset('storage/' . $cleanPath);
                    $fileExists = true;
                } elseif (file_exists(public_path($cleanPath))) {
                    $fileUrl = asset($cleanPath);
                    $fileExists = true;
                } else {
                    $fileUrl = asset('storage/' . $cleanPath);
                    $fileExists = false;
                }
            }
        } elseif ($rawUrl !== '') {
            $fileUrl = $rawUrl;
            $fileExists = true;
        }

        $videoEmbedUrl = null;
        $videoDirectUrl = null;
        $targetVideo = $rawVideo !== ''
            ? $rawVideo
            : (preg_match('/(youtube\.com|youtu\.be|\.mp4|\.webm|\.ogg)/i', $fileUrl) ? $fileUrl : '');

        if ($targetVideo !== '') {
            if (preg_match('/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|v\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/i', $targetVideo, $m)) {
                $videoEmbedUrl = 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&modestbranding=1&playsinline=1&enablejsapi=1';
            } elseif (preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $targetVideo)) {
                $videoDirectUrl = $targetVideo;
            }
        }

        $ext = strtolower(pathinfo(parse_url($fileUrl, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        $finalFileUrl = ($fileUrl !== '' && $fileUrl !== $targetVideo)
            ? $fileUrl
            : ((!$videoEmbedUrl && !$videoDirectUrl) ? $fileUrl : '');

        return [
            'video_embed'  => $videoEmbedUrl,
            'video_direct' => $videoDirectUrl,
            'file_url'     => $finalFileUrl,
            'file_exists'  => $fileExists,
            'file_name'    => basename(parse_url($finalFileUrl, PHP_URL_PATH) ?? 'Dokumen_Materi'),
            'ext'          => $ext,
            'is_pdf'       => ($ext === 'pdf') && $finalFileUrl !== '',
            'is_image'     => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true) && $finalFileUrl !== '',
            'is_office'    => in_array($ext, ['doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'], true) && $finalFileUrl !== '',
        ];
    }

    private function ensureTablesReady(): void
    {
        if (!Cache::get('lms_tables_ready_v3')) {
            if (!Schema::hasTable('materi_reads')) {
                Schema::create('materi_reads', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('siswa_id')->index();
                    $table->unsignedBigInteger('materi_id')->index();
                    $table->timestamp('dibaca_pada')->nullable();
                    $table->timestamps();
                    $table->unique(['siswa_id', 'materi_id']);
                });
            }

            if (!Schema::hasTable('pengumpulan_tugas')) {
                Schema::create('pengumpulan_tugas', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('tugas_id')->index();
                    $table->unsignedBigInteger('siswa_id')->index();
                    $table->longText('jawaban_teks')->nullable();
                    $table->longText('jawaban_json')->nullable();
                    $table->longText('upload_json')->nullable();
                    $table->string('file_jawaban')->nullable();
                    $table->string('file_path')->nullable();
                    $table->string('tautan_tugas')->nullable();
                    $table->decimal('nilai', 5, 2)->nullable();
                    $table->text('catatan_guru')->nullable();
                    $table->string('status', 30)->default('terkumpul');
                    $table->timestamp('dikumpulkan_at')->nullable();
                    $table->timestamp('submitted_at')->nullable();
                    $table->timestamps();
                    $table->unique(['tugas_id', 'siswa_id']);
                });
            } else {
                Schema::table('pengumpulan_tugas', function (Blueprint $table) {
                    if (!Schema::hasColumn('pengumpulan_tugas', 'jawaban_json')) {
                        $table->longText('jawaban_json')->nullable()->after('jawaban_teks');
                    }
                    if (!Schema::hasColumn('pengumpulan_tugas', 'upload_json')) {
                        $table->longText('upload_json')->nullable()->after('jawaban_json');
                    }
                    if (!Schema::hasColumn('pengumpulan_tugas', 'file_jawaban')) {
                        $table->string('file_jawaban')->nullable()->after('upload_json');
                    }
                    if (!Schema::hasColumn('pengumpulan_tugas', 'dikumpulkan_at')) {
                        $table->timestamp('dikumpulkan_at')->nullable();
                    }
                });
            }

            Cache::put('lms_tables_ready_v3', true, now()->addHours(24));
        }
    }
}