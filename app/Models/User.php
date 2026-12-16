<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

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
}
