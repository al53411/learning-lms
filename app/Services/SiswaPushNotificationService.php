<?php

namespace App\Services;

use App\Models\Berita;
use App\Models\Mapel;
use App\Models\Siswa;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SiswaPushNotificationService
{
    /**
     * Pastikan tabel langganan Web Push siswa sudah tersedia.
     */
    public function ensureTableReady(): void
    {
        if (Cache::get('siswa_push_subs_table_ready_v1')) {
            return;
        }

        if (!Schema::hasTable('siswa_push_subscriptions')) {
            Schema::create('siswa_push_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->text('endpoint');
                $table->char('endpoint_hash', 64)->unique();
                $table->text('p256dh')->nullable();
                $table->string('auth', 255)->nullable();
                $table->string('content_encoding', 50)->nullable()->default('aes128gcm');
                $table->string('user_agent', 500)->nullable();
                $table->timestamps();
            });
        }

        Cache::put('siswa_push_subs_table_ready_v1', true, now()->addHours(24));
    }

    /**
     * Ambil VAPID public key dari env/config jika tersedia.
     */
    public function getVapidPublicKey(): ?string
    {
        $key = config('services.webpush.public_key') ?: env('VAPID_PUBLIC_KEY');
        return !empty($key) ? trim((string) $key) : null;
    }

    /**
     * Simpan atau perbarui langganan Web Push milik siswa.
     */
    public function saveSubscription(int $siswaId, array $data, ?string $userAgent = null): void
    {
        $this->ensureTableReady();

        $endpoint = trim((string) ($data['endpoint'] ?? ''));
        if ($endpoint === '') {
            return;
        }

        $endpointHash = hash('sha256', $endpoint);
        $keys = is_array($data['keys'] ?? null) ? $data['keys'] : [];

        DB::table('siswa_push_subscriptions')->updateOrInsert(
            ['endpoint_hash' => $endpointHash],
            [
                'siswa_id'         => $siswaId,
                'endpoint'         => $endpoint,
                'p256dh'           => $keys['p256dh'] ?? ($data['p256dh'] ?? null),
                'auth'             => $keys['auth'] ?? ($data['auth'] ?? null),
                'content_encoding' => $data['contentEncoding'] ?? ($data['content_encoding'] ?? 'aes128gcm'),
                'user_agent'       => $userAgent ? Str::limit($userAgent, 500, '') : null,
                'updated_at'       => now(),
                'created_at'       => now(),
            ]
        );
    }

    /**
     * Hapus langganan Web Push milik siswa berdasarkan endpoint.
     */
    public function deleteSubscription(int $siswaId, string $endpoint): void
    {
        $this->ensureTableReady();

        $endpoint = trim($endpoint);
        if ($endpoint === '') {
            return;
        }

        DB::table('siswa_push_subscriptions')
            ->where('siswa_id', $siswaId)
            ->where('endpoint_hash', hash('sha256', $endpoint))
            ->delete();
    }

    /**
     * Kirim notifikasi push ke siswa saat guru menerbitkan tugas/LKPD baru.
     */
    public function notifyNewTugas(array|object $tugas): array
    {
        $data = is_array($tugas) ? $tugas : (array) $tugas;

        $status = strtolower((string) ($data['status'] ?? 'aktif'));
        if ($status !== 'aktif') {
            return ['sent' => 0, 'skipped' => true, 'reason' => 'tugas_not_active'];
        }

        $kelasId   = $data['kelas_id'] ?? null;
        $sekolahId = $data['sekolah_id'] ?? null;
        $tugasId   = $data['id'] ?? null;

        if (empty($kelasId) || !Schema::hasTable('siswas')) {
            return ['sent' => 0, 'skipped' => true, 'reason' => 'no_kelas_id'];
        }

        $siswaIds = Siswa::query()
            ->where('kelas_id', $kelasId)
            ->when(
                !empty($sekolahId) && Schema::hasColumn('siswas', 'sekolah_id'),
                fn($q) => $q->where('sekolah_id', $sekolahId)
            )
            ->pluck('id')
            ->all();

        if (empty($siswaIds)) {
            return ['sent' => 0, 'skipped' => true, 'reason' => 'no_target_siswa'];
        }

        $mapelNama = 'Mata Pelajaran';
        if (!empty($data['mapel_id']) && class_exists(Mapel::class) && Schema::hasTable('mapels')) {
            $mapelNama = Mapel::where('id', $data['mapel_id'])->value('nama_mapel') ?: $mapelNama;
        }

        $judul = trim((string) ($data['judul'] ?? 'Tugas / LKPD Baru'));
        $url = $tugasId && Route::has('siswa.notifikasi.open')
            ? route('siswa.notifikasi.open', ['key' => 'tugas:' . $tugasId])
            : ($tugasId && Route::has('siswa.lkpd.show') ? route('siswa.lkpd.show', $tugasId) : url('/siswa/lkpd'));

        $payload = [
            'key'       => $tugasId ? 'tugas:' . $tugasId : 'tugas:' . time(),
            'title'     => 'Tugas Baru: ' . Str::limit($judul, 60),
            'body'      => $mapelNama . ' • Kerjakan sebelum batas waktu.',
            'icon'      => asset('logo.png'),
            'badge'     => asset('logo.png'),
            'tag'       => $tugasId ? 'tugas-' . $tugasId : 'tugas-baru',
            'url'       => $url,
            'timestamp' => now()->timestamp,
        ];

        return $this->sendToSiswas($siswaIds, $payload);
    }

    /**
     * Kirim notifikasi push ke siswa saat KS/Admin atau Super Admin mempublikasikan pengumuman/berita.
     */
    public function notifyNewBerita(Berita $berita): array
    {
        if (!$berita->is_published || !Schema::hasTable('siswas')) {
            return ['sent' => 0, 'skipped' => true, 'reason' => 'berita_not_published'];
        }

        $query = Siswa::query();
        if (!empty($berita->sekolah_id) && Schema::hasColumn('siswas', 'sekolah_id')) {
            $query->where('sekolah_id', $berita->sekolah_id);
        }
        // Jika sekolah_id null (dari Super Admin), kirim ke seluruh siswa semua sekolah.
        $siswaIds = $query->pluck('id')->all();

        if (empty($siswaIds)) {
            return ['sent' => 0, 'skipped' => true, 'reason' => 'no_target_siswa'];
        }

        $isRamadhan = strtolower((string) ($berita->kategori ?? '')) === 'ramadhan';
        $url = Route::has('siswa.notifikasi.open')
            ? route('siswa.notifikasi.open', ['key' => 'berita:' . $berita->id])
            : ($isRamadhan && Route::has('siswa.ramadhan.index') ? route('siswa.ramadhan.index') : url('/siswa/dashboard'));

        $kategoriLabel = $berita->kategori ?: 'Pengumuman';
        $ringkasan = Str::limit(strip_tags((string) ($berita->ringkasan ?: $berita->isi)), 110);

        $payload = [
            'key'       => 'berita:' . $berita->id,
            'title'     => $kategoriLabel . ': ' . Str::limit((string) $berita->judul, 60),
            'body'      => $ringkasan ?: 'Ada pengumuman baru dari sekolah.',
            'icon'      => asset('logo.png'),
            'badge'     => asset('logo.png'),
            'tag'       => 'berita-' . $berita->id,
            'url'       => $url,
            'timestamp' => now()->timestamp,
        ];

        return $this->sendToSiswas($siswaIds, $payload);
    }

    /**
     * Kirim payload Web Push ke daftar ID siswa.
     * Jika package minishlink/web-push dan kunci VAPID sudah terpasang, push terkirim meski aplikasi/browser ditutup.
     */
    public function sendToSiswas(iterable $siswaIds, array $payload): array
    {
        $ids = collect($siswaIds)->filter()->map(fn($id) => (int) $id)->unique()->values()->all();
        if (empty($ids)) {
            return ['sent' => 0, 'skipped' => true, 'reason' => 'empty_recipients'];
        }

        $publicKey  = $this->getVapidPublicKey();
        $privateKey = config('services.webpush.private_key') ?: env('VAPID_PRIVATE_KEY');
        $subject    = config('services.webpush.subject') ?: env('VAPID_SUBJECT', config('app.url', 'mailto:admin@example.com'));

        if (
            empty($publicKey) ||
            empty($privateKey) ||
            !class_exists(\Minishlink\WebPush\WebPush::class) ||
            !class_exists(\Minishlink\WebPush\Subscription::class)
        ) {
            // Aman: notifikasi status bar tetap berjalan lewat Service Worker polling di client.
            return ['sent' => 0, 'skipped' => true, 'reason' => 'webpush_not_configured'];
        }

        $this->ensureTableReady();

        $subscriptions = DB::table('siswa_push_subscriptions')
            ->whereIn('siswa_id', $ids)
            ->get();

        if ($subscriptions->isEmpty()) {
            return ['sent' => 0, 'skipped' => true, 'reason' => 'no_subscriptions'];
        }

        try {
            $auth = [
                'VAPID' => [
                    'subject'    => (string) $subject,
                    'publicKey'  => (string) $publicKey,
                    'privateKey' => (string) $privateKey,
                ],
            ];

            $webPush = new \Minishlink\WebPush\WebPush($auth);
            $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);

            foreach ($subscriptions as $sub) {
                $subscription = \Minishlink\WebPush\Subscription::create([
                    'endpoint'        => $sub->endpoint,
                    'publicKey'       => $sub->p256dh,
                    'authToken'       => $sub->auth,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]);
                $webPush->queueNotification($subscription, $encoded);
            }

            $sentCount = 0;
            $expiredHashes = [];

            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    $sentCount++;
                    continue;
                }

                $response = $report->getResponse();
                $statusCode = $response ? $response->getStatusCode() : null;
                if (in_array($statusCode, [404, 410], true)) {
                    $expiredHashes[] = hash('sha256', (string) $report->getEndpoint());
                }
            }

            if (!empty($expiredHashes)) {
                DB::table('siswa_push_subscriptions')
                    ->whereIn('endpoint_hash', $expiredHashes)
                    ->delete();
            }

            return ['sent' => $sentCount, 'skipped' => false, 'expired_removed' => count($expiredHashes)];
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim Web Push siswa: ' . $e->getMessage());
            return ['sent' => 0, 'skipped' => true, 'reason' => 'exception'];
        }
    }
}
