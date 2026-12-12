<?php

namespace Tests\Unit;

use App\Models\Barang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class WacTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac_3_1_wac_dari_stok_nol_dan_penambahan_berulang(): void
    {
        $barang = Barang::factory()->create([
            'harga_modal' => '0.00',
            'stok' => 0,
        ]);

        // Stok 0 -> modal baru = harga beli
        $barang->tambahStok(10, '50000.00');
        $barang->refresh();

        $this->assertSame(10, $barang->stok);
        $this->assertSame('50000.00', $barang->harga_modal);

        // Stok 10 @ 50.000 + masuk 20 @ 56.000 -> (500.000 + 1.120.000) / 30 = 54.000
        $barang->tambahStok(20, '56000.00');
        $barang->refresh();

        $this->assertSame(30, $barang->stok);
        $this->assertSame('54000.00', $barang->harga_modal);
    }

    public function test_wac_pembulatan_round_half_up_dua_desimal_dan_kurangi_stok_tidak_ubah_modal(): void
    {
        $barang = Barang::factory()->create([
            'harga_modal' => '10.00',
            'stok' => 1,
        ]);

        // (1*10.00 + 1*10.01) / 2 = 10.005 -> ROUND_HALF_UP = 10.01
        $barang->tambahStok(1, '10.01');
        $barang->refresh();
        $this->assertSame(2, $barang->stok);
        $this->assertSame('10.01', $barang->harga_modal);

        // Pengurangan stok tidak boleh mengubah harga_modal
        $barang->kurangiStok(1);
        $barang->refresh();
        $this->assertSame(1, $barang->stok);
        $this->assertSame('10.01', $barang->harga_modal);

        // (1*10.01 + 2*11.00) / 3 = 32.01 / 3 = 10.67
        $barang->tambahStok(2, '11.00');
        $barang->refresh();
        $this->assertSame(3, $barang->stok);
        $this->assertSame('10.67', $barang->harga_modal);
    }

    public function test_tambah_stok_menolak_qty_nol_atau_harga_negatif(): void
    {
        $barang = Barang::factory()->create(['stok' => 5, 'harga_modal' => '10000.00']);

        try {
            $barang->tambahStok(0, '10000.00');
            $this->fail('Qty <= 0 harus ditolak.');
        } catch (InvalidArgumentException) {
            // Diharapkan
        }

        $this->expectException(InvalidArgumentException::class);
        $barang->tambahStok(5, '-100.00');
    }
}
