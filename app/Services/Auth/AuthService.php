<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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
            // TODO(Alvis): ActivityLogService::catat('LOGIN_GAGAL', 'auth', $normalizedUsername, ['username' => $normalizedUsername]);

            return null;
        }

        Auth::login($user, false);

        // TODO(Alvis): ActivityLogService::catat('LOGIN', 'auth', (string) $user->id_user, ['username' => $user->username, 'role' => $user->cekRole()]);

        return $user;
    }

    public function logout(): void
    {
        $user = Auth::user();

        if ($user instanceof User) {
            // TODO(Alvis): ActivityLogService::catat('LOGOUT', 'auth', (string) $user->id_user, ['username' => $user->username]);
        }

        Auth::logout();
    }

    public function redirectRouteFor(User $user): string
    {
        return $user->isOwner() ? 'owner.dashboard' : 'pos.index';
    }
}
