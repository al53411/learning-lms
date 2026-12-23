<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beritas', function (Blueprint $table) {
            if (!Schema::hasColumn('beritas', 'gambar')) {
                $table->string('gambar')->nullable()->after('ringkasan');
            }
        });

        // Ubah kolom kategori menjadi varchar agar fleksibel (Pengumuman, Jadwal, Tips, Ucapan, Ramadhan)
        DB::statement("ALTER TABLE beritas MODIFY kategori VARCHAR(50) NOT NULL DEFAULT 'Pengumuman'");
    }

    public function down(): void
    {
        Schema::table('beritas', function (Blueprint $table) {
            if (Schema::hasColumn('beritas', 'gambar')) {
                $table->dropColumn('gambar');
            }
        });
    }
};