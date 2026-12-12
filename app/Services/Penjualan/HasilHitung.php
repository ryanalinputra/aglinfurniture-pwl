<?php

namespace App\Services\Penjualan;

/**
 * Hasil agregat perhitungan transaksi penjualan (A.4.2–A.4.5).
 */
final readonly class HasilHitung
{
    /**
     * @param  list<BarisHitung>  $baris
     */
    public function __construct(
        public array $baris,
        public string $totalHargaAwal,
        public string $totalDiskonNego,
        public string $totalAkhir,
        public string $totalModal,
        public string $labaKotor,
        public bool $adaBonus,
    ) {}

    public function totalItem(): int
    {
        return array_sum(array_map(
            static fn (BarisHitung $baris): int => $baris->jumlah,
            $this->baris
        ));
    }

    public function adaItemBonus(): bool
    {
        return $this->adaBonus;
    }

    /**
     * @return array<string, array<int, array<string, int|string|bool>>|string|bool>
     */
    public function toArray(): array
    {
        return [
            'baris' => array_map(
                static fn (BarisHitung $baris): array => $baris->toArray(),
                $this->baris
            ),
            'total_harga_awal' => $this->totalHargaAwal,
            'total_diskon_nego' => $this->totalDiskonNego,
            'total_akhir' => $this->totalAkhir,
            'total_modal' => $this->totalModal,
            'laba_kotor' => $this->labaKotor,
            'ada_bonus' => $this->adaBonus,
        ];
    }
}
