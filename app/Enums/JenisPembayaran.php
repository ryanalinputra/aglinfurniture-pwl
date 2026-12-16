<?php

namespace App\Enums;

enum JenisPembayaran: string
{
    case Lunas = 'Lunas';
    case DP = 'DP';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
