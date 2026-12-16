<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_log');
            $table->foreignId('id_user')
                ->nullable()
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->string('aksi', 50);
            $table->string('modul', 30);
            $table->string('referensi_id', 50)->nullable();
            $table->text('deskripsi');
            $table->string('ip_address', 45);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['modul', 'created_at'], 'idx_activity_logs_modul_created');
            $table->index(['id_user', 'created_at'], 'idx_activity_logs_user_created');
            $table->index('referensi_id', 'idx_activity_logs_referensi');
            $table->index(['aksi', 'created_at'], 'idx_activity_logs_aksi_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
