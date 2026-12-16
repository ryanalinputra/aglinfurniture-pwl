<?php

namespace Database\Factories;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailBarangMasuk>
 */
class DetailBarangMasukFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jumlah = fake()->numberBetween(1, 10);
        $hargaBeli = Money::mul((string) fake()->numberBetween(50, 1000), '1000');

        return [
            'id_masuk' => BarangMasuk::factory(),
            'id_barang' => Barang::factory(),
            'jumlah_masuk' => $jumlah,
            'harga_beli_satuan' => $hargaBeli,
            'subtotal_beli' => Money::mul((string) $jumlah, $hargaBeli),
        ];
    }
}
