<?php

namespace App\Enums;

enum StatusBarang: string
{
    case BelumDiambil = 'Belum Diambil';
    case SudahDiambil = 'Sudah Diambil';
    case Dikirim = 'Dikirim';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
