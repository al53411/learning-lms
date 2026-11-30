<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'sekolah_id')) {
                $table->unsignedBigInteger('sekolah_id')->nullable()->default(1)->after('id');
            }
            if (!Schema::hasColumn('users', 'kelas_id')) {
                $table->unsignedBigInteger('kelas_id')->nullable()->after('sekolah_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['sekolah_id', 'kelas_id']);
        });
    }
};
