<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Imports\GuruImport;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class GuruController extends Controller
{
    /**
     * Menampilkan daftar data Guru (Difilter per Sekolah)
     */
    public function index(Request $request)
    {
        $sekolahId = Auth::user()->sekolah_id;

        $query = Guru::with('user');
        if ($sekolahId && Schema::hasColumn('gurus', 'sekolah_id')) {
            $query->where('sekolah_id', $sekolahId);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status_kepegawaian', $request->status);
        }

        $kelasQuery = Kelas::query();
        if ($sekolahId && Schema::hasColumn('kelas', 'sekolah_id')) {
            $kelasQuery->where('sekolah_id', $sekolahId);
        }
        $sekolahKelas = $kelasQuery->get();

        $gurus = $query->latest()->paginate(10)->withQueryString()->through(function ($guru) use ($sekolahKelas) {
            $jabatanLower = strtolower($guru->jabatan ?? '');
            $jenisGuruLower = strtolower($guru->jenis_guru ?? '');

            $isExplicitMapel = str_contains($jabatanLower, 'mapel') ||
                               str_contains($jabatanLower, 'mata pelajaran') ||
                               str_contains($jenisGuruLower, 'mapel') ||
                               !empty($guru->mata_pelajaran);

            $assignedClasses = $sekolahKelas->filter(function ($kelas) use ($guru) {
                $waliVal = $kelas->wali_kelas ?? null;
                $guruIdVal = $kelas->guru_id ?? null;
                $waliIdVal = $kelas->wali_kelas_id ?? null;

                return in_array($guru->id, array_filter([$waliVal, $guruIdVal, $waliIdVal])) ||
                       in_array($guru->user_id, array_filter([$waliVal, $guruIdVal, $waliIdVal])) ||
                       ($guru->nama_lengkap && $waliVal === $guru->nama_lengkap);
            });

            $guru->assigned_kelas = $assignedClasses;

            if ($assignedClasses->isNotEmpty()) {
                $guru->tipe_penugasan = 'wali_kelas';
                $guru->has_kelas = true;
            } elseif ($isExplicitMapel) {
                $guru->tipe_penugasan = 'guru_mapel';
                $guru->has_kelas = true;
            } else {
                $guru->tipe_penugasan = 'none';
                $guru->has_kelas = false;
            }

            return $guru;
        });

        return view('admin.guru.index', compact('gurus'));
    }

    /**
     * Menampilkan form tambah Guru
     */
    public function create()
    {
        $mapels = $this->getMapelList();
        return view('admin.guru.create', compact('mapels'));
    }

    /**
     * Menyimpan data Guru baru & Otomatis Membuat Akun User
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'nik'                 => 'nullable|digits:16|unique:gurus,nik',
            'nama_lengkap'        => 'required|string|max:255',
            'tempat_lahir'        => 'nullable|string|max:100',
            'tanggal_lahir'       => 'nullable|date',
            'jenis_kelamin'       => 'nullable|in:L,P',
            'nama_ibu_kandung'    => 'nullable|string|max:255',
            'nip'                 => 'nullable|digits:18|unique:gurus,nip',
            'email'               => 'nullable|email|max:255|unique:users,email',
            'status_kepegawaian'  => 'required|in:PNS,PPPK,GTT,GTY',
            'golongan'            => 'nullable|string|max:10',
            'jabatan'             => 'nullable|string|max:100',
            'jenis_guru'          => 'nullable|string|max:50',
            'mata_pelajaran'      => 'nullable|string|max:100',
            'tmt_sk'              => 'nullable|date',
            'mkg_tahun'           => 'nullable|integer|min:0',
            'mkg_bulan'           => 'nullable|integer|min:0|max:11',
            'pendidikan_terakhir' => 'required|string|max:50',
            'nuptk'               => 'nullable|digits:16|unique:gurus,nuptk',
            'no_serdik'           => 'nullable|string|max:50',
            'nrg'                 => 'nullable|string|max:50',
        ], $this->customErrorMessages());

        $validatedData['nik']       = $validatedData['nik'] ?: null;
        $validatedData['nip']       = $validatedData['nip'] ?: null;
        $validatedData['nuptk']     = $validatedData['nuptk'] ?: null;
        $validatedData['tmt_sk']    = $validatedData['tmt_sk'] ?: null;
        $validatedData['mkg_tahun'] = (int) ($validatedData['mkg_tahun'] ?? 0);
        $validatedData['mkg_bulan'] = (int) ($validatedData['mkg_bulan'] ?? 0);

        $inputEmail = $validatedData['email'] ?? null;
        unset($validatedData['email']);

        $createdCredentials = DB::transaction(function () use ($validatedData, $request, $inputEmail) {
            $identifier = $validatedData['nip'] ?? $validatedData['nik'] ?? null;
            $defaultPassword = $identifier ?: 'guru12345';

            if (!empty($inputEmail)) {
                $userEmail = $inputEmail;
            } else {
                $baseSlug = $identifier ?: (Str::slug($request->nama_lengkap) ?: 'guru');
                $userEmail = $baseSlug . '@sekolah.id';
                $counter = 1;
                while (User::where('email', $userEmail)->exists()) {
                    $userEmail = $baseSlug . $counter . '@sekolah.id';
                    $counter++;
                }
            }

            $sekolahId = Auth::user()->sekolah_id;

            $user = User::create([
                'name'       => $request->nama_lengkap,
                'nip'        => $validatedData['nip'],
                'email'      => $userEmail,
                'password'   => Hash::make($defaultPassword),
                'role'       => 'guru',
                'sekolah_id' => $sekolahId,
            ]);

            $validatedData['user_id'] = $user->id;
            if (Schema::hasColumn('gurus', 'sekolah_id')) {
                $validatedData['sekolah_id'] = $sekolahId;
            }
            Guru::create($validatedData);

            return [
                'email'    => $userEmail,
                'password' => $defaultPassword,
            ];
        });

        return redirect()->route('admin.guru.index')->with(
            'success',
            "Data Guru & Akun login berhasil ditambahkan! (Email: {$createdCredentials['email']}, Sandi awal: {$createdCredentials['password']})"
        );
    }

    /**
     * Mengunduh Template File Excel Import Guru (.xlsx / .csv)
     */
    public function downloadTemplate()
    {
        $filePath = public_path('templates/template_import_guru.xlsx');

        if (file_exists($filePath)) {
            return response()->download($filePath, 'template_import_guru.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        $headers = [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="import_template_guru.csv"',
        ];

        $columns = [
            'nik', 'nip', 'nuptk', 'nama_lengkap', 'tempat_lahir',
            'tanggal_lahir', 'jenis_kelamin', 'nama_ibu_kandung',
            'status_kepegawaian', 'golongan', 'jabatan', 'jenis_guru',
            'mata_pelajaran', 'pendidikan_terakhir', 'no_serdik', 'nrg'
        ];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");
            fputcsv($file, $columns);

            fputcsv($file, [
                '3515012345670001', '198501012010011001', '1234567890123456',
                'Budi Santoso, S.Pd.', 'Surabaya', '1985-01-01', 'L',
                'Siti Aminah', 'PNS', 'III/a', 'Guru Kelas', 'Guru Kelas',
                'Tematik', 'S-1', '123456789', '987654321'
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Memproses Import Data Guru (.xlsx / .xls / .csv)
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ], [
            'file.required' => 'Silakan pilih file Excel/CSV terlebih dahulu.',
            'file.mimes'    => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'file.max'      => 'Ukuran file maksimal adalah 2MB.',
        ]);

        try {
            $sekolahId = Auth::user()->sekolah_id;
            Excel::import(new GuruImport($sekolahId), $request->file('file'));

            return redirect()->route('admin.guru.index')
                             ->with('success', 'Data guru berhasil di-import!');
        } catch (\Exception $e) {
            return redirect()->back()
                             ->with('error', 'Gagal meng-import data: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan form edit Guru
     */
    public function edit(Guru $guru)
    {
        $this->authorizeSekolah($guru);
        $mapels = $this->getMapelList();

        return view('admin.guru.edit', compact('guru', 'mapels'));
    }

    /**
     * Memperbarui data Guru & Nama Akun User
     */
    public function update(Request $request, Guru $guru)
    {
        $this->authorizeSekolah($guru);

        $userId = $guru->user_id ?? 'NULL';

        $validatedData = $request->validate([
            'nik'                 => 'nullable|digits:16|unique:gurus,nik,' . $guru->id,
            'nip'                 => 'nullable|digits:18|unique:gurus,nip,' . $guru->id,
            'nuptk'               => 'nullable|digits:16|unique:gurus,nuptk,' . $guru->id,
            'email'               => 'nullable|email|max:255|unique:users,email,' . $userId,
            'nama_lengkap'        => 'required|string|max:255',
            'tempat_lahir'        => 'nullable|string|max:100',
            'tanggal_lahir'       => 'nullable|date',
            'jenis_kelamin'       => 'nullable|in:L,P',
            'nama_ibu_kandung'    => 'nullable|string|max:255',
            'status_kepegawaian'  => 'required|in:PNS,PPPK,GTT,GTY',
            'golongan'            => 'nullable|string|max:10',
            'pendidikan_terakhir' => 'required|string|max:50',
            'jabatan'             => 'nullable|string|max:100',
            'jenis_guru'          => 'nullable|string|max:50',
            'mata_pelajaran'      => 'nullable|string|max:100',
            'tmt_sk'              => 'nullable|date',
            'mkg_tahun'           => 'nullable|integer|min:0',
            'mkg_bulan'           => 'nullable|integer|min:0|max:11',
            'no_serdik'           => 'nullable|string|max:50',
            'nrg'                 => 'nullable|string|max:50',
        ], $this->customErrorMessages());

        $validatedData['nik']       = $validatedData['nik'] ?: null;
        $validatedData['nip']       = $validatedData['nip'] ?: null;
        $validatedData['nuptk']     = $validatedData['nuptk'] ?: null;
        $validatedData['tmt_sk']    = $validatedData['tmt_sk'] ?: null;
        $validatedData['mkg_tahun'] = (int) ($validatedData['mkg_tahun'] ?? 0);
        $validatedData['mkg_bulan'] = (int) ($validatedData['mkg_bulan'] ?? 0);

        $inputEmail = $validatedData['email'] ?? null;
        unset($validatedData['email']);

        DB::transaction(function () use ($guru, $validatedData, $request, $inputEmail) {
            $guru->update($validatedData);

            if ($guru->user) {
                $userData = [
                    'name' => $request->nama_lengkap,
                    'nip'  => $validatedData['nip'],
                ];
                if (!empty($inputEmail)) {
                    $userData['email'] = $inputEmail;
                }
                $guru->user->update($userData);
            }
        });

        return redirect()->route('admin.guru.index')->with('success', 'Data guru berhasil diperbarui!');
    }

    /**
     * Menghapus data Guru beserta Akun User-nya
     */
    public function destroy(Guru $guru)
    {
        $this->authorizeSekolah($guru);

        DB::transaction(function () use ($guru) {
            if ($guru->user) {
                $guru->user->delete();
            }
            $guru->delete();
        });

        return redirect()->route('admin.guru.index')->with('success', 'Data Guru dan Akun User berhasil dihapus!');
    }

    /**
     * Fitur Reset Password Akun Guru
     */
    public function resetPassword(Guru $guru)
    {
        $this->authorizeSekolah($guru);

        if (!$guru->user) {
            return back()->with('error', 'Akun user untuk guru ini tidak ditemukan.');
        }

        $identifier = $guru->nip ?: ($guru->nik ?: 'guru12345');

        $guru->user->update([
            'password' => Hash::make($identifier),
        ]);

        return back()->with('success', "Password akun {$guru->nama_lengkap} berhasil di-reset ke default ({$identifier}).");
    }

    private function getMapelList()
    {
        if (!class_exists(Mapel::class) || !Schema::hasTable('mapels')) {
            return collect();
        }

        $sekolahId = Auth::user()->sekolah_id;
        $query = Mapel::query();
        if ($sekolahId && Schema::hasColumn('mapels', 'sekolah_id')) {
            $query->where('sekolah_id', $sekolahId);
        }

        return $query->orderBy('nama_mapel')->get();
    }

    private function authorizeSekolah(Guru $guru)
    {
        $user = Auth::user();
        if (strtolower((string) $user->role) === 'superadmin') {
            return;
        }

        $adminSekolahId = $user->sekolah_id;
        $guruSekolahId  = $guru->user->sekolah_id ?? $guru->sekolah_id ?? null;

        abort_if((int) $guruSekolahId !== (int) $adminSekolahId, 403, 'Anda tidak memiliki akses untuk mengelola data guru dari sekolah lain.');
    }

    private function customErrorMessages()
    {
        return [
            'nik.digits'            => 'NIK harus berjumlah 16 digit angka.',
            'nik.unique'            => 'NIK sudah terdaftar.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email sudah digunakan oleh akun lain.',
            'nip.digits'            => 'NIP harus berjumlah 18 digit angka.',
            'nip.unique'            => 'NIP sudah terdaftar.',
            'nuptk.digits'          => 'NUPTK harus berjumlah 16 digit.',
            'nuptk.unique'          => 'NUPTK sudah terdaftar.',
            'tmt_sk.date'           => 'Format TMT SK harus berupa tanggal yang valid (YYYY-MM-DD).',
            'tanggal_lahir.date'    => 'Format Tanggal Lahir harus berupa tanggal yang valid (YYYY-MM-DD).',
        ];
    }
}
