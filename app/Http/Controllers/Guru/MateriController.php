<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Materi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MateriController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureMateriColumns();

        /** @var User|null $user */
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $sekolahId = $user->sekolah_id ?? null;
        $filterKelasId = $request->query('kelas_id');
        $filterMapelId = $request->query('mapel_id');

        // 1. Ambil daftar kelas yang diampu guru (atau semua kelas sekolah jika admin/superadmin)
        $daftarKelas = $this->getKelasGuru($user, $sekolahId);

        // 2. Ambil daftar mata pelajaran
        $daftarMapel = collect();
        if (class_exists(Mapel::class) && Schema::hasTable('mapels')) {
            $qMapel = Mapel::query();
            if (!empty($sekolahId) && Schema::hasColumn('mapels', 'sekolah_id')) {
                $qMapel->where('sekolah_id', $sekolahId);
            }
            $daftarMapel = $qMapel->orderBy('nama_mapel')->get();
        }

        // 3. Ambil daftar materi yang dibuat guru / di sekolah tersebut
        $qMateri = Materi::query();
        if (method_exists(Materi::class, 'kelas')) {
            $qMateri->with('kelas');
        }
        if (method_exists(Materi::class, 'mapel')) {
            $qMateri->with('mapel');
        }

        if (!empty($sekolahId) && Schema::hasColumn('materis', 'sekolah_id')) {
            $qMateri->where('sekolah_id', $sekolahId);
        }

        // Jika role murni guru, tampilkan materi miliknya atau materi pada kelas yang diampu
        if (($user->role ?? '') === 'guru' && Schema::hasColumn('materis', 'guru_id')) {
            $kelasIdsGuru = $daftarKelas->pluck('id')->filter()->values();
            $qMateri->where(function ($q) use ($user, $kelasIdsGuru) {
                $q->where('guru_id', $user->id);
                if ($kelasIdsGuru->isNotEmpty() && Schema::hasColumn('materis', 'kelas_id')) {
                    $q->orWhereIn('kelas_id', $kelasIdsGuru);
                }
            });
        }

        if (!empty($filterKelasId)) {
            $qMateri->where('kelas_id', (int) $filterKelasId);
        }

        if (!empty($filterMapelId)) {
            $qMateri->where('mapel_id', (int) $filterMapelId);
        }

        $daftarMateri = $qMateri->latest()->get();

        // Data materi jika sedang mode edit (?edit=ID)
        $editMateri = $request->filled('edit')
            ? $daftarMateri->firstWhere('id', (int) $request->query('edit'))
            : null;

        return view('guru.materi.index', compact(
            'user',
            'daftarKelas',
            'daftarMapel',
            'daftarMateri',
            'editMateri',
            'filterKelasId',
            'filterMapelId'
        ));
    }

    public function store(Request $request)
    {
        $this->ensureMateriColumns();

        /** @var User|null $user */
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $request->validate([
            'kelas_id'  => 'required|integer|exists:kelas,id',
            'mapel_id'  => 'required|integer|exists:mapels,id',
            'judul'     => 'required|string|max:255',
            'deskripsi' => 'nullable|string|max:1000',
            'konten'    => 'nullable|string',
            'video_url' => 'nullable|url|max:500',
            'file_materi' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx,ppt,pptx,xls,xlsx,mp4,webm|max:25600',
        ], [
            'kelas_id.required' => 'Pilih kelas tujuan materi.',
            'mapel_id.required' => 'Pilih mata pelajaran.',
            'judul.required'    => 'Judul materi wajib diisi.',
            'video_url.url'     => 'Tautan video harus berupa URL valid (misalnya https://youtu.be/...).',
            'file_materi.max'   => 'Ukuran berkas maksimal 25 MB.',
            'file_materi.mimes' => 'Format berkas harus PDF, Gambar (JPG/PNG/WEBP), Office, atau Video MP4.',
        ]);

        $filePath = null;
        if ($request->hasFile('file_materi')) {
            $folder = 'materi_pembelajaran/kelas_' . (int) $request->kelas_id;
            $filePath = $request->file('file_materi')->store($folder, 'public');
        }

        $payload = [
            'sekolah_id' => $user->sekolah_id ?? 1,
            'kelas_id'   => (int) $request->kelas_id,
            'mapel_id'   => (int) $request->mapel_id,
            'guru_id'    => $user->id,
            'judul'      => trim($request->judul),
            'deskripsi'  => $request->deskripsi,
            'konten'     => $request->konten,
            'video_url'  => $request->video_url,
            'file_path'  => $filePath,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Sesuaikan jika tabel materis memiliki kolom 'nama_materi' atau 'isi_materi'
        if (Schema::hasColumn('materis', 'nama_materi')) {
            $payload['nama_materi'] = trim($request->judul);
        }
        if (Schema::hasColumn('materis', 'isi_materi')) {
            $payload['isi_materi'] = $request->konten;
        }

        DB::table('materis')->insert($payload);

        return redirect()
            ->route('guru.materi.index', ['kelas_id' => $request->kelas_id, 'mapel_id' => $request->mapel_id])
            ->with('success', 'Materi pembelajaran berhasil diterbitkan ke ruang belajar siswa!');
    }

    public function update(Request $request, int|string $id)
    {
        $this->ensureMateriColumns();

        /** @var User|null $user */
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $materi = DB::table('materis')->where('id', (int) $id)->first();
        if (!$materi) {
            return back()->with('error', 'Data materi tidak ditemukan.');
        }

        $request->validate([
            'kelas_id'    => 'required|integer|exists:kelas,id',
            'mapel_id'    => 'required|integer|exists:mapels,id',
            'judul'       => 'required|string|max:255',
            'deskripsi'   => 'nullable|string|max:1000',
            'konten'      => 'nullable|string',
            'video_url'   => 'nullable|url|max:500',
            'file_materi' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx,ppt,pptx,xls,xlsx,mp4,webm|max:25600',
        ]);

        $filePath = $materi->file_path ?? null;
        if ($request->hasFile('file_materi')) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            $folder = 'materi_pembelajaran/kelas_' . (int) $request->kelas_id;
            $filePath = $request->file('file_materi')->store($folder, 'public');
        } elseif ($request->boolean('hapus_file_lama') && $filePath) {
            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = null;
        }

        $payload = [
            'kelas_id'   => (int) $request->kelas_id,
            'mapel_id'   => (int) $request->mapel_id,
            'judul'      => trim($request->judul),
            'deskripsi'  => $request->deskripsi,
            'konten'     => $request->konten,
            'video_url'  => $request->video_url,
            'file_path'  => $filePath,
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('materis', 'nama_materi')) {
            $payload['nama_materi'] = trim($request->judul);
        }
        if (Schema::hasColumn('materis', 'isi_materi')) {
            $payload['isi_materi'] = $request->konten;
        }

        DB::table('materis')->where('id', (int) $id)->update($payload);

        return redirect()
            ->route('guru.materi.index', ['kelas_id' => $request->kelas_id, 'mapel_id' => $request->mapel_id])
            ->with('success', 'Perubahan materi pembelajaran berhasil disimpan!');
    }

    public function destroy(int|string $id)
    {
        $materi = DB::table('materis')->where('id', (int) $id)->first();
        if (!$materi) {
            return back()->with('error', 'Materi tidak ditemukan.');
        }

        if (!empty($materi->file_path) && Storage::disk('public')->exists($materi->file_path)) {
            Storage::disk('public')->delete($materi->file_path);
        }

        DB::table('materis')->where('id', (int) $id)->delete();

        return redirect()->route('guru.materi.index')->with('success', 'Materi pembelajaran berhasil dihapus.');
    }

    private function getKelasGuru(User $user, mixed $sekolahId)
    {
        if (!class_exists(Kelas::class) || !Schema::hasTable('kelas')) {
            return collect();
        }

        $qKelas = Kelas::query();
        if (!empty($sekolahId) && Schema::hasColumn('kelas', 'sekolah_id')) {
            $qKelas->where('sekolah_id', $sekolahId);
        }

        // Jika role guru, utamakan kelas tempat dia menjadi wali kelas atau terdaftar di pivot guru_kelas
        if (($user->role ?? '') === 'guru') {
            $guruRecord = class_exists(Guru::class) && Schema::hasTable('gurus')
                ? Guru::where('user_id', $user->id)->first()
                : null;
            $guruIdAlt = $guruRecord?->id;

            $kelasTertaut = (clone $qKelas)->where(function ($q) use ($user, $guruIdAlt) {
                if (Schema::hasColumn('kelas', 'guru_id')) {
                    $q->where('guru_id', $user->id);
                    if ($guruIdAlt) {
                        $q->orWhere('guru_id', $guruIdAlt);
                    }
                }
                if (Schema::hasTable('guru_kelas')) {
                    $q->orWhereIn('id', function ($sub) use ($user, $guruIdAlt) {
                        $sub->select('kelas_id')->from('guru_kelas')->where('guru_id', $user->id);
                        if ($guruIdAlt) {
                            $sub->orWhere('guru_id', $guruIdAlt);
                        }
                    });
                }
            })->orderBy('nama_kelas')->get();

            // Jika guru mapel (misal Guru Agama/PJOK) mengajar lintas kelas, tampilkan semua kelas di sekolahnya
            if ($kelasTertaut->isNotEmpty()) {
                return $kelasTertaut;
            }
        }

        return $qKelas->orderBy('nama_kelas')->get();
    }

    private function ensureMateriColumns(): void
    {
        if (Cache::get('lms_materis_columns_ok')) {
            return;
        }

        if (!Schema::hasTable('materis')) {
            Schema::create('materis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sekolah_id')->nullable()->default(1)->index();
                $table->unsignedBigInteger('kelas_id')->nullable()->index();
                $table->unsignedBigInteger('mapel_id')->nullable()->index();
                $table->unsignedBigInteger('guru_id')->nullable()->index();
                $table->string('judul');
                $table->text('deskripsi')->nullable();
                $table->longText('konten')->nullable();
                $table->string('video_url')->nullable();
                $table->string('file_path')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('materis', function (Blueprint $table) {
                if (!Schema::hasColumn('materis', 'sekolah_id')) {
                    $table->unsignedBigInteger('sekolah_id')->nullable()->default(1)->after('id');
                }
                if (!Schema::hasColumn('materis', 'kelas_id')) {
                    $table->unsignedBigInteger('kelas_id')->nullable()->after('sekolah_id')->index();
                }
                if (!Schema::hasColumn('materis', 'mapel_id')) {
                    $table->unsignedBigInteger('mapel_id')->nullable()->after('kelas_id')->index();
                }
                if (!Schema::hasColumn('materis', 'guru_id')) {
                    $table->unsignedBigInteger('guru_id')->nullable()->after('mapel_id')->index();
                }
                if (!Schema::hasColumn('materis', 'judul')) {
                    $table->string('judul')->nullable()->after('guru_id');
                }
                if (!Schema::hasColumn('materis', 'deskripsi')) {
                    $table->text('deskripsi')->nullable();
                }
                if (!Schema::hasColumn('materis', 'konten')) {
                    $table->longText('konten')->nullable();
                }
                if (!Schema::hasColumn('materis', 'video_url')) {
                    $table->string('video_url')->nullable();
                }
                if (!Schema::hasColumn('materis', 'file_path')) {
                    $table->string('file_path')->nullable();
                }
            });
        }

        Cache::put('lms_materis_columns_ok', true, now()->addHours(24));
    }
}
