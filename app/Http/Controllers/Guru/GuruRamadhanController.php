<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Berita;
use App\Models\Guru;
use App\Models\JurnalRamadhan;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GuruRamadhanController extends Controller
{
    /**
     * Cek apakah fitur Ramadhan aktif dan user adalah Guru PAI / Admin / Superadmin.
     * Jika tidak memenuhi syarat, kembalikan RedirectResponse (bukan abort 403).
     */
    private function checkAksesRamadhan($user)
    {
        if (!AppSetting::isRamadhanActive()) {
            return redirect()
                ->route('guru.dashboard')
                ->with('error', 'Menu Kegiatan Ramadhan sedang dinonaktifkan oleh Superadmin.');
        }

        if (!$user) {
            return redirect()->route('login');
        }

        $role = strtolower($user->role ?? '');
        if (in_array($role, ['admin', 'superadmin', 'super_admin'], true)) {
            return null;
        }

        // Cek dari tabel gurus (kolom mata_pelajaran & jenis_guru)
        $dataGuru = Guru::where('user_id', $user->id)->first();
        if ($dataGuru) {
            $mapelGuru = strtolower(($dataGuru->mata_pelajaran ?? '') . ' ' . ($dataGuru->jenis_guru ?? ''));
            if (str_contains($mapelGuru, 'agama islam') || str_contains($mapelGuru, 'pai')) {
                return null;
            }
        }

        // Fallback jika memakai relasi mapels() di model User
        if (method_exists($user, 'mapels')) {
            $hasPai = $user->mapels()
                ->where(function ($q) {
                    $q->where('nama_mapel', 'like', '%Agama Islam%')
                      ->orWhere('nama_mapel', 'like', '%PAI%');
                })->exists();

            if ($hasPai) {
                return null;
            }
        }

        return redirect()
            ->route('guru.dashboard')
            ->with('error', 'Akses khusus Guru Pendidikan Agama Islam (PAI).');
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        if ($redirect = $this->checkAksesRamadhan($user)) {
            return $redirect;
        }

        $tanggal = $request->input('tanggal', now()->toDateString());
        $kelasId = $request->input('kelas_id');

        $daftarKelas = Kelas::when(!empty($user->sekolah_id), fn ($q) => $q->where('sekolah_id', $user->sekolah_id))
            ->orderBy('nama_kelas')
            ->get();

        // Daftar materi / pengumuman Ramadhan yang dibuat guru (tabel beritas)
        $materiRamadhan = Berita::where('kategori', 'Ramadhan')
            ->when(!empty($user->sekolah_id), fn ($q) => $q->where('sekolah_id', $user->sekolah_id))
            ->latest('tanggal_publish')
            ->latest()
            ->get();

        // Rekap Jurnal Ibadah Siswa hari ini
        $rekapJurnal = JurnalRamadhan::with(['siswa.kelas'])
            ->whereDate('tanggal', $tanggal)
            ->when(!empty($user->sekolah_id), function ($q) use ($user) {
                $q->whereHas('siswa', fn ($s) => $s->where('sekolah_id', $user->sekolah_id));
            })
            ->when($kelasId, function ($q) use ($kelasId) {
                $q->whereHas('siswa', fn ($s) => $s->where('kelas_id', $kelasId));
            })
            ->orderByDesc('total_poin')
            ->get();

        return view('guru.ramadhan.index', compact(
            'user',
            'tanggal',
            'kelasId',
            'daftarKelas',
            'materiRamadhan',
            'rekapJurnal'
        ));
    }

    public function storeMateri(Request $request)
    {
        $user = Auth::user();

        if ($redirect = $this->checkAksesRamadhan($user)) {
            return $redirect;
        }

        $data = $request->validate([
            'judul'     => 'required|string|max:255',
            'ringkasan' => 'nullable|string|max:500',
            'isi'       => 'required|string',
            'gambar'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $filename = time() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
            $file->move(public_path('uploads/berita'), $filename);
            $gambarPath = 'uploads/berita/' . $filename;
        }

        Berita::create([
            'user_id'         => $user->id,
            'sekolah_id'      => $user->sekolah_id ?? null,
            'judul'           => $data['judul'],
            'kategori'        => 'Ramadhan',
            'ringkasan'       => $data['ringkasan'] ?? null,
            'gambar'          => $gambarPath,
            'isi'             => $data['isi'],
            'penulis'         => $user->name ?? 'Guru PAI',
            'is_published'    => true,
            'tanggal_publish' => now(),
        ]);

        return redirect()->back()->with('success', 'Materi / Kegiatan Ramadhan berhasil dipublikasikan ke portal siswa.');
    }

    public function destroyMateri($id)
    {
        $user = Auth::user();

        if ($redirect = $this->checkAksesRamadhan($user)) {
            return $redirect;
        }

        $materi = Berita::where('kategori', 'Ramadhan')
            ->when(!empty($user->sekolah_id), fn ($q) => $q->where('sekolah_id', $user->sekolah_id))
            ->findOrFail($id);

        if (!empty($materi->gambar) && is_file(public_path($materi->gambar))) {
            @unlink(public_path($materi->gambar));
        }

        $materi->delete();

        return redirect()->back()->with('success', 'Materi Ramadhan berhasil dihapus.');
    }

    public function monitoring(Request $request)
    {
        $user = Auth::user();

        if ($redirect = $this->checkAksesRamadhan($user)) {
            return $redirect;
        }

        $tanggal = $request->input('tanggal', now()->toDateString());
        $kelasId = $request->input('kelas_id');
        $search  = trim((string) $request->input('q', ''));

        $daftarKelas = Kelas::when(!empty($user->sekolah_id), fn ($q) => $q->where('sekolah_id', $user->sekolah_id))
            ->orderBy('nama_kelas')
            ->get();

        $query = JurnalRamadhan::with(['siswa.kelas'])
            ->whereDate('tanggal', $tanggal)
            ->when(!empty($user->sekolah_id), function ($q) use ($user) {
                $q->whereHas('siswa', fn ($s) => $s->where('sekolah_id', $user->sekolah_id));
            })
            ->when($kelasId, function ($q) use ($kelasId) {
                $q->whereHas('siswa', fn ($s) => $s->where('kelas_id', $kelasId));
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('siswa', function ($s) use ($search) {
                    $s->where('nama_siswa', 'like', "%{$search}%")
                      ->orWhere('nisn', 'like', "%{$search}%");
                });
            });

        $rekapJurnal = (clone $query)->orderByDesc('total_poin')->get();

        // Hitung statistik ringkas
        $totalPengisi    = $rekapJurnal->count();
        $totalPuasaPenuh = $rekapJurnal->where('puasa', 'penuh')->count();
        $totalAyat       = $rekapJurnal->sum('tadarus_ayat');
        $totalPoin       = $rekapJurnal->sum('total_poin');

        return view('guru.ramadhan.monitoring', compact(
            'user',
            'tanggal',
            'kelasId',
            'search',
            'daftarKelas',
            'rekapJurnal',
            'totalPengisi',
            'totalPuasaPenuh',
            'totalAyat',
            'totalPoin'
        ));
    }
}