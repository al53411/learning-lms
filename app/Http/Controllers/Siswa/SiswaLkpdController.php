<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Services\FileCompressionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class SiswaLkpdController extends Controller
{
    /**
     * Ambil profil siswa yang sedang login (mendukung guard 'siswa' maupun 'web').
     */
    private function resolveSiswa()
    {
        if (Auth::guard('siswa')->check()) {
            return Auth::guard('siswa')->user();
        }

        $user = Auth::user();
        if (!$user) {
            abort(403, 'Silakan login sebagai siswa terlebih dahulu.');
        }

        if (Schema::hasTable('siswas')) {
            $siswa = Siswa::where('user_id', $user->id)->first();
            if ($siswa) {
                return $siswa;
            }
        }

        return $user;
    }

    /**
     * Tampilkan daftar semua LKPD / Tugas untuk kelas siswa.
     */
    public function index(Request $request)
    {
        $siswa   = $this->resolveSiswa();
        $kelasId = $siswa->kelas_id ?? null;

        $query = Tugas::with(['kelas', 'mapel'])->latest();

        if ($kelasId && Schema::hasColumn('tugas', 'kelas_id')) {
            $query->where('kelas_id', $kelasId);
        }

        if ($request->filled('mapel_id') && Schema::hasColumn('tugas', 'mapel_id')) {
            $query->where('mapel_id', $request->input('mapel_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('judul', 'like', "%{$search}%");
        }

        $lkpds = $query->get();

        $pengumpulanMap = [];
        if (Schema::hasTable('pengumpulan_tugas')) {
            $pengumpulanMap = DB::table('pengumpulan_tugas')
                ->where('siswa_id', $siswa->id)
                ->get()
                ->keyBy('tugas_id')
                ->all();
        }

        return view('siswa.lkpd.index', compact('siswa', 'lkpds', 'pengumpulanMap'));
    }

    /**
     * Tampilkan halaman pengerjaan detail satu LKPD.
     */
    public function show(int $id)
    {
        $siswa = $this->resolveSiswa();
        $lkpd  = Tugas::with(['kelas', 'mapel'])->findOrFail($id);

        if (
            !empty($siswa->kelas_id) &&
            !empty($lkpd->kelas_id) &&
            (int) $siswa->kelas_id !== (int) $lkpd->kelas_id
        ) {
            abort(403, 'LKPD ini bukan untuk kelas Anda.');
        }

        $jawabanSiswa = Schema::hasTable('pengumpulan_tugas')
            ? DB::table('pengumpulan_tugas')
            ->where('tugas_id', $lkpd->id)
            ->where('siswa_id', $siswa->id)
            ->first()
            : null;

        return view('siswa.lkpd.show', compact('siswa', 'lkpd', 'jawabanSiswa'));
    }

    /**
     * Simpan draf atau kumpulkan jawaban LKPD siswa.
     */
    public function submit(Request $request, int $id)
    {
        $siswa = $this->resolveSiswa();
        $lkpd  = Tugas::findOrFail($id);

        if (
            !empty($siswa->kelas_id) &&
            !empty($lkpd->kelas_id) &&
            (int) $siswa->kelas_id !== (int) $lkpd->kelas_id
        ) {
            abort(403, 'Anda tidak memiliki akses ke LKPD ini.');
        }

        $request->validate([
            'jawaban_teks'     => 'nullable|string',
            'answers'          => 'nullable|array',
            'file_jawaban'     => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx,ppt,pptx,xls,xlsx,zip|max:20480',
            'upload_answers.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx,ppt,pptx,xls,xlsx,zip|max:20480',
            'status'           => 'nullable|in:draft,terkumpul',
        ], [
            'file_jawaban.mimes'     => 'Format file lampiran harus PDF, JPG, PNG, WEBP, DOC/DOCX, PPT/PPTX, XLS/XLSX, atau ZIP.',
            'file_jawaban.max'       => 'Ukuran file lampiran maksimal 20 MB.',
            'upload_answers.*.mimes' => 'Format file unggahan aktivitas harus PDF, JPG, PNG, WEBP, DOC/DOCX, PPT/PPTX, XLS/XLSX, atau ZIP.',
            'upload_answers.*.max'   => 'Ukuran file unggahan aktivitas maksimal 20 MB.',
        ]);

        if (!Schema::hasTable('pengumpulan_tugas')) {
            return back()->withErrors([
                'database' => 'Tabel pengumpulan_tugas belum ada. Jalankan php artisan migrate terlebih dahulu.',
            ]);
        }

        $existing = DB::table('pengumpulan_tugas')
            ->where('tugas_id', $lkpd->id)
            ->where('siswa_id', $siswa->id)
            ->first();

        // 1. Proses lampiran file utama siswa (otomatis dikompres sistem)
        $compressionService = app(FileCompressionService::class);
        $compressedAny = false;
        $fileJawabanPath = $existing->file_jawaban ?? null;
        if ($request->hasFile('file_jawaban')) {
            if ($fileJawabanPath && Storage::disk('public')->exists($fileJawabanPath)) {
                Storage::disk('public')->delete($fileJawabanPath);
            }
            $res = $compressionService->storeCompressed($request->file('file_jawaban'), 'lkpd-siswa', 'public');
            $fileJawabanPath = $res['path'];
            $compressedAny = $compressedAny || $res['compressed'];
        }

        // 2. Proses lampiran file per butir aktivitas (otomatis dikompres sistem)
        $existingUploads = !empty($existing->upload_json)
            ? (json_decode((string) $existing->upload_json, true) ?: [])
            : [];

        if ($request->hasFile('upload_answers')) {
            foreach ($request->file('upload_answers') as $idx => $uploadedFile) {
                if ($uploadedFile) {
                    if (!empty($existingUploads[$idx]) && Storage::disk('public')->exists($existingUploads[$idx])) {
                        Storage::disk('public')->delete($existingUploads[$idx]);
                    }
                    $resButir = $compressionService->storeCompressed($uploadedFile, 'lkpd-siswa/butir', 'public');
                    $existingUploads[$idx] = $resButir['path'];
                    $compressedAny = $compressedAny || $resButir['compressed'];
                }
            }
        }

        // 3. Susun payload secara aman menyesuaikan kolom yang tersedia di tabel
        $status  = $request->input('status', 'terkumpul');
        $payload = [
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('pengumpulan_tugas', 'jawaban_teks')) {
            $payload['jawaban_teks'] = $request->input('jawaban_teks');
        }
        if (Schema::hasColumn('pengumpulan_tugas', 'jawaban_json')) {
            $payload['jawaban_json'] = json_encode($request->input('answers', []), JSON_UNESCAPED_UNICODE);
        }
        if (Schema::hasColumn('pengumpulan_tugas', 'upload_json')) {
            $payload['upload_json'] = json_encode($existingUploads, JSON_UNESCAPED_UNICODE);
        }
        if (Schema::hasColumn('pengumpulan_tugas', 'file_jawaban')) {
            $payload['file_jawaban'] = $fileJawabanPath;
        }
        if (Schema::hasColumn('pengumpulan_tugas', 'status')) {
            $payload['status'] = $status;
        }
        if ($status === 'terkumpul' && Schema::hasColumn('pengumpulan_tugas', 'dikumpulkan_at')) {
            $payload['dikumpulkan_at'] = now();
        }

        if ($existing) {
            DB::table('pengumpulan_tugas')->where('id', $existing->id)->update($payload);
        } else {
            $payload['tugas_id']   = $lkpd->id;
            $payload['siswa_id']   = $siswa->id;
            $payload['created_at'] = now();
            DB::table('pengumpulan_tugas')->insert($payload);
        }

        $compMsg = $compressedAny ? ' File unggahan otomatis dikompres sistem.' : '';
        $pesan = $status === 'draft'
            ? 'Draf jawaban LKPD berhasil disimpan.' . $compMsg
            : 'LKPD berhasil dikumpulkan!' . $compMsg;

        return redirect()
            ->route('siswa.lkpd.show', $lkpd->id)
            ->with('success', $pesan);
    }

    /**
     * Unduh / buka file lampiran LKPD yang diunggah guru.
     */
    public function downloadFile(int $id)
    {
        $siswa = $this->resolveSiswa();
        $lkpd  = Tugas::findOrFail($id);

        if (
            !empty($siswa->kelas_id) &&
            !empty($lkpd->kelas_id) &&
            (int) $siswa->kelas_id !== (int) $lkpd->kelas_id
        ) {
            abort(403, 'Anda tidak memiliki akses ke lampiran LKPD ini.');
        }

        if (empty($lkpd->file_path) || !Storage::disk('public')->exists($lkpd->file_path)) {
            abort(404, 'File lampiran LKPD tidak ditemukan.');
        }

        return response()->file(Storage::disk('public')->path($lkpd->file_path));
    }
}
