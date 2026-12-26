<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Mail\AccountActivatedMail;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PendingUserController extends Controller
{
    /**
     * Tampilkan daftar pendaftaran akun baru yang menunggu konfirmasi Superadmin.
     */
    public function index(Request $request): View
    {
        $hasIsActive = Schema::hasColumn('users', 'is_active');
        $hasApprovedAt = Schema::hasColumn('users', 'approved_at');

        $pendingUsers = collect();
        $approvedUsers = collect();
        $totalPending = 0;

        if ($hasIsActive) {
            $query = User::with('sekolah')
                ->where('is_active', false);

            if ($request->filled('search')) {
                $search = trim((string) $request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhereHas('sekolah', function ($s) use ($search) {
                            $s->where('nama_sekolah', 'like', "%{$search}%")
                                ->orWhere('npsn', 'like', "%{$search}%");
                        });
                });
            }

            $totalPending = User::where('is_active', false)->count();
            $pendingUsers = $query->latest()->paginate(10)->withQueryString();

            $approvedQuery = User::with('sekolah')->where('is_active', true);
            if ($hasApprovedAt) {
                $approvedQuery->whereNotNull('approved_at')->orderByDesc('approved_at');
            } else {
                $approvedQuery->latest('updated_at');
            }

            $approvedUsers = $approvedQuery->take(10)->get();
        }

        return view('superadmin.konfirmasi-akun.index', compact(
            'pendingUsers',
            'approvedUsers',
            'totalPending',
            'hasIsActive'
        ));
    }

    /**
     * Konfirmasi dan aktifkan akun pengguna baru serta kirim email pemberitahuan.
     */
    public function approve(User $user): RedirectResponse
    {
        if (!Schema::hasColumn('users', 'is_active')) {
            return redirect()->back()->with(
                'error',
                'Kolom status aktivasi akun belum tersedia. Silakan jalankan php artisan migrate terlebih dahulu.'
            );
        }

        if ($user->is_active) {
            return redirect()->back()->with('success', "Akun {$user->name} sudah berstatus aktif.");
        }

        $updates = ['is_active' => true];
        if (Schema::hasColumn('users', 'approved_at')) {
            $updates['approved_at'] = now();
        }
        if (Schema::hasColumn('users', 'approved_by')) {
            $updates['approved_by'] = Auth::id();
        }

        $user->forceFill($updates)->save();

        $user->loadMissing('sekolah');

        $roleLabel = match (strtolower(trim((string) ($user->role ?? '')))) {
            'kepsek', 'kepala_sekolah' => 'Kepala Sekolah',
            'admin_sekolah', 'admin'   => 'Admin Sekolah',
            'guru'                     => 'Guru',
            'proktor'                  => 'Proktor',
            default                    => ucfirst((string) ($user->role ?? 'Pengguna')),
        };

        $sekolahName = $user->sekolah?->nama_sekolah;

        try {
            Mail::to($user->email)->send(new AccountActivatedMail(
                $user->name ?? 'Pengguna',
                $user->email,
                $roleLabel,
                $sekolahName,
                route('login')
            ));

            return redirect()->back()->with(
                'success',
                "Akun {$user->name} berhasil diaktifkan dan email konfirmasi telah dikirim ke {$user->email}."
            );
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email konfirmasi aktivasi akun', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'error'   => $e->getMessage(),
            ]);

            return redirect()->back()->with(
                'error',
                "Akun {$user->name} berhasil diaktifkan, tetapi gagal mengirim email konfirmasi ke {$user->email}. Periksa konfigurasi SMTP di file .env."
            );
        }
    }

    /**
     * Tolak dan hapus pendaftaran akun yang belum diaktifkan.
     */
    public function reject(User $user): RedirectResponse
    {
        $role = strtolower(trim((string) ($user->role ?? '')));

        if (Auth::id() === $user->id || in_array($role, ['superadmin', 'super_admin'], true)) {
            return redirect()->back()->with('error', 'Akun ini tidak dapat ditolak atau dihapus.');
        }

        if (Schema::hasColumn('users', 'is_active') && $user->is_active) {
            return redirect()->back()->with('error', 'Hanya pendaftaran akun yang belum aktif yang dapat ditolak dari halaman ini.');
        }

        $nama = $user->name;
        $sekolahId = $user->sekolah_id;

        DB::transaction(function () use ($user, $sekolahId) {
            $user->delete();

            if ($sekolahId) {
                $otherUsersCount = User::where('sekolah_id', $sekolahId)->count();
                if ($otherUsersCount === 0 && Schema::hasTable('sekolahs')) {
                    $sekolah = Sekolah::find($sekolahId);
                    if ($sekolah) {
                        $hasSiswa = Schema::hasTable('siswas')
                            && Schema::hasColumn('siswas', 'sekolah_id')
                            && DB::table('siswas')->where('sekolah_id', $sekolahId)->exists();
                        $hasGuru = Schema::hasTable('gurus')
                            && Schema::hasColumn('gurus', 'sekolah_id')
                            && DB::table('gurus')->where('sekolah_id', $sekolahId)->exists();

                        if (!$hasSiswa && !$hasGuru) {
                            $sekolah->delete();
                        }
                    }
                }
            }
        });

        return redirect()->back()->with(
            'success',
            "Pendaftaran akun {$nama} berhasil ditolak dan dihapus."
        );
    }
}
