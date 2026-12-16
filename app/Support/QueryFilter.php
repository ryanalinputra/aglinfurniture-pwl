<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

final class QueryFilter
{
    private function __construct() {}

    /**
     * Mengambil query parameter bertipe skalar sebagai string ter-trim (menolak array/objek agar bebas HTTP 500).
     */
    public static function scalarString(Request $request, string $key, string $default = ''): string
    {
        $raw = $request->query($key);

        if (! is_scalar($raw)) {
            return $default;
        }

        return trim((string) $raw);
    }

    /**
     * Memvalidasi query parameter tanggal berformat Y-m-d secara ketat.
     */
    public static function validDate(Request $request, string $key, ?string $default = null): ?string
    {
        $val = self::scalarString($request, $key);

        if ($val === '') {
            return $default;
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $val);
        } catch (\Throwable) {
            return $default;
        }

        if ($parsed === false || $parsed->format('Y-m-d') !== $val) {
            return $default;
        }

        return $val;
    }

    /**
     * Melakukan escape wildcard SQL LIKE (\, %, _) untuk pencarian literal yang aman.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * Mengonversi nilai numerik (termasuk float dari JSON) menjadi string desimal tanpa kehilangan presisi sen.
     */
    public static function normalizeDecimalString(int|float|string $value): string
    {
        if (is_float($value)) {
            return number_format($value, 2, '.', '');
        }

        return trim((string) $value);
    }
}
