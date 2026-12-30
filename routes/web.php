<?php

use App\Http\Controllers\BeritaController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ==========================================
// IMPORT CONTROLLER SUPERADMIN / ADMIN PUSAT
// ==========================================
use App\Http\Controllers\SuperAdmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\SuperAdmin\JadwalController as SuperadminJadwalController;
use App\Http\Controllers\SuperAdmin\KelasController as SuperadminKelasController;
use App\Http\Controllers\SuperAdmin\KepsekController;
use App\Http\Controllers\SuperAdmin\MapelController as SuperadminMapelController;
use App\Http\Controllers\SuperAdmin\PendingUserController;
use App\Http\Controllers\SuperAdmin\SekolahController as SuperadminSekolahController;
use App\Http\Controllers\SuperAdmin\SoalController as SuperadminSoalController;
use App\Http\Controllers\SuperAdmin\SystemResetController;
use App\Http\Controllers\SuperAdmin\TahunPelajaranController as SuperadminTahunPelajaranController;
use App\Http\Controllers\SuperAdmin\UserController;

// ==========================================
// IMPORT CONTROLLER ADMIN SEKOLAH
// ==========================================
use App\Http\Controllers\Admin\AbsensiController as AdminAbsensiController;
use App\Http\Controllers\Admin\CetakAbsensiMapelController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GuruController as AdminGuruController;
use App\Http\Controllers\Admin\JurnalController as AdminJurnalController;
use App\Http\Controllers\Admin\KelasController as AdminKelasController;
use App\Http\Controllers\Admin\KepalaSekolahController as AdminKepalaSekolahController;
use App\Http\Controllers\Admin\KorektorController as AdminKorektorController;
use App\Http\Controllers\Admin\MapelController as AdminMapelController;
use App\Http\Controllers\Admin\ProfilController as AdminProfilController;
use App\Http\Controllers\Admin\RekapTugasController as AdminRekapTugasController;
use App\Http\Controllers\Admin\RuangSesiController;
use App\Http\Controllers\Admin\SekolahController as AdminSekolahController;
use App\Http\Controllers\Admin\SiswaController as AdminSiswaController;
use App\Http\Controllers\Admin\SoalController as AdminSoalController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\Admin\TokenController;
use App\Http\Controllers\Admin\UjianController;

// ==========================================
// IMPORT CONTROLLER GURU
// ==========================================
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\GuruSiswaController;
use App\Http\Controllers\Guru\LkpdController as GuruLkpdController;
use App\Http\Controllers\Guru\MateriController as GuruMateriController;
use App\Http\Controllers\Guru\MonitoringBelajarController as GuruMonitoringBelajarController;
use App\Http\Controllers\Guru\PostTestController as GuruPostTestController;
use App\Http\Controllers\Guru\GuruRamadhanController;

// ==========================================
// IMPORT CONTROLLER SISWA
// ==========================================
use App\Http\Controllers\Siswa\AuthController as SiswaAuthController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use App\Http\Controllers\Siswa\MateriTugasController;
use App\Http\Controllers\Siswa\NotifikasiController as SiswaNotifikasiController;
use App\Http\Controllers\Siswa\PostTestController as SiswaPostTestController;
use App\Http\Controllers\Siswa\ProfilController as SiswaProfilController;
use App\Http\Controllers\Siswa\SiswaLkpdController;
use App\Http\Controllers\Siswa\JurnalRamadhanController;

// Redirect Halaman Utama langsung ke Login Admin/Staff
Route::get('/', function () {
    return redirect()->route('login');
});

