<?php

namespace Database\Factories;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barang>
 */
class BarangFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hargaModal = fake()->numberBetween(200, 1500) * 1000;
        $hargaJual = $hargaModal + (fake()->numberBetween(50, 500) * 1000);

        return [
            'id_kategori' => Kategori::factory(),
            'nama_barang' => 'Produk '.fake()->unique()->numerify('AGL-####'),
            'tipe_barang' => fake()->randomElement(['Standard', 'Deluxe', 'Premium']),
            'nilai_atribut_1' => fake()->randomElement(['Putih Gading', 'Abu Charcoal', 'Cokelat Jati']),
            'nilai_atribut_2' => fake()->randomElement(['160x200 cm', '180x200 cm', '120x200 cm']),
            'nilai_atribut_3' => fake()->randomElement(['Busa Ortho', 'Kayu Jati', 'Kain Linen']),
            'foto_produk' => null,
            'harga_modal' => number_format($hargaModal, 2, '.', ''),
            'harga_jual' => number_format($hargaJual, 2, '.', ''),
            'stok' => fake()->numberBetween(5, 25),
            'stok_minimum' => 3,
            'deskripsi' => fake()->sentence(),
        ];
    }

    public function habis(): static
    {
        return $this->state(fn (array $attributes) => [
            'stok' => 0,
        ]);
    }

    public function menipis(int $stok = 2, int $stokMinimum = 5): static
    {
        return $this->state(fn (array $attributes) => [
            'stok' => $stok,
            'stok_minimum' => $stokMinimum,
        ]);
    }
}
