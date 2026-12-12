<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Throwable;

class AuthService
{
    public const GENERIC_LOGIN_ERROR = 'Username atau kata sandi tidak valid.';

    public function attempt(string $username, string $password): ?User
    {
        $normalizedUsername = trim($username);

        $user = User::query()
            ->where('username', $normalizedUsername)
            ->first();

        if ($user === null || ! $user->status_aktif || ! Hash::check($password, $user->password)) {
            $alasan = match (true) {
                $user === null => 'akun_tidak_ditemukan',
                ! $user->status_aktif => 'akun_nonaktif',
                default => 'password_salah',
            };

            try {
                ActivityLogService::catat(
                    'LOGIN_GAGAL',
                    'auth',
                    $normalizedUsername !== '' ? $normalizedUsername : null,
                    [
                        'username' => $normalizedUsername,
                        'alasan' => $alasan,
                    ],
                    $user?->id_user,
                );
            } catch (Throwable) {
                // Best-effort per NFR-02: gagal log pada LOGIN_GAGAL tidak membocorkan info
            }

            return null;
        }

        Auth::login($user, false);

        ActivityLogService::catat(
            'LOGIN',
            'auth',
            (string) $user->id_user,
            [
                'username' => $user->username,
                'nama_lengkap' => $user->nama_lengkap,
                'role' => $user->cekRole(),
            ],
            $user->id_user,
        );

        return $user;
    }

    public function logout(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            try {
                ActivityLogService::catat(
                    'LOGOUT',
                    'auth',
                    (string) $user->id_user,
                    [
                        'username' => $user->username,
                        'role' => $user->cekRole(),
                    ],
                    $user->id_user,
                );
            } catch (Throwable) {
                // Best-effort per NFR-02: gagal menulis log tidak menghalangi logout
            }
        }

        Auth::logout();
    }

    public function redirectRouteFor(User $user): string
    {
        return $user->isOwner() ? 'owner.dashboard' : 'pos.index';
    }
}
