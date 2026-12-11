<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama_lengkap',
        'username',
        'password',
        'no_hp',
        'role',
        'status_aktif',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'status_aktif' => 'boolean',
        ];
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function cekRole(): string
    {
        return $this->role instanceof Role
            ? $this->role->value
            : (string) $this->role;
    }

    public function isOwner(): bool
    {
        return $this->role === Role::Owner;
    }

    public function isKasir(): bool
    {
        return $this->role === Role::Kasir;
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    public function scopeRole(Builder $query, Role|string $role): Builder
    {
        $value = $role instanceof Role ? $role->value : $role;

        return $query->where('role', $value);
    }
}
