<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Services\SiswaPushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BeritaController extends Controller
{
    private function isSuperadmin(): bool
    {
        $role = strtolower(trim(Auth::user()->role ?? ''));
        return in_array($role, ['superadmin', 'super_admin'], true);
    }

    private function authorizeOwner(Berita $berita): void
    {
        if ($this->isSuperadmin()) {
            return;
        }

        $userSekolahId = Auth::user()->sekolah_id ?? null;
        if (empty($userSekolahId) || (int) $berita->sekolah_id !== (int) $userSekolahId) {
            abort(403, 'Anda tidak berhak mengubah atau menghapus berita ini.');
        }
    }

    private function viewMeta(): array
    {
        $isSuper = $this->isSuperadmin() && request()->routeIs('superadmin.*');

        return [
            'layout'      => $isSuper ? 'layouts.superadmin' : 'layouts.admin',
            'routePrefix' => $isSuper ? 'superadmin.berita' : 'admin.berita',
        ];
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Berita::query()->latest('tanggal_publish')->latest();

        if (!$this->isSuperadmin() && !empty($user->sekolah_id)) {
            $query->where(function ($q) use ($user) {
                $q->where('sekolah_id', $user->sekolah_id)
                  ->orWhereNull('sekolah_id');
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('isi', 'like', "%{$search}%");
            });
        }

        $beritas = $query->paginate(10)->withQueryString();
        $meta = $this->viewMeta();

        return view('berita.index', compact('beritas', 'meta'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $isSuper = $this->isSuperadmin();

        if (!$isSuper && empty($user->sekolah_id)) {
            abort(403, 'Akun belum terhubung dengan lembaga/sekolah.');
        }

        $rules = [
            'judul'        => 'required|string|max:255',
            'kategori'     => 'required|in:Pengumuman,Jadwal,Tips,Ucapan,Ramadhan',
            'ringkasan'    => 'nullable|string|max:500',
            'gambar'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'isi'          => 'required|string',
            'penulis'      => 'nullable|string|max:100',
            'is_published' => 'nullable|boolean',
        ];

        if ($isSuper) {
            $rules['sekolah_id'] = 'nullable|integer|exists:sekolahs,id';
        }

        $data = $request->validate($rules);

        $gambarPath = $request->hasFile('gambar')
            ? $request->file('gambar')->store('berita', 'public')
            : null;

        $berita = Berita::create([
            'user_id'         => Auth::id(),
            'sekolah_id'      => $isSuper ? ($data['sekolah_id'] ?? null) : $user->sekolah_id,
            'judul'           => $data['judul'],
            'kategori'        => $data['kategori'],
            'ringkasan'       => $data['ringkasan'] ?? null,
            'gambar'          => $gambarPath,
            'isi'             => $data['isi'],
            'penulis'         => $data['penulis'] ?: ($user->name ?? 'Admin Sekolah'),
            'is_published'    => $request->boolean('is_published', true),
            'tanggal_publish' => now(),
        ]);

        if ($berita->is_published) {
            try {
                app(SiswaPushNotificationService::class)->notifyNewBerita($berita);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->back()->with('success', 'Berita / Ucapan berhasil ditambahkan.');
    }

    public function update(Request $request, Berita $berita)
    {
        $this->authorizeOwner($berita);

        $data = $request->validate([
            'judul'        => 'required|string|max:255',
            'kategori'     => 'required|in:Pengumuman,Jadwal,Tips,Ucapan,Ramadhan',
            'ringkasan'    => 'nullable|string|max:500',
            'gambar'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'isi'          => 'required|string',
            'penulis'      => 'nullable|string|max:100',
            'is_published' => 'nullable|boolean',
        ]);

        $gambarPath = $berita->gambar;
        if ($request->hasFile('gambar')) {
            if (!empty($gambarPath) && Storage::disk('public')->exists($gambarPath)) {
                Storage::disk('public')->delete($gambarPath);
            }
            $gambarPath = $request->file('gambar')->store('berita', 'public');
        }

        $wasPublished = (bool) $berita->is_published;
        $nowPublished = $request->boolean('is_published');

        $berita->update([
            'judul'        => $data['judul'],
            'kategori'     => $data['kategori'],
            'ringkasan'    => $data['ringkasan'] ?? null,
            'gambar'       => $gambarPath,
            'isi'          => $data['isi'],
            'penulis'      => $data['penulis'] ?: $berita->penulis,
            'is_published' => $nowPublished,
        ]);

        if (!$wasPublished && $nowPublished) {
            try {
                app(SiswaPushNotificationService::class)->notifyNewBerita($berita->fresh());
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->back()->with('success', 'Berita berhasil diperbarui.');
    }

    public function destroy(Berita $berita)
    {
        $this->authorizeOwner($berita);

        if (!empty($berita->gambar) && Storage::disk('public')->exists($berita->gambar)) {
            Storage::disk('public')->delete($berita->gambar);
        }

        $berita->delete();

        return redirect()->back()->with('success', 'Berita berhasil dihapus.');
    }
}