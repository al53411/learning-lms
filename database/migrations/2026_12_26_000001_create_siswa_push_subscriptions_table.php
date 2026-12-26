<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('siswa_push_subscriptions')) {
            Schema::create('siswa_push_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siswa_id')->index();
                $table->text('endpoint');
                $table->char('endpoint_hash', 64)->unique();
                $table->text('p256dh')->nullable();
                $table->string('auth', 255)->nullable();
                $table->string('content_encoding', 50)->nullable()->default('aes128gcm');
                $table->string('user_agent', 500)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa_push_subscriptions');
    }
};
