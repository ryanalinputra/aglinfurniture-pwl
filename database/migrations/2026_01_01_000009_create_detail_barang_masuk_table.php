<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_barang_masuk', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_detail_masuk');
            $table->foreignId('id_masuk')
                ->constrained('barang_masuk', 'id_masuk')
                ->restrictOnDelete();
            $table->foreignId('id_barang')
                ->constrained('barang', 'id_barang')
                ->restrictOnDelete();
            $table->integer('jumlah_masuk');
            $table->decimal('harga_beli_satuan', 15, 2);
            $table->decimal('subtotal_beli', 15, 2);

            $table->index('id_masuk', 'idx_detail_barang_masuk_masuk');
            $table->index('id_barang', 'idx_detail_barang_masuk_barang');
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE detail_barang_masuk ADD CONSTRAINT chk_detail_masuk_jumlah CHECK (jumlah_masuk > 0)');
            DB::statement('ALTER TABLE detail_barang_masuk ADD CONSTRAINT chk_detail_masuk_harga_beli CHECK (harga_beli_satuan >= 0)');
            DB::statement('ALTER TABLE detail_barang_masuk ADD CONSTRAINT chk_detail_masuk_subtotal CHECK (subtotal_beli >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_barang_masuk');
    }
};
