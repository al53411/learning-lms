<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalRamadhan extends Model
{
    protected $fillable = [
        'siswa_id',
        'sekolah_id',
        'tanggal',
        'puasa',
        'detail_ibadah',
        'tadarus_surat',
        'tadarus_ayat',
        'catatan_kebaikan',
        'foto_kegiatan',
        'total_poin',
    ];

    protected $casts = [
        'tanggal'       => 'date',
        'detail_ibadah' => 'array',
    ];

    public const DAFTAR_IBADAH = [
        'subuh'   => 'Sholat Subuh',
        'dzuhur'  => 'Sholat Dzuhur',
        'ashar'   => 'Sholat Ashar',
        'maghrib' => 'Sholat Maghrib',
        'isya'    => 'Sholat Isya',
        'dhuha'   => 'Sholat Dhuha',
        'tarawih' => 'Sholat Tarawih',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public static function hitungPoin(string $puasa, array $detailIbadah, int $tadarusAyat = 0): int
    {
        $poin = match ($puasa) {
            'penuh'    => 25,
            'setengah' => 10,
            default    => 0,
        };

        foreach ($detailIbadah as $item) {
            $status = $item['pelaksanaan'] ?? 'tidak';
            $tempat = $item['tempat'] ?? 'rumah';

            if ($status === 'berjamaah') {
                $poin += ($tempat === 'masjid' || $tempat === 'mushola') ? 15 : 12;
            } elseif ($status === 'sendiri') {
                $poin += 8;
            }
        }

        if ($tadarusAyat > 0) {
            $poin += 15;
        }

        return $poin;
    }
}