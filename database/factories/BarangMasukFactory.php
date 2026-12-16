<?php

namespace Database\Factories;

use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use App\Models\BarangMasuk;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BarangMasuk>
 */
class BarangMasukFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $totalBeli = Money::mul((string) fake()->numberBetween(100, 5000), '1000');

        return [
            'id_user' => User::factory(),
            'id_supplier' => Supplier::factory(),
            'no_nota_beli' => 'NB-'.fake()->unique()->numerify('########'),
            'tanggal_masuk' => fake()->date(),
            'jatuh_tempo' => null,
            'total_beli' => $totalBeli,
            'nominal_dibayar' => $totalBeli,
            'sisa_hutang' => '0.00',
            'metode_bayar' => MetodeBayar::Cash,
            'status_bayar' => StatusPembayaran::Lunas,
            'keterangan' => fake()->optional()->sentence(),
        ];
    }

    public function tempo(?string $jatuhTempo = null, ?string $dibayar = null): static
    {
        return $this->state(function (array $attributes) use ($jatuhTempo, $dibayar): array {
            $totalBeli = (string) ($attributes['total_beli'] ?? '1000000.00');
            $nominalDibayar = $dibayar !== null ? Money::normalize($dibayar) : '0.00';
            $sisaHutang = Money::sub($totalBeli, $nominalDibayar);

            return [
                'metode_bayar' => MetodeBayar::Tempo,
                'jatuh_tempo' => $jatuhTempo ?? now()->addDays(14)->toDateString(),
                'nominal_dibayar' => $nominalDibayar,
                'sisa_hutang' => $sisaHutang,
                'status_bayar' => Money::isZero($sisaHutang)
                    ? StatusPembayaran::Lunas
                    : StatusPembayaran::BelumLunas,
            ];
        });
    }
}
