<?php

use App\Enums\AlasanKeluar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_keluar', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_keluar');
            $table->foreignId('id_user')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->foreignId('id_barang')
                ->constrained('barang', 'id_barang')
                ->restrictOnDelete();
            $table->string('kode_keluar', 50)->unique('uk_barang_keluar_kode');
            $table->date('tanggal_keluar');
            $table->integer('jumlah_keluar');
            $table->enum('alasan_keluar', AlasanKeluar::values());
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->index(['id_barang', 'tanggal_keluar'], 'idx_barang_keluar_barang_tanggal');
            $table->index(['tanggal_keluar', 'alasan_keluar'], 'idx_barang_keluar_tanggal_alasan');
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE barang_keluar ADD CONSTRAINT chk_barang_keluar_jumlah CHECK (jumlah_keluar > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_keluar');
    }
};
