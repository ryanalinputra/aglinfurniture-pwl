<?php

namespace App\Services\Penjualan;

/**
 * Satu baris hasil perhitungan transaksi (A.4.2–A.4.5).
 * Seluruh nominal disimpan sebagai string 2 desimal agar tidak menyentuh float.
 */
final readonly class BarisHitung
{
    public function __construct(
        public int $barisKe,
        public int $jumlah,
        public string $hargaNormal,
        public string $hargaDeal,
        public string $hargaModalSatuan,
        public string $subtotal,
        public string $diskon,
        public string $totalModal,
        public bool $isBonus,
    ) {}

    /**
     * @return array<string, int|string|bool>
     */
    public function toArray(): array
    {
        return [
            'baris_ke' => $this->barisKe,
            'jumlah' => $this->jumlah,
            'harga_normal' => $this->hargaNormal,
            'harga_deal' => $this->hargaDeal,
            'harga_modal_satuan' => $this->hargaModalSatuan,
            'subtotal' => $this->subtotal,
            'diskon' => $this->diskon,
            'total_modal' => $this->totalModal,
            'is_bonus' => $this->isBonus,
        ];
    }
}
