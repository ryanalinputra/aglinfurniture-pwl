<?php

use App\Enums\TipeItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_penjualan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_detail');
            $table->foreignId('id_transaksi');
            $table->foreignId('id_barang')->nullable();
            $table->foreignId('id_paket')->nullable();
            $table->enum('tipe_item', TipeItem::values());
            $table->integer('jumlah');
            $table->decimal('harga_normal', 15, 2);
            $table->decimal('harga_deal', 15, 2);
            $table->decimal('harga_modal_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->boolean('is_bonus')->default(false);

            $table->index('id_transaksi', 'idx_detail_penjualan_transaksi');
            $table->index('id_barang', 'idx_detail_penjualan_barang');
            $table->index('id_paket', 'idx_detail_penjualan_paket');

            $table->foreign('id_transaksi', 'fk_detail_penjualan_transaksi')
                ->references('id_transaksi')
                ->on('transaksi_penjualan')
                ->restrictOnDelete();
            $table->foreign('id_barang', 'fk_detail_penjualan_barang')
                ->references('id_barang')
                ->on('barang')
                ->restrictOnDelete();
            $table->foreign('id_paket', 'fk_detail_penjualan_paket')
                ->references('id_paket')
                ->on('paket_bundling')
                ->restrictOnDelete();
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE detail_penjualan ADD CONSTRAINT chk_detail_jumlah CHECK (jumlah > 0)'
            );
            DB::statement(
                'ALTER TABLE detail_penjualan ADD CONSTRAINT chk_detail_harga_normal CHECK (harga_normal >= 0)'
            );
            DB::statement(
                'ALTER TABLE detail_penjualan ADD CONSTRAINT chk_detail_harga_deal CHECK (harga_deal >= 0)'
            );
            DB::statement(
                'ALTER TABLE detail_penjualan ADD CONSTRAINT chk_detail_harga_modal_satuan '
                .'CHECK (harga_modal_satuan >= 0)'
            );
            DB::statement(
                'ALTER TABLE detail_penjualan ADD CONSTRAINT chk_detail_subtotal CHECK (subtotal >= 0)'
            );
            DB::statement(
                'ALTER TABLE detail_penjualan ADD CONSTRAINT chk_detail_xor_item '
                ."CHECK ((tipe_item = 'Satuan' AND id_barang IS NOT NULL AND id_paket IS NULL) "
                ."OR (tipe_item = 'Paket' AND id_paket IS NOT NULL AND id_barang IS NULL))"
            );
            DB::statement(
                'ALTER TABLE detail_penjualan ADD CONSTRAINT chk_detail_bonus_nol '
                .'CHECK (is_bonus = 0 OR (harga_deal = 0 AND subtotal = 0))'
            );
            DB::statement(
                'ALTER TABLE detail_penjualan ADD CONSTRAINT chk_detail_deal_maksimal_normal '
                .'CHECK (harga_deal <= harga_normal)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penjualan');
    }
};
