<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'Owner';
    case Kasir = 'Kasir';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
