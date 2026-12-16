<?php

namespace Tests\Feature;

use App\Enums\JenisPembayaran;
use App\Enums\Role;
use App\Enums\StatusTransaksi;
use App\Models\Barang;
use App\Models\DetailPaket;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\Pelanggan;
use App\Models\User;
use App\Services\Penjualan\PenjualanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembatalanTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;

    private User $owner;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kasir = User::factory()->create([
            'role' => Role::Kasir,
            'status_aktif' => true,
        ]);

        $this->owner = User::factory()->create([
            'role' => Role::Owner,
            'status_aktif' => true,
        ]);

        $this->kategori = Kategori::factory()->create();
    }

    public function test_ac_4_10_pembatalan_oleh_owner_kembalikan_stok_satuan_paket_bonus_dan_nolkan_piutang(): void
    {
        $barangSatuan = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Lemari 2 Pintu',
            'harga_modal' => '400000.00',
            'harga_jual' => '600000.00',
            'stok' => 5,
        ]);
        $komponenPaket = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Meja Nakas',
            'harga_modal' => '100000.00',
            'harga_jual' => '180000.00',
            'stok' => 6,
        ]);
        $barangBonus = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Guling Promo',
            'harga_modal' => '25000.00',
            'harga_jual' => '45000.00',
            'stok' => 4,
        ]);

        $paket = PaketBundling::factory()->create([
            'nama_paket' => 'Paket Kamar Hemat',
            'harga_paket' => '320000.00',
            'status_aktif' => true,
        ]);
        DetailPaket::create([
            'id_paket' => $paket->id_paket,
            'id_barang' => $komponenPaket->id_barang,
            'jumlah_item' => 2,
        ]);

        $pelanggan = Pelanggan::factory()->create();

        /** @var PenjualanService $penjualanService */
        $penjualanService = app(PenjualanService::class);

        $trx = $penjualanService->buatTransaksiPenjualan(
            kasir: $this->kasir,
            data: [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'jenis_pembayaran' => JenisPembayaran::DP->value,
                'nominal_dibayar' => '200000.00',
                'catatan_bonus' => 'Gratis 1 guling promo',
            ],
            items: [
                ['tipe_item' => 'Satuan', 'id_barang' => $barangSatuan->id_barang, 'jumlah' => 2, 'harga_deal' => '600000.00', 'is_bonus' => false],
                ['tipe_item' => 'Paket', 'id_paket' => $paket->id_paket, 'jumlah' => 2, 'harga_deal' => '320000.00', 'is_bonus' => false],
                ['tipe_item' => 'Satuan', 'id_barang' => $barangBonus->id_barang, 'jumlah' => 1, 'harga_deal' => '0.00', 'is_bonus' => true],
            ],
        );

        $this->assertSame(3, $barangSatuan->fresh()->stok);
        $this->assertSame(2, $komponenPaket->fresh()->stok);
        $this->assertSame(3, $barangBonus->fresh()->stok);

        // Kasir ditolak 403
        $this->actingAs($this->kasir)
            ->postJson(route('owner.transaksi.batalkan', $trx), ['alasan' => 'Batal'])
            ->assertForbidden();

        // Alasan kosong ditolak 422
        $this->actingAs($this->owner)
            ->postJson(route('owner.transaksi.batalkan', $trx), ['alasan' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['alasan']);

        // Owner membatalkan faktur
        $resp = $this->actingAs($this->owner)
            ->postJson(route('owner.transaksi.batalkan', $trx), [
                'alasan' => 'Pelanggan membatalkan pesanan sebelum pengiriman',
            ]);

        $resp->assertOk()
            ->assertJson([
                'status_transaksi' => StatusTransaksi::Dibatalkan->value,
                'sisa_piutang' => '0.00',
            ]);

        $this->assertSame(5, $barangSatuan->fresh()->stok);
        $this->assertSame(6, $komponenPaket->fresh()->stok);
        $this->assertSame(4, $barangBonus->fresh()->stok);
        $this->assertSame('400000.00', (string) $barangSatuan->fresh()->harga_modal);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'TRANSAKSI_BATAL',
            'modul' => 'penjualan',
            'referensi_id' => $trx->no_faktur,
        ]);

        // Pembatalan kedua ditolak 422
        $this->actingAs($this->owner)
            ->postJson(route('owner.transaksi.batalkan', $trx), ['alasan' => 'Batal kedua'])
            ->assertStatus(422);
    }
}
