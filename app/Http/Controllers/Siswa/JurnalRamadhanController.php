<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Berita;
use App\Models\JurnalRamadhan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JurnalRamadhanController extends Controller
{
    public function index(Request $request)
    {
        if (!AppSetting::isRamadhanActive()) {
            return redirect()->route('siswa.dashboard')->with('error', 'Fitur Kegiatan Ramadhan sedang dinonaktifkan.');
        }

        $siswa = Auth::guard('siswa')->user();
        $tanggal = $request->input('tanggal', now()->toDateString());

        $jurnal = JurnalRamadhan::where('siswa_id', $siswa->id)
            ->whereDate('tanggal', $tanggal)
            ->first();

        $riwayat = JurnalRamadhan::where('siswa_id', $siswa->id)
            ->orderByDesc('tanggal')
            ->take(10)
            ->get();

        $totalPoinSemua = JurnalRamadhan::where('siswa_id', $siswa->id)->sum('total_poin');

        // Ambil Materi / Kultum Ramadhan yang dipublikasikan Guru PAI
        $materiRamadhan = Berita::where('kategori', 'Ramadhan')
            ->where('is_published', true)
            ->when(!empty($siswa->sekolah_id), fn ($q) => $q->where('sekolah_id', $siswa->sekolah_id))
            ->latest('tanggal_publish')
            ->latest()
            ->get();

        return view('siswa.ramadhan.index', compact(
            'siswa',
            'tanggal',
            'jurnal',
            'riwayat',
            'totalPoinSemua',
            'materiRamadhan'
        ));
    }

    public function store(Request $request)
    {
        if (!AppSetting::isRamadhanActive()) {
            return redirect()->route('siswa.dashboard')->with('error', 'Fitur Kegiatan Ramadhan sedang dinonaktifkan.');
        }

        $siswa = Auth::guard('siswa')->user();

        $data = $request->validate([
            'tanggal'          => 'required|date',
            'puasa'            => 'required|in:penuh,setengah,halangan',
            'ibadah'           => 'required|array',
            'tadarus_surat'    => 'nullable|string|max:100',
            'tadarus_ayat'     => 'nullable|integer|min:0',
            'catatan_kebaikan' => 'nullable|string|max:1000',
        ]);

        // Rapikan data ibadah agar seragam untuk semua sholat
        $detailIbadah = [];
        foreach (array_keys(JurnalRamadhan::DAFTAR_IBADAH) as $key) {
            $item = $data['ibadah'][$key] ?? [];
            $pelaksanaan = $item['pelaksanaan'] ?? 'tidak';

            $detailIbadah[$key] = [
                'pelaksanaan' => in_array($pelaksanaan, ['tidak', 'sendiri', 'berjamaah'], true) ? $pelaksanaan : 'tidak',
                'tempat'      => in_array($item['tempat'] ?? 'rumah', ['masjid', 'mushola', 'rumah'], true) ? $item['tempat'] : 'rumah',
                'nama_imam'   => $pelaksanaan === 'berjamaah' ? trim($item['nama_imam'] ?? '') : '',
            ];
        }

        $tadarusAyat = (int) ($data['tadarus_ayat'] ?? 0);
        $totalPoin = JurnalRamadhan::hitungPoin($data['puasa'], $detailIbadah, $tadarusAyat);

        JurnalRamadhan::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'tanggal'  => $data['tanggal'],
            ],
            [
                'sekolah_id'       => $siswa->sekolah_id ?? null,
                'puasa'            => $data['puasa'],
                'detail_ibadah'    => $detailIbadah,
                'tadarus_surat'    => $data['tadarus_surat'] ?? null,
                'tadarus_ayat'     => $tadarusAyat,
                'catatan_kebaikan' => $data['catatan_kebaikan'] ?? null,
                'total_poin'       => $totalPoin,
            ]
        );

        return redirect()
            ->route('siswa.ramadhan.index', ['tanggal' => $data['tanggal']])
            ->with('success', "Alhamdulillah! Jurnal Ramadhan tanggal {$data['tanggal']} berhasil disimpan (+{$totalPoin} Poin).");
    }
}