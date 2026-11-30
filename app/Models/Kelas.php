<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    use HasFactory;

    protected $table = 'kelas';

    protected $fillable = [
        'sekolah_id',
        'nama_kelas',
        'tingkat',
        'guru_id',
    ];

    public function siswas()
    {
        // Jika tabel siswas belum ada dan siswa memakai tabel users, ubah Siswa::class menjadi User::class
        return $this->hasMany(User::class, 'kelas_id');
    }

    public function waliKelas()
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function gurus()
    {
        return $this->belongsToMany(User::class, 'guru_kelas', 'kelas_id', 'guru_id');
    }
}
