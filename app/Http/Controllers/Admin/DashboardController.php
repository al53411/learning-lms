<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\ProfilSekolah;
use App\Models\Siswa;
use App\Models\Token;
use App\Models\Ujian;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $role = strtolower(trim($user->role ?? ''));

        if ($role === 'guru') {
            return redirect()->route('guru.dashboard');
        }

        $sekolahId = $user->sekolah_id ?? null;

        $siswaQuery = Siswa::query();
        $guruQuery  = Guru::query();
        $kelasQuery = Kelas::query();
        $mapelQuery = class_exists(Mapel::class) && Schema::hasTable('mapels') ? Mapel::query() : null;
        $ujianQuery = class_exists(Ujian::class) && Schema::hasTable('ujians') ? Ujian::query() : null;
        $logQuery   = class_exists(ActivityLog::class) && Schema::hasTable('activity_logs') ? ActivityLog::query() : null;

        if ($sekolahId) {
            if (Schema::hasColumn('siswas', 'sekolah_id')) {
                $siswaQuery->where('sekolah_id', $sekolahId);
            }
            if (Schema::hasColumn('gurus', 'sekolah_id')) {
                $guruQuery->where('sekolah_id', $sekolahId);
            }
            if (Schema::hasColumn('kelas', 'sekolah_id')) {
                $kelasQuery->where('sekolah_id', $sekolahId);
            }
            if ($mapelQuery && Schema::hasColumn('mapels', 'sekolah_id')) {
                $mapelQuery->where('sekolah_id', $sekolahId);
            }
            if ($ujianQuery && Schema::hasColumn('ujians', 'sekolah_id')) {
                $ujianQuery->where('sekolah_id', $sekolahId);
            }
            if ($logQuery && Schema::hasColumn('activity_logs', 'sekolah_id')) {
                $logQuery->where('sekolah_id', $sekolahId);
            }
        }

        $totalSiswa = $siswaQuery->count();
        $totalGuru  = $guruQuery->count();
        $totalKelas = $kelasQuery->count();
        $totalMapel = $mapelQuery ? $mapelQuery->count() : 0;
        $totalUjian = $ujianQuery ? $ujianQuery->count() : 0;

        $ujianAktifCount = 0;
        $ujianTerbaru    = collect();
        if ($ujianQuery) {
            $ujianAktifCount = (clone $ujianQuery)->where('status', 'aktif')->count();
            $ujianTerbaru = (clone $ujianQuery)->with(['mapel', 'kelas'])->latest()->take(5)->get();
        }

        $aktivitas = $logQuery ? $logQuery->with('user')->latest()->take(5)->get() : collect();

        $tokenAktif = null;
        if (class_exists(Token::class) && Schema::hasTable('tokens')) {
            $tokenRecord = Token::latest()->first();
            $tokenAktif = $tokenRecord->token ?? $tokenRecord->kode_token ?? null;
        }

        $profilSekolah = class_exists(ProfilSekolah::class) && Schema::hasTable('profil_sekolahs')
            ? ProfilSekolah::first()
            : null;

        return view('admin.dashboard.index', [
            'total_siswa'       => $totalSiswa,
            'total_guru'        => $totalGuru,
            'total_kelas'       => $totalKelas,
            'total_mapel'       => $totalMapel,
            'total_ujian'       => $totalUjian,
            'ujian_aktif_count' => $ujianAktifCount,
            'ujian_terbaru'     => $ujianTerbaru,
            'token_aktif'       => $tokenAktif ?? 'READY',
            'aktivitas'         => $aktivitas,
            'profilSekolah'     => $profilSekolah,
        ]);
    }
}
