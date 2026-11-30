<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas', 'sekolah_id')) {
                $table->unsignedBigInteger('sekolah_id')->default(1)->after('id')->index();
            }
        });

        // Sekalian pastikan tabel mapels / mapel punya sekolah_id jika dipakai
        if (Schema::hasTable('mapels')) {
            Schema::table('mapels', function (Blueprint $table) {
                if (!Schema::hasColumn('mapels', 'sekolah_id')) {
                    $table->unsignedBigInteger('sekolah_id')->default(1)->after('id')->index();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            if (Schema::hasColumn('kelas', 'sekolah_id')) {
                $table->dropColumn('sekolah_id');
            }
        });
    }
};
