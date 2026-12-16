<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_paket', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_detail_paket');
            $table->foreignId('id_paket')
                ->constrained('paket_bundling', 'id_paket')
                ->cascadeOnDelete();
            $table->foreignId('id_barang')
                ->constrained('barang', 'id_barang')
                ->restrictOnDelete();
            $table->integer('jumlah_item');

            $table->unique(['id_paket', 'id_barang'], 'uk_detail_paket_barang');
            $table->index('id_barang', 'idx_detail_paket_barang');
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE detail_paket ADD CONSTRAINT chk_detail_paket_jumlah CHECK (jumlah_item > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_paket');
    }
};
