<?php

use App\Enums\JenisPembayaran;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_penjualan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_transaksi');
            $table->foreignId('id_user');
            $table->foreignId('id_pelanggan')->nullable();
            $table->string('no_faktur', 30);
            $table->dateTime('tanggal_transaksi');
            $table->enum('jenis_pembayaran', JenisPembayaran::values());
            $table->decimal('total_harga_awal', 15, 2);
            $table->decimal('total_diskon_nego', 15, 2);
            $table->decimal('total_akhir', 15, 2);
            $table->decimal('total_modal', 15, 2);
            $table->decimal('nominal_dibayar', 15, 2);
            $table->decimal('sisa_piutang', 15, 2);
            $table->enum('status_pembayaran', StatusPembayaran::values());
            $table->enum('status_barang', StatusBarang::values())
                ->default(StatusBarang::BelumDiambil->value);
            $table->enum('status_transaksi', StatusTransaksi::values())
                ->default(StatusTransaksi::Selesai->value);
            $table->text('catatan_bonus')->nullable();
            $table->timestamps();

            $table->unique('no_faktur', 'uk_transaksi_no_faktur');
            $table->index('id_pelanggan', 'idx_transaksi_pelanggan');
            $table->index(['status_transaksi', 'tanggal_transaksi'], 'idx_transaksi_status_tanggal');
            $table->index(
                ['status_transaksi', 'status_pembayaran', 'id_pelanggan'],
                'idx_transaksi_status_pembayaran_pelanggan'
            );
            $table->index(['id_user', 'tanggal_transaksi'], 'idx_transaksi_user_tanggal');
            $table->index(['status_transaksi', 'status_barang'], 'idx_transaksi_status_barang');

            $table->foreign('id_user', 'fk_transaksi_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete();
            $table->foreign('id_pelanggan', 'fk_transaksi_pelanggan')
                ->references('id_pelanggan')
                ->on('pelanggan')
                ->restrictOnDelete();
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE transaksi_penjualan ADD CONSTRAINT chk_transaksi_dp_pelanggan '
                ."CHECK (jenis_pembayaran <> 'DP' OR id_pelanggan IS NOT NULL)"
            );
            DB::statement(
                'ALTER TABLE transaksi_penjualan ADD CONSTRAINT chk_transaksi_total_harga_awal '
                .'CHECK (total_harga_awal >= 0)'
            );
            DB::statement(
                'ALTER TABLE transaksi_penjualan ADD CONSTRAINT chk_transaksi_total_diskon_nego '
                .'CHECK (total_diskon_nego >= 0)'
            );
            DB::statement(
                'ALTER TABLE transaksi_penjualan ADD CONSTRAINT chk_transaksi_total_akhir '
                .'CHECK (total_akhir >= 0)'
            );
            DB::statement(
                'ALTER TABLE transaksi_penjualan ADD CONSTRAINT chk_transaksi_total_modal '
                .'CHECK (total_modal >= 0)'
            );
            DB::statement(
                'ALTER TABLE transaksi_penjualan ADD CONSTRAINT chk_transaksi_nominal_dibayar '
                .'CHECK (nominal_dibayar >= 0)'
            );
            DB::statement(
                'ALTER TABLE transaksi_penjualan ADD CONSTRAINT chk_transaksi_sisa_piutang '
                .'CHECK (sisa_piutang >= 0)'
            );
            DB::statement(
                'ALTER TABLE transaksi_penjualan ADD CONSTRAINT chk_transaksi_invarian_pembayaran '
                ."CHECK (status_transaksi = 'Dibatalkan' OR nominal_dibayar + sisa_piutang = total_akhir)"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_penjualan');
    }
};
