<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Siswa extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Nama tabel yang terhubung dengan model.
     *
     * @var string
     */
    protected $table = 'siswas';

    /**
     * Kolom yang dapat diisi secara massal (Mass Assignment)
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'sekolah_id',
        'user_id',
        'nisn',
        'nama_siswa',
        'password',
        'kelas_id',
        'nama_kelas',
        'ruang',
        'sesi',
        'jenis_kelamin',
        'alamat',
        'foto',
        'session_token',
    ];

    /**
     * Kolom yang disembunyikan saat serialisasi (JSON/Array)
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casting tipe data kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Accessor kompatibilitas agar $siswa->name tetap mengembalikan nama_siswa
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->attributes['nama_siswa'] ?? $this->attributes['name'] ?? 'Siswa',
        );
    }

    /**
     * Relasi ke model Sekolah
     */
    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class, 'sekolah_id');
    }

    /**
     * Relasi ke model Kelas (Foreign Key: kelas_id)
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Relasi ke model User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke riwayat nilai evaluasi / ujian siswa
     */
    public function nilaiUjians(): HasMany
    {
        return $this->hasMany(NilaiUjian::class, 'siswa_id');
    }
}
