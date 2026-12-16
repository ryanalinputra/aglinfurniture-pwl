<?php

namespace App\Enums;

enum StatusTransaksi: string
{
    case Selesai = 'Selesai';
    case Dibatalkan = 'Dibatalkan';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
