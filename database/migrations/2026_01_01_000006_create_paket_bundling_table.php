<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_bundling', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_paket');
            $table->string('nama_paket', 150);
            $table->string('foto_paket', 255)->nullable();
            $table->decimal('harga_paket', 15, 2);
            $table->boolean('status_aktif')->default(true);
            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->index('status_aktif', 'idx_paket_status_aktif');
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE paket_bundling ADD CONSTRAINT chk_paket_harga CHECK (harga_paket >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('paket_bundling');
    }
};