// ==========================================
// REDIRECT DASHBOARD BERDASARKAN ROLE
// ==========================================
Route::get('/dashboard', function () {
    $user = Auth::user();

    if (!$user) {
        return redirect()->route('login');
    }

    $role = strtolower(trim($user->role ?? ''));

    if ($role === 'superadmin') {
        return redirect()->route('superadmin.dashboard');
    }

    if (in_array($role, ['admin', 'admin_sekolah', 'kepsek', 'proktor'], true)) {
        return redirect()->route('admin.dashboard');
    }

    $isKorektor = ($role === 'korektor')
        || \App\Models\Guru::where('user_id', $user->id)
        ->where('jenis_guru', 'korektor')
        ->exists();

    if ($isKorektor && Route::has('korektor.dashboard')) {
        return redirect()->route('korektor.dashboard');
    }

    if ($role === 'guru') {
        return redirect()->route('guru.dashboard');
    }

    return redirect()->route('login')->withErrors(['login' => 'Role pengguna tidak terdaftar dengan benar.']);
})->middleware(['auth'])->name('dashboard');

// ==========================================
// GROUP ROUTE KHUSUS SUPERADMIN
// ==========================================
Route::middleware(['auth', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [SuperadminDashboardController::class, 'index'])->name('dashboard');

        // Konfirmasi Akun Baru
        Route::get('/konfirmasi-akun', [PendingUserController::class, 'index'])->name('konfirmasi-akun.index');
        Route::post('/konfirmasi-akun/{user}/approve', [PendingUserController::class, 'approve'])->name('konfirmasi-akun.approve');
        Route::delete('/konfirmasi-akun/{user}/reject', [PendingUserController::class, 'reject'])->name('konfirmasi-akun.reject');

        // Manajemen Data Kepala Sekolah
        Route::get('/kepsek', [KepsekController::class, 'index'])->name('kepsek.index');
        Route::get('/kepsek/create', [KepsekController::class, 'create'])->name('kepsek.create');
        Route::post('/kepsek', [KepsekController::class, 'store'])->name('kepsek.store');
        Route::post('/kepsek/{id}/reset-password', [KepsekController::class, 'resetPassword'])->name('kepsek.reset-password');

        // CRUD Master Data
        Route::resource('sekolah', SuperadminSekolahController::class);
        Route::resource('users', UserController::class);
        Route::resource('kelas', SuperadminKelasController::class);
        Route::resource('mapel', SuperadminMapelController::class);

        // Rute Kustom & Resource Soal
        Route::get('/soal/download-template', [SuperadminSoalController::class, 'downloadTemplate'])->name('soal.download-template');
        Route::get('/soal/import', [SuperadminSoalController::class, 'import'])->name('soal.import');
        Route::post('/soal/import', [SuperadminSoalController::class, 'processImport'])->name('soal.process-import');
        Route::get('/soal/paket', [SuperadminSoalController::class, 'paketIndex'])->name('soal.paket');
        Route::get('/soal/upload-gambar', fn() => redirect()->route('superadmin.soal.index'))->name('soal.upload-gambar');
        Route::post('/soal/upload-gambar', [SuperadminSoalController::class, 'processUploadGambar'])->name('soal.process-upload-gambar');
        Route::resource('soal', SuperadminSoalController::class);

        // Jadwal
        Route::get('/jadwal-ujian', [SuperadminJadwalController::class, 'index'])->name('jadwal.index');

        // Settings Tahun Pelajaran
        Route::get('/tahun-pelajaran', [SuperadminTahunPelajaranController::class, 'index'])->name('tahun-pelajaran.index');
        Route::post('/tahun-pelajaran', [SuperadminTahunPelajaranController::class, 'store'])->name('tahun-pelajaran.store');
        Route::put('/tahun-pelajaran/{id}', [SuperadminTahunPelajaranController::class, 'update'])->name('tahun-pelajaran.update');
        Route::put('/tahun-pelajaran/{id}/set-aktif', [SuperadminTahunPelajaranController::class, 'setAktif'])->name('tahun-pelajaran.set-aktif');
        Route::delete('/tahun-pelajaran/{id}', [SuperadminTahunPelajaranController::class, 'destroy'])->name('tahun-pelajaran.destroy');

        // System Reset
        Route::delete('/reset-all-users-data', [SystemResetController::class, 'destroyAllData'])
            ->name('resetAllData');

        // Toggle Kegiatan Ramadhan (Aktif / Nonaktif)
        Route::post('/ramadhan/toggle', function () {
            $next = \App\Models\AppSetting::isRamadhanActive() ? '0' : '1';
            \App\Models\AppSetting::setValue('ramadhan_active', $next);

            $statusLabel = $next === '1' ? 'diaktifkan' : 'dinonaktifkan';
            return back()->with('success', "Fitur Kegiatan Ramadhan berhasil {$statusLabel}.");
        })->name('ramadhan.toggle');

        // Route Berita (dikunci parameter {berita} agar binding update/destroy tidak error)
        Route::resource('berita', BeritaController::class)
            ->except(['create', 'show', 'edit'])
            ->parameters(['berita' => 'berita']);
    });

