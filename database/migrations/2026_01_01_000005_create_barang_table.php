<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_barang');
            $table->foreignId('id_kategori')
                ->constrained('kategori', 'id_kategori')
                ->restrictOnDelete();
            $table->string('nama_barang', 150);
            $table->string('tipe_barang', 100)->nullable();
            $table->string('nilai_atribut_1', 100)->nullable();
            $table->string('nilai_atribut_2', 100)->nullable();
            $table->string('nilai_atribut_3', 100)->nullable();
            $table->string('foto_produk', 255)->nullable();
            $table->decimal('harga_modal', 15, 2)->default(0);
            $table->decimal('harga_jual', 15, 2);
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->unique(['id_kategori', 'nama_barang', 'tipe_barang'], 'uk_barang_kategori_nama_tipe');
            $table->index(['id_kategori', 'tipe_barang'], 'idx_barang_kategori_tipe');
            $table->index(['id_kategori', 'nilai_atribut_1'], 'idx_barang_kategori_atr1');
            $table->index(['id_kategori', 'nilai_atribut_2'], 'idx_barang_kategori_atr2');
            $table->index(['id_kategori', 'nilai_atribut_3'], 'idx_barang_kategori_atr3');
            $table->index('nama_barang', 'idx_barang_nama');
            $table->index('stok', 'idx_barang_stok');
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE barang ADD CONSTRAINT chk_barang_harga_modal CHECK (harga_modal >= 0)');
            DB::statement('ALTER TABLE barang ADD CONSTRAINT chk_barang_harga_jual CHECK (harga_jual >= 0)');
            DB::statement('ALTER TABLE barang ADD CONSTRAINT chk_barang_stok CHECK (stok >= 0)');
            DB::statement('ALTER TABLE barang ADD CONSTRAINT chk_barang_stok_minimum CHECK (stok_minimum >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
