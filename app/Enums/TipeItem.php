<?php

namespace App\Enums;

enum TipeItem: string
{
    case Satuan = 'Satuan';
    case Paket = 'Paket';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
