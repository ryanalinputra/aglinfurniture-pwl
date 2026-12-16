<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'remember_token',
    ];

    /**
     * Mencatat aktivitas ke tabel activity_logs di dalam transaksi pemanggil.
     *
     * @param  array<string, mixed>  $data
     */
    public static function catat(
        string $aksi,
        string $modul,
        string|int|null $referensiId = null,
        array $data = [],
        ?int $userId = null,
        ?string $ipAddress = null,
    ): ActivityLog {
        $normalizedAksi = mb_substr(trim($aksi), 0, 50);
        $resolvedUserId = $userId ?? ($normalizedAksi === 'LOGIN_GAGAL' ? null : self::resolveAuthUserId());
        $resolvedIp = $ipAddress ?? self::resolveIpAddress();
        $resolvedRef = $referensiId !== null ? mb_substr((string) $referensiId, 0, 50) : null;

        return ActivityLog::create([
            'id_user' => $resolvedUserId,
            'aksi' => $normalizedAksi,
            'modul' => mb_substr(trim($modul), 0, 30),
            'referensi_id' => $resolvedRef,
            'deskripsi' => self::sanitizeData($data),
            'ip_address' => mb_substr($resolvedIp, 0, 45),
        ]);
    }

    private static function resolveAuthUserId(): ?int
    {
        $id = Auth::id();

        return $id !== null ? (int) $id : null;
    }

    private static function resolveIpAddress(): string
    {
        if (app()->bound('request')) {
            $ip = request()->ip();
            if (is_string($ip) && $ip !== '') {
                return $ip;
            }
        }

        return '127.0.0.1';
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private static function sanitizeData(array $data): array
    {
        $cleaned = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $cleaned[$key] = is_array($value) ? self::sanitizeData($value) : $value;
        }

        return $cleaned;
    }
}
