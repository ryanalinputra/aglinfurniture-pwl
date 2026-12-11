<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_user');
            $table->string('nama_lengkap', 100);
            $table->string('username', 50)->unique('uk_users_username');
            $table->string('password', 255);
            $table->string('no_hp', 20)->nullable();
            $table->enum('role', Role::values());
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->index(['role', 'status_aktif'], 'idx_users_role_aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
