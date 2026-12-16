<?php

namespace Database\Factories;

use App\Enums\TipeItem;
use App\Models\Barang;
use App\Models\DetailPenjualan;
use App\Models\PaketBundling;
use App\Models\TransaksiPenjualan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailPenjualan>
 */
class DetailPenjualanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jumlah = fake()->numberBetween(1, 5);
        $hargaNormal = fake()->numberBetween(20, 1000) * 1000;
        $maksimalDiskon = intdiv($hargaNormal * 20, 100);
        $hargaDeal = $hargaNormal - fake()->numberBetween(0, $maksimalDiskon);
        $hargaModal = intdiv($hargaNormal * fake()->numberBetween(40, 90), 100);

        return [
            'id_transaksi' => TransaksiPenjualan::factory(),
            'id_barang' => Barang::factory(),
            'id_paket' => null,
            'tipe_item' => TipeItem::Satuan,
            'jumlah' => $jumlah,
            'harga_normal' => number_format($hargaNormal, 2, '.', ''),
            'harga_deal' => number_format($hargaDeal, 2, '.', ''),
            'harga_modal_satuan' => number_format($hargaModal, 2, '.', ''),
            'subtotal' => number_format($jumlah * $hargaDeal, 2, '.', ''),
            'is_bonus' => false,
        ];
    }

    /**
     * Item paket: id_barang wajib NULL dan id_paket wajib terisi (XOR BR-02).
     */
    public function paket(): static
    {
        return $this->state(fn (array $attributes): array => [
            'id_barang' => null,
            'id_paket' => PaketBundling::factory(),
            'tipe_item' => TipeItem::Paket,
        ]);
    }

    /**
     * Item bonus wajib harga_deal = 0 dan subtotal = 0 (FR-POS-03 / A-06).
     */
    public function bonus(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_bonus' => true,
            'harga_deal' => '0.00',
            'subtotal' => '0.00',
        ]);
    }
}
