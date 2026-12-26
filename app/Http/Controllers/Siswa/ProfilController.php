<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    private function resolveSiswa()
    {
        return Auth::guard('siswa')->user() ?? Auth::user();
    }

    /**
     * Halaman Profil Siswa.
     */
    public function index()
    {
        $siswa = $this->resolveSiswa();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $relasi = [];
        if (method_exists($siswa, 'kelas') && !$siswa->relationLoaded('kelas')) {
            $relasi[] = 'kelas';
        }
        if (method_exists($siswa, 'sekolah') && !$siswa->relationLoaded('sekolah')) {
            $relasi[] = 'sekolah';
        }
        if (!empty($relasi)) {
            $siswa->load($relasi);
        }

        $materiSelesai = 0;
        if (Schema::hasTable('materi_reads')) {
            $materiSelesai = (int) DB::table('materi_reads')
                ->where('siswa_id', $siswa->id)
                ->count();
        }

        $tugasSelesai = 0;
        $rataRataNilai = null;
        if (Schema::hasTable('pengumpulan_tugas')) {
            $pengumpulan = DB::table('pengumpulan_tugas')
                ->where('siswa_id', $siswa->id)
                ->get(['nilai']);

            $tugasSelesai = $pengumpulan->count();

            $nilais = $pengumpulan->filter(fn($row) => isset($row->nilai) && is_numeric($row->nilai));
            if ($nilais->isNotEmpty()) {
                $rataRataNilai = round($nilais->avg(fn($row) => (float) $row->nilai), 1);
            }
        }

        $fotoUrl = null;
        $rawFoto = trim((string) ($siswa->foto ?? ''));
        if ($rawFoto !== '') {
            if (str_starts_with($rawFoto, 'http://') || str_starts_with($rawFoto, 'https://')) {
                $fotoUrl = $rawFoto;
            } else {
                $cleanPath = ltrim(str_replace('\\', '/', $rawFoto), '/');
                $cleanPath = preg_replace('/^(public\/|storage\/)/i', '', $cleanPath);
                if (Storage::disk('public')->exists($cleanPath)) {
                    $fotoUrl = asset('storage/' . $cleanPath);
                } elseif (file_exists(public_path($cleanPath))) {
                    $fotoUrl = asset($cleanPath);
                }
            }
        }

        return view('siswa.profil.index', compact(
            'siswa',
            'materiSelesai',
            'tugasSelesai',
            'rataRataNilai',
            'fotoUrl'
        ));
    }

    /**
     * Perbarui foto profil dan alamat siswa.
     */
    public function update(Request $request)
    {
        $siswa = $this->resolveSiswa();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $request->validate([
            'foto'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'alamat'        => 'nullable|string|max:500',
            'jenis_kelamin' => 'nullable|in:L,P,Laki-laki,Perempuan',
        ], [
            'foto.image' => 'File foto profil harus berupa gambar.',
            'foto.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max'   => 'Ukuran foto profil maksimal 2 MB.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
        ]);

        $dataUpdate = [];

        if ($request->hasFile('foto') && Schema::hasColumn('siswas', 'foto')) {
            $oldFoto = trim((string) ($siswa->foto ?? ''));
            if ($oldFoto !== '' && !str_starts_with($oldFoto, 'http://') && !str_starts_with($oldFoto, 'https://')) {
                $oldClean = ltrim(str_replace('\\', '/', $oldFoto), '/');
                $oldClean = preg_replace('/^(public\/|storage\/)/i', '', $oldClean);
                if (Storage::disk('public')->exists($oldClean)) {
                    Storage::disk('public')->delete($oldClean);
                }
            }

            $dataUpdate['foto'] = $request->file('foto')->store('siswa-foto', 'public');
        }

        if ($request->exists('alamat') && Schema::hasColumn('siswas', 'alamat')) {
            $dataUpdate['alamat'] = trim((string) $request->input('alamat')) ?: null;
        }

        if ($request->filled('jenis_kelamin') && Schema::hasColumn('siswas', 'jenis_kelamin')) {
            $dataUpdate['jenis_kelamin'] = $request->input('jenis_kelamin');
        }

        if (!empty($dataUpdate)) {
            $siswa->fill($dataUpdate);
            $siswa->save();
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Ganti password akun siswa.
     */
    public function updatePassword(Request $request)
    {
        $siswa = $this->resolveSiswa();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $request->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:6|confirmed',
        ], [
            'password_lama.required'  => 'Password saat ini wajib diisi.',
            'password_baru.required'  => 'Password baru wajib diisi.',
            'password_baru.min'       => 'Password baru minimal 6 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $passwordLama = trim((string) $request->input('password_lama'));
        $nisnBersih = trim((string) ($siswa->nisn ?? ''));
        $passwordStandar = $nisnBersih !== '' ? $nisnBersih . '*' : '';

        $isValid = (
            ($passwordStandar !== '' && $passwordLama === $passwordStandar) ||
            ($nisnBersih !== '' && $passwordLama === $nisnBersih) ||
            ($siswa->password && Hash::check($passwordLama, $siswa->password)) ||
            ($siswa->password && $passwordLama === $siswa->password)
        );

        if (!$isValid) {
            return back()->withErrors([
                'password_lama' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $siswa->password = Hash::make((string) $request->input('password_baru'));
        $siswa->save();

        return back()->with('success', 'Password akun berhasil diubah.');
    }
}
