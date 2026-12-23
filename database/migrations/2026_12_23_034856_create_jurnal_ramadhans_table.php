<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_ramadhans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('sekolah_id')->nullable()->constrained('sekolahs')->nullOnDelete();
            $table->date('tanggal');
            $table->enum('puasa', ['penuh', 'setengah', 'halangan'])->default('penuh');

            // Menyimpan semua tugas sholat dengan format seragam (pelaksanaan, tempat, nama_imam)
            $table->json('detail_ibadah')->nullable();

            // Tugas tambahan Ramadhan
            $table->string('tadarus_surat')->nullable();
            $table->integer('tadarus_ayat')->default(0);
            $table->text('catatan_kebaikan')->nullable();
            $table->string('foto_kegiatan')->nullable();
            $table->integer('total_poin')->default(0);
            $table->timestamps();

            $table->unique(['siswa_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_ramadhans');
    }
};