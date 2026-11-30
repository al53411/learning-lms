<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JurnalGuru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\ModulAjar;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $sekolahId = $user->sekolah_id ?? null;

        $guru = class_exists(Guru::class) && Schema::hasTable('gurus')
            ? Guru::with(['kelas', 'kelasWali'])->where('user_id', $user->id)->first()
            : null;

        // Kelas yang diampu oleh guru (gabungan guru_kelas dan wali kelas, fallback kelas sekolah)
        $kelasDiampu = collect();
        if ($guru) {
            $kelasDiampu = $guru->kelas->merge($guru->kelasWali)->unique('id')->values();
        }
        if ($kelasDiampu->isEmpty() && class_exists(Kelas::class) && Schema::hasTable('kelas')) {
            $kelasQuery = Kelas::query();
            if ($sekolahId && Schema::hasColumn('kelas', 'sekolah_id')) {
                $kelasQuery->where('sekolah_id', $sekolahId);
            }
            $kelasDiampu = $kelasQuery->take(6)->get();
        }

        // Mata pelajaran di sekolah
        $mapelDiampu = collect();
        if (class_exists(Mapel::class) && Schema::hasTable('mapels')) {
            $mapelQuery = Mapel::query();
            if ($sekolahId && Schema::hasColumn('mapels', 'sekolah_id')) {
                $mapelQuery->where('sekolah_id', $sekolahId);
            }
            $mapelDiampu = $mapelQuery->get();
        }

        // Total siswa pada kelas yang diampu
        $totalSiswaKelas = 0;
        if (class_exists(Siswa::class) && Schema::hasTable('siswas')) {
            $siswaQuery = Siswa::query();
            if ($kelasDiampu->isNotEmpty() && Schema::hasColumn('siswas', 'kelas_id')) {
                $siswaQuery->whereIn('kelas_id', $kelasDiampu->pluck('id'));
            } elseif ($sekolahId && Schema::hasColumn('siswas', 'sekolah_id')) {
                $siswaQuery->where('sekolah_id', $sekolahId);
            }
            $totalSiswaKelas = $siswaQuery->count();
        }

        // Evaluasi / Kuis yang dibuat guru atau di sekolahnya
        $ujiansGuru = collect();
        if (class_exists(Ujian::class) && Schema::hasTable('ujians')) {
            $ujianQuery = Ujian::with(['mapel', 'kelas']);
            if (Schema::hasColumn('ujians', 'user_id')) {
                $ujianQuery->where('user_id', $user->id);
            } elseif ($sekolahId && Schema::hasColumn('ujians', 'sekolah_id')) {
                $ujianQuery->where('sekolah_id', $sekolahId);
            }
            $ujiansGuru = $ujianQuery->latest()->take(6)->get();

            if ($ujiansGuru->isEmpty() && $sekolahId && Schema::hasColumn('ujians', 'sekolah_id')) {
                $ujiansGuru = Ujian::with(['mapel', 'kelas'])
                    ->where('sekolah_id', $sekolahId)
                    ->latest()
                    ->take(6)
                    ->get();
            }
        }

        // Bank Soal
        $totalSoalGuru = 0;
        if (class_exists(Soal::class) && Schema::hasTable('soals')) {
            $soalQuery = Soal::query();
            if (Schema::hasColumn('soals', 'user_id')) {
                $soalQuery->where('user_id', $user->id);
            } elseif ($sekolahId && Schema::hasColumn('soals', 'sekolah_id')) {
                $soalQuery->where('sekolah_id', $sekolahId);
            }
            $totalSoalGuru = $soalQuery->count();
        }

        // Modul Ajar & Jurnal Mengajar (jika tabel tersedia)
        $totalModul = 0;
        if (class_exists(ModulAjar::class) && Schema::hasTable('modul_ajars')) {
            $totalModul = ModulAjar::where('user_id', $user->id)->count();
        }

        $totalJurnal = 0;
        if (class_exists(JurnalGuru::class) && Schema::hasTable('jurnal_gurus')) {
            $totalJurnal = JurnalGuru::where('guru_id', $user->id)->count();
        }

        return view('guru.dashboard', compact(
            'user',
            'guru',
            'kelasDiampu',
            'mapelDiampu',
            'totalSiswaKelas',
            'ujiansGuru',
            'totalSoalGuru',
            'totalModul',
            'totalJurnal'
        ));
    }
}
