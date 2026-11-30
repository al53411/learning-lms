<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tugas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable()->index();
            $table->unsignedBigInteger('guru_id')->nullable()->index();
            $table->unsignedBigInteger('kelas_id')->nullable()->index();
            $table->unsignedBigInteger('mapel_id')->nullable()->index();
            $table->unsignedBigInteger('materi_id')->nullable()->index();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->text('tujuan')->nullable();
            $table->text('petunjuk')->nullable();
            $table->string('file_path')->nullable();
            $table->dateTime('deadline')->nullable();
            $table->integer('skor_maksimal')->default(100);
            $table->string('jenis', 30)->default('lkpd');
            $table->string('status', 20)->default('aktif');
            $table->longText('butir_lkpd')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tugas');
    }
};