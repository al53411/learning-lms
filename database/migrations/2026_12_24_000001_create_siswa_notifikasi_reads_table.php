<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('siswa_notifikasi_reads')) {
            Schema::create('siswa_notifikasi_reads', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->string('notif_key', 120)->index();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->unique(['siswa_id', 'notif_key']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa_notifikasi_reads');
    }
};