// ==========================================
// GROUP ROUTE KHUSUS ADMIN SEKOLAH / KEPSEK / PROKTOR
// ==========================================
Route::middleware(['auth', 'role:admin,admin_sekolah,kepsek,superadmin,guru,proktor'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        // Tahun Ajaran
        Route::get('/tahun-ajaran', [TahunAjaranController::class, 'index'])->name('tahun-ajaran.index');
        Route::post('/tahun-ajaran', [TahunAjaranController::class, 'store'])->name('tahun-ajaran.store');
        Route::put('/tahun-ajaran/{id}/set-aktif', [TahunAjaranController::class, 'setAktif'])->name('tahun-ajaran.set-aktif');

        // Fitur Tambahan Guru (Wajib di atas Route::resource('guru', ...))
        Route::get('/guru/template', [AdminGuruController::class, 'downloadTemplate'])->name('guru.template');
        Route::post('/guru/import', [AdminGuruController::class, 'import'])->name('guru.import');
        Route::post('/guru/{guru}/reset-password', [AdminGuruController::class, 'resetPassword'])->name('guru.reset-password');

        // Siswa & Cetak Kartu Ujian (Wajib di atas Route::resource('siswa', ...))
        Route::post('/siswa/import', [AdminSiswaController::class, 'import'])->name('siswa.import');
        Route::get('/siswa/cetak-kartu/{id?}', [AdminSiswaController::class, 'cetakKartu'])->name('siswa.cetak-kartu');
        Route::get('/siswa/cetak-kartu-kelas', [AdminSiswaController::class, 'cetakKartuKelas'])->name('siswa.cetak-kartu-kelas');
        Route::get('/siswa/print-preview', [AdminSiswaController::class, 'printPreview'])->name('siswa.print-preview');
        Route::get('/siswa/print-pure', [AdminSiswaController::class, 'printPreview'])->name('siswa.print-pure');
        Route::delete('/siswa/destroy-all', [AdminSiswaController::class, 'destroyAll'])->name('siswa.destroyAll');

        // Cetak Absensi Mapel (Wajib di atas Route::resource('absensi', ...))
        Route::get('/absensi/cetak-mapel', [CetakAbsensiMapelController::class, 'index'])->name('absensi.cetak-mapel');

        // Route Resource Utama
        Route::resource('absensi', AdminAbsensiController::class);
        Route::resource('guru', AdminGuruController::class);
        Route::resource('kelas', AdminKelasController::class);
        Route::resource('sekolah', AdminSekolahController::class);
        Route::resource('siswa', AdminSiswaController::class);
        Route::resource('kepala-sekolah', AdminKepalaSekolahController::class);
        Route::resource('mapel', AdminMapelController::class);
        

        // Ganti Sandi Bawaan Login Pertama
        Route::post('/ganti-sandi-awal', [AdminProfilController::class, 'updateSandiAwal'])->name('ganti-sandi-awal');

        // Route Berita
        Route::resource('berita', BeritaController::class)
            ->except(['create', 'show', 'edit'])
            ->parameters(['berita' => 'berita']);

        // Rekap Semua Tugas Guru (Monitoring KS / Admin)
        Route::get('/rekap-tugas', [AdminRekapTugasController::class, 'index'])->name('rekap-tugas.index');
        Route::get('/rekap-tugas/export', [AdminRekapTugasController::class, 'export'])->name('rekap-tugas.export');
        Route::get('/rekap-tugas/{id}', [AdminRekapTugasController::class, 'show'])
            ->whereNumber('id')
            ->name('rekap-tugas.show');
    });

