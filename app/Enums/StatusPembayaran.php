<?php

namespace App\Enums;

enum StatusPembayaran: string
{
    case Lunas = 'Lunas';
    case BelumLunas = 'Belum Lunas';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
