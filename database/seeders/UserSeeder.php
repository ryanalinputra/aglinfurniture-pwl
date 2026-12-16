<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $username = (string) config('seeding.owner.username', 'owner');
        $password = (string) config('seeding.owner.password', 'GantiPasswordAwal!123');

        User::query()->firstOrCreate(
            ['username' => $username],
            [
                'nama_lengkap' => (string) config('seeding.owner.name', 'Hendra Pratama'),
                'password' => Hash::make($password),
                'no_hp' => (string) config('seeding.owner.phone', '0812-8801-1001'),
                'role' => Role::Owner,
                'status_aktif' => true,
            ]
        );
    }
}
