<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\Tugas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RekapTugasController extends Controller
{
    private function resolveSekolahId($user): ?int
    {
        $role = strtolower(trim($user->role ?? ''));
        if (in_array($role, ['superadmin', 'super_admin'], true) && empty($user->sekolah_id)) {
            return null;
        }
        return !empty($user->sekolah_id) ? (int) $user->sekolah_id : null;
    }

    private function authorizeAdminOrKepsek(): void
    {
        $role = strtolower(trim(Auth::user()->role ?? ''));
        if (!in_array($role, ['admin', 'admin_sekolah', 'kepsek', 'superadmin', 'super_admin'], true)) {
            abort(403, 'Halaman ini hanya dapat diakses oleh Kepala Sekolah atau Admin.');
        }
    }

    private function buildRekapData(Request $request, ?int $sekolahId): array
    {
        $filterGuruId  = $request->query('guru_id');
        $filterKelasId = $request->query('kelas_id');
        $filterMapelId = $request->query('mapel_id');
        $filterStatus  = (string) $request->query('status', 'semua');
        $search        = trim((string) $request->query('q', ''));
        $now           = Carbon::now('Asia/Jakarta');

        // Master data dropdown filter
        $daftarGuru = class_exists(Guru::class) && Schema::hasTable('gurus')
            ? Guru::query()
                ->when($sekolahId && Schema::hasColumn('gurus', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
                ->orderBy('nama_lengkap')
                ->get()
            : collect();

        $daftarKelas = class_exists(Kelas::class) && Schema::hasTable('kelas')
            ? Kelas::query()
                ->when($sekolahId && Schema::hasColumn('kelas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
                ->orderBy('nama_kelas')
                ->get()
            : collect();

        $daftarMapel = class_exists(Mapel::class) && Schema::hasTable('mapels')
            ? Mapel::query()
                ->when($sekolahId && Schema::hasColumn('mapels', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
                ->orderBy('nama_mapel')
                ->get()
            : collect();

        // Hitung jumlah siswa per kelas
        $siswaPerKelas = collect();
        if (Schema::hasTable('siswas')) {
            $siswaPerKelas = Siswa::query()
                ->select('kelas_id', DB::raw('COUNT(*) as total'))
                ->when($sekolahId && Schema::hasColumn('siswas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id');
        }

        // Ambil daftar tugas sesuai filter
        $tugasList = collect();
        if (Schema::hasTable('tugas')) {
            $qTugas = Tugas::query()->with(['kelas', 'mapel', 'guru.user']);

            if ($sekolahId && Schema::hasColumn('tugas', 'sekolah_id')) {
                $qTugas->where('sekolah_id', $sekolahId);
            }
            if (!empty($filterGuruId) && Schema::hasColumn('tugas', 'guru_id')) {
                $qTugas->where('guru_id', (int) $filterGuruId);
            }
            if (!empty($filterKelasId) && Schema::hasColumn('tugas', 'kelas_id')) {
                $qTugas->where('kelas_id', (int) $filterKelasId);
            }
            if (!empty($filterMapelId) && Schema::hasColumn('tugas', 'mapel_id')) {
                $qTugas->where('mapel_id', (int) $filterMapelId);
            }
            if ($filterStatus === 'aktif' && Schema::hasColumn('tugas', 'status')) {
                $qTugas->where(function ($q) {
                    $q->where('status', 'aktif')->orWhereNull('status');
                });
            } elseif ($filterStatus === 'draft' && Schema::hasColumn('tugas', 'status')) {
                $qTugas->where('status', 'draft');
            } elseif ($filterStatus === 'lewat_deadline' && Schema::hasColumn('tugas', 'deadline')) {
                $qTugas->whereNotNull('deadline')->where('deadline', '<', $now);
            }
            if ($search !== '') {
                $qTugas->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%");
                    if (Schema::hasColumn('tugas', 'deskripsi')) {
                        $q->orWhere('deskripsi', 'like', "%{$search}%");
                    }
                    if (Schema::hasColumn('tugas', 'petunjuk')) {
                        $q->orWhere('petunjuk', 'like', "%{$search}%");
                    }
                });
            }

            $tugasList = $qTugas->orderByDesc('id')->get();
        }

        $tugasIds = $tugasList->pluck('id')->all();

        // Ambil data pengumpulan tugas secara batch (menghindari N+1)
        $pengumpulanByTugas = collect();
        if (Schema::hasTable('pengumpulan_tugas') && !empty($tugasIds)) {
            $pengumpulanByTugas = DB::table('pengumpulan_tugas')
                ->whereIn('tugas_id', $tugasIds)
                ->get()
                ->groupBy('tugas_id');
        }

        // Susun baris rekap per tugas
        $rekapTugas = $tugasList->map(function ($tugas) use ($siswaPerKelas, $pengumpulanByTugas, $now) {
            $kumpulRows = $pengumpulanByTugas->get($tugas->id) ?? collect();
            $totalSiswa = (int) ($siswaPerKelas->get($tugas->kelas_id) ?? 0);

            $terkumpul = $kumpulRows
                ->filter(fn($r) => strtolower((string) ($r->status ?? 'terkumpul')) !== 'draft')
                ->unique('siswa_id')
                ->count();

            $draft = $kumpulRows
                ->filter(fn($r) => strtolower((string) ($r->status ?? '')) === 'draft')
                ->unique('siswa_id')
                ->count();

            $dinilaiRows = $kumpulRows->filter(fn($r) => isset($r->nilai) && is_numeric($r->nilai));
            $dinilai = $dinilaiRows->unique('siswa_id')->count();
            $menungguNilai = max(0, $terkumpul - $dinilai);

            $rataNilai = $dinilaiRows->isNotEmpty()
                ? round($dinilaiRows->avg(fn($r) => (float) $r->nilai), 1)
                : null;

            $persenKumpul = $totalSiswa > 0
                ? min(100, (int) round(($terkumpul / $totalSiswa) * 100))
                : 0;

            $isLewatDeadline = false;
            $isDeadlineDekat = false;
            $deadlineFormatted = '-';
            if (!empty($tugas->deadline)) {
                $dl = Carbon::parse($tugas->deadline, 'Asia/Jakarta');
                $deadlineFormatted = $dl->locale('id')->translatedFormat('d M Y, H:i');
                $isLewatDeadline = $now->gt($dl);
                $isDeadlineDekat = !$isLewatDeadline && $now->diffInDays($dl, false) <= 3;
            }

            $namaGuru = $tugas->guru->nama_lengkap
                ?? $tugas->guru?->user?->name
                ?? 'Guru Belum Tertaut';

            return (object) [
                'id'                 => $tugas->id,
                'judul'              => $tugas->judul,
                'status'             => strtolower((string) ($tugas->status ?? 'aktif')),
                'jenis'              => strtoupper((string) ($tugas->jenis ?? 'TUGAS')),
                'nama_guru'          => $namaGuru,
                'guru_id'            => $tugas->guru_id,
                'nama_mapel'         => $tugas->mapel->nama_mapel ?? '-',
                'nama_kelas'         => $tugas->kelas->nama_kelas ?? '-',
                'deadline'           => $tugas->deadline,
                'deadline_formatted' => $deadlineFormatted,
                'is_lewat_deadline'  => $isLewatDeadline,
                'is_deadline_dekat'  => $isDeadlineDekat,
                'created_formatted'  => $tugas->created_at
                    ? Carbon::parse($tugas->created_at, 'Asia/Jakarta')->locale('id')->translatedFormat('d M Y')
                    : '-',
                'total_siswa'        => $totalSiswa,
                'terkumpul'          => $terkumpul,
                'draft'              => $draft,
                'belum_kumpul'       => max(0, $totalSiswa - $terkumpul - $draft),
                'dinilai'            => $dinilai,
                'menunggu_nilai'     => $menungguNilai,
                'persen_kumpul'      => $persenKumpul,
                'rata_nilai'         => $rataNilai,
            ];
        });

        // Susun rekap per guru untuk pemantauan keaktifan guru oleh KS
        $rekapGuru = $rekapTugas
            ->groupBy(fn($row) => $row->guru_id ? 'id:' . $row->guru_id : 'name:' . $row->nama_guru)
            ->map(function (Collection $items) {
                $first = $items->first();
                $totalTarget = (int) $items->sum('total_siswa');
                $totalTerkumpul = (int) $items->sum('terkumpul');
                $totalDinilai = (int) $items->sum('dinilai');
                $nilaiItems = $items->pluck('rata_nilai')->filter(fn($v) => $v !== null);

                return (object) [
                    'guru_id'         => $first->guru_id,
                    'nama_guru'       => $first->nama_guru,
                    'jumlah_tugas'    => $items->count(),
                    'jumlah_aktif'    => $items->where('status', 'aktif')->count(),
                    'jumlah_draft'    => $items->where('status', 'draft')->count(),
                    'jumlah_mapel'    => $items->pluck('nama_mapel')->unique()->count(),
                    'jumlah_kelas'    => $items->pluck('nama_kelas')->unique()->count(),
                    'total_target'    => $totalTarget,
                    'total_terkumpul' => $totalTerkumpul,
                    'total_dinilai'   => $totalDinilai,
                    'menunggu_nilai'  => max(0, $totalTerkumpul - $totalDinilai),
                    'persen_kumpul'   => $totalTarget > 0 ? min(100, (int) round(($totalTerkumpul / $totalTarget) * 100)) : 0,
                    'rata_nilai'      => $nilaiItems->isNotEmpty() ? round($nilaiItems->avg(), 1) : null,
                ];
            })
            ->sortByDesc('jumlah_tugas')
            ->values();

        // Statistik KPI ringkas atas
        $totalTugas          = $rekapTugas->count();
        $totalTugasAktif     = $rekapTugas->where('status', 'aktif')->count();
        $totalTugasDraft     = $rekapTugas->where('status', 'draft')->count();
        $totalGuruAktif      = $rekapGuru->count();
        $totalGuruSekolah    = $daftarGuru->count();
        $totalTargetSiswa    = (int) $rekapTugas->sum('total_siswa');
        $totalTerkumpul      = (int) $rekapTugas->sum('terkumpul');
        $totalDinilai        = (int) $rekapTugas->sum('dinilai');
        $totalMenungguNilai  = max(0, $totalTerkumpul - $totalDinilai);
        $persenKumpulGlobal  = $totalTargetSiswa > 0 ? min(100, (int) round(($totalTerkumpul / $totalTargetSiswa) * 100)) : 0;
        $nilaiRataList       = $rekapTugas->pluck('rata_nilai')->filter(fn($v) => $v !== null);
        $rataNilaiGlobal     = $nilaiRataList->isNotEmpty() ? round($nilaiRataList->avg(), 1) : null;

        return compact(
            'daftarGuru',
            'daftarKelas',
            'daftarMapel',
            'filterGuruId',
            'filterKelasId',
            'filterMapelId',
            'filterStatus',
            'search',
            'rekapTugas',
            'rekapGuru',
            'totalTugas',
            'totalTugasAktif',
            'totalTugasDraft',
            'totalGuruAktif',
            'totalGuruSekolah',
            'totalTargetSiswa',
            'totalTerkumpul',
            'totalDinilai',
            'totalMenungguNilai',
            'persenKumpulGlobal',
            'rataNilaiGlobal'
        );
    }

    public function index(Request $request)
    {
        $this->authorizeAdminOrKepsek();

        $user = Auth::user();
        $sekolahId = $this->resolveSekolahId($user);
        $data = $this->buildRekapData($request, $sekolahId);
        $data['activeTab'] = in_array($request->query('tab'), ['tugas', 'guru'], true)
            ? $request->query('tab')
            : 'tugas';

        return view('admin.rekap-tugas.index', $data);
    }

    public function show(Request $request, int $id)
    {
        $this->authorizeAdminOrKepsek();

        $user = Auth::user();
        $sekolahId = $this->resolveSekolahId($user);

        $tugas = Tugas::with(['kelas', 'mapel', 'guru.user'])->findOrFail($id);

        if ($sekolahId && Schema::hasColumn('tugas', 'sekolah_id') && (int) $tugas->sekolah_id !== $sekolahId) {
            abort(403, 'Anda tidak berhak melihat tugas dari sekolah lain.');
        }

        $filterStatusSiswa = (string) $request->query('status_siswa', 'semua');

        $daftarSiswa = Schema::hasTable('siswas')
            ? Siswa::query()
                ->where('kelas_id', $tugas->kelas_id)
                ->when($sekolahId && Schema::hasColumn('siswas', 'sekolah_id'), fn($q) => $q->where('sekolah_id', $sekolahId))
                ->orderBy('nama_siswa')
                ->get()
            : collect();

        $pengumpulanMap = Schema::hasTable('pengumpulan_tugas')
            ? DB::table('pengumpulan_tugas')
                ->where('tugas_id', $tugas->id)
                ->get()
                ->keyBy('siswa_id')
            : collect();

        $allRows = $daftarSiswa->map(function ($siswa) use ($pengumpulanMap) {
            $kumpul = $pengumpulanMap->get($siswa->id);
            $rawStatus = strtolower((string) ($kumpul->status ?? ''));
            $hasNilai = $kumpul && isset($kumpul->nilai) && is_numeric($kumpul->nilai);

            if (!$kumpul) {
                $statusKey = 'belum';
                $statusLabel = 'Belum Mengumpulkan';
            } elseif ($rawStatus === 'draft') {
                $statusKey = 'draft';
                $statusLabel = 'Draft';
            } elseif ($hasNilai) {
                $statusKey = 'dinilai';
                $statusLabel = 'Sudah Dinilai';
            } else {
                $statusKey = 'menunggu';
                $statusLabel = 'Menunggu Nilai';
            }

            $waktuKumpul = '-';
            if ($kumpul && !empty($kumpul->updated_at ?? $kumpul->created_at)) {
                $waktuKumpul = Carbon::parse($kumpul->updated_at ?? $kumpul->created_at, 'Asia/Jakarta')
                    ->locale('id')
                    ->translatedFormat('d M Y, H:i');
            }

            return (object) [
                'siswa'        => $siswa,
                'status_key'   => $statusKey,
                'status_label' => $statusLabel,
                'waktu_kumpul' => $waktuKumpul,
                'nilai'        => $hasNilai ? (float) $kumpul->nilai : null,
                'catatan_guru' => $kumpul->catatan_guru ?? null,
            ];
        });

        $totalSiswa    = $allRows->count();
        $totalKumpul   = $allRows->whereIn('status_key', ['dinilai', 'menunggu'])->count();
        $totalDinilai  = $allRows->where('status_key', 'dinilai')->count();
        $totalMenunggu = $allRows->where('status_key', 'menunggu')->count();
        $totalBelum    = $allRows->where('status_key', 'belum')->count();
        $nilaiVals     = $allRows->pluck('nilai')->filter(fn($v) => $v !== null);
        $rataNilai     = $nilaiVals->isNotEmpty() ? round($nilaiVals->avg(), 1) : null;

        $siswaRows = $filterStatusSiswa === 'semua'
            ? $allRows
            : $allRows->where('status_key', $filterStatusSiswa)->values();

        $namaGuru = $tugas->guru->nama_lengkap
            ?? $tugas->guru?->user?->name
            ?? 'Guru Belum Tertaut';

        return view('admin.rekap-tugas.show', compact(
            'tugas',
            'namaGuru',
            'filterStatusSiswa',
            'siswaRows',
            'totalSiswa',
            'totalKumpul',
            'totalDinilai',
            'totalMenunggu',
            'totalBelum',
            'rataNilai'
        ));
    }

    public function export(Request $request)
    {
        $this->authorizeAdminOrKepsek();

        $user = Auth::user();
        $sekolahId = $this->resolveSekolahId($user);
        $data = $this->buildRekapData($request, $sekolahId);

        $fileName = 'rekap-tugas-guru-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter Indonesia terbaca rapi di Excel
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, [
                'No',
                'Judul Tugas',
                'Guru Pemberi',
                'Mata Pelajaran',
                'Kelas',
                'Status',
                'Tanggal Dibuat',
                'Deadline',
                'Total Siswa',
                'Sudah Kumpul',
                'Draft',
                'Belum Kumpul',
                'Persen Kumpul (%)',
                'Sudah Dinilai',
                'Menunggu Nilai',
                'Rata-rata Nilai',
            ]);

            foreach ($data['rekapTugas'] as $i => $row) {
                fputcsv($out, [
                    $i + 1,
                    $row->judul,
                    $row->nama_guru,
                    $row->nama_mapel,
                    $row->nama_kelas,
                    ucfirst($row->status),
                    $row->created_formatted,
                    $row->deadline_formatted,
                    $row->total_siswa,
                    $row->terkumpul,
                    $row->draft,
                    $row->belum_kumpul,
                    $row->persen_kumpul,
                    $row->dinilai,
                    $row->menunggu_nilai,
                    $row->rata_nilai !== null ? $row->rata_nilai : '-',
                ]);
            }

            fclose($out);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
