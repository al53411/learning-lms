<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas', 'guru_id')) {
                $table->unsignedBigInteger('guru_id')->nullable()->after('nama_kelas')->index();
            }
        });

        if (!Schema::hasTable('guru_kelas')) {
            Schema::create('guru_kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kelas_id')->index();
                $table->unsignedBigInteger('guru_id')->index();
                $table->timestamps();
                $table->unique(['kelas_id', 'guru_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            if (Schema::hasColumn('kelas', 'guru_id')) {
                $table->dropColumn('guru_id');
            }
        });
    }
};
