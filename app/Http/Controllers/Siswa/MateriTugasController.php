<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Mapel;
use App\Models\Materi;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Models\User;
use App\Services\FileCompressionService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MateriTugasController extends Controller
{
    private string $timezone = 'Asia/Jakarta';

    public function index(Request $request)
    {
        $this->ensureTablesReady();

        /** @var Siswa|User|null $siswa */
        $siswa = Auth::guard('siswa')->user() ?? Auth::user();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        if (method_exists($siswa, 'kelas') && !$siswa->relationLoaded('kelas')) {
            $siswa->load('kelas');
        }

        $kelasId = $siswa->kelas_id ?? null;
        $sekolahId = $siswa->sekolah_id ?? null;
        $filterMapelId = $request->query('mapel_id');
        $filterTab = in_array($request->query('tab'), ['semua', 'materi', 'tugas'], true)
            ? (string) $request->query('tab')
            : 'semua';

        // 1. Daftar Mata Pelajaran Khusus Kelas Siswa
        $daftarMapel = $this->getMapelKelas($siswa, $kelasId, $sekolahId);
        $mapelIdsKelas = $daftarMapel->pluck('id')->filter()->values();

        // 2. Daftar Materi Pembelajaran Berurutan + Status Kunci
        $daftarMateri = $this->getMateriKelas((int) $siswa->id, $kelasId, $sekolahId, $filterMapelId, $mapelIdsKelas);
        $semuaMateriSelesai = $daftarMateri->isEmpty() || $daftarMateri->every(fn($m) => (bool) $m->is_completed);

        // 3. Daftar Tugas / LKPD Berurutan + Status Kunci
        $daftarTugas = $this->getTugasKelas((int) $siswa->id, $kelasId, $sekolahId, $filterMapelId, $mapelIdsKelas, $semuaMateriSelesai);

        // 4. Tentukan Item Aktif yang Ditampilkan di Panel Utama
        $selectedType = 'materi';
        $selectedItem = null;

        if ($request->filled('tugas')) {
            $kandidatTugas = $daftarTugas->firstWhere('id', (int) $request->query('tugas'));
            if ($kandidatTugas && $kandidatTugas->is_unlocked) {
                $selectedItem = $kandidatTugas;
                $selectedType = 'tugas';
            } elseif ($kandidatTugas) {
                session()->flash('error', 'Tugas masih terkunci! Selesaikan seluruh modul materi dan tugas sebelumnya terlebih dahulu.');
            }
        } elseif ($request->filled('materi')) {
            $kandidatMateri = $daftarMateri->firstWhere('id', (int) $request->query('materi'));
            if ($kandidatMateri && $kandidatMateri->is_unlocked) {
                $selectedItem = $kandidatMateri;
                $selectedType = 'materi';
            } elseif ($kandidatMateri) {
                session()->flash('error', 'Modul masih terkunci! Selesaikan modul sebelumnya terlebih dahulu.');
            }
        }

        if (!$selectedItem) {
            if ($filterTab === 'tugas' && $daftarTugas->where('is_unlocked', true)->isNotEmpty()) {
                $selectedItem = $daftarTugas->where('is_unlocked', true)->where('is_completed', false)->first()
                    ?? $daftarTugas->where('is_unlocked', true)->last();
                $selectedType = 'tugas';
            } elseif ($daftarMateri->where('is_unlocked', true)->isNotEmpty()) {
                $selectedItem = $daftarMateri->where('is_unlocked', true)->where('is_completed', false)->first()
                    ?? $daftarMateri->where('is_unlocked', true)->last();
                $selectedType = 'materi';
            } elseif ($daftarTugas->where('is_unlocked', true)->isNotEmpty()) {
                $selectedItem = $daftarTugas->where('is_unlocked', true)->first();
                $selectedType = 'tugas';
            }
        }

        // Hitung progres keseluruhan mapel/kelas saat ini
        $totalItem = $daftarMateri->count() + $daftarTugas->count();
        $itemSelesai = $daftarMateri->where('is_completed', true)->count() + $daftarTugas->where('is_completed', true)->count();
        $persenProgres = $totalItem > 0 ? (int) round(($itemSelesai / $totalItem) * 100) : 0;

        return view('siswa.materi_tugas', compact(
            'siswa',
            'daftarMapel',
            'daftarMateri',
            'daftarTugas',
            'selectedItem',
            'selectedType',
            'filterMapelId',
            'filterTab',
            'persenProgres',
            'itemSelesai',
            'totalItem'
        ));
    }

    public function showMateri(int|string $id)
    {
        return redirect()->route('siswa.belajar.index', ['materi' => (int) $id, 'tab' => 'materi']);
    }

    public function showTugas(int|string $id)
    {
        return redirect()->route('siswa.belajar.index', ['tugas' => (int) $id, 'tab' => 'tugas']);
    }

    /**
     * Konfirmasi siswa telah membaca teks / menonton video / membuka PDF modul
     * sehingga modul atau tugas berikutnya terbuka.
     */
    public function selesaiMateri(Request $request, int|string $id)
    {
        $this->ensureTablesReady();

        /** @var Siswa|User|null $siswa */
        $siswa = Auth::guard('siswa')->user() ?? Auth::user();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $materiId = (int) $id;
        $materi = Materi::findOrFail($materiId);

        // Pastikan modul sebelumnya sudah diselesaikan
        $materiSebelumnya = Materi::where('kelas_id', $siswa->kelas_id)
            ->when($materi->mapel_id, fn($q) => $q->where('mapel_id', $materi->mapel_id))
            ->where('id', '<', $materi->id)
            ->orderBy('id', 'desc')
            ->first();

        if ($materiSebelumnya) {
            $sudahSelesaiSebelumnya = DB::table('materi_reads')
                ->where('siswa_id', $siswa->id)
                ->where('materi_id', $materiSebelumnya->id)
                ->exists();

            if (!$sudahSelesaiSebelumnya) {
                return redirect()->route('siswa.belajar.index', ['materi' => $materiSebelumnya->id, 'tab' => 'materi'])
                    ->with('error', 'Selesaikan modul sebelumnya terlebih dahulu.');
            }
        }

        DB::table('materi_reads')->updateOrInsert(
            ['siswa_id' => $siswa->id, 'materi_id' => $materi->id],
            [
                'dibaca_pada' => Carbon::now($this->timezone),
                'updated_at'  => now(),
                'created_at'  => now(),
            ]
        );

        // Cari materi berikutnya yang sekarang terbuka
        $materiBerikutnya = Materi::where('kelas_id', $siswa->kelas_id)
            ->when($materi->mapel_id, fn($q) => $q->where('mapel_id', $materi->mapel_id))
            ->where('id', '>', $materi->id)
            ->orderBy('id', 'asc')
            ->first();

        if ($materiBerikutnya) {
            return redirect()->route('siswa.belajar.index', [
                'materi'   => $materiBerikutnya->id,
                'mapel_id' => $request->input('mapel_id'),
                'tab'      => 'materi',
            ])->with('success', 'Modul selesai dipelajari! Modul berikutnya sekarang sudah terbuka.');
        }

        // Jika semua materi selesai, arahkan ke tugas pertama
        $tugasPertama = Tugas::where('kelas_id', $siswa->kelas_id)
            ->when($materi->mapel_id, fn($q) => $q->where('mapel_id', $materi->mapel_id))
            ->orderBy('id', 'asc')
            ->first();

        if ($tugasPertama) {
            return redirect()->route('siswa.belajar.index', [
                'tugas'    => $tugasPertama->id,
                'mapel_id' => $request->input('mapel_id'),
                'tab'      => 'tugas',
            ])->with('success', 'Semua modul materi selesai! Tugas sekarang sudah terbuka untuk dikerjakan.');
        }

        return redirect()->route('siswa.belajar.index', [
            'materi'   => $materi->id,
            'mapel_id' => $request->input('mapel_id'),
            'tab'      => 'materi',
        ])->with('success', 'Selamat! Seluruh modul pembelajaran telah selesai dipelajari.');
    }

    public function kumpulkanTugas(Request $request, int|string $id)
    {
        $this->ensureTablesReady();

        /** @var Siswa|User|null $siswa */
        $siswa = Auth::guard('siswa')->user() ?? Auth::user();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $tugasId = (int) $id;

        if (class_exists(Tugas::class) && Schema::hasTable('tugas')) {
            $tugasQuery = Tugas::where('id', $tugasId);
            if (!empty($siswa->kelas_id) && Schema::hasColumn('tugas', 'kelas_id')) {
                $tugasQuery->where('kelas_id', $siswa->kelas_id);
            }
            if (!$tugasQuery->exists()) {
                return back()->with('error', 'Tugas tidak ditemukan atau bukan untuk kelas Anda.');
            }
        }

        $request->validate([
            'jawaban_teks' => 'nullable|string|max:15000',
            'file_tugas'   => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx,ppt,pptx,xls,xlsx,zip,mp4|max:25600',
            'tautan_tugas' => 'nullable|url|max:500',
        ], [
            'file_tugas.max'   => 'Ukuran berkas maksimal 25 MB.',
            'file_tugas.mimes' => 'Format file harus PDF, Gambar (JPG/PNG/WEBP), Office, ZIP, atau MP4.',
            'tautan_tugas.url' => 'Format tautan tidak valid (pastikan diawali http:// atau https://).',
        ]);

        $existing = DB::table('pengumpulan_tugas')
            ->where('tugas_id', $tugasId)
            ->where('siswa_id', $siswa->id)
            ->first();

        $hasOldFile = $existing && !empty($existing->file_path);

        if (!$request->filled('jawaban_teks') && !$request->hasFile('file_tugas') && !$request->filled('tautan_tugas') && !$hasOldFile) {
            return back()->withInput()->with('error', 'Isi jawaban teks, unggah foto/berkas, atau sertakan tautan tugas terlebih dahulu.');
        }

        $filePath = $existing->file_path ?? null;
        $compressionNote = '';
        if ($request->hasFile('file_tugas')) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }

            $uploadedFile = $request->file('file_tugas');
            $folder = 'pengumpulan_tugas/kelas_' . ($siswa->kelas_id ?? 'umum');
            $compressedResult = app(FileCompressionService::class)->storeCompressed($uploadedFile, $folder, 'public');
            $filePath = $compressedResult['path'];
            if ($compressedResult['compressed']) {
                $compressionNote = ' (File otomatis dikompres sistem)';
            }
        }

        $now = Carbon::now($this->timezone);

        if ($existing) {
            DB::table('pengumpulan_tugas')
                ->where('id', $existing->id)
                ->update([
                    'jawaban_teks' => $request->input('jawaban_teks'),
                    'file_path'    => $filePath,
                    'tautan_tugas' => $request->input('tautan_tugas'),
                    'status'       => 'dikumpulkan',
                    'submitted_at' => $now,
                    'updated_at'   => $now,
                ]);
        } else {
            DB::table('pengumpulan_tugas')->insert([
                'tugas_id'     => $tugasId,
                'siswa_id'     => $siswa->id,
                'jawaban_teks' => $request->input('jawaban_teks'),
                'file_path'    => $filePath,
                'tautan_tugas' => $request->input('tautan_tugas'),
                'status'       => 'dikumpulkan',
                'submitted_at' => $now,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }

        return redirect()
            ->route('siswa.belajar.index', ['tugas' => $tugasId, 'tab' => 'tugas'])
            ->with('success', 'Jawaban tugas berhasil dikirim!' . $compressionNote . ' Modul/tugas berikutnya kini sudah terbuka.');
    }

    private function getMapelKelas(Siswa|User $siswa, mixed $kelasId, mixed $sekolahId): Collection
    {
        if (!class_exists(Mapel::class) || !Schema::hasTable('mapels') || empty($kelasId)) {
            return collect();
        }

        $mapelQuery = Mapel::query();

        if (!empty($sekolahId) && Schema::hasColumn('mapels', 'sekolah_id')) {
            $mapelQuery->where('sekolah_id', $sekolahId);
        }

        if (Schema::hasTable('kelas_mapel')) {
            $mapelQuery->whereHas('kelases', fn($q) => $q->where('kelas.id', $kelasId));
        } elseif (Schema::hasColumn('mapels', 'kelas_id')) {
            $mapelQuery->where('kelas_id', $kelasId);
        } elseif (!empty($siswa->kelas?->tingkat) && Schema::hasColumn('mapels', 'tingkat')) {
            $mapelQuery->where('tingkat', $siswa->kelas->tingkat);
        } elseif (Schema::hasTable('materis') && Schema::hasColumn('materis', 'kelas_id') && Schema::hasColumn('materis', 'mapel_id')) {
            $mapelIds = Materi::where('kelas_id', $kelasId)->whereNotNull('mapel_id')->pluck('mapel_id')->unique();
            $mapelQuery->whereIn('id', $mapelIds);
        } else {
            $mapelQuery->whereRaw('1 = 0');
        }

        return $mapelQuery->orderBy('nama_mapel')->get();
    }

    private function getMateriKelas(int $siswaId, mixed $kelasId, mixed $sekolahId, mixed $filterMapelId, Collection $mapelIdsKelas): Collection
    {
        if (!class_exists(Materi::class) || !Schema::hasTable('materis') || empty($kelasId)) {
            return collect();
        }

        $qMateri = Materi::query();

        if (method_exists(Materi::class, 'mapel')) {
            $qMateri->with('mapel');
        }
        if (method_exists(Materi::class, 'guru')) {
            $qMateri->with('guru');
        }

        if (!empty($sekolahId) && Schema::hasColumn('materis', 'sekolah_id')) {
            $qMateri->where('sekolah_id', $sekolahId);
        }

        if (Schema::hasColumn('materis', 'kelas_id')) {
            $qMateri->where('kelas_id', $kelasId);
        } elseif (Schema::hasTable('kelas_materi')) {
            $qMateri->whereHas('kelases', fn($q) => $q->where('kelas.id', $kelasId));
        } elseif ($mapelIdsKelas->isNotEmpty() && Schema::hasColumn('materis', 'mapel_id')) {
            $qMateri->whereIn('mapel_id', $mapelIdsKelas);
        } else {
            $qMateri->whereRaw('1 = 0');
        }

        if (!empty($filterMapelId) && Schema::hasColumn('materis', 'mapel_id')) {
            $qMateri->where('mapel_id', (int) $filterMapelId);
        }

        $dibacaIds = DB::table('materi_reads')
            ->where('siswa_id', $siswaId)
            ->pluck('materi_id')
            ->map(fn($id) => (int) $id)
            ->toArray();

        $prevSelesai = true;

        return $qMateri->orderBy('id', 'asc')->get()->map(function ($item, $index) use ($dibacaIds, &$prevSelesai) {
            $sudahDibaca = in_array((int) $item->id, $dibacaIds, true);
            $item->media_resolved = $this->resolveMediaInfo($item);
            $item->nomor_urut     = $index + 1;
            $item->is_unlocked    = $prevSelesai;
            $item->is_completed   = $sudahDibaca;

            $prevSelesai = $sudahDibaca;
            return $item;
        });
    }

    private function getTugasKelas(int $siswaId, mixed $kelasId, mixed $sekolahId, mixed $filterMapelId, Collection $mapelIdsKelas, bool $semuaMateriSelesai = true): Collection
    {
        if (!class_exists(Tugas::class) || !Schema::hasTable('tugas') || empty($kelasId)) {
            return collect();
        }

        $qTugas = Tugas::query();

        if (method_exists(Tugas::class, 'mapel')) {
            $qTugas->with('mapel');
        }

        if (!empty($sekolahId) && Schema::hasColumn('tugas', 'sekolah_id')) {
            $qTugas->where('sekolah_id', $sekolahId);
        }

        if (Schema::hasColumn('tugas', 'kelas_id')) {
            $qTugas->where('kelas_id', $kelasId);
        } elseif (Schema::hasTable('kelas_tugas')) {
            $qTugas->whereHas('kelases', fn($q) => $q->where('kelas.id', $kelasId));
        } elseif ($mapelIdsKelas->isNotEmpty() && Schema::hasColumn('tugas', 'mapel_id')) {
            $qTugas->whereIn('mapel_id', $mapelIdsKelas);
        } else {
            $qTugas->whereRaw('1 = 0');
        }

        if (!empty($filterMapelId) && Schema::hasColumn('tugas', 'mapel_id')) {
            $qTugas->where('mapel_id', (int) $filterMapelId);
        }

        $pengumpulanMap = DB::table('pengumpulan_tugas')
            ->where('siswa_id', $siswaId)
            ->get()
            ->keyBy('tugas_id');

        $now = Carbon::now($this->timezone);
        $prevTugasSelesai = $semuaMateriSelesai;

        return $qTugas->orderBy('id', 'asc')->get()->map(function ($item, $index) use ($pengumpulanMap, $now, &$prevTugasSelesai) {
            $kumpulan = $pengumpulanMap->get($item->id);
            $sudahKumpul = !is_null($kumpulan);

            $item->media_resolved = $this->resolveMediaInfo($item);
            $item->pengumpulan    = $kumpulan;
            $item->nomor_urut     = $index + 1;
            $item->is_unlocked    = $prevTugasSelesai;
            $item->is_completed   = $sudahKumpul;
            $item->is_overdue     = !empty($item->deadline)
                ? $now->gt(Carbon::parse($item->deadline, $this->timezone))
                : false;

            $prevTugasSelesai = $sudahKumpul;
            return $item;
        });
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

        // Ekstrak ID Video YouTube dari semua format link (watch, youtu.be, shorts, live, embed)
        $videoEmbedUrl = null;
        $videoDirectUrl = null;
        $targetVideo = $rawVideo !== ''
            ? $rawVideo
            : (preg_match('/(youtube\.com|youtu\.be|\.mp4|\.webm|\.ogg)/i', $fileUrl) ? $fileUrl : '');

        if ($targetVideo !== '') {
            if (preg_match('/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|v\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/i', $targetVideo, $m)) {
                $videoEmbedUrl = 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&modestbranding=1&playsinline=1';
            } elseif (preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $targetVideo)) {
                $videoDirectUrl = $targetVideo;
            }
        }

        $ext = strtolower(pathinfo(parse_url($fileUrl, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        $isPdf = ($ext === 'pdf');
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true);
        $isOffice = in_array($ext, ['doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'], true);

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
            'is_pdf'       => $isPdf && $finalFileUrl !== '',
            'is_image'     => $isImage && $finalFileUrl !== '',
            'is_office'    => $isOffice && $finalFileUrl !== '',
        ];
    }

    private function simpanGambarTerkompres(UploadedFile $file, string $folder, int $maxDim = 1280, int $quality = 75): string
    {
        $rawContent = file_get_contents($file->getRealPath());
        $srcImage = @imagecreatefromstring($rawContent);

        if (!$srcImage) {
            return $file->store($folder, 'public');
        }

        if (function_exists('exif_read_data') && in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg'], true)) {
            $exif = @exif_read_data($file->getRealPath());
            $orientation = $exif['Orientation'] ?? 1;
            $srcImage = match ($orientation) {
                3 => imagerotate($srcImage, 180, 0),
                6 => imagerotate($srcImage, -90, 0),
                8 => imagerotate($srcImage, 90, 0),
                default => $srcImage,
            };
        }

        $origW = imagesx($srcImage);
        $origH = imagesy($srcImage);

        if ($origW > $maxDim || $origH > $maxDim) {
            if ($origW > $origH) {
                $newW = $maxDim;
                $newH = (int) round(($origH * $maxDim) / $origW);
            } else {
                $newH = $maxDim;
                $newW = (int) round(($origW * $maxDim) / $origH);
            }
        } else {
            $newW = $origW;
            $newH = $origH;
        }

        $dstImage = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dstImage, 255, 255, 255);
        imagefill($dstImage, 0, 0, $white);
        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        ob_start();
        imagejpeg($dstImage, null, $quality);
        $jpegData = ob_get_clean();

        imagedestroy($srcImage);
        imagedestroy($dstImage);

        $filename = $folder . '/' . uniqid('tugas_', true) . '.jpg';
        Storage::disk('public')->put($filename, $jpegData);

        return $filename;
    }

    private function ensureTablesReady(): void
    {
        if (!Cache::get('lms_tables_ready_v2')) {
            if (!Schema::hasTable('pengumpulan_tugas')) {
                Schema::create('pengumpulan_tugas', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('tugas_id')->index();
                    $table->unsignedBigInteger('siswa_id')->index();
                    $table->longText('jawaban_teks')->nullable();
                    $table->string('file_path')->nullable();
                    $table->string('tautan_tugas')->nullable();
                    $table->decimal('nilai', 5, 2)->nullable();
                    $table->text('catatan_guru')->nullable();
                    $table->string('status', 30)->default('dikumpulkan');
                    $table->timestamp('submitted_at')->nullable();
                    $table->timestamps();
                    $table->unique(['tugas_id', 'siswa_id']);
                });
            }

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

            Cache::put('lms_tables_ready_v2', true, now()->addHours(24));
        }
    }
}
