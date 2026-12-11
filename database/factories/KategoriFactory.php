<?php

namespace Database\Factories;

use App\Models\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kategori>
 */
class KategoriFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_kategori' => fake()->unique()->words(2, true),
            'label_atribut_1' => 'Warna / Motif',
            'label_atribut_2' => 'Ukuran',
            'label_atribut_3' => 'Bahan',
            'keterangan' => fake()->sentence(),
        ];
    }
}
