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
            ? Guru::where('user_id', $user->id)->first()
            : null;

        // Ambil kelas dengan logika yang sama persis seperti GuruSiswaController
        $kelasDiampu = $this->getKelasGuru($user, $guru, $sekolahId);
        $kelasIds = $kelasDiampu->pluck('id')->filter()->values()->all();

        // Mata pelajaran sesuai tugas guru (kolom mata_pelajaran di tabel gurus)
        $mapelDiampu = collect();
        if (class_exists(Mapel::class) && Schema::hasTable('mapels')) {
            $mapelQuery = Mapel::query();
            if ($sekolahId && Schema::hasColumn('mapels', 'sekolah_id')) {
                $mapelQuery->where('sekolah_id', $sekolahId);
            }

            if ($guru && !empty($guru->mata_pelajaran)) {
                $namaMapelGuru = array_filter(array_map('trim', explode(',', $guru->mata_pelajaran)));
                $mapelGuru = (clone $mapelQuery)
                    ->where(function ($q) use ($namaMapelGuru) {
                        foreach ($namaMapelGuru as $nama) {
                            $q->orWhere('nama_mapel', 'like', "%{$nama}%");
                        }
                    })->get();

                $mapelDiampu = $mapelGuru->isNotEmpty() ? $mapelGuru : $mapelQuery->get();
            } else {
                $mapelDiampu = $mapelQuery->get();
            }
        }

        // Total siswa HANYA pada kelas yang sesuai tugas guru
        $totalSiswaKelas = 0;
        if (!empty($kelasIds) && class_exists(Siswa::class) && Schema::hasTable('siswas')) {
            $siswaQuery = Siswa::query();
            if ($sekolahId && Schema::hasColumn('siswas', 'sekolah_id')) {
                $siswaQuery->where('sekolah_id', $sekolahId);
            }
            if (Schema::hasColumn('siswas', 'kelas_id')) {
                $siswaQuery->whereIn('kelas_id', $kelasIds);
            }
            $totalSiswaKelas = $siswaQuery->count();
        }

        // Evaluasi / Kuis yang dibuat guru atau untuk kelas yang diampu
        $ujiansGuru = collect();
        if (class_exists(Ujian::class) && Schema::hasTable('ujians')) {
            $ujianQuery = Ujian::with(['mapel', 'kelas']);
            if (Schema::hasColumn('ujians', 'user_id')) {
                $ujianQuery->where('user_id', $user->id);
            } elseif (!empty($kelasIds) && Schema::hasColumn('ujians', 'kelas_id')) {
                $ujianQuery->whereIn('kelas_id', $kelasIds);
            } elseif ($sekolahId && Schema::hasColumn('ujians', 'sekolah_id')) {
                $ujianQuery->where('sekolah_id', $sekolahId);
            }
            $ujiansGuru = $ujianQuery->latest()->take(6)->get();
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

        // Modul Ajar & Jurnal Mengajar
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

    private function getKelasGuru($user, ?Guru $guru, mixed $sekolahId)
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