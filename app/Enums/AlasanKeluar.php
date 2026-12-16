<?php

namespace App\Enums;

enum AlasanKeluar: string
{
    case Rusak = 'Rusak';
    case Display = 'Display';
    case Hilang = 'Hilang';
    case ReturSupplier = 'Retur Supplier';
    case Lainnya = 'Lainnya';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