/// ==========================================
// GROUP ROUTE KHUSUS GURU
// ==========================================
Route::middleware(['auth', 'role:guru,superadmin,admin'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');

        // Data Siswa Khusus Modul Guru
        Route::resource('siswa', GuruSiswaController::class)->only(['index', 'show']);

        // Manajemen Materi Pembelajaran Guru
        Route::get('/materi', [GuruMateriController::class, 'index'])->name('materi.index');
        Route::post('/materi', [GuruMateriController::class, 'store'])->name('materi.store');
        Route::put('/materi/{id}', [GuruMateriController::class, 'update'])
            ->whereNumber('id')
            ->name('materi.update');
        Route::delete('/materi/{id}', [GuruMateriController::class, 'destroy'])
            ->whereNumber('id')
            ->name('materi.destroy');

        // Manajemen Tugas & LKPD Guru
        Route::get('/lkpd', [GuruLkpdController::class, 'index'])->name('lkpd.index');
        Route::post('/lkpd', [GuruLkpdController::class, 'store'])->name('lkpd.store');
        Route::put('/lkpd/{id}', [GuruLkpdController::class, 'update'])
            ->whereNumber('id')
            ->name('lkpd.update');
        Route::delete('/lkpd/{id}', [GuruLkpdController::class, 'destroy'])
            ->whereNumber('id')
            ->name('lkpd.destroy');

        // Manajemen Soal Post-Test Guru
        Route::get('/posttest', [GuruPostTestController::class, 'index'])->name('posttest.index');
        Route::post('/posttest', [GuruPostTestController::class, 'store'])->name('posttest.store');
        Route::put('/posttest/{id}', [GuruPostTestController::class, 'update'])
            ->whereNumber('id')
            ->name('posttest.update');
        Route::delete('/posttest/{id}', [GuruPostTestController::class, 'destroy'])
            ->whereNumber('id')
            ->name('posttest.destroy');

        // Manajemen Materi & Jurnal Ramadhan Guru PAI
        Route::get('/ramadhan', [GuruRamadhanController::class, 'index'])->name('ramadhan.index');
        Route::post('/ramadhan/materi', [GuruRamadhanController::class, 'storeMateri'])->name('ramadhan.materi.store');
        Route::delete('/ramadhan/materi/{id}', [GuruRamadhanController::class, 'destroyMateri'])->name('ramadhan.materi.destroy');
        
        // Monitoring & Hasil Kegiatan Ramadhan Siswa
        Route::get('/ramadhan/monitoring', [GuruRamadhanController::class, 'monitoring'])->name('ramadhan.monitoring');

        // Monitoring Hasil Belajar Siswa (Modul, Post-Test & LKPD)
        Route::get('/monitoring-belajar', [GuruMonitoringBelajarController::class, 'index'])->name('monitoring.index');
        Route::post('/monitoring-belajar/lkpd/{pengumpulanId}/nilai', [GuruMonitoringBelajarController::class, 'simpanNilaiLkpd'])
            ->whereNumber('pengumpulanId')
            ->name('monitoring.lkpd.nilai');
    });

