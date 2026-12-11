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
        $username = (string) env('SEED_OWNER_USERNAME', 'owner');
        $password = (string) env('SEED_OWNER_PASSWORD', env('OWNER_PASSWORD', 'GantiPasswordAwal!123'));

        User::query()->updateOrCreate(
            ['username' => $username],
            [
                'nama_lengkap' => (string) env('SEED_OWNER_NAME', 'Hendra Pratama'),
                'password' => Hash::make($password),
                'no_hp' => (string) env('SEED_OWNER_PHONE', '0812-8801-1001'),
                'role' => Role::Owner,
                'status_aktif' => true,
            ]
        );
    }
}
