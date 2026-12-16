<?php

namespace App\Enums;

enum StatusBarang: string
{
    case BelumDiambil = 'Belum Diambil';
    case SudahDiambil = 'Sudah Diambil';
    case BelumDikirim = 'Belum Dikirim';
    case SedangDikirim = 'Sedang Dikirim';
    case SudahDikirim = 'Sudah Dikirim';
    case Dikirim = 'Dikirim';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Opsi status resmi yang ditampilkan di UI baru (tanpa legacy `Dikirim`).
     *
     * @return list<self>
     */
    public static function opsiUi(): array
    {
        return [
            self::BelumDiambil,
            self::SudahDiambil,
            self::BelumDikirim,
            self::SedangDikirim,
            self::SudahDikirim,
        ];
    }

    /**
     * @return list<self>
     */
    public static function untukPengambilan(): array
    {
        return [
            self::BelumDiambil,
            self::SudahDiambil,
        ];
    }

    /**
     * @return list<self>
     */
    public static function untukPengiriman(): array
    {
        return [
            self::BelumDikirim,
            self::SedangDikirim,
            self::SudahDikirim,
        ];
    }

    public function isPengiriman(): bool
    {
        return in_array($this, [
            self::BelumDikirim,
            self::SedangDikirim,
            self::SudahDikirim,
            self::Dikirim,
        ], true);
    }

    public function metodeLabel(): string
    {
        return $this->isPengiriman() ? 'Dikirim' : 'Diambil';
    }
}
