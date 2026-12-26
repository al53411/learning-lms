<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Berita extends Model
{
    protected $fillable = [
        'user_id',
        'sekolah_id',
        'judul',
        'kategori',
        'ringkasan',
        'gambar',
        'isi',
        'penulis',
        'is_published',
        'tanggal_publish',
    ];

    protected $casts = [
        'is_published'    => 'boolean',
        'tanggal_publish' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }

    /**
     * Scope berita yang sudah dipublikasikan.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(function (Builder $q) {
                $q->whereNull('tanggal_publish')
                    ->orWhere('tanggal_publish', '<=', now());
            });
    }

    /**
     * Scope berita global (dibuat SuperAdmin, tidak terikat sekolah tertentu).
     */
    public function scopeGlobal(Builder $query): Builder
    {
        return $query->whereNull('sekolah_id');
    }

    public function getBadgeColorAttribute(): string
    {
        return match ($this->kategori) {
            'Jadwal'   => 'bg-blue-100 text-blue-700 border-blue-200',
            'Tips'     => 'bg-emerald-100 text-emerald-700 border-emerald-200',
            'Ucapan'   => 'bg-amber-100 text-amber-800 border-amber-200',
            'Ramadhan' => 'bg-teal-100 text-teal-800 border-teal-200',
            default    => 'bg-rose-100 text-rose-700 border-rose-200',
        };
    }

    public function getGambarUrlAttribute(): ?string
    {
        if (empty($this->gambar)) {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $this->gambar)) {
            return $this->gambar;
        }

        $path = ltrim($this->gambar, '/');
        if (Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }

        return null;
    }

    public function getRingkasanPendekAttribute(): string
    {
        if (!empty($this->ringkasan)) {
            return $this->ringkasan;
        }

        return Str::limit(strip_tags((string) ($this->isi ?? '')), 140);
    }
}