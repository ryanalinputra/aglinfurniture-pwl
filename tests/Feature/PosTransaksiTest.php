<?php

namespace Tests\Feature;

use App\Enums\JenisPembayaran;
use App\Enums\Role;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Exceptions\PembayaranTidakValidException;
use App\Exceptions\TransaksiSudahDibatalkanException;
use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\DetailPaket;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\Pelanggan;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\Penjualan\PembatalanService;
use App\Services\Penjualan\PenjualanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class PosTransaksiTest extends TestCase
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

    public function test_halaman_pos_hanya_untuk_kasir_dan_bebas_kebocoran_modal(): void
    {
        $this->actingAs($this->owner)
            ->get(route('pos.index'))
            ->assertForbidden();

        $response = $this->actingAs($this->kasir)
            ->get(route('pos.index'));

        $response->assertOk();
        $response->assertSee('Kasir POS');
        $response->assertSee('Keranjang Kasir');
        $response->assertDontSee('harga_modal');
        $response->assertDontSee('total_modal');
        $response->assertDontSee('laba_kotor');
    }

    public function test_quick_add_pelanggan_oleh_kasir_dan_lookup_duplikat_no_hp(): void
    {
        $this->actingAs($this->owner)
            ->postJson(route('pelanggan.quick-store'), [
                'nama_pelanggan' => 'Budi',
                'no_hp' => '08123456789',
            ])
            ->assertForbidden();

        $resp1 = $this->actingAs($this->kasir)
            ->postJson(route('pelanggan.quick-store'), [
                'nama_pelanggan' => 'Siti Aminah',
                'no_hp' => '081299988877',
                'alamat' => 'Jl. Merdeka No. 10',
            ]);

        $resp1->assertCreated()
            ->assertJson([
                'nama_pelanggan' => 'Siti Aminah',
                'no_hp' => '081299988877',
                'created' => true,
            ]);

        $idPelanggan = $resp1->json('id_pelanggan');

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'PELANGGAN_QUICK_ADD',
            'modul' => 'pelanggan',
            'referensi_id' => (string) $idPelanggan,
        ]);

        $resp2 = $this->actingAs($this->kasir)
            ->postJson(route('pelanggan.quick-store'), [
                'nama_pelanggan' => 'Nama Lain',
                'no_hp' => '081299988877',
            ]);

        $resp2->assertOk()
            ->assertJson([
                'id_pelanggan' => $idPelanggan,
                'created' => false,
            ]);
    }

    public function test_quick_add_pelanggan_tanpa_no_hp_untuk_transaksi_lunas(): void
    {
        $resp = $this->actingAs($this->kasir)
            ->postJson(route('pelanggan.quick-store'), [
                'nama_pelanggan' => 'Agus Santoso',
            ]);

        $resp->assertCreated()
            ->assertJson([
                'nama_pelanggan' => 'Agus Santoso',
                'no_hp' => null,
                'created' => true,
            ]);

        $idPelanggan = $resp->json('id_pelanggan');

        $this->assertDatabaseHas('pelanggan', [
            'id_pelanggan' => $idPelanggan,
            'nama_pelanggan' => 'Agus Santoso',
            'no_hp' => null,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'PELANGGAN_QUICK_ADD',
            'modul' => 'pelanggan',
            'referensi_id' => (string) $idPelanggan,
        ]);
    }

    public function test_preview_pos_menghitung_total_tanpa_menulis_db_dan_tanpa_modal(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '150000.00',
            'stok' => 10,
        ]);

        $resp = $this->actingAs($this->kasir)
            ->postJson(route('pos.preview'), [
                'jenis_pembayaran' => 'Lunas',
                'items' => [
                    [
                        'tipe_item' => 'Satuan',
                        'id_barang' => $barang->id_barang,
                        'jumlah' => 2,
                        'harga_deal' => 135000,
                        'is_bonus' => false,
                    ],
                ],
            ]);

        $resp->assertOk()
            ->assertJson([
                'total_harga_awal' => '300000.00',
                'total_diskon_nego' => '30000.00',
                'total_akhir' => '270000.00',
                'nominal_dibayar' => '270000.00',
                'sisa_piutang' => '0.00',
                'status_pembayaran' => 'Lunas',
            ]);

        $json = $resp->json();
        $this->assertArrayNotHasKey('total_modal', $json);
        $this->assertArrayNotHasKey('laba_kotor', $json);
        $this->assertArrayNotHasKey('harga_modal_satuan', $json['baris'][0]);
        $this->assertDatabaseCount('transaksi_penjualan', 0);
    }

    public function test_ac_4_1_skenario_referensi_a_4_5_jual_di_bawah_modal_dan_log(): void
    {
        $itemA = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Kasur A',
            'harga_modal' => '25000.00',
            'harga_jual' => '30000.00',
            'stok' => 10,
        ]);
        $itemBonus = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Bantal Bonus',
            'harga_modal' => '5000.00',
            'harga_jual' => '10000.00',
            'stok' => 10,
        ]);

        $resp = $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'idempotency_key' => (string) Str::uuid(),
                'jenis_pembayaran' => 'Lunas',
                'catatan_bonus' => 'Bonus bantal promo pembukaan',
                'items' => [
                    [
                        'tipe_item' => 'Satuan',
                        'id_barang' => $itemA->id_barang,
                        'jumlah' => 2,
                        'harga_deal' => 27000,
                        'is_bonus' => false,
                    ],
                    [
                        'tipe_item' => 'Satuan',
                        'id_barang' => $itemBonus->id_barang,
                        'jumlah' => 1,
                        'harga_deal' => 0,
                        'is_bonus' => true,
                    ],
                ],
            ]);

        $resp->assertCreated();

        $trx = TransaksiPenjualan::findOrFail($resp->json('id_transaksi'));

        $this->assertSame('60000.00', (string) $trx->total_harga_awal);
        $this->assertSame('6000.00', (string) $trx->total_diskon_nego);
        $this->assertSame('54000.00', (string) $trx->total_akhir);
        $this->assertSame('55000.00', (string) $trx->total_modal);
        $this->assertSame('0.00', (string) $trx->sisa_piutang);
        $this->assertSame(StatusPembayaran::Lunas, $trx->status_pembayaran);

        $this->assertSame(8, $itemA->fresh()->stok);
        $this->assertSame(9, $itemBonus->fresh()->stok);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'TRANSAKSI_BUAT',
            'modul' => 'penjualan',
            'referensi_id' => $trx->no_faktur,
        ]);
    }

    public function test_ac_4_2_validasi_harga_normal_server_dan_bonus_wajib_catatan(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '40000.00',
            'harga_jual' => '50000.00',
            'stok' => 5,
        ]);

        // harga_deal > harga_normal ditolak 422
        $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'jenis_pembayaran' => 'Lunas',
                'items' => [
                    [
                        'tipe_item' => 'Satuan',
                        'id_barang' => $barang->id_barang,
                        'jumlah' => 1,
                        'harga_deal' => 60000,
                        'is_bonus' => false,
                    ],
                ],
            ])
            ->assertStatus(422);

        // bonus tanpa catatan_bonus ditolak 422
        $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'jenis_pembayaran' => 'Lunas',
                'items' => [
                    [
                        'tipe_item' => 'Satuan',
                        'id_barang' => $barang->id_barang,
                        'jumlah' => 1,
                        'harga_deal' => 50000,
                        'is_bonus' => true,
                    ],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['catatan_bonus']);

        // server mengabaikan harga_normal/total_* dari klien & memaksa harga_deal bonus = 0
        $resp = $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'jenis_pembayaran' => 'Lunas',
                'catatan_bonus' => 'Hadiah langsung',
                'harga_normal' => 999999,
                'total_akhir' => 1,
                'items' => [
                    [
                        'tipe_item' => 'Satuan',
                        'id_barang' => $barang->id_barang,
                        'jumlah' => 1,
                        'harga_deal' => 50000,
                        'is_bonus' => true,
                    ],
                ],
            ]);

        $resp->assertCreated();
        $trx = TransaksiPenjualan::with('detailPenjualan')->findOrFail($resp->json('id_transaksi'));
        $this->assertSame('0.00', (string) $trx->total_akhir);
        $this->assertSame('0.00', (string) $trx->detailPenjualan->first()->harga_deal);
        $this->assertSame('50000.00', (string) $trx->detailPenjualan->first()->harga_normal);
    }

    public function test_ac_4_3_validasi_dp_dan_lunas(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '200000.00',
            'stok' => 5,
        ]);
        $pelanggan = Pelanggan::factory()->create();

        // DP tanpa pelanggan ditolak
        $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'jenis_pembayaran' => 'DP',
                'nominal_dibayar' => 50000,
                'items' => [
                    ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => 200000, 'is_bonus' => false],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_pelanggan']);

        // DP >= total_akhir ditolak
        $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'jenis_pembayaran' => 'DP',
                'nominal_dibayar' => 200000,
                'items' => [
                    ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => 200000, 'is_bonus' => false],
                ],
            ])
            ->assertStatus(422);

        // DP valid
        $resp = $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'jenis_pembayaran' => 'DP',
                'nominal_dibayar' => 75000,
                'items' => [
                    ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => 200000, 'is_bonus' => false],
                ],
            ]);

        $resp->assertCreated()
            ->assertJson([
                'status_pembayaran' => 'Belum Lunas',
                'total_akhir' => '200000.00',
                'sisa_piutang' => '125000.00',
            ]);
    }

    public function test_ac_4_4_dan_4_5_paket_bundling_dan_agregasi_kebutuhan_stok(): void
    {
        $barangA = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Dipan Jati',
            'harga_modal' => '300000.00',
            'harga_jual' => '500000.00',
            'stok' => 4,
        ]);
        $barangB = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Nakas Minimalis',
            'harga_modal' => '100000.00',
            'harga_jual' => '200000.00',
            'stok' => 2,
        ]);

        $paket = PaketBundling::factory()->create([
            'nama_paket' => 'Paket Kamar Set',
            'harga_paket' => '1100000.00',
            'status_aktif' => true,
        ]);
        DetailPaket::create(['id_paket' => $paket->id_paket, 'id_barang' => $barangA->id_barang, 'jumlah_item' => 2]);
        DetailPaket::create(['id_paket' => $paket->id_paket, 'id_barang' => $barangB->id_barang, 'jumlah_item' => 1]);

        // AC-4.5: Paket x2 (butuh A=4, B=2) + satuan A x1 (total butuh A=5, stok A=4) -> ditolak total
        $gagal = $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'jenis_pembayaran' => 'Lunas',
                'items' => [
                    ['tipe_item' => 'Paket', 'id_paket' => $paket->id_paket, 'jumlah' => 2, 'harga_deal' => 1100000, 'is_bonus' => false],
                    ['tipe_item' => 'Satuan', 'id_barang' => $barangA->id_barang, 'jumlah' => 1, 'harga_deal' => 500000, 'is_bonus' => false],
                ],
            ]);

        $gagal->assertStatus(422)
            ->assertJson(['message' => 'Stok tidak cukup']);
        $this->assertStringContainsString('Dipan Jati', json_encode($gagal->json('errors')));
        $this->assertStringContainsString('Paket Kamar Set', json_encode($gagal->json('errors')));
        $this->assertSame(4, $barangA->fresh()->stok);
        $this->assertSame(2, $barangB->fresh()->stok);

        // AC-4.4: Paket x2 sukses memotong A 4 dan B 2
        $sukses = $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'jenis_pembayaran' => 'Lunas',
                'items' => [
                    ['tipe_item' => 'Paket', 'id_paket' => $paket->id_paket, 'jumlah' => 2, 'harga_deal' => 1100000, 'is_bonus' => false],
                ],
            ]);

        $sukses->assertCreated();
        $this->assertSame(0, $barangA->fresh()->stok);
        $this->assertSame(0, $barangB->fresh()->stok);
    }

    public function test_ac_4_6_harga_modal_satuan_beku_saat_wac_berubah(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '150000.00',
            'stok' => 5,
        ]);

        $resp = $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'jenis_pembayaran' => 'Lunas',
                'items' => [
                    ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => 150000, 'is_bonus' => false],
                ],
            ]);

        $resp->assertCreated();
        $trx = TransaksiPenjualan::with('detailPenjualan')->findOrFail($resp->json('id_transaksi'));
        $this->assertSame('100000.00', (string) $trx->detailPenjualan->first()->harga_modal_satuan);

        // Barang masuk baru mengubah WAC barang
        $barang->refresh()->tambahStok(4, '200000.00');
        $this->assertNotSame('100000.00', (string) $barang->fresh()->harga_modal);

        // Modal pada detail transaksi lama tetap beku
        $this->assertSame('100000.00', (string) $trx->detailPenjualan->first()->fresh()->harga_modal_satuan);
    }

    public function test_ac_4_8_4_9_dan_4_10_pelunasan_dp_status_barang_dan_pembatalan(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '200000.00',
            'stok' => 5,
        ]);
        $bonus = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '20000.00',
            'harga_jual' => '30000.00',
            'stok' => 3,
        ]);
        $pelanggan = Pelanggan::factory()->create();

        /** @var PenjualanService $penjualanService */
        $penjualanService = app(PenjualanService::class);
        /** @var PembatalanService $pembatalanService */
        $pembatalanService = app(PembatalanService::class);

        $trx = $penjualanService->buatTransaksiPenjualan(
            kasir: $this->kasir,
            data: [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'jenis_pembayaran' => JenisPembayaran::DP->value,
                'nominal_dibayar' => '50000.00',
                'catatan_bonus' => 'Bonus bantal',
            ],
            items: [
                ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '200000.00', 'is_bonus' => false],
                ['tipe_item' => 'Satuan', 'id_barang' => $bonus->id_barang, 'jumlah' => 1, 'harga_deal' => '0.00', 'is_bonus' => true],
            ],
        );

        $this->assertSame(4, $barang->fresh()->stok);
        $this->assertSame(2, $bonus->fresh()->stok);

        // Pelunasan DP parsial
        $trx = $penjualanService->prosesPelunasanDP($trx, $this->kasir, '100000.00');
        $this->assertSame('150000.00', (string) $trx->nominal_dibayar);
        $this->assertSame('50000.00', (string) $trx->sisa_piutang);
        $this->assertSame(StatusPembayaran::BelumLunas, $trx->status_pembayaran);

        // Pelunasan melebihi sisa ditolak
        try {
            $penjualanService->prosesPelunasanDP($trx, $this->kasir, '60000.00');
            $this->fail('Pelunasan melebihi sisa seharusnya ditolak.');
        } catch (PembayaranTidakValidException) {
            $this->addToAssertionCount(1);
        }

        // Update status barang (AC-4.9)
        $trx = $penjualanService->updateStatusBarang($trx, $this->kasir, StatusBarang::Dikirim);
        $this->assertSame(StatusBarang::Dikirim, $trx->status_barang);
        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'STATUS_BARANG_UBAH',
            'referensi_id' => $trx->no_faktur,
        ]);

        // Kasir tidak boleh membatalkan (AC-4.10)
        try {
            $pembatalanService->batalkanTransaksi($trx, $this->kasir, 'Coba batal');
            $this->fail('Kasir tidak boleh membatalkan transaksi.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        // Pembatalan oleh Owner mengembalikan stok satuan + bonus dan menolkan sisa_piutang
        $dibatalkan = $pembatalanService->batalkanTransaksi($trx, $this->owner, 'Pelanggan batal beli');
        $this->assertSame(StatusTransaksi::Dibatalkan, $dibatalkan->status_transaksi);
        $this->assertSame('0.00', (string) $dibatalkan->sisa_piutang);
        $this->assertSame(5, $barang->fresh()->stok);
        $this->assertSame(3, $bonus->fresh()->stok);
        $this->assertSame('100000.00', (string) $barang->fresh()->harga_modal);

        // Pembatalan kedua ditolak
        $this->expectException(TransaksiSudahDibatalkanException::class);
        $pembatalanService->batalkanTransaksi($dibatalkan, $this->owner, 'Batal ulang');
    }

    public function test_ac_4_12_idempotency_key_mencegah_faktur_ganda(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '150000.00',
            'stok' => 10,
        ]);

        $key = (string) Str::uuid();
        $payload = [
            'idempotency_key' => $key,
            'jenis_pembayaran' => 'Lunas',
            'items' => [
                ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 2, 'harga_deal' => 150000, 'is_bonus' => false],
            ],
        ];

        $resp1 = $this->actingAs($this->kasir)->postJson(route('pos.store'), $payload);
        $resp2 = $this->actingAs($this->kasir)->postJson(route('pos.store'), $payload);

        $resp1->assertCreated();
        $resp2->assertCreated();
        $this->assertSame($resp1->json('id_transaksi'), $resp2->json('id_transaksi'));
        $this->assertSame($resp1->json('no_faktur'), $resp2->json('no_faktur'));
        $this->assertDatabaseCount('transaksi_penjualan', 1);
        $this->assertSame(8, $barang->fresh()->stok);
        $this->assertSame(1, ActivityLog::where('aksi', 'TRANSAKSI_BUAT')->count());
    }

    public function test_pesanan_dikirim_bayar_nanti_lalu_perbarui_status_dan_lunasi(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '250000.00',
            'stok' => 5,
        ]);
        $pelanggan = Pelanggan::factory()->create();

        // 1. Pesanan Dikirim dengan Bayar Nanti (nominal_dibayar = 0)
        $resp = $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'jenis_pembayaran' => 'DP',
                'nominal_dibayar' => 0,
                'status_barang' => StatusBarang::BelumDikirim->value,
                'items' => [
                    ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => 250000, 'is_bonus' => false],
                ],
            ]);

        $resp->assertCreated()
            ->assertJson([
                'status_pembayaran' => 'Belum Lunas',
                'status_barang' => 'Belum Dikirim',
                'total_akhir' => '250000.00',
                'sisa_piutang' => '250000.00',
            ]);

        $trx = TransaksiPenjualan::findOrFail($resp->json('id_transaksi'));
        $this->assertSame('Diproses', $trx->statusTampilan());

        // 2. Perbarui status pengiriman bertahap: Sedang Dikirim -> Sudah Dikirim
        $this->actingAs($this->kasir)
            ->patchJson(route('transaksi.status-barang', $trx), [
                'status_barang' => StatusBarang::SedangDikirim->value,
            ])
            ->assertOk()
            ->assertJson(['status_barang' => StatusBarang::SedangDikirim->value]);

        $this->actingAs($this->kasir)
            ->patchJson(route('transaksi.status-barang', $trx), [
                'status_barang' => StatusBarang::SudahDikirim->value,
            ])
            ->assertOk()
            ->assertJson(['status_barang' => StatusBarang::SudahDikirim->value]);

        $this->assertSame(StatusBarang::SudahDikirim, $trx->fresh()->status_barang);
        $this->assertSame('Diproses', $trx->fresh()->statusTampilan());

        // 3. Setelah dikirim, catat pembayaran hingga Lunas -> baru tampil Selesai
        $this->actingAs($this->kasir)
            ->postJson(route('transaksi.pelunasan', $trx), [
                'nominal_bayar' => 250000,
            ])
            ->assertOk()
            ->assertJson([
                'status_pembayaran' => 'Lunas',
                'sisa_piutang' => '0.00',
            ]);

        $this->assertSame('Selesai', $trx->fresh()->statusTampilan());

        // 4. Pesanan Diambil tersimpan Belum Diambil (Diproses) dan menjadi Selesai setelah Sudah Diambil
        $respAmbil = $this->actingAs($this->kasir)
            ->postJson(route('pos.store'), [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'jenis_pembayaran' => 'Lunas',
                'nominal_dibayar' => 250000,
                'status_barang' => StatusBarang::BelumDiambil->value,
                'items' => [
                    ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => 250000, 'is_bonus' => false],
                ],
            ]);

        $respAmbil->assertCreated()
            ->assertJson([
                'status_pembayaran' => 'Lunas',
                'status_barang' => 'Belum Diambil',
            ]);

        $trxAmbil = TransaksiPenjualan::findOrFail($respAmbil->json('id_transaksi'));
        $this->assertSame('Diproses', $trxAmbil->statusTampilan());

        $this->actingAs($this->kasir)
            ->patchJson(route('transaksi.status-barang', $trxAmbil), [
                'status_barang' => StatusBarang::SudahDiambil->value,
            ])
            ->assertOk()
            ->assertJson(['status_barang' => StatusBarang::SudahDiambil->value]);

        $this->assertSame('Selesai', $trxAmbil->fresh()->statusTampilan());
    }
}
