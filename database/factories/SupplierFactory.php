<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_supplier' => 'PT '.fake()->company(),
            'kontak_person' => fake()->name(),
            'no_hp' => fake()->numerify('0813########'),
            'alamat' => fake()->address(),
        ];
    }
}
