<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table): void {
            $table->index('no_hp', 'idx_pelanggan_no_hp');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->index(['created_at', 'id_log'], 'idx_activity_logs_created_at_id');
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE barang ADD COLUMN tipe_barang_key VARCHAR(100) GENERATED ALWAYS AS (COALESCE(tipe_barang, '')) STORED AFTER tipe_barang"
            );

            Schema::table('barang', function (Blueprint $table): void {
                $table->unique(
                    ['id_kategori', 'nama_barang', 'tipe_barang_key'],
                    'uk_barang_kategori_nama_tipe_key'
                );
            });
        }
    }

    public function down(): void
    {
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('barang', function (Blueprint $table): void {
                $table->dropUnique('uk_barang_kategori_nama_tipe_key');
            });

            DB::statement('ALTER TABLE barang DROP COLUMN tipe_barang_key');
        }

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_activity_logs_created_at_id');
        });

        Schema::table('pelanggan', function (Blueprint $table): void {
            $table->dropIndex('idx_pelanggan_no_hp');
        });
    }
};
