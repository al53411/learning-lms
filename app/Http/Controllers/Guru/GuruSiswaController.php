<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class GuruSiswaController extends Controller
{
    public function index(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $sekolahId = $user->sekolah_id ?? null;
        $filterKelasId = $request->query('kelas_id');
        $search = trim((string) $request->query('q', ''));

        $daftarKelas = $this->getKelasGuru($user, $sekolahId);
        $kelasIdsGuru = $daftarKelas->pluck('id')->filter()->values();

        $qSiswa = Siswa::query();
        if (method_exists(Siswa::class, 'kelas')) {
            $qSiswa->with('kelas');
        }

        if (!empty($sekolahId) && Schema::hasColumn('siswas', 'sekolah_id')) {
            $qSiswa->where('sekolah_id', $sekolahId);
        }

        if ($kelasIdsGuru->isNotEmpty() && Schema::hasColumn('siswas', 'kelas_id')) {
            $qSiswa->whereIn('kelas_id', $kelasIdsGuru);
        }

        if (!empty($filterKelasId) && Schema::hasColumn('siswas', 'kelas_id')) {
            $qSiswa->where('kelas_id', (int) $filterKelasId);
        }

        if ($search !== '') {
            $qSiswa->where(function ($q) use ($search) {
                $q->where('nama_siswa', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%");
            });
        }

        $siswas = $qSiswa->orderBy('nama_siswa')->paginate(25)->withQueryString();

        if (view()->exists('guru.siswa.index')) {
            return view('guru.siswa.index', compact('siswas', 'daftarKelas', 'filterKelasId', 'search'));
        }

        return view('admin.siswa.index', [
            'siswas'   => $siswas,
            'kelas'    => $daftarKelas,
            'kelases'  => $daftarKelas,
            'search'   => $search,
            'kelas_id' => $filterKelasId,
        ]);
    }

    public function show(int|string $id)
    {
        $siswa = Siswa::with(['kelas', 'sekolah'])->findOrFail((int) $id);

        if (view()->exists('guru.siswa.show')) {
            return view('guru.siswa.show', compact('siswa'));
        }

        return redirect()->route('guru.siswa.index');
    }

    private function getKelasGuru(User $user, mixed $sekolahId)
    {
        if (!class_exists(Kelas::class) || !Schema::hasTable('kelas')) {
            return collect();
        }

        $qKelas = Kelas::query();
        if (!empty($sekolahId) && Schema::hasColumn('kelas', 'sekolah_id')) {
            $qKelas->where('sekolah_id', $sekolahId);
        }

        if (($user->role ?? '') === 'guru') {
            $guruRecord = class_exists(Guru::class) && Schema::hasTable('gurus')
                ? Guru::where('user_id', $user->id)->first()
                : null;
            $guruIdAlt = $guruRecord?->id;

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