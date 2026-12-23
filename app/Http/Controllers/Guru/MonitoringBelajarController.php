<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Materi;
use App\Models\Siswa;
use App\Models\Tugas;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonitoringBelajarController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $guru = $this->resolveGuruProfile($user);
        $sekolahId = $guru->sekolah_id ?? $user->sekolah_id ?? null;

        $activeTab = in_array($request->query('tab'), ['rekap', 'modul', 'lkpd'], true)
            ? $request->query('tab')
            : 'rekap';

        $filterKelasId = $request->query('kelas_id');
        $filterMapelId = $request->query('mapel_id');
        $filterMateriId = $request->query('materi_id');
        $filterTugasId = $request->query('tugas_id');
        $search = trim((string) $request->query('q', ''));

        // 1. Daftar Kelas & Mapel untuk filter
        $daftarKelas = $this->getKelasGuru($user, $guru, $sekolahId);
        $kelasIdsGuru = $daftarKelas->pluck('id')->filter()->values();

        $daftarMapel = collect();
        if (class_exists(Mapel::class) && Schema::hasTable('mapels')) {
            $qMapel = Mapel::query();
            if (!empty($sekolahId) && Schema::hasColumn('mapels', 'sekolah_id')) {
                $qMapel->where('sekolah_id', $sekolahId);
            }
            $daftarMapel = $qMapel->orderBy('nama_mapel')->get();
        }

        // 2. Daftar Siswa sesuai filter kelas & pencarian
        $daftarSiswa = collect();
        if (class_exists(Siswa::class) && Schema::hasTable('siswas')) {
            $qSiswa = Siswa::with('kelas');
            if (!empty($sekolahId) && Schema::hasColumn('siswas', 'sekolah_id')) {
                $qSiswa->where('sekolah_id', $sekolahId);
            }
            if (!empty($filterKelasId)) {
                $qSiswa->where('kelas_id', (int) $filterKelasId);
            } elseif (strtolower($user->role ?? '') === 'guru' && $kelasIdsGuru->isNotEmpty()) {
                $qSiswa->whereIn('kelas_id', $kelasIdsGuru);
            }
            if ($search !== '') {
                $qSiswa->where(function ($q) use ($search) {
                    $q->where('nama_siswa', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            }
            $daftarSiswa = $qSiswa->orderBy('kelas_id')->orderBy('nama_siswa')->get();
        }

        $siswaIds = $daftarSiswa->pluck('id')->filter()->values();

        // 3. Daftar Materi (Modul) sesuai filter
        $daftarMateri = collect();
        if (class_exists(Materi::class) && Schema::hasTable('materis')) {
            $qMateri = Materi::with(['kelas', 'mapel']);
            if (!empty($sekolahId) && Schema::hasColumn('materis', 'sekolah_id')) {
                $qMateri->where('sekolah_id', $sekolahId);
            }
            if (!empty($filterKelasId)) {
                $qMateri->where('kelas_id', (int) $filterKelasId);
            } elseif (strtolower($user->role ?? '') === 'guru' && $kelasIdsGuru->isNotEmpty()) {
                $qMateri->where(function ($q) use ($user, $kelasIdsGuru) {
                    if (Schema::hasColumn('materis', 'guru_id')) {
                        $q->where('guru_id', $user->id)->orWhereIn('kelas_id', $kelasIdsGuru);
                    } else {
                        $q->whereIn('kelas_id', $kelasIdsGuru);
                    }
                });
            }
            if (!empty($filterMapelId)) {
                $qMateri->where('mapel_id', (int) $filterMapelId);
            }
            $daftarMateri = $qMateri->orderBy('mapel_id')->orderBy('id')->get();
        }

        $materiIds = $daftarMateri->pluck('id')->filter()->values();

        // 4. Daftar LKPD / Tugas sesuai filter
        $daftarTugas = collect();
        if (class_exists(Tugas::class) && Schema::hasTable('tugas')) {
            $qTugas = Tugas::with(['kelas', 'mapel']);
            if (!empty($sekolahId) && Schema::hasColumn('tugas', 'sekolah_id')) {
                $qTugas->where('sekolah_id', $sekolahId);
            }
            if (!empty($filterKelasId)) {
                $qTugas->where('kelas_id', (int) $filterKelasId);
            } elseif (strtolower($user->role ?? '') === 'guru' && $kelasIdsGuru->isNotEmpty()) {
                $qTugas->where(function ($q) use ($guru, $kelasIdsGuru) {
                    if (Schema::hasColumn('tugas', 'guru_id') && !empty($guru?->id)) {
                        $q->where('guru_id', $guru->id)->orWhereIn('kelas_id', $kelasIdsGuru);
                    } else {
                        $q->whereIn('kelas_id', $kelasIdsGuru);
                    }
                });
            }
            if (!empty($filterMapelId)) {
                $qTugas->where('mapel_id', (int) $filterMapelId);
            }
            $daftarTugas = $qTugas->orderBy('mapel_id')->orderByDesc('id')->get();
        }

        $tugasIds = $daftarTugas->pluck('id')->filter()->values();

        // 5. Ambil data progres baca materi (materi_reads)
        $materiReads = collect();
        if (Schema::hasTable('materi_reads') && $siswaIds->isNotEmpty() && $materiIds->isNotEmpty()) {
            $materiReads = DB::table('materi_reads')
                ->whereIn('siswa_id', $siswaIds)
                ->whereIn('materi_id', $materiIds)
                ->get();
        }

        // 6. Ambil data Post-Test & Hasil Post-Test
        $postTestsByMateri = collect();
        $postTestResults = collect();
        if (Schema::hasTable('post_tests') && $materiIds->isNotEmpty()) {
            $postTestsByMateri = DB::table('post_tests')
                ->whereIn('materi_id', $materiIds)
                ->get()
                ->keyBy('materi_id');

            if (Schema::hasTable('post_test_results') && $siswaIds->isNotEmpty()) {
                $postTestResults = DB::table('post_test_results')
                    ->whereIn('siswa_id', $siswaIds)
                    ->whereIn('materi_id', $materiIds)
                    ->get();
            }
        }

        // 7. Ambil data Pengumpulan Tugas / LKPD
        $pengumpulanList = collect();
        if (Schema::hasTable('pengumpulan_tugas') && $siswaIds->isNotEmpty() && $tugasIds->isNotEmpty()) {
            $pengumpulanList = DB::table('pengumpulan_tugas')
                ->whereIn('siswa_id', $siswaIds)
                ->whereIn('tugas_id', $tugasIds)
                ->get();
        }

        // Grouping cepat untuk lookup
        $readsBySiswa = $materiReads->groupBy('siswa_id');
        $readsByMateri = $materiReads->groupBy('materi_id');
        $postTestBySiswa = $postTestResults->groupBy('siswa_id');
        $postTestByMateri = $postTestResults->groupBy('materi_id');
        $pengumpulanBySiswa = $pengumpulanList->groupBy('siswa_id');
        $pengumpulanByTugas = $pengumpulanList->groupBy('tugas_id');

        // 8. Hitung Rekap Per Siswa
        $rekapSiswa = $daftarSiswa->map(function ($siswa) use (
            $daftarMateri,
            $daftarTugas,
            $readsBySiswa,
            $postTestBySiswa,
            $pengumpulanBySiswa
        ) {
            $materiKelas = $daftarMateri->where('kelas_id', $siswa->kelas_id);
            $tugasKelas = $daftarTugas->where('kelas_id', $siswa->kelas_id);

            $totalMateri = $materiKelas->count();
            $totalTugas = $tugasKelas->count();

            $sReads = ($readsBySiswa->get($siswa->id) ?? collect())
                ->whereIn('materi_id', $materiKelas->pluck('id'));
            $materiSelesai = $sReads->unique('materi_id')->count();
            $persenModul = $totalMateri > 0 ? (int) round(($materiSelesai / $totalMateri) * 100) : 0;

            $sPostTests = ($postTestBySiswa->get($siswa->id) ?? collect())
                ->whereIn('materi_id', $materiKelas->pluck('id'));
            $rataPostTest = $sPostTests->isNotEmpty()
                ? round($sPostTests->avg(fn($r) => (float) $r->nilai), 1)
                : null;
            $jumlahPostTest = $sPostTests->count();
            $jumlahPostTestLulus = $sPostTests->where('lulus', true)->count();

            $sKumpul = ($pengumpulanBySiswa->get($siswa->id) ?? collect())
                ->whereIn('tugas_id', $tugasKelas->pluck('id'));
            $lkpdTerkumpul = $sKumpul->where('status', '!=', 'draft')->unique('tugas_id')->count();
            $lkpdDraft = $sKumpul->where('status', 'draft')->unique('tugas_id')->count();
            $persenLkpd = $totalTugas > 0 ? (int) round(($lkpdTerkumpul / $totalTugas) * 100) : 0;

            $lkpdDinilai = $sKumpul->filter(fn($r) => isset($r->nilai) && is_numeric($r->nilai));
            $rataLkpd = $lkpdDinilai->isNotEmpty()
                ? round($lkpdDinilai->avg(fn($r) => (float) $r->nilai), 1)
                : null;

            $totalItem = $totalMateri + $totalTugas;
            $selesaiItem = $materiSelesai + $lkpdTerkumpul;
            $persenTotal = $totalItem > 0 ? (int) round(($selesaiItem / $totalItem) * 100) : 0;

            if ($totalItem === 0) {
                $statusLabel = 'Belum Ada Konten';
                $statusKey = 'kosong';
            } elseif ($selesaiItem === $totalItem) {
                $statusLabel = 'Selesai';
                $statusKey = 'selesai';
            } elseif ($selesaiItem > 0 || $lkpdDraft > 0) {
                $statusLabel = 'Berjalan';
                $statusKey = 'berjalan';
            } else {
                $statusLabel = 'Belum Mulai';
                $statusKey = 'belum';
            }

            return (object) [
                'siswa'                => $siswa,
                'total_materi'         => $totalMateri,
                'materi_selesai'       => $materiSelesai,
                'persen_modul'         => $persenModul,
                'rata_post_test'       => $rataPostTest,
                'jumlah_post_test'     => $jumlahPostTest,
                'jumlah_post_test_lulus' => $jumlahPostTestLulus,
                'total_lkpd'           => $totalTugas,
                'lkpd_terkumpul'       => $lkpdTerkumpul,
                'lkpd_draft'           => $lkpdDraft,
                'persen_lkpd'          => $persenLkpd,
                'lkpd_dinilai'         => $lkpdDinilai->count(),
                'rata_lkpd'            => $rataLkpd,
                'persen_total'         => $persenTotal,
                'status_label'         => $statusLabel,
                'status_key'           => $statusKey,
            ];
        });

        // 9. Ringkasan Statistik Atas
        $totalSiswa = $daftarSiswa->count();
        $rataProgresModul = $rekapSiswa->isNotEmpty()
            ? (int) round($rekapSiswa->avg('persen_modul'))
            : 0;
        $totalLkpdTerkumpul = $pengumpulanList->where('status', '!=', 'draft')->count();
        $totalLkpdSudahDinilai = $pengumpulanList->filter(fn($r) => isset($r->nilai) && is_numeric($r->nilai))->count();
        $totalLkpdMenungguNilai = max(0, $totalLkpdTerkumpul - $totalLkpdSudahDinilai);

        $semuaNilaiLkpd = $pengumpulanList
            ->filter(fn($r) => isset($r->nilai) && is_numeric($r->nilai))
            ->pluck('nilai')
            ->map(fn($n) => (float) $n);
        $rataNilaiLkpdAll = $semuaNilaiLkpd->isNotEmpty() ? round($semuaNilaiLkpd->avg(), 1) : null;

        $semuaNilaiPt = $postTestResults
            ->filter(fn($r) => isset($r->nilai) && is_numeric($r->nilai))
            ->pluck('nilai')
            ->map(fn($n) => (float) $n);
        $rataNilaiPtAll = $semuaNilaiPt->isNotEmpty() ? round($semuaNilaiPt->avg(), 1) : null;

        // 10. Statistik per Materi (Modul) untuk Tab Detail Modul
        $rekapMateri = $daftarMateri->map(function ($materi) use (
            $daftarSiswa,
            $readsByMateri,
            $postTestsByMateri,
            $postTestByMateri
        ) {
            $siswaKelas = $daftarSiswa->where('kelas_id', $materi->kelas_id);
            $jumlahSiswa = $siswaKelas->count();
            $reads = ($readsByMateri->get($materi->id) ?? collect())->keyBy('siswa_id');
            $pt = $postTestsByMateri->get($materi->id);
            $ptResults = ($postTestByMateri->get($materi->id) ?? collect())->keyBy('siswa_id');

            $selesaiCount = $siswaKelas->filter(fn($s) => $reads->has($s->id))->count();
            $persen = $jumlahSiswa > 0 ? (int) round(($selesaiCount / $jumlahSiswa) * 100) : 0;

            $nilaiPtVals = $ptResults->pluck('nilai')->filter(fn($n) => is_numeric($n))->map(fn($n) => (float) $n);

            return (object) [
                'materi'         => $materi,
                'jumlah_siswa'   => $jumlahSiswa,
                'selesai_count'  => $selesaiCount,
                'persen'         => $persen,
                'post_test'      => $pt,
                'pt_count'       => $ptResults->count(),
                'pt_lulus'       => $ptResults->where('lulus', true)->count(),
                'pt_rata'        => $nilaiPtVals->isNotEmpty() ? round($nilaiPtVals->avg(), 1) : null,
                'reads'          => $reads,
                'pt_results'     => $ptResults,
                'siswa_kelas'    => $siswaKelas,
            ];
        });

        // 11. Statistik per LKPD / Tugas untuk Tab Detail LKPD
        $rekapTugas = $daftarTugas->map(function ($tugas) use ($daftarSiswa, $pengumpulanByTugas) {
            $siswaKelas = $daftarSiswa->where('kelas_id', $tugas->kelas_id);
            $jumlahSiswa = $siswaKelas->count();
            $kumpulMap = ($pengumpulanByTugas->get($tugas->id) ?? collect())->keyBy('siswa_id');

            $terkumpulCount = $kumpulMap->where('status', '!=', 'draft')->count();
            $draftCount = $kumpulMap->where('status', 'draft')->count();
            $dinilaiCount = $kumpulMap->filter(fn($r) => isset($r->nilai) && is_numeric($r->nilai))->count();
            $persen = $jumlahSiswa > 0 ? (int) round(($terkumpulCount / $jumlahSiswa) * 100) : 0;

            $nilaiVals = $kumpulMap->filter(fn($r) => isset($r->nilai) && is_numeric($r->nilai))
                ->pluck('nilai')
                ->map(fn($n) => (float) $n);

            return (object) [
                'tugas'           => $tugas,
                'jumlah_siswa'    => $jumlahSiswa,
                'terkumpul_count' => $terkumpulCount,
                'draft_count'     => $draftCount,
                'dinilai_count'   => $dinilaiCount,
                'persen'          => $persen,
                'rata_nilai'      => $nilaiVals->isNotEmpty() ? round($nilaiVals->avg(), 1) : null,
                'kumpul_map'      => $kumpulMap,
                'siswa_kelas'     => $siswaKelas,
            ];
        });

        // Item yang sedang dipilih untuk detail di tab modul / lkpd
        $selectedMateriDetail = $filterMateriId
            ? $rekapMateri->firstWhere(fn($r) => (int) $r->materi->id === (int) $filterMateriId)
            : $rekapMateri->first();

        $selectedTugasDetail = $filterTugasId
            ? $rekapTugas->firstWhere(fn($r) => (int) $r->tugas->id === (int) $filterTugasId)
            : $rekapTugas->first();

        return view('guru.monitoring.index', compact(
            'user',
            'activeTab',
            'filterKelasId',
            'filterMapelId',
            'filterMateriId',
            'filterTugasId',
            'search',
            'daftarKelas',
            'daftarMapel',
            'totalSiswa',
            'rataProgresModul',
            'totalLkpdTerkumpul',
            'totalLkpdSudahDinilai',
            'totalLkpdMenungguNilai',
            'rataNilaiLkpdAll',
            'rataNilaiPtAll',
            'rekapSiswa',
            'rekapMateri',
            'rekapTugas',
            'selectedMateriDetail',
            'selectedTugasDetail'
        ));
    }

    public function simpanNilaiLkpd(Request $request, int $pengumpulanId)
    {
        if (!Schema::hasTable('pengumpulan_tugas')) {
            return back()->with('error', 'Tabel pengumpulan_tugas tidak ditemukan.');
        }

        $row = DB::table('pengumpulan_tugas')->where('id', $pengumpulanId)->first();
        if (!$row) {
            return back()->with('error', 'Data pengumpulan LKPD siswa tidak ditemukan.');
        }

        $tugas = Tugas::find($row->tugas_id);
        $skorMaks = (int) ($tugas->skor_maksimal ?? 100);
        if ($skorMaks <= 0) {
            $skorMaks = 100;
        }

        $validated = $request->validate([
            'nilai'        => "required|numeric|min:0|max:{$skorMaks}",
            'catatan_guru' => 'nullable|string|max:1000',
        ], [
            'nilai.required' => 'Nilai wajib diisi.',
            'nilai.numeric'  => 'Nilai harus berupa angka.',
            'nilai.min'      => 'Nilai minimal 0.',
            'nilai.max'      => "Nilai maksimal {$skorMaks}.",
        ]);

        $payload = [
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('pengumpulan_tugas', 'nilai')) {
            $payload['nilai'] = (float) $validated['nilai'];
        }
        if (Schema::hasColumn('pengumpulan_tugas', 'catatan_guru')) {
            $payload['catatan_guru'] = $validated['catatan_guru'] ?? null;
        }
        if (Schema::hasColumn('pengumpulan_tugas', 'status')) {
            $payload['status'] = 'dinilai';
        }

        DB::table('pengumpulan_tugas')->where('id', $pengumpulanId)->update($payload);

        return back()->with('success', 'Nilai dan catatan guru berhasil disimpan.');
    }

    private function resolveGuruProfile($user): ?Guru
    {
        if (!$user || !class_exists(Guru::class) || !Schema::hasTable('gurus')) {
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

    private function getKelasGuru($user, ?Guru $guru, mixed $sekolahId): Collection
    {
        if (!class_exists(Kelas::class) || !Schema::hasTable('kelas')) {
            return collect();
        }

        $qKelas = Kelas::query();
        if (!empty($sekolahId) && Schema::hasColumn('kelas', 'sekolah_id')) {
            $qKelas->where('sekolah_id', $sekolahId);
        }

        if (strtolower($user->role ?? '') === 'guru') {
            $guruIdAlt = $guru?->id;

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

            if ($kelasTertaut->isNotEmpty()) {
                return $kelasTertaut;
            }
        }

        return $qKelas->orderBy('nama_kelas')->get();
    }
}
