<?php

namespace App\Services\Master;

use App\Enums\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function create(User $actor, array $data): User
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $data): User {
            $user = User::query()->create([
                'nama_lengkap' => trim((string) $data['nama_lengkap']),
                'username' => trim((string) $data['username']),
                'password' => (string) $data['password'],
                'no_hp' => isset($data['no_hp']) && trim((string) $data['no_hp']) !== ''
                    ? trim((string) $data['no_hp'])
                    : null,
                'role' => $data['role'] instanceof Role ? $data['role'] : Role::from((string) $data['role']),
                'status_aktif' => array_key_exists('status_aktif', $data) ? (bool) $data['status_aktif'] : true,
            ]);

            ActivityLogService::catat(
                'USER_BUAT',
                'user',
                (string) $user->id_user,
                [
                    'username' => $user->username,
                    'nama_lengkap' => $user->nama_lengkap,
                    'role' => $user->cekRole(),
                    'status_aktif' => $user->status_aktif,
                ],
                $actor->id_user,
            );

            return $user;
        });
    }

    public function update(User $actor, User $target, array $data): User
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $target, $data): User {
            $activeOwners = User::query()
                ->where('role', Role::Owner->value)
                ->where('status_aktif', true)
                ->lockForUpdate()
                ->get();

            $target->refresh();

            $sebelum = [
                'nama_lengkap' => $target->nama_lengkap,
                'username' => $target->username,
                'no_hp' => $target->no_hp,
                'role' => $target->cekRole(),
                'status_aktif' => $target->status_aktif,
            ];

            $newRole = $data['role'] instanceof Role ? $data['role'] : Role::from((string) $data['role']);
            $newStatus = array_key_exists('status_aktif', $data)
                ? (bool) $data['status_aktif']
                : $target->status_aktif;

            if ($actor->id_user === $target->id_user) {
                if (! $newStatus) {
                    throw ValidationException::withMessages([
                        'status_aktif' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                    ]);
                }

                if ($newRole !== Role::Owner) {
                    throw ValidationException::withMessages([
                        'role' => 'Anda tidak dapat mengubah peran akun Anda sendiri dari Owner.',
                    ]);
                }
            }

            if ($target->isOwner() && $target->status_aktif && ($newRole !== Role::Owner || ! $newStatus)) {
                $otherActiveOwnerCount = $activeOwners->where('id_user', '!=', $target->id_user)->count();

                if ($otherActiveOwnerCount < 1) {
                    $field = ! $newStatus ? 'status_aktif' : 'role';

                    throw ValidationException::withMessages([
                        $field => 'Sistem harus memiliki minimal satu Owner aktif.',
                    ]);
                }
            }

            $roleBerubah = $target->role !== $newRole;

            $target->fill([
                'nama_lengkap' => trim((string) $data['nama_lengkap']),
                'username' => trim((string) $data['username']),
                'no_hp' => isset($data['no_hp']) && trim((string) $data['no_hp']) !== ''
                    ? trim((string) $data['no_hp'])
                    : null,
                'role' => $newRole,
                'status_aktif' => $newStatus,
            ]);
            $target->save();

            if (! $target->status_aktif || $roleBerubah) {
                $this->revokeUserSessions((int) $target->id_user);
            }

            ActivityLogService::catat(
                'USER_UBAH',
                'user',
                (string) $target->id_user,
                [
                    'username' => $target->username,
                    'sebelum' => $sebelum,
                    'sesudah' => [
                        'nama_lengkap' => $target->nama_lengkap,
                        'username' => $target->username,
                        'no_hp' => $target->no_hp,
                        'role' => $target->cekRole(),
                        'status_aktif' => $target->status_aktif,
                    ],
                ],
                $actor->id_user,
            );

            return $target;
        });
    }

    public function toggleAktif(User $actor, User $target): User
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $target): User {
            $activeOwners = User::query()
                ->where('role', Role::Owner->value)
                ->where('status_aktif', true)
                ->lockForUpdate()
                ->get();

            $target->refresh();

            if ($target->status_aktif) {
                if ($actor->id_user === $target->id_user) {
                    throw ValidationException::withMessages([
                        'status_aktif' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                    ]);
                }

                if ($target->isOwner() && $activeOwners->where('id_user', '!=', $target->id_user)->count() < 1) {
                    throw ValidationException::withMessages([
                        'status_aktif' => 'Owner aktif terakhir tidak dapat dinonaktifkan.',
                    ]);
                }
            }

            $target->status_aktif = ! $target->status_aktif;
            $target->save();

            if (! $target->status_aktif) {
                $this->revokeUserSessions((int) $target->id_user);
            }

            ActivityLogService::catat(
                $target->status_aktif ? 'USER_AKTIF' : 'USER_NONAKTIF',
                'user',
                (string) $target->id_user,
                [
                    'username' => $target->username,
                    'nama_lengkap' => $target->nama_lengkap,
                    'status_aktif' => $target->status_aktif,
                ],
                $actor->id_user,
            );

            return $target;
        });
    }

    public function resetPassword(User $actor, User $target, string $passwordBaru): User
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $target, $passwordBaru): User {
            $target->refresh();
            $target->password = $passwordBaru;
            $target->save();

            $this->revokeUserSessions((int) $target->id_user);

            ActivityLogService::catat(
                'USER_PASSWORD_RESET',
                'user',
                (string) $target->id_user,
                [
                    'username' => $target->username,
                    'nama_lengkap' => $target->nama_lengkap,
                ],
                $actor->id_user,
            );

            return $target;
        });
    }

    private function revokeUserSessions(int $userId): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = (string) config('session.table', 'sessions');

        DB::table($table)->where('user_id', $userId)->delete();
    }

    private function ensureOwner(User $actor): void
    {
        if (! $actor->isOwner()) {
            throw new AuthorizationException('Hanya Owner yang berwenang mengelola data pengguna.');
        }
    }
}
