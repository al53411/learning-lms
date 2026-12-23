<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Services\SiswaNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotifikasiController extends Controller
{
    public function __construct(
        private SiswaNotificationService $notificationService
    ) {}

    private function resolveSiswa()
    {
        return Auth::guard('siswa')->user() ?? Auth::user();
    }

    /**
     * Halaman daftar semua notifikasi siswa (atau JSON untuk AJAX).
     */
    public function index(Request $request)
    {
        $siswa = $this->resolveSiswa();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $filterKategori = $request->query('kategori', 'semua');
        $hanyaBelumDibaca = $request->boolean('unread');

        $data = $this->notificationService->getForSiswa($siswa, 50);
        $items = $data['items'];

        if ($request->expectsJson()) {
            return response()->json([
                'unread_count' => $data['unread_count'],
                'counts'       => $data['counts'],
                'items'        => $items->values(),
            ]);
        }

        if ($filterKategori !== 'semua') {
            $items = $items->where('kategori', $filterKategori)->values();
        }

        if ($hanyaBelumDibaca) {
            $items = $items->where('is_read', false)->values();
        }

        return view('siswa.notifikasi.index', [
            'siswa'            => $siswa,
            'notifikasiItems'  => $items,
            'unreadCount'      => $data['unread_count'],
            'counts'           => $data['counts'],
            'filterKategori'   => $filterKategori,
            'hanyaBelumDibaca' => $hanyaBelumDibaca,
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function markRead(Request $request)
    {
        $siswa = $this->resolveSiswa();
        if (!$siswa) {
            return $request->expectsJson()
                ? response()->json(['ok' => false], 401)
                : redirect()->route('siswa.login');
        }

        $request->validate([
            'key' => 'required|string|max:120',
        ]);

        $this->notificationService->markAsRead((int) $siswa->id, (string) $request->input('key'));
        $updated = $this->notificationService->getForSiswa($siswa, 1);

        if ($request->expectsJson()) {
            return response()->json([
                'ok'           => true,
                'unread_count' => $updated['unread_count'],
            ]);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * Tandai semua notifikasi siswa saat ini sebagai sudah dibaca.
     */
    public function markAllRead(Request $request)
    {
        $siswa = $this->resolveSiswa();
        if (!$siswa) {
            return $request->expectsJson()
                ? response()->json(['ok' => false], 401)
                : redirect()->route('siswa.login');
        }

        $data = $this->notificationService->getForSiswa($siswa, 0);
        $keys = $data['items']->where('is_read', false)->pluck('key')->all();

        if (!empty($keys)) {
            $this->notificationService->markManyAsRead((int) $siswa->id, $keys);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok'           => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Tandai notifikasi dibaca lalu arahkan ke halaman tujuan secara aman.
     */
    public function open(Request $request)
    {
        $siswa = $this->resolveSiswa();
        if (!$siswa) {
            return redirect()->route('siswa.login');
        }

        $key = (string) $request->query('key', '');
        $fallback = route('siswa.dashboard');

        if ($key !== '') {
            $this->notificationService->markAsRead((int) $siswa->id, $key);
        }

        $data = $this->notificationService->getForSiswa($siswa, 0);
        $target = $data['items']->firstWhere('key', $key);
        $url = $target['url'] ?? $fallback;

        return redirect()->to($url);
    }
}
