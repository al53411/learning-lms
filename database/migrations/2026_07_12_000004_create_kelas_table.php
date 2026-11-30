<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat atau lengkapi tabel kelas
        if (!Schema::hasTable('kelas')) {
            Schema::create('kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sekolah_id')->default(1)->index();
                $table->string('nama_kelas');
                $table->string('tingkat')->nullable();
                $table->unsignedBigInteger('guru_id')->nullable()->index(); // Wali Kelas
                $table->timestamps();
            });
        } else {
            Schema::table('kelas', function (Blueprint $table) {
                if (!Schema::hasColumn('kelas', 'sekolah_id')) {
                    $table->unsignedBigInteger('sekolah_id')->default(1)->after('id')->index();
                }
                if (!Schema::hasColumn('kelas', 'guru_id')) {
                    $table->unsignedBigInteger('guru_id')->nullable()->after('tingkat')->index();
                }
            });
        }

        // 2. Buat tabel pivot guru_kelas untuk checkbox Guru Pengampu di form Kelas
        if (!Schema::hasTable('guru_kelas')) {
            Schema::create('guru_kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kelas_id')->index();
                $table->unsignedBigInteger('guru_id')->index();
                $table->timestamps();
                $table->unique(['kelas_id', 'guru_id']);
            });
        }

        // 3. Tambahkan kolom sekolah_id & kelas_id ke tabel users
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'sekolah_id')) {
                    $table->unsignedBigInteger('sekolah_id')->nullable()->default(1)->after('id')->index();
                }
                if (!Schema::hasColumn('users', 'kelas_id')) {
                    $table->unsignedBigInteger('kelas_id')->nullable()->after('sekolah_id')->index();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_kelas');
        Schema::dropIfExists('kelas');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'kelas_id')) {
                    $table->dropColumn('kelas_id');
                }
                if (Schema::hasColumn('users', 'sekolah_id')) {
                    $table->dropColumn('sekolah_id');
                }
            });
        }
    }
};
