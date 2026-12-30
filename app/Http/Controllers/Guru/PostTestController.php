<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Materi;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PostTestController extends Controller
{
    public static function ensureTablesReady(): void
    {
        if (!Schema::hasTable('post_tests')) {
            Schema::create('post_tests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sekolah_id')->nullable()->index();
                $table->unsignedBigInteger('guru_id')->nullable()->index();
                $table->unsignedBigInteger('materi_id')->index();
                $table->unsignedBigInteger('mapel_id')->nullable()->index();
                $table->unsignedBigInteger('kelas_id')->nullable()->index();
                $table->string('judul');
                $table->unsignedInteger('kkm')->default(75);
                $table->unsignedInteger('durasi')->default(15);
                $table->string('status', 20)->default('aktif');
                $table->longText('butir_soal')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('post_test_results')) {
            Schema::create('post_test_results', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('post_test_id')->index();
                $table->unsignedBigInteger('materi_id')->index();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->unsignedInteger('jumlah_benar')->default(0);
                $table->unsignedInteger('total_soal')->default(0);
                $table->decimal('nilai', 5, 2)->default(0);
                $table->boolean('lulus')->default(false);
                $table->longText('jawaban_json')->nullable();
                $table->timestamp('selesai_at')->nullable();
                $table->timestamps();
            });
        }
    }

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
     * Filter query Materi berdasarkan guru yang sedang login
     */
    private function queryMateriByGuru(?Guru $guru, $user, ?int $sekolahId)
    {
        return Materi::with(['kelas', 'mapel'])
            ->when($sekolahId && Schema::hasColumn('materis', 'sekolah_id'), function ($q) use ($sekolahId) {
                $q->where('sekolah_id', $sekolahId);
            })
            ->when(Schema::hasColumn('materis', 'guru_id') && !empty($guru?->id), function ($q) use ($guru) {
                $q->where('guru_id', $guru->id);
            })
            ->when(!Schema::hasColumn('materis', 'guru_id') && Schema::hasColumn('materis', 'user_id') && !empty($user?->id), function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->when(!empty($guru?->kelas_id) && Schema::hasColumn('materis', 'kelas_id'), function ($q) use ($guru) {
                $q->where('kelas_id', $guru->kelas_id);
            })
            ->when(!empty($guru?->mapel_id) && Schema::hasColumn('materis', 'mapel_id'), function ($q) use ($guru) {
                $q->where('mapel_id', $guru->mapel_id);
            })
            ->orderByDesc('id');
    }

    public function index(Request $request)
    {
        self::ensureTablesReady();

        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $daftarMateri = $this->queryMateriByGuru($guru, $user, $sekolahId)->get();

        $daftarPostTest = DB::table('post_tests')
            ->when($sekolahId, fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($guru?->id), fn($q) => $q->where('guru_id', $guru->id))
            ->orderByDesc('id')
            ->get()
            ->map(function ($pt) use ($daftarMateri) {
                $materi = $daftarMateri->firstWhere('id', $pt->materi_id);
                $pt->materi = $materi;
                $pt->soal_list = json_decode((string) ($pt->butir_soal ?? '[]'), true) ?: [];
                $pt->jumlah_peserta = DB::table('post_test_results')->where('post_test_id', $pt->id)->count();
                return $pt;
            });

        $editPostTest = null;
        if ($request->filled('edit')) {
            $editPostTest = DB::table('post_tests')
                ->where('id', (int) $request->query('edit'))
                ->when($sekolahId, fn($q) => $q->where('sekolah_id', $sekolahId))
                ->when(!empty($guru?->id), fn($q) => $q->where('guru_id', $guru->id))
                ->first();

            if ($editPostTest) {
                $editPostTest->soal_list = json_decode((string) ($editPostTest->butir_soal ?? '[]'), true) ?: [];
            }
        }

        return view('guru.posttest.index', compact('guru', 'daftarMateri', 'daftarPostTest', 'editPostTest'));
    }

    public function store(Request $request)
    {
        self::ensureTablesReady();

        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $validated = $request->validate([
            'materi_id'       => 'required|integer|exists:materis,id',
            'judul'           => 'required|string|max:255',
            'kkm'             => 'nullable|integer|min:1|max:100',
            'durasi'          => 'nullable|integer|min:1|max:180',
            'status'          => 'nullable|in:aktif,draft',
            'soal'            => 'required|array|min:1',
            'soal.*.pertanyaan' => 'required|string',
            'soal.*.opsi_a'     => 'required|string',
            'soal.*.opsi_b'     => 'required|string',
            'soal.*.opsi_c'     => 'nullable|string',
            'soal.*.opsi_d'     => 'nullable|string',
            'soal.*.kunci'      => 'required|in:A,B,C,D',
            'soal.*.pembahasan' => 'nullable|string',
        ], [
            'materi_id.required' => 'Pilih materi pembelajaran terlebih dahulu.',
            'judul.required'     => 'Judul Post-Test wajib diisi.',
            'soal.required'      => 'Minimal harus ada 1 butir soal Post-Test.',
        ]);

        $materi = $this->queryMateriByGuru($guru, $user, $sekolahId)
            ->findOrFail((int) $validated['materi_id']);

        $butirSoal = collect($validated['soal'])->values()->map(fn($item) => [
            'pertanyaan' => trim((string) $item['pertanyaan']),
            'opsi_a'     => trim((string) $item['opsi_a']),
            'opsi_b'     => trim((string) $item['opsi_b']),
            'opsi_c'     => trim((string) ($item['opsi_c'] ?? '')),
            'opsi_d'     => trim((string) ($item['opsi_d'] ?? '')),
            'kunci'      => strtoupper((string) $item['kunci']),
            'pembahasan' => trim((string) ($item['pembahasan'] ?? '')),
        ])->all();

        DB::table('post_tests')->insert([
            'sekolah_id' => $sekolahId ?? $materi->sekolah_id ?? null,
            'guru_id'    => $guru->id ?? null,
            'materi_id'  => $materi->id,
            'mapel_id'   => $materi->mapel_id ?? null,
            'kelas_id'   => $materi->kelas_id ?? null,
            'judul'      => $validated['judul'],
            'kkm'        => (int) ($validated['kkm'] ?? 75),
            'durasi'     => (int) ($validated['durasi'] ?? 15),
            'status'     => $validated['status'] ?? 'aktif',
            'butir_soal' => json_encode($butirSoal, JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('guru.posttest.index')
            ->with('success', 'Soal Post-Test berhasil disimpan dan siap dikerjakan siswa setelah menyelesaikan materi.');
    }

    public function update(Request $request, int $id)
    {
        self::ensureTablesReady();

        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $postTest = DB::table('post_tests')
            ->where('id', $id)
            ->when($sekolahId, fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($guru?->id), fn($q) => $q->where('guru_id', $guru->id))
            ->first();

        abort_if(!$postTest, 404);

        $validated = $request->validate([
            'materi_id'       => 'required|integer|exists:materis,id',
            'judul'           => 'required|string|max:255',
            'kkm'             => 'nullable|integer|min:1|max:100',
            'durasi'          => 'nullable|integer|min:1|max:180',
            'status'          => 'nullable|in:aktif,draft',
            'soal'            => 'required|array|min:1',
            'soal.*.pertanyaan' => 'required|string',
            'soal.*.opsi_a'     => 'required|string',
            'soal.*.opsi_b'     => 'required|string',
            'soal.*.opsi_c'     => 'nullable|string',
            'soal.*.opsi_d'     => 'nullable|string',
            'soal.*.kunci'      => 'required|in:A,B,C,D',
            'soal.*.pembahasan' => 'nullable|string',
        ]);

        $materi = $this->queryMateriByGuru($guru, $user, $sekolahId)
            ->findOrFail((int) $validated['materi_id']);

        $butirSoal = collect($validated['soal'])->values()->map(fn($item) => [
            'pertanyaan' => trim((string) $item['pertanyaan']),
            'opsi_a'     => trim((string) $item['opsi_a']),
            'opsi_b'     => trim((string) $item['opsi_b']),
            'opsi_c'     => trim((string) ($item['opsi_c'] ?? '')),
            'opsi_d'     => trim((string) ($item['opsi_d'] ?? '')),
            'kunci'      => strtoupper((string) $item['kunci']),
            'pembahasan' => trim((string) ($item['pembahasan'] ?? '')),
        ])->all();

        DB::table('post_tests')
            ->where('id', $id)
            ->when($sekolahId, fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($guru?->id), fn($q) => $q->where('guru_id', $guru->id))
            ->update([
                'materi_id'  => $materi->id,
                'mapel_id'   => $materi->mapel_id ?? null,
                'kelas_id'   => $materi->kelas_id ?? null,
                'judul'      => $validated['judul'],
                'kkm'        => (int) ($validated['kkm'] ?? 75),
                'durasi'     => (int) ($validated['durasi'] ?? 15),
                'status'     => $validated['status'] ?? 'aktif',
                'butir_soal' => json_encode($butirSoal, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);

        return redirect()->route('guru.posttest.index')
            ->with('success', 'Soal Post-Test berhasil diperbarui!');
    }

    public function destroy(int $id)
    {
        self::ensureTablesReady();

        $user = Auth::user();
        $guru = $this->resolveGuruProfile();
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $postTest = DB::table('post_tests')
            ->where('id', $id)
            ->when($sekolahId, fn($q) => $q->where('sekolah_id', $sekolahId))
            ->when(!empty($guru?->id), fn($q) => $q->where('guru_id', $guru->id))
            ->first();

        abort_if(!$postTest, 404);

        DB::table('post_test_results')->where('post_test_id', $id)->delete();
        DB::table('post_tests')->where('id', $id)->delete();

        return redirect()->route('guru.posttest.index')
            ->with('success', 'Post-Test berhasil dihapus.');
    }
}