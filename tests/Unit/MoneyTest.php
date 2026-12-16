<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Money;
use DivisionByZeroError;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_penjumlahan_dan_pengurangan_presisi_tanpa_float(): void
    {
        $this->assertSame('0.30', Money::add('0.1', '0.2'));
        $this->assertSame('1500000.75', Money::add('1000000.25', '500000.50'));
        $this->assertSame('9999999999999.99', Money::add('9999999999999.00', '0.99'));

        $this->assertSame('500000.25', Money::sub('1000000.75', '500000.50'));
        $this->assertSame('-250000.00', Money::sub('250000', '500000'));
        $this->assertSame('0.00', Money::sub('125000.50', '125000.50'));
    }

    public function test_perkalian_dan_pembagian_dengan_round_half_up_dua_desimal(): void
    {
        $this->assertSame('10.01', Money::mul('10.005', '1'));
        $this->assertSame('10.00', Money::mul('10.004', '1'));
        $this->assertSame('-10.01', Money::mul('-10.005', '1'));
        $this->assertSame('15000.00', Money::mul('100000', '0.15'));

        $this->assertSame('3.33', Money::div('10', '3'));
        $this->assertSame('6.67', Money::div('20', '3'));
        $this->assertSame('0.01', Money::div('1', '200'));
        $this->assertSame('0.13', Money::div('1', '8'));
        $this->assertSame('54000.00', Money::div('1620000', '30'));
    }

    public function test_round_half_up_menangani_positif_negatif_dan_nol_negatif(): void
    {
        $this->assertSame('125.56', Money::roundHalfUp('125.555'));
        $this->assertSame('125.55', Money::roundHalfUp('125.554'));
        $this->assertSame('-125.56', Money::roundHalfUp('-125.555'));
        $this->assertSame('0.00', Money::roundHalfUp('-0.004'));
        $this->assertSame('1235', Money::roundHalfUp('1234.50', 0));
    }

    public function test_format_rupiah_standar_dan_opsi_desimal_serta_negatif(): void
    {
        $this->assertSame('Rp 0', Money::formatRupiah('0'));
        $this->assertSame('Rp 1.234.567', Money::formatRupiah('1234567.00'));
        $this->assertSame('Rp 1.235', Money::formatRupiah('1234.50'));
        $this->assertSame('Rp 1.234.567,89', Money::formatRupiah('1234567.89', true));
        $this->assertSame('-Rp 250.000', Money::formatRupiah('-250000'));
        $this->assertSame('-Rp 250.000,50', Money::formatRupiah('-250000.50', true));
        $this->assertSame('1.234.567', Money::formatRupiah('1234567', false, false));
    }

    public function test_komparasi_dan_sum_koleksi(): void
    {
        $this->assertSame(0, Money::compare('1000.00', 1000));
        $this->assertTrue(Money::isZero('-0.001'));
        $this->assertTrue(Money::isPositive('0.01'));
        $this->assertTrue(Money::isNegative('-0.01'));
        $this->assertSame('300.02', Money::sum(['100.005', '100.005', '100.005']));
    }

    public function test_menolak_pembagian_nol_dan_input_tidak_valid(): void
    {
        $this->expectException(DivisionByZeroError::class);
        Money::div('1000', '0.00');
    }

    public function test_menolak_string_non_numerik(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::add('1000', 'abc');
    }
}
