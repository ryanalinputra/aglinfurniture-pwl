<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_user' => User::factory(),
            'aksi' => 'LOGIN',
            'modul' => 'auth',
            'referensi_id' => (string) fake()->numberBetween(1, 999),
            'deskripsi' => [
                'username' => fake()->userName(),
                'catatan' => fake()->sentence(),
            ],
            'ip_address' => fake()->ipv4(),
        ];
    }

    public function tanpaUser(): static
    {
        return $this->state(fn (array $attributes): array => [
            'id_user' => null,
            'aksi' => 'LOGIN_GAGAL',
            'modul' => 'auth',
        ]);
    }
}
