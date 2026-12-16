<?php

use App\Enums\StatusBarang;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $enumValues = implode(
            ', ',
            array_map(static fn (string $value): string => "'{$value}'", StatusBarang::values())
        );

        DB::statement(
            "ALTER TABLE transaksi_penjualan MODIFY COLUMN status_barang ENUM({$enumValues}) NOT NULL DEFAULT 'Belum Diambil'"
        );
    }

    public function down(): void
    {
        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::table('transaksi_penjualan')
            ->whereIn('status_barang', [
                StatusBarang::BelumDikirim->value,
                StatusBarang::SedangDikirim->value,
                StatusBarang::SudahDikirim->value,
            ])
            ->update(['status_barang' => StatusBarang::Dikirim->value]);

        DB::statement(
            "ALTER TABLE transaksi_penjualan MODIFY COLUMN status_barang ENUM('Belum Diambil', 'Sudah Diambil', 'Dikirim') NOT NULL DEFAULT 'Belum Diambil'"
        );
    }
};
