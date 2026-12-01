<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pengumpulan_tugas')) {
            Schema::create('pengumpulan_tugas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tugas_id')->index();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->longText('jawaban_teks')->nullable();
                $table->longText('jawaban_json')->nullable();
                $table->longText('upload_json')->nullable();
                $table->string('file_jawaban')->nullable();
                $table->enum('status', ['draft', 'terkumpul'])->default('draft');
                $table->decimal('nilai', 5, 2)->nullable();
                $table->text('catatan_guru')->nullable();
                $table->timestamp('dikumpulkan_at')->nullable();
                $table->timestamps();

                $table->unique(['tugas_id', 'siswa_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumpulan_tugas');
    }
};