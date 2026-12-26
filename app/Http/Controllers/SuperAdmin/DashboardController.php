<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Mapel;
use App\Models\ModulAjar;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $totalSekolah = Sekolah::count();
        $totalMapel   = class_exists(Mapel::class) && Schema::hasTable('mapels') ? Mapel::count() : 0;

        $sekolahAktifUjian = Sekolah::whereHas('users.ujians', function ($query) {
            $query->where('status', 'aktif');
        })->count();

        $persenSekolahAktif = $totalSekolah > 0
            ? round(($sekolahAktifUjian / $totalSekolah) * 100, 1)
            : 0;

        $totalKepsek = Sekolah::whereNotNull('nama_kepsek')->where('nama_kepsek', '!=', '')->count();
        $totalGuru   = User::where('role', 'guru')->count();
        $totalSiswa  = class_exists(Siswa::class) && Schema::hasTable('siswas')
            ? Siswa::count()
            : User::where('role', 'siswa')->count();

        $totalBankSoal   = class_exists(Soal::class) && Schema::hasTable('soals') ? Soal::count() : 0;
        $totalUjian      = class_exists(Ujian::class) && Schema::hasTable('ujians') ? Ujian::count() : 0;
        $totalUjianAktif = class_exists(Ujian::class) && Schema::hasTable('ujians')
            ? Ujian::where('status', 'aktif')->count()
            : 0;
        $totalModulAjar  = class_exists(ModulAjar::class) && Schema::hasTable('modul_ajars')
            ? ModulAjar::count()
            : 0;
        $totalPendingAkun = Schema::hasColumn('users', 'is_active')
            ? User::where('is_active', false)->count()
            : 0;

        $sekolahs = Sekolah::with(['users.ujians'])
            ->withCount([
                'siswas as total_siswa',
                'gurus as total_guru',
            ])
            ->paginate(10);

        return view('superadmin.dashboard', compact(
            'totalSekolah',
            'totalMapel',
            'totalKepsek',
            'totalGuru',
            'totalSiswa',
            'sekolahAktifUjian',
            'persenSekolahAktif',
            'totalBankSoal',
            'totalUjian',
            'totalUjianAktif',
            'totalModulAjar',
            'totalPendingAkun',
            'sekolahs'
        ));
    }
}
