<?php

namespace App\Enums;

enum MetodeBayar: string
{
    case Cash = 'Cash';
    case Transfer = 'Transfer';
    case Tempo = 'Tempo';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
