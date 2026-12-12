<?php

namespace App\Models;

use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Audit log append-only: catatan aktivitas hanya boleh ditambah dan tidak boleh diubah atau dihapus.
 */
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'activity_logs';

    protected $primaryKey = 'id_log';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'aksi',
        'modul',
        'referensi_id',
        'deskripsi',
        'ip_address',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deskripsi' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): bool {
            throw new LogicException('ActivityLog bersifat append-only dan tidak dapat diubah.');
        });

        static::deleting(static function (): bool {
            throw new LogicException('ActivityLog bersifat append-only dan tidak dapat dihapus.');
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $options
     */
    public function update(array $attributes = [], array $options = []): bool
    {
        throw new LogicException('ActivityLog bersifat append-only dan tidak dapat diubah.');
    }

    public function delete(): ?bool
    {
        throw new LogicException('ActivityLog bersifat append-only dan tidak dapat dihapus.');
    }

    /**
     * @param  iterable<int, int|string>|int|string  $ids
     */
    public static function destroy($ids): int
    {
        throw new LogicException('ActivityLog bersifat append-only dan tidak dapat dihapus.');
    }
}
