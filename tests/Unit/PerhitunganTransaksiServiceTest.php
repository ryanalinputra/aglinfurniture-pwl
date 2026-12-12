<?php

namespace Tests\Unit;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Exceptions\PembayaranTidakValidException;
use App\Services\Penjualan\PerhitunganTransaksiService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PerhitunganTransaksiServiceTest extends TestCase
{
    private PerhitunganTransaksiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PerhitunganTransaksiService;
    }

    public function test_skenario_referensi_prd_a_4_5_menghasilkan_total_dan_laba_negatif(): void
    {
        $hasil = $this->service->hitung([
            [
                'jumlah' => 2,
                'harga_normal' => '30000.00',
                'harga_deal' => '27000.00',
                'harga_modal_satuan' => '20000.00',
                'is_bonus' => false,
            ],
            [
                'jumlah' => 1,
                'harga_normal' => '15000.00',
                'harga_deal' => '15000.00',
                'harga_modal_satuan' => '15000.00',
                'is_bonus' => true,
            ],
        ]);

        $this->assertSame('60000.00', $hasil->totalHargaAwal);
        $this->assertSame('54000.00', $hasil->totalAkhir);
        $this->assertSame('6000.00', $hasil->totalDiskonNego);
        $this->assertSame('55000.00', $hasil->totalModal);
        $this->assertSame('-1000.00', $hasil->labaKotor);
        $this->assertTrue($hasil->adaBonus);
    }

    public function test_satuan_tanpa_nego_menghasilkan_diskon_nol_dan_laba_positif(): void
    {
        $hasil = $this->service->hitung([
            [
                'jumlah' => 2,
                'harga_normal' => '30000.00',
                'harga_deal' => '30000.00',
                'harga_modal_satuan' => '20000.00',
            ],
        ]);

        $this->assertSame('60000.00', $hasil->totalHargaAwal);
        $this->assertSame('0.00', $hasil->totalDiskonNego);
        $this->assertSame('60000.00', $hasil->totalAkhir);
        $this->assertSame('40000.00', $hasil->totalModal);
        $this->assertSame('20000.00', $hasil->labaKotor);
        $this->assertFalse($hasil->adaBonus);
    }

    public function test_multi_item_nego_menjumlahkan_diskon_dan_modal_seluruh_baris(): void
    {
        $hasil = $this->service->hitung([
            [
                'jumlah' => 3,
                'harga_normal' => '10000.00',
                'harga_deal' => '9000.00',
                'harga_modal_satuan' => '7000.00',
            ],
            [
                'jumlah' => 1,
                'harga_normal' => '50000.00',
                'harga_deal' => '45000.00',
                'harga_modal_satuan' => '30000.00',
            ],
        ]);

        $this->assertSame('80000.00', $hasil->totalHargaAwal);
        $this->assertSame('72000.00', $hasil->totalAkhir);
        $this->assertSame('8000.00', $hasil->totalDiskonNego);
        $this->assertSame('51000.00', $hasil->totalModal);
        $this->assertSame('21000.00', $hasil->labaKotor);
        $this->assertCount(2, $hasil->baris);
        $this->assertSame('27000.00', $hasil->baris[0]->subtotal);
        $this->assertSame('3000.00', $hasil->baris[0]->diskon);
        $this->assertSame('45000.00', $hasil->baris[1]->subtotal);
    }

    public function test_item_bonus_memaksa_harga_deal_dan_subtotal_nol_tetapi_modal_tetap_dihitung(): void
    {
        $hasil = $this->service->hitung([
            [
                'jumlah' => 1,
                'harga_normal' => '15000.00',
                'harga_deal' => '12500.00',
                'harga_modal_satuan' => '10000.00',
                'is_bonus' => true,
            ],
        ]);

        $this->assertSame('0.00', $hasil->baris[0]->hargaDeal);
        $this->assertSame('0.00', $hasil->baris[0]->subtotal);
        $this->assertSame('0.00', $hasil->baris[0]->diskon);
        $this->assertSame('10000.00', $hasil->baris[0]->totalModal);
        $this->assertSame('0.00', $hasil->totalHargaAwal);
        $this->assertSame('0.00', $hasil->totalAkhir);
        $this->assertSame('10000.00', $hasil->totalModal);
        $this->assertSame('-10000.00', $hasil->labaKotor);
        $this->assertTrue($hasil->adaItemBonus());
        $this->assertSame(1, $hasil->totalItem());
    }

    public function test_transaksi_tanpa_item_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('minimal satu item');

        $this->service->hitung([]);
    }

    public function test_jumlah_item_nol_atau_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('minimal 1');

        $this->service->hitung([
            [
                'jumlah' => 0,
                'harga_normal' => '10000.00',
                'harga_deal' => '10000.00',
                'harga_modal_satuan' => '5000.00',
            ],
        ]);
    }

    public function test_harga_deal_melebihi_harga_normal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('tidak boleh melebihi harga normal');

        $this->service->hitung([
            [
                'jumlah' => 1,
                'harga_normal' => '10000.00',
                'harga_deal' => '10001.00',
                'harga_modal_satuan' => '5000.00',
            ],
        ]);
    }

    public function test_harga_deal_wajib_diisi_untuk_item_non_bonus(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Harga deal baris ke-1 wajib diisi');

        $this->service->hitung([
            [
                'jumlah' => 1,
                'harga_normal' => '10000.00',
                'harga_modal_satuan' => '5000.00',
            ],
        ]);
    }

    public function test_nilai_uang_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('tidak boleh negatif');

        $this->service->hitung([
            [
                'jumlah' => 1,
                'harga_normal' => '-1.00',
                'harga_deal' => '0.00',
                'harga_modal_satuan' => '0.00',
            ],
        ]);
    }

    public function test_pembayaran_lunas_memaksa_nominal_sama_dengan_total_dan_sisa_piutang_nol(): void
    {
        $hasil = $this->service->tentukanPembayaran(
            JenisPembayaran::Lunas,
            '1000.00',
            '54000.00',
            null,
        );

        $this->assertTrue($hasil->isLunas());
        $this->assertSame(JenisPembayaran::Lunas, $hasil->jenisPembayaran);
        $this->assertSame(StatusPembayaran::Lunas, $hasil->statusPembayaran);
        $this->assertSame('54000.00', $hasil->nominalDibayar);
        $this->assertSame('0.00', $hasil->sisaPiutang);
    }

    public function test_pembayaran_dp_valid_menghitung_sisa_piutang_kumulatif(): void
    {
        $hasil = $this->service->tentukanPembayaran(
            'DP',
            '40000.00',
            '100000.00',
            7,
        );

        $this->assertFalse($hasil->isLunas());
        $this->assertSame(JenisPembayaran::DP, $hasil->jenisPembayaran);
        $this->assertSame(StatusPembayaran::BelumLunas, $hasil->statusPembayaran);
        $this->assertSame('40000.00', $hasil->nominalDibayar);
        $this->assertSame('60000.00', $hasil->sisaPiutang);
        $this->assertSame(
            '100000.00',
            bcadd($hasil->nominalDibayar, $hasil->sisaPiutang, 2),
            'Invarian DP: nominal_dibayar + sisa_piutang harus sama dengan total akhir.'
        );
    }

    public function test_dp_tanpa_pelanggan_ditolak(): void
    {
        $this->expectException(PembayaranTidakValidException::class);
        $this->expectExceptionMessage('wajib memilih');

        $this->service->tentukanPembayaran('DP', '40000.00', '100000.00', null);
    }

    public function test_nominal_dp_nol_atau_melebihi_total_akhir_ditolak(): void
    {
        $this->expectException(PembayaranTidakValidException::class);
        $this->expectExceptionMessage('tidak valid');

        $this->service->tentukanPembayaran('DP', '100000.00', '100000.00', 7);
    }

    public function test_total_akhir_nol_seluruhnya_bonus_otomatis_lunas(): void
    {
        $hasil = $this->service->tentukanPembayaran('DP', null, '0.00', null);

        $this->assertSame(JenisPembayaran::Lunas, $hasil->jenisPembayaran);
        $this->assertSame(StatusPembayaran::Lunas, $hasil->statusPembayaran);
        $this->assertSame('0.00', $hasil->nominalDibayar);
        $this->assertSame('0.00', $hasil->sisaPiutang);
    }

    public function test_jenis_pembayaran_tidak_dikenal_ditolak(): void
    {
        $this->expectException(PembayaranTidakValidException::class);
        $this->expectExceptionMessage('tidak dikenal');

        $this->service->tentukanPembayaran('Cicilan', '1000.00', '100000.00', 7);
    }
}
