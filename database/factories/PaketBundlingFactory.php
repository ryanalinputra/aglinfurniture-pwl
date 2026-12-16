<?php

namespace Database\Factories;

use App\Models\PaketBundling;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaketBundling>
 */
class PaketBundlingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_paket' => 'Paket '.fake()->unique()->words(2, true),
            'foto_paket' => null,
            'harga_paket' => number_format(fake()->numberBetween(1500, 5000) * 1000, 2, '.', ''),
            'status_aktif' => true,
            'deskripsi' => fake()->sentence(),
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_aktif' => false,
        ]);
    }
}
