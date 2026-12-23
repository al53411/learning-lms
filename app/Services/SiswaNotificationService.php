<?php

namespace App\Services;

use App\Models\Berita;
use App\Models\Materi;
use App\Models\Tugas;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SiswaNotificationService
{
    private string $timezone = 'Asia/Jakarta';

    /**
     * Pastikan tabel pencatatan status baca notifikasi siswa tersedia.
     */
    public function ensureTableReady(): void
    {
        if (Cache::get('siswa_notif_table_ready_v1')) {
            return;
        }

        if (!Schema::hasTable('siswa_notifikasi_reads')) {
            Schema::create('siswa_notifikasi_reads', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->string('notif_key', 120)->index();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->unique(['siswa_id', 'notif_key']);
            });
        }

        Cache::put('siswa_notif_table_ready_v1', true, now()->addHours(24));
    }

    /**
     * Ambil seluruh notifikasi aktif untuk siswa (pengumuman, tugas, materi, post-test, nilai).
     */
    public function getForSiswa(mixed $siswa, int $limit = 30): array
    {
        if (!$siswa || empty($siswa->id)) {
            return [
                'items'        => collect(),
                'unread_count' => 0,
                'counts'       => [
                    'semua'      => 0,
                    'pengumuman' => 0,
                    'tugas'      => 0,
                    'materi'     => 0,
                    'posttest'   => 0,
                    'nilai'      => 0,
                ],
            ];
        }

        $this->ensureTableReady();

        $siswaId   = (int) $siswa->id;
        $kelasId   = $siswa->kelas_id ?? null;
        $sekolahId = $siswa->sekolah_id ?? null;
        $now       = Carbon::now($this->timezone);

        $readKeys = DB::table('siswa_notifikasi_reads')
            ->where('siswa_id', $siswaId)
            ->pluck('notif_key')
            ->flip()
            ->all();

        $items = collect();

        // 1. Pengumuman / Berita Sekolah & Pusat
        $items = $items->merge($this->collectBeritaNotifications($sekolahId, $readKeys, $now));

        // 2. Tugas & LKPD Baru / Mendekati Deadline
        $items = $items->merge($this->collectTugasNotifications($siswaId, $kelasId, $sekolahId, $readKeys, $now));

        // 3. Materi / Modul Baru yang belum dibaca
        $materiSelesaiIds = $this->collectMateriSelesaiIds($siswaId);
        $items = $items->merge($this->collectMateriNotifications($kelasId, $sekolahId, $materiSelesaiIds, $readKeys, $now));

        // 4. Post-Test yang sudah terbuka dan belum dikerjakan
        $items = $items->merge($this->collectPostTestNotifications($siswaId, $materiSelesaiIds, $readKeys, $now));

        // 5. Nilai & Catatan Guru atas Tugas/LKPD
        $items = $items->merge($this->collectNilaiNotifications($siswaId, $readKeys, $now));

        // Urutkan: belum dibaca dulu, lalu terbaru berdasarkan timestamp
        $sorted = $items
            ->sortByDesc(fn(array $n) => ($n['is_read'] ? '0' : '1') . '-' . sprintf('%012d', $n['timestamp']))
            ->values();

        $unreadCount = $sorted->where('is_read', false)->count();

        $counts = [
            'semua'      => $sorted->count(),
            'pengumuman' => $sorted->where('kategori', 'pengumuman')->count(),
            'tugas'      => $sorted->where('kategori', 'tugas')->count(),
            'materi'     => $sorted->where('kategori', 'materi')->count(),
            'posttest'   => $sorted->where('kategori', 'posttest')->count(),
            'nilai'      => $sorted->where('kategori', 'nilai')->count(),
        ];

        $limited = $limit > 0 ? $sorted->take($limit)->values() : $sorted;

        return [
            'items'        => $limited,
            'unread_count' => $unreadCount,
            'counts'       => $counts,
        ];
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(int $siswaId, string $notifKey): void
    {
        $this->ensureTableReady();

        $cleanKey = Str::limit(trim($notifKey), 120, '');
        if ($cleanKey === '') {
            return;
        }

        $now = Carbon::now($this->timezone);
        DB::table('siswa_notifikasi_reads')->updateOrInsert(
            ['siswa_id' => $siswaId, 'notif_key' => $cleanKey],
            ['read_at' => $now, 'updated_at' => $now, 'created_at' => $now]
        );
    }

    /**
     * Tandai banyak notifikasi sebagai sudah dibaca sekaligus.
     */
    public function markManyAsRead(int $siswaId, array $notifKeys): void
    {
        $this->ensureTableReady();

        $now = Carbon::now($this->timezone);
        $cleanKeys = collect($notifKeys)
            ->map(fn($k) => Str::limit(trim((string) $k), 120, ''))
            ->filter()
            ->unique()
            ->values();

        foreach ($cleanKeys as $key) {
            DB::table('siswa_notifikasi_reads')->updateOrInsert(
                ['siswa_id' => $siswaId, 'notif_key' => $key],
                ['read_at' => $now, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    private function collectBeritaNotifications(mixed $sekolahId, array $readKeys, Carbon $now): Collection
    {
        if (!class_exists(Berita::class) || !Schema::hasTable('beritas')) {
            return collect();
        }

        $query = Berita::query();

        if (Schema::hasColumn('beritas', 'is_published')) {
            $query->where('is_published', true);
        }

        if (Schema::hasColumn('beritas', 'sekolah_id')) {
            $query->where(function ($q) use ($sekolahId) {
                if (!empty($sekolahId)) {
                    $q->where('sekolah_id', $sekolahId)->orWhereNull('sekolah_id');
                } else {
                    $q->whereNull('sekolah_id');
                }
            });
        }

        if (Schema::hasColumn('beritas', 'tanggal_publish')) {
            $query->orderByDesc('tanggal_publish');
        }

        return $query->orderByDesc('id')->limit(10)->get()->map(function ($berita) use ($readKeys, $now) {
            $key = 'berita:' . $berita->id;
            $waktu = $berita->tanggal_publish ?? $berita->created_at ?? $now;
            $carbon = Carbon::parse($waktu, $this->timezone);

            $isRamadhan = strtolower((string) ($berita->kategori ?? '')) === 'ramadhan';
            $url = $isRamadhan && Route::has('siswa.ramadhan.index')
                ? route('siswa.ramadhan.index')
                : route('siswa.dashboard');

            return [
                'key'         => $key,
                'kategori'    => 'pengumuman',
                'label'       => $berita->kategori ?? 'Pengumuman',
                'judul'       => $berita->judul ?? 'Pengumuman Baru',
                'pesan'       => Str::limit(strip_tags((string) ($berita->ringkasan ?: $berita->isi)), 110),
                'icon'        => $isRamadhan ? 'fa-moon' : 'fa-bullhorn',
                'color'       => $isRamadhan ? 'emerald' : 'amber',
                'url'         => $url,
                'is_read'     => isset($readKeys[$key]),
                'urgent'      => false,
                'tanggal'     => $carbon->toDateTimeString(),
                'waktu_lalu'  => $carbon->locale('id')->diffForHumans($now),
                'timestamp'   => $carbon->timestamp,
            ];
        });
    }

    private function collectTugasNotifications(
        int $siswaId,
        mixed $kelasId,
        mixed $sekolahId,
        array $readKeys,
        Carbon $now
    ): Collection {
        if (!class_exists(Tugas::class) || !Schema::hasTable('tugas') || empty($kelasId)) {
            return collect();
        }

        $query = Tugas::query();

        if (method_exists(Tugas::class, 'mapel')) {
            $query->with('mapel');
        }

        if (!empty($sekolahId) && Schema::hasColumn('tugas', 'sekolah_id')) {
            $query->where('sekolah_id', $sekolahId);
        }

        if (Schema::hasColumn('tugas', 'kelas_id')) {
            $query->where('kelas_id', $kelasId);
        }

        if (Schema::hasColumn('tugas', 'status')) {
            $query->where(function ($q) {
                $q->where('status', 'aktif')->orWhereNull('status');
            });
        }

        $sudahKumpulIds = [];
        if (Schema::hasTable('pengumpulan_tugas')) {
            $sudahKumpulIds = DB::table('pengumpulan_tugas')
                ->where('siswa_id', $siswaId)
                ->when(
                    Schema::hasColumn('pengumpulan_tugas', 'status'),
                    fn($q) => $q->where('status', '!=', 'draft')
                )
                ->pluck('tugas_id')
                ->map(fn($id) => (int) $id)
                ->all();
        }

        return $query->orderByDesc('id')->limit(15)->get()
            ->reject(fn($tugas) => in_array((int) $tugas->id, $sudahKumpulIds, true))
            ->map(function ($tugas) use ($readKeys, $now) {
                $key = 'tugas:' . $tugas->id;
                $mapelNama = $tugas->mapel->nama_mapel ?? 'Mata Pelajaran';
                $waktu = $tugas->created_at ?? $now;
                $carbon = Carbon::parse($waktu, $this->timezone);

                $label = 'Tugas Baru';
                $pesan = $mapelNama . ' • Belum dikumpulkan.';
                $urgent = false;
                $color = 'blue';

                if (!empty($tugas->deadline)) {
                    $deadline = Carbon::parse($tugas->deadline, $this->timezone);
                    $deadlineText = $deadline->locale('id')->translatedFormat('d M Y, H:i');
                    if ($now->gt($deadline)) {
                        $label = 'Lewat Deadline';
                        $pesan = $mapelNama . ' • Batas waktu: ' . $deadlineText . ' WIB';
                        $urgent = true;
                        $color = 'rose';
                    } elseif ($now->diffInDays($deadline, false) <= 3) {
                        $label = 'Segera!';
                        $pesan = $mapelNama . ' • Batas waktu: ' . $deadlineText . ' WIB';
                        $urgent = true;
                        $color = 'rose';
                    } else {
                        $pesan = $mapelNama . ' • Batas waktu: ' . $deadlineText . ' WIB';
                    }
                }

                $url = Route::has('siswa.lkpd.show')
                    ? route('siswa.lkpd.show', $tugas->id)
                    : (Route::has('siswa.belajar.index') ? route('siswa.belajar.index', ['tugas' => $tugas->id, 'tab' => 'tugas']) : route('siswa.dashboard'));

                return [
                    'key'         => $key,
                    'kategori'    => 'tugas',
                    'label'       => $label,
                    'judul'       => $tugas->judul ?? 'Tugas / LKPD Baru',
                    'pesan'       => $pesan,
                    'icon'        => $urgent ? 'fa-clock' : 'fa-file-pen',
                    'color'       => $color,
                    'url'         => $url,
                    'is_read'     => isset($readKeys[$key]),
                    'urgent'      => $urgent,
                    'tanggal'     => $carbon->toDateTimeString(),
                    'waktu_lalu'  => $carbon->locale('id')->diffForHumans($now),
                    'timestamp'   => $carbon->timestamp,
                ];
            })
            ->values();
    }

    private function collectMateriSelesaiIds(int $siswaId): array
    {
        if (!Schema::hasTable('materi_reads')) {
            return [];
        }

        return DB::table('materi_reads')
            ->where('siswa_id', $siswaId)
            ->pluck('materi_id')
            ->map(fn($id) => (int) $id)
            ->all();
    }

    private function collectMateriNotifications(
        mixed $kelasId,
        mixed $sekolahId,
        array $materiSelesaiIds,
        array $readKeys,
        Carbon $now
    ): Collection {
        if (!class_exists(Materi::class) || !Schema::hasTable('materis') || empty($kelasId)) {
            return collect();
        }

        $query = Materi::query();

        if (method_exists(Materi::class, 'mapel')) {
            $query->with('mapel');
        }

        if (!empty($sekolahId) && Schema::hasColumn('materis', 'sekolah_id')) {
            $query->where('sekolah_id', $sekolahId);
        }

        if (Schema::hasColumn('materis', 'kelas_id')) {
            $query->where('kelas_id', $kelasId);
        }

        return $query->orderByDesc('id')->limit(10)->get()
            ->reject(fn($materi) => in_array((int) $materi->id, $materiSelesaiIds, true))
            ->map(function ($materi) use ($readKeys, $now) {
                $key = 'materi:' . $materi->id;
                $mapelNama = $materi->mapel->nama_mapel ?? 'Mata Pelajaran';
                $waktu = $materi->created_at ?? $now;
                $carbon = Carbon::parse($waktu, $this->timezone);

                $url = Route::has('siswa.modul.show')
                    ? route('siswa.modul.show', $materi->id)
                    : (Route::has('siswa.materi.show') ? route('siswa.materi.show', $materi->id) : route('siswa.dashboard'));

                return [
                    'key'         => $key,
                    'kategori'    => 'materi',
                    'label'       => 'Materi Baru',
                    'judul'       => $materi->judul ?? ($materi->nama_materi ?? 'Modul Pembelajaran'),
                    'pesan'       => $mapelNama . ' • Belum selesai dipelajari.',
                    'icon'        => 'fa-book-open',
                    'color'       => 'indigo',
                    'url'         => $url,
                    'is_read'     => isset($readKeys[$key]),
                    'urgent'      => false,
                    'tanggal'     => $carbon->toDateTimeString(),
                    'waktu_lalu'  => $carbon->locale('id')->diffForHumans($now),
                    'timestamp'   => $carbon->timestamp,
                ];
            })
            ->values();
    }

    private function collectPostTestNotifications(
        int $siswaId,
        array $materiSelesaiIds,
        array $readKeys,
        Carbon $now
    ): Collection {
        if (!Schema::hasTable('post_tests') || empty($materiSelesaiIds)) {
            return collect();
        }

        $sudahDikerjakanIds = Schema::hasTable('post_test_results')
            ? DB::table('post_test_results')
                ->where('siswa_id', $siswaId)
                ->pluck('post_test_id')
                ->map(fn($id) => (int) $id)
                ->all()
            : [];

        return DB::table('post_tests')
            ->whereIn('materi_id', $materiSelesaiIds)
            ->where('status', 'aktif')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->reject(fn($pt) => in_array((int) $pt->id, $sudahDikerjakanIds, true))
            ->map(function ($pt) use ($readKeys, $now) {
                $key = 'posttest:' . $pt->id;
                $waktu = $pt->created_at ?? $now;
                $carbon = Carbon::parse($waktu, $this->timezone);

                $url = Route::has('siswa.posttest.show')
                    ? route('siswa.posttest.show', $pt->materi_id)
                    : route('siswa.dashboard');

                return [
                    'key'         => $key,
                    'kategori'    => 'posttest',
                    'label'       => 'Post-Test',
                    'judul'       => $pt->judul ?? 'Post-Test Tersedia',
                    'pesan'       => 'Sudah terbuka! KKM: ' . ($pt->kkm ?? 75) . ' • Durasi: ' . ($pt->durasi ?? 15) . ' menit.',
                    'icon'        => 'fa-circle-question',
                    'color'       => 'purple',
                    'url'         => $url,
                    'is_read'     => isset($readKeys[$key]),
                    'urgent'      => false,
                    'tanggal'     => $carbon->toDateTimeString(),
                    'waktu_lalu'  => $carbon->locale('id')->diffForHumans($now),
                    'timestamp'   => $carbon->timestamp,
                ];
            })
            ->values();
    }

    private function collectNilaiNotifications(int $siswaId, array $readKeys, Carbon $now): Collection
    {
        if (!Schema::hasTable('pengumpulan_tugas') || !Schema::hasColumn('pengumpulan_tugas', 'nilai')) {
            return collect();
        }

        $rows = DB::table('pengumpulan_tugas')
            ->where('siswa_id', $siswaId)
            ->whereNotNull('nilai')
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $tugasMap = Schema::hasTable('tugas')
            ? DB::table('tugas')
                ->whereIn('id', $rows->pluck('tugas_id')->filter()->unique()->values())
                ->get()
                ->keyBy('id')
            : collect();

        return $rows->map(function ($row) use ($tugasMap, $readKeys, $now) {
            $nilai = number_format((float) $row->nilai, 0);
            $updatedAt = $row->updated_at ?? $row->created_at ?? $now;
            $carbon = Carbon::parse($updatedAt, $this->timezone);
            $tugas = $tugasMap->get($row->tugas_id);
            $judulTugas = $tugas->judul ?? 'Tugas / LKPD';
            $key = 'nilai:' . $row->id . ':' . $nilai;

            $catatan = !empty($row->catatan_guru)
                ? ' • Catatan: ' . Str::limit(trim((string) $row->catatan_guru), 60)
                : '';

            $url = Route::has('siswa.lkpd.show') && $tugas
                ? route('siswa.lkpd.show', $row->tugas_id)
                : (Route::has('siswa.belajar.index') ? route('siswa.belajar.index', ['tab' => 'nilai']) : route('siswa.dashboard'));

            return [
                'key'         => $key,
                'kategori'    => 'nilai',
                'label'       => 'Nilai Keluar',
                'judul'       => 'Nilai: ' . $judulTugas,
                'pesan'       => 'Skor Anda: ' . $nilai . $catatan,
                'icon'        => 'fa-award',
                'color'       => 'teal',
                'url'         => $url,
                'is_read'     => isset($readKeys[$key]),
                'urgent'      => false,
                'tanggal'     => $carbon->toDateTimeString(),
                'waktu_lalu'  => $carbon->locale('id')->diffForHumans($now),
                'timestamp'   => $carbon->timestamp,
            ];
        })->values();
    }
}
