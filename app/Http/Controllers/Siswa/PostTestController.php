<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Guru\PostTestController as GuruPostTestController;
use App\Models\Materi;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PostTestController extends Controller
{
    private function resolveSiswa()
    {
        if (Auth::guard('siswa')->check()) {
            return Auth::guard('siswa')->user();
        }

        $user = Auth::user();
        if (!$user) {
            abort(403, 'Silakan login sebagai siswa terlebih dahulu.');
        }

        if (Schema::hasTable('siswas')) {
            $siswa = Siswa::where('user_id', $user->id)->first();
            if ($siswa) {
                return $siswa;
            }
        }

        return $user;
    }

    public function show(int $materiId)
    {
        GuruPostTestController::ensureTablesReady();

        $siswa = $this->resolveSiswa();
        $materi = Materi::with(['mapel', 'kelas'])->findOrFail($materiId);

        // Pastikan siswa sudah menyelesaikan materi ini terlebih dahulu
        $sudahSelesaiMateri = Schema::hasTable('materi_reads') && DB::table('materi_reads')
            ->where('siswa_id', $siswa->id)
            ->where('materi_id', $materi->id)
            ->exists();

        if (!$sudahSelesaiMateri) {
            return redirect()->route('siswa.modul.show', $materi->id)
                ->with('error', 'Selesaikan materi pembelajaran terlebih dahulu untuk membuka Post-Test.');
        }

        $postTest = DB::table('post_tests')
            ->where('materi_id', $materi->id)
            ->where('status', 'aktif')
            ->orderByDesc('id')
            ->first();

        if (!$postTest) {
            return redirect()->route('siswa.modul.show', $materi->id)
                ->with('error', 'Belum ada Post-Test aktif untuk materi ini.');
        }

        $soalList = json_decode((string) ($postTest->butir_soal ?? '[]'), true) ?: [];
        $hasil = DB::table('post_test_results')
            ->where('post_test_id', $postTest->id)
            ->where('siswa_id', $siswa->id)
            ->orderByDesc('id')
            ->first();

        $jawabanSebelumnya = $hasil && !empty($hasil->jawaban_json)
            ? (json_decode((string) $hasil->jawaban_json, true) ?: [])
            : [];

        return view('siswa.posttest.show', compact(
            'siswa',
            'materi',
            'postTest',
            'soalList',
            'hasil',
            'jawabanSebelumnya'
        ));
    }

    public function submit(Request $request, int $materiId)
    {
        GuruPostTestController::ensureTablesReady();

        $siswa = $this->resolveSiswa();
        $materi = Materi::findOrFail($materiId);

        $sudahSelesaiMateri = Schema::hasTable('materi_reads') && DB::table('materi_reads')
            ->where('siswa_id', $siswa->id)
            ->where('materi_id', $materi->id)
            ->exists();

        if (!$sudahSelesaiMateri) {
            return redirect()->route('siswa.modul.show', $materi->id)
                ->with('error', 'Anda harus menyelesaikan materi sebelum mengirim Post-Test.');
        }

        $postTest = DB::table('post_tests')
            ->where('materi_id', $materi->id)
            ->where('status', 'aktif')
            ->orderByDesc('id')
            ->first();

        if (!$postTest) {
            abort(404, 'Post-Test tidak ditemukan.');
        }

        $soalList = json_decode((string) ($postTest->butir_soal ?? '[]'), true) ?: [];
        $jawabanInput = $request->input('jawaban', []);

        $totalSoal = count($soalList);
        $jumlahBenar = 0;

        foreach ($soalList as $idx => $soal) {
            $kunci = strtoupper((string) ($soal['kunci'] ?? ''));
            $jawab = strtoupper((string) ($jawabanInput[$idx] ?? ''));
            if ($kunci !== '' && $jawab === $kunci) {
                $jumlahBenar++;
            }
        }

        $nilai = $totalSoal > 0 ? round(($jumlahBenar / $totalSoal) * 100, 2) : 0;
        $lulus = $nilai >= (float) ($postTest->kkm ?? 75);

        $existing = DB::table('post_test_results')
            ->where('post_test_id', $postTest->id)
            ->where('siswa_id', $siswa->id)
            ->first();

        $payload = [
            'jumlah_benar' => $jumlahBenar,
            'total_soal'   => $totalSoal,
            'nilai'        => $nilai,
            'lulus'        => $lulus,
            'jawaban_json' => json_encode($jawabanInput, JSON_UNESCAPED_UNICODE),
            'selesai_at'   => now(),
            'updated_at'   => now(),
        ];

        if ($existing) {
            DB::table('post_test_results')->where('id', $existing->id)->update($payload);
        } else {
            $payload['post_test_id'] = $postTest->id;
            $payload['materi_id']    = $materi->id;
            $payload['siswa_id']     = $siswa->id;
            $payload['created_at']   = now();
            DB::table('post_test_results')->insert($payload);
        }

        return redirect()
            ->route('siswa.posttest.show', $materi->id)
            ->with('success', "Post-Test selesai! Skor Anda: {$nilai} ({$jumlahBenar}/{$totalSoal} benar).");
    }
}
