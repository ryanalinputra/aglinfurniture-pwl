<?php

namespace App\Services\Penjualan;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;

/**
 * Hasil penetapan status pembayaran Lunas/DP (A.4.6).
 */
final readonly class HasilPembayaran
{
    public function __construct(
        public JenisPembayaran $jenisPembayaran,
        public string $nominalDibayar,
        public string $sisaPiutang,
        public StatusPembayaran $statusPembayaran,
    ) {}

    public function isLunas(): bool
    {
        return $this->statusPembayaran === StatusPembayaran::Lunas;
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'jenis_pembayaran' => $this->jenisPembayaran->value,
            'nominal_dibayar' => $this->nominalDibayar,
            'sisa_piutang' => $this->sisaPiutang,
            'status_pembayaran' => $this->statusPembayaran->value,
        ];
    }
}
