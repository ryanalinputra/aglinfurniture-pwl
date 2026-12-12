<?php

use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_masuk', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_masuk');
            $table->foreignId('id_user')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->foreignId('id_supplier')
                ->constrained('supplier', 'id_supplier')
                ->restrictOnDelete();
            $table->string('no_nota_beli', 50)->unique('uk_barang_masuk_no_nota');
            $table->date('tanggal_masuk');
            $table->date('jatuh_tempo')->nullable();
            $table->decimal('total_beli', 15, 2);
            $table->decimal('nominal_dibayar', 15, 2)->default(0);
            $table->decimal('sisa_hutang', 15, 2)->default(0);
            $table->enum('metode_bayar', MetodeBayar::values());
            $table->enum('status_bayar', StatusPembayaran::values());
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->index(['id_supplier', 'status_bayar'], 'idx_barang_masuk_supplier_status');
            $table->index(['status_bayar', 'jatuh_tempo'], 'idx_barang_masuk_status_tempo');
            $table->index('tanggal_masuk', 'idx_barang_masuk_tanggal');
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE barang_masuk ADD CONSTRAINT chk_barang_masuk_total_beli CHECK (total_beli >= 0)');
            DB::statement('ALTER TABLE barang_masuk ADD CONSTRAINT chk_barang_masuk_nominal_dibayar CHECK (nominal_dibayar >= 0)');
            DB::statement('ALTER TABLE barang_masuk ADD CONSTRAINT chk_barang_masuk_sisa_hutang CHECK (sisa_hutang >= 0)');
            DB::statement('ALTER TABLE barang_masuk ADD CONSTRAINT chk_barang_masuk_pembayaran_konsisten CHECK (nominal_dibayar + sisa_hutang = total_beli)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_masuk');
    }
};
