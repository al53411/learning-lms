<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beritas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sekolah_id')->nullable()->constrained('sekolahs')->nullOnDelete();
            $table->string('judul');
            $table->enum('kategori', ['Pengumuman', 'Jadwal', 'Tips'])->default('Pengumuman');
            $table->text('ringkasan')->nullable();
            $table->longText('isi');
            $table->string('penulis')->default('Admin Sekolah');
            $table->boolean('is_published')->default(true);
            $table->timestamp('tanggal_publish')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beritas');
    }
};