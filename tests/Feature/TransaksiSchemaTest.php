<?php

namespace Tests\Feature;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Enums\TipeItem;
use App\Models\Barang;
use App\Models\DetailPenjualan;
use App\Models\PaketBundling;
use App\Models\TransaksiPenjualan;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransaksiSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrasi_transaksi_dan_detail_penjualan_sesuai_skema_terkunci(): void
    {
        $this->assertTrue(Schema::hasTable('transaksi_penjualan'));
        $this->assertTrue(Schema::hasTable('detail_penjualan'));

        $kolomTransaksi = [
            'id_transaksi',
            'id_user',
            'id_pelanggan',
            'no_faktur',
            'tanggal_transaksi',
            'jenis_pembayaran',
            'total_harga_awal',
            'total_diskon_nego',
            'total_akhir',
            'total_modal',
            'nominal_dibayar',
            'sisa_piutang',
            'status_pembayaran',
            'status_barang',
            'status_transaksi',
            'catatan_bonus',
            'created_at',
            'updated_at',
        ];

        foreach ($kolomTransaksi as $kolom) {
            $this->assertTrue(
                Schema::hasColumn('transaksi_penjualan', $kolom),
                "Kolom transaksi_penjualan.{$kolom} tidak ditemukan."
            );
        }

        $kolomDetail = [
            'id_detail',
            'id_transaksi',
            'id_barang',
            'id_paket',
            'tipe_item',
            'jumlah',
            'harga_normal',
            'harga_deal',
            'harga_modal_satuan',
            'subtotal',
            'is_bonus',
        ];

        foreach ($kolomDetail as $kolom) {
            $this->assertTrue(
                Schema::hasColumn('detail_penjualan', $kolom),
                "Kolom detail_penjualan.{$kolom} tidak ditemukan."
            );
        }

        $this->assertFalse(Schema::hasColumn('detail_penjualan', 'created_at'));
        $this->assertFalse(Schema::hasColumn('detail_penjualan', 'updated_at'));
    }

    public function test_check_constraint_menolak_dp_tanpa_pelanggan(): void
    {
        $this->expectException(QueryException::class);

        TransaksiPenjualan::factory()->create([
            'id_pelanggan' => null,
            'jenis_pembayaran' => JenisPembayaran::DP,
            'total_harga_awal' => '2000.00',
            'total_akhir' => '2000.00',
            'nominal_dibayar' => '1000.00',
            'sisa_piutang' => '1000.00',
            'status_pembayaran' => StatusPembayaran::BelumLunas,
        ]);
    }

    public function test_check_constraint_menolak_invarian_nominal_ditambah_sisa_tidak_sama_dengan_total(): void
    {
        $this->expectException(QueryException::class);

        TransaksiPenjualan::factory()->create([
            'total_harga_awal' => '2000.00',
            'total_akhir' => '2000.00',
            'nominal_dibayar' => '500.00',
            'sisa_piutang' => '1000.00',
            'status_transaksi' => StatusTransaksi::Selesai,
        ]);
    }

    public function test_check_constraint_membiarkan_invarian_terbuka_untuk_faktur_dibatalkan(): void
    {
        $transaksi = TransaksiPenjualan::factory()->dibatalkan()->create([
            'total_harga_awal' => '2000.00',
            'total_akhir' => '2000.00',
            'nominal_dibayar' => '500.00',
            'sisa_piutang' => '0.00',
        ]);

        $this->assertTrue($transaksi->isDibatalkan());
        $this->assertFalse($transaksi->bisaDibatalkan());
    }

    public function test_no_faktur_unik_ditolak_database(): void
    {
        $pertama = TransaksiPenjualan::factory()->create([
            'no_faktur' => 'INV-20261212-0001',
        ]);

        $this->assertSame('INV-20261212-0001', $pertama->no_faktur);

        $this->expectException(QueryException::class);

        TransaksiPenjualan::factory()->create([
            'no_faktur' => 'INV-20261212-0001',
        ]);
    }

    public function test_check_constraint_xor_menolak_satuan_dengan_id_paket(): void
    {
        $transaksi = TransaksiPenjualan::factory()->create();
        $paket = PaketBundling::factory()->create();

        $this->expectException(QueryException::class);

        DetailPenjualan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_barang' => null,
            'id_paket' => $paket->id_paket,
            'tipe_item' => TipeItem::Satuan,
        ]);
    }

    public function test_check_constraint_xor_menolak_paket_dengan_id_barang(): void
    {
        $transaksi = TransaksiPenjualan::factory()->create();
        $barang = Barang::factory()->create();

        $this->expectException(QueryException::class);

        DetailPenjualan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_barang' => $barang->id_barang,
            'id_paket' => null,
            'tipe_item' => TipeItem::Paket,
        ]);
    }

    public function test_check_constraint_bonus_wajib_harga_deal_dan_subtotal_nol(): void
    {
        $transaksi = TransaksiPenjualan::factory()->create();

        $this->expectException(QueryException::class);

        DetailPenjualan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'is_bonus' => true,
            'harga_deal' => '1000.00',
            'subtotal' => '1000.00',
        ]);
    }

    public function test_check_constraint_harga_deal_tidak_boleh_melebihi_harga_normal(): void
    {
        $transaksi = TransaksiPenjualan::factory()->create();

        $this->expectException(QueryException::class);

        DetailPenjualan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'harga_normal' => '1000.00',
            'harga_deal' => '2000.00',
            'subtotal' => '2000.00',
        ]);
    }

    public function test_check_constraint_jumlah_detail_harus_positif(): void
    {
        $transaksi = TransaksiPenjualan::factory()->create();

        $this->expectException(QueryException::class);

        DetailPenjualan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah' => 0,
        ]);
    }

    public function test_model_cast_enum_desimal_dan_relasi_detail_berjalan(): void
    {
        $transaksi = TransaksiPenjualan::factory()->dp()->create();

        $detailSatuan = DetailPenjualan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
        ]);
        $detailPaket = DetailPenjualan::factory()->paket()->create([
            'id_transaksi' => $transaksi->id_transaksi,
        ]);
        $detailBonus = DetailPenjualan::factory()->bonus()->create([
            'id_transaksi' => $transaksi->id_transaksi,
        ]);

        $transaksi->refresh();

        $this->assertSame(JenisPembayaran::DP, $transaksi->jenis_pembayaran);
        $this->assertSame(StatusPembayaran::BelumLunas, $transaksi->status_pembayaran);
        $this->assertSame(StatusTransaksi::Selesai, $transaksi->status_transaksi);
        $this->assertTrue($transaksi->isSelesai());
        $this->assertTrue($transaksi->bisaDilunasi());
        $this->assertTrue($transaksi->user->isKasir());
        $this->assertNotNull($transaksi->pelanggan);
        $this->assertSame(3, $transaksi->detailPenjualan()->count());

        $this->assertSame(TipeItem::Satuan, $detailSatuan->tipe_item);
        $this->assertSame(TipeItem::Paket, $detailPaket->tipe_item);
        $this->assertSame($transaksi->id_transaksi, $detailPaket->transaksi->id_transaksi);
        $this->assertNotNull($detailPaket->paket);
        $this->assertNull($detailPaket->id_barang);
        $this->assertNotNull($detailSatuan->barang);
        $this->assertTrue($detailBonus->is_bonus);
        $this->assertSame('0.00', $detailBonus->harga_deal);
        $this->assertSame('0.00', $detailBonus->subtotal);
        $this->assertMatchesRegularExpression('/^\d+\.\d{2}$/', (string) $detailSatuan->harga_normal);
    }

    public function test_scope_belum_lunas_hanya_mengambil_faktur_selesai_dengan_sisa_piutang(): void
    {
        $dp = TransaksiPenjualan::factory()->dp()->create();
        $lunas = TransaksiPenjualan::factory()->create();
        $batal = TransaksiPenjualan::factory()->dibatalkan()->create();

        $hasil = TransaksiPenjualan::query()->belumLunas()->pluck('id_transaksi')->all();

        $this->assertContains($dp->id_transaksi, $hasil);
        $this->assertNotContains($lunas->id_transaksi, $hasil);
        $this->assertNotContains($batal->id_transaksi, $hasil);
    }
}