// ==========================================
// GROUP ROUTE KHUSUS SISWA
// ==========================================
Route::prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/login', [SiswaAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [SiswaAuthController::class, 'login'])->name('login.post');

    Route::middleware(['auth:siswa', 'single.siswa'])->group(function () {
        Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');
        Route::post('/konfirmasi', [SiswaDashboardController::class, 'konfirmasiUjian'])->name('konfirmasi');

        // Halaman Khusus Modul, Berkas Materi & Progres Selesai Belajar
        Route::get('/modul/{id?}', [SiswaDashboardController::class, 'modul'])
            ->whereNumber('id')
            ->name('modul.show');
        Route::get('/materi/{id}/file', [SiswaDashboardController::class, 'fileMateri'])
            ->whereNumber('id')
            ->name('materi.file');
        Route::post('/materi/{id}/selesai', [SiswaDashboardController::class, 'selesaiModul'])
            ->whereNumber('id')
            ->name('materi.selesai');

        // Ruang Belajar: Materi & Tugas Siswa
        Route::get('/belajar', [MateriTugasController::class, 'index'])->name('belajar.index');
        Route::get('/materi/{id}', [MateriTugasController::class, 'showMateri'])
            ->whereNumber('id')
            ->name('materi.show');
        Route::get('/tugas/{id}', [MateriTugasController::class, 'showTugas'])
            ->whereNumber('id')
            ->name('tugas.show');
        Route::post('/tugas/{id}/kumpulkan', [MateriTugasController::class, 'kumpulkanTugas'])
            ->whereNumber('id')
            ->name('tugas.kumpulkan');

        // Halaman LKPD Siswa
        Route::get('/lkpd', [SiswaLkpdController::class, 'index'])->name('lkpd.index');
        Route::get('/lkpd/{id}', [SiswaLkpdController::class, 'show'])
            ->whereNumber('id')
            ->name('lkpd.show');
        Route::post('/lkpd/{id}/submit', [SiswaLkpdController::class, 'submit'])
            ->whereNumber('id')
            ->name('lkpd.submit');
        Route::get('/lkpd/{id}/file', [SiswaLkpdController::class, 'downloadFile'])
            ->whereNumber('id')
            ->name('lkpd.file');

        // Halaman Post-Test Siswa
        Route::get('/posttest/{materiId}', [SiswaPostTestController::class, 'show'])
            ->whereNumber('materiId')
            ->name('posttest.show');
        Route::post('/posttest/{materiId}/submit', [SiswaPostTestController::class, 'submit'])
            ->whereNumber('materiId')
            ->name('posttest.submit');

        Route::post('/logout', [SiswaAuthController::class, 'logout'])->name('logout');

        // Jurnal & Kegiatan Ramadhan Siswa
        Route::get('/ramadhan', [JurnalRamadhanController::class, 'index'])->name('ramadhan.index');
        Route::post('/ramadhan', [JurnalRamadhanController::class, 'store'])->name('ramadhan.store');

        // Notifikasi Siswa (Pengumuman, Tugas, Materi, Post-Test, Nilai, Web Push)
        Route::get('/notifikasi', [SiswaNotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::get('/notifikasi/check', [SiswaNotifikasiController::class, 'check'])->name('notifikasi.check');
        Route::get('/notifikasi/buka', [SiswaNotifikasiController::class, 'open'])->name('notifikasi.open');
        Route::post('/notifikasi/baca', [SiswaNotifikasiController::class, 'markRead'])->name('notifikasi.baca');
        Route::post('/notifikasi/baca-semua', [SiswaNotifikasiController::class, 'markAllRead'])->name('notifikasi.baca-semua');
        Route::post('/notifikasi/subscribe', [SiswaNotifikasiController::class, 'subscribe'])->name('notifikasi.subscribe');
        Route::post('/notifikasi/unsubscribe', [SiswaNotifikasiController::class, 'unsubscribe'])->name('notifikasi.unsubscribe');

        // Profil Siswa
        Route::get('/profil', [SiswaProfilController::class, 'index'])->name('profil.index');
        Route::post('/profil', [SiswaProfilController::class, 'update'])->name('profil.update');
        Route::post('/profil/password', [SiswaProfilController::class, 'updatePassword'])->name('profil.password');
    });
});

// ==========================================
// PROFILE MANAGEMENT (USER STANDARD)
// ==========================================
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';