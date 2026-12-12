<?php

namespace Database\Factories;

use App\Enums\AlasanKeluar;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BarangKeluar>
 */
class BarangKeluarFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_user' => User::factory(),
            'id_barang' => Barang::factory(),
            'kode_keluar' => 'OUT-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'tanggal_keluar' => now()->toDateString(),
            'jumlah_keluar' => fake()->numberBetween(1, 5),
            'alasan_keluar' => fake()->randomElement(AlasanKeluar::cases()),
            'keterangan' => fake()->optional()->sentence(),
        ];
    }
}
