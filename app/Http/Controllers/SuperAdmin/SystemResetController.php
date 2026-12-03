<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class SystemResetController extends Controller
{
    public function destroyAllData(Request $request)
    {
        /** @var \App\Models\User|null $currentUser */
        $currentUser = Auth::user();
        $role = strtolower(trim($currentUser->role ?? ''));

        if (!$currentUser or !in_array($role, ['superadmin', 'super_admin'], true)) {
            $msg = 'Akses ditolak. Hanya Superadmin yang diizinkan menghapus seluruh data.';

            if ($request->expectsJson() or $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }

            return redirect()->back()->with('error', $msg);
        }

        $request->validate([
            'konfirmasi' => 'required|in:HAPUS SEMUA DATA',
        ], [
            'konfirmasi.required' => 'Ketik frasa konfirmasi "HAPUS SEMUA DATA".',
            'konfirmasi.in'       => 'Frasa konfirmasi harus persis: HAPUS SEMUA DATA',
        ]);

        $sekolahId = $request->input('sekolah_id');

        $summary = [
            'siswa' => 0,
            'guru'  => 0,
            'user'  => 0,
        ];

        DB::transaction(function () use ($currentUser, $sekolahId, &$summary) {
            // 1. Hapus foto & data SISWA
            $siswaQuery = Siswa::query();
            if (!empty($sekolahId) and Schema::hasColumn('siswas', 'sekolah_id')) {
                $siswaQuery->where('sekolah_id', $sekolahId);
            }

            $siswas = $siswaQuery->get();
            foreach ($siswas as $siswa) {
                if (!empty($siswa->foto) and Storage::disk('public')->exists($siswa->foto)) {
                    Storage::disk('public')->delete($siswa->foto);
                }
            }
            $summary['siswa'] = $siswas->count();
            if ($summary['siswa'] > 0) {
                Siswa::whereIn('id', $siswas->pluck('id'))->delete();
            }

            // 2. Lepaskan relasi kelas & hapus foto + data GURU
            if (class_exists(Guru::class) and Schema::hasTable('gurus')) {
                $guruQuery = Guru::query();
                if (!empty($sekolahId) and Schema::hasColumn('gurus', 'sekolah_id')) {
                    $guruQuery->where('sekolah_id', $sekolahId);
                }

                $gurus = $guruQuery->get();
                $guruIds = $gurus->pluck('id')->toArray();

                if (!empty($guruIds)) {
                    if (Schema::hasTable('kelas') and Schema::hasColumn('kelas', 'guru_id')) {
                        DB::table('kelas')->whereIn('guru_id', $guruIds)->update(['guru_id' => null]);
                    }
                    if (Schema::hasTable('guru_kelas')) {
                        DB::table('guru_kelas')->whereIn('guru_id', $guruIds)->delete();
                    }

                    foreach ($gurus as $guru) {
                        foreach (['foto', 'ttd', 'tanda_tangan'] as $fileCol) {
                            if (!empty($guru->{$fileCol}) and Storage::disk('public')->exists($guru->{$fileCol})) {
                                Storage::disk('public')->delete($guru->{$fileCol});
                            }
                        }
                    }

                    $summary['guru'] = count($guruIds);
                    Guru::whereIn('id', $guruIds)->delete();
                }
            }

            // 3. Hapus semua USER (admin, kepsek, guru, siswa, proktor) KECUALI role superadmin
            $userQuery = User::query()
                ->where('id', '!=', $currentUser->id);

            if (Schema::hasColumn('users', 'role')) {
                $userQuery->where(function ($q) {
                    $q->whereNull('role')
                        ->orWhereNotIn(DB::raw('LOWER(TRIM(role))'), ['superadmin', 'super_admin']);
                });
            }

            if (!empty($sekolahId) and Schema::hasColumn('users', 'sekolah_id')) {
                $userQuery->where('sekolah_id', $sekolahId);
            }

            $users = $userQuery->get();
            foreach ($users as $u) {
                if (!empty($u->foto) and Storage::disk('public')->exists($u->foto)) {
                    Storage::disk('public')->delete($u->foto);
                }
            }

            $summary['user'] = $users->count();
            if ($summary['user'] > 0) {
                User::whereIn('id', $users->pluck('id'))->delete();
            }
        });

        $message = "Pembersihan selesai: {$summary['siswa']} siswa, {$summary['guru']} guru, dan {$summary['user']} akun user (admin/kepsek/guru/siswa) berhasil dihapus. Akun Superadmin tetap aman.";

        if ($request->expectsJson() or $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'summary' => $summary,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }
}
