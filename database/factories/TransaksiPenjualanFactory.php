<?php

namespace Database\Factories;

use App\Enums\JenisPembayaran;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Models\Pelanggan;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransaksiPenjualan>
 */
class TransaksiPenjualanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $totalAkhir = fake()->numberBetween(100, 5000) * 1000;
        $totalHargaAwal = $totalAkhir + (fake()->numberBetween(0, 50) * 1000);
        $totalDiskonNego = $totalHargaAwal - $totalAkhir;
        $totalModal = intdiv($totalAkhir * fake()->numberBetween(40, 90), 100);

        return [
            'id_user' => User::factory()->kasir(),
            'id_pelanggan' => null,
            'no_faktur' => 'INV-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'tanggal_transaksi' => now(),
            'jenis_pembayaran' => JenisPembayaran::Lunas,
            'total_harga_awal' => number_format($totalHargaAwal, 2, '.', ''),
            'total_diskon_nego' => number_format($totalDiskonNego, 2, '.', ''),
            'total_akhir' => number_format($totalAkhir, 2, '.', ''),
            'total_modal' => number_format($totalModal, 2, '.', ''),
            'nominal_dibayar' => number_format($totalAkhir, 2, '.', ''),
            'sisa_piutang' => '0.00',
            'status_pembayaran' => StatusPembayaran::Lunas,
            'status_barang' => StatusBarang::BelumDiambil,
            'status_transaksi' => StatusTransaksi::Selesai,
            'catatan_bonus' => null,
        ];
    }

    /**
     * Transaksi DP dengan sisa piutang > 0 dan pelanggan wajib terisi (BR-02).
     */
    public function dp(?string $nominalDibayar = null): static
    {
        return $this->state(function (array $attributes) use ($nominalDibayar): array {
            $totalAkhir = (string) $attributes['total_akhir'];
            $nominal = $nominalDibayar ?? bcdiv($totalAkhir, '2', 2);

            return [
                'id_pelanggan' => Pelanggan::factory(),
                'jenis_pembayaran' => JenisPembayaran::DP,
                'nominal_dibayar' => $nominal,
                'sisa_piutang' => bcsub($totalAkhir, $nominal, 2),
                'status_pembayaran' => StatusPembayaran::BelumLunas,
            ];
        });
    }

    public function dibatalkan(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status_transaksi' => StatusTransaksi::Dibatalkan,
            'sisa_piutang' => '0.00',
        ]);
    }
}
