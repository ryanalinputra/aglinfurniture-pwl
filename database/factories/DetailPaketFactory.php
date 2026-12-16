<?php

namespace Database\Factories;

use App\Models\Barang;
use App\Models\DetailPaket;
use App\Models\PaketBundling;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailPaket>
 */
class DetailPaketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_paket' => PaketBundling::factory(),
            'id_barang' => Barang::factory(),
            'jumlah_item' => fake()->numberBetween(1, 3),
        ];
    }
}
