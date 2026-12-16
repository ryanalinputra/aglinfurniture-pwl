<?php

namespace Tests\Feature;

use App\Enums\JenisPembayaran;
use App\Enums\MetodeBayar;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Exports\PiutangExport;
use App\Exports\RekapPenjualanExport;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\Supplier;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\Master\PelangganService;
use App\Services\Master\SupplierService;
use App\Services\Master\UserService;
use App\Services\Penjualan\PenjualanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_exports_escape_formula_injection_prefixes(): void
    {
        $piutangExport = new PiutangExport;
        $row = (object) [
            'nama_pelanggan' => '=cmd|\'/C calc\'!A0',
            'no_hp' => '+628123456789',
            'jumlah_faktur' => 2,
            'total_tagihan' => '500000.00',
            'total_dibayar' => '100000.00',
            'total_sisa_piutang' => '400000.00',
        ];

        $mappedPiutang = $piutangExport->map($row);
        $this->assertSame("'=cmd|'/C calc'!A0", $mappedPiutang[0]);
        $this->assertSame("'+628123456789", $mappedPiutang[1]);

        $rekapExport = new RekapPenjualanExport;
        $trx = new TransaksiPenjualan([
            'no_faktur' => 'INV-20261216-0001',
            'jenis_pembayaran' => JenisPembayaran::Lunas,
            'status_pembayaran' => StatusPembayaran::Lunas,
            'nominal_dibayar' => '100000.00',
        ]);
        $trx->total_harga_awal = '100000.00';
        $trx->total_diskon_nego = '0.00';
        $trx->total_akhir = '100000.00';
        $trx->total_modal = '50000.00';
        $trx->sisa_piutang = '0.00';
        $trx->setRelation('pelanggan', new Pelanggan(['nama_pelanggan' => '@SUM(1+1)']));
        $trx->setRelation('user', new User(['nama_lengkap' => '-1+1']));

        $mappedRekap = $rekapExport->map($trx);
        $this->assertSame("'@SUM(1+1)", $mappedRekap[2]);
        $this->assertSame("'-1+1", $mappedRekap[3]);
    }

    public function test_reset_password_mencabut_session_database_target(): void
    {
        config(['session.driver' => 'database']);

        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();

        DB::table('sessions')->insert([
            'id' => 'sess-kasir-kompromi',
            'user_id' => $kasir->id_user,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('[]'),
            'last_activity' => time(),
        ]);

        app(UserService::class)->resetPassword($owner, $kasir, 'PasswordBaru99!');

        $this->assertDatabaseMissing('sessions', ['id' => 'sess-kasir-kompromi']);
    }

    public function test_login_mengabaikan_url_intended_yang_tidak_sesuai_role(): void
    {
        $kasir = User::factory()->kasir()->create([
            'username' => 'kasir_shift',
            'password' => 'KasirAman123!',
            'status_aktif' => true,
        ]);

        $response = $this->withSession(['url.intended' => url('/owner/users')])
            ->post(route('login.attempt'), [
                'username' => 'kasir_shift',
                'password' => 'KasirAman123!',
            ]);

        $response->assertRedirect(route('pos.index'));
    }

    public function test_transaksi_pos_menolak_harga_deal_nol_non_bonus_dan_status_legacy_dikirim(): void
    {
        $kasir = User::factory()->kasir()->create();
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '200000.00',
            'stok' => 5,
        ]);

        $this->actingAs($kasir)
            ->postJson(route('pos.store'), [
                'jenis_pembayaran' => JenisPembayaran::Lunas->value,
                'items' => [[
                    'tipe_item' => 'Satuan',
                    'id_barang' => $barang->id_barang,
                    'jumlah' => 1,
                    'harga_deal' => 0,
                    'is_bonus' => false,
                ]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.harga_deal']);

        $this->actingAs($kasir)
            ->postJson(route('pos.store'), [
                'jenis_pembayaran' => JenisPembayaran::Lunas->value,
                'status_barang' => StatusBarang::Dikirim->value,
                'items' => [[
                    'tipe_item' => 'Satuan',
                    'id_barang' => $barang->id_barang,
                    'jumlah' => 1,
                    'harga_deal' => 150000,
                    'is_bonus' => false,
                ]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status_barang']);
    }

    public function test_float_json_payload_preserves_decimal_cents_on_dp_and_pelunasan(): void
    {
        $kasir = User::factory()->kasir()->create();
        $kategori = Kategori::factory()->create();
        $pelanggan = Pelanggan::factory()->create();
        $barang = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '300000.00',
            'stok' => 5,
        ]);

        $createResp = $this->actingAs($kasir)
            ->postJson(route('pos.store'), [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'jenis_pembayaran' => JenisPembayaran::DP->value,
                'nominal_dibayar' => 100000.75,
                'items' => [[
                    'tipe_item' => 'Satuan',
                    'id_barang' => $barang->id_barang,
                    'jumlah' => 1,
                    'harga_deal' => 250000.50,
                    'is_bonus' => false,
                ]],
            ]);

        $createResp->assertCreated()
            ->assertJson([
                'total_akhir' => '250000.50',
                'sisa_piutang' => '149999.75',
            ]);

        $trx = TransaksiPenjualan::findOrFail($createResp->json('id_transaksi'));

        $this->actingAs($kasir)
            ->postJson(route('transaksi.pelunasan', $trx), [
                'nominal_bayar' => 149999.75,
            ])
            ->assertOk()
            ->assertJson([
                'sisa_piutang' => '0.00',
                'status_pembayaran' => StatusPembayaran::Lunas->value,
            ]);
    }

    public function test_malformed_dates_and_array_query_params_do_not_cause_500(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $this->get('/owner/laporan?dari=bukan-tanggal&sampai[]=x')->assertOk();
        $this->get('/owner/laporan/ekspor?format=pdf&dari=invalid-date')->assertOk();
        $this->get('/owner/laporan/ekspor?format=pdf&jenis=piutang')
            ->assertRedirect(route('owner.laporan.piutang'))
            ->assertSessionHasErrors('ekspor');
        $this->get('/owner/activity-logs?dari=invalid&referensi[]=a')->assertOk();
        $this->get('/transaksi?q[]=foo&dari=invalid')->assertOk();
        $this->getJson('/katalog/data?q[]=foo&kategori=1&atribut[1][]=bar')->assertOk();
    }

    public function test_barang_masuk_request_validates_scientific_notation_duplicate_and_hidden_tempo(): void
    {
        $owner = User::factory()->owner()->create();
        $supplier = Supplier::factory()->create();
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create(['id_kategori' => $kategori->id_kategori]);

        $this->actingAs($owner);

        // Notasi ilmiah dan duplikat barang ditolak (422, bukan 500)
        $this->post(route('owner.barang-masuk.store'), [
            'id_supplier' => $supplier->id_supplier,
            'no_nota_beli' => 'NB-TEST-001',
            'tanggal_masuk' => '2026-12-16',
            'metode_bayar' => MetodeBayar::Cash->value,
            'items' => [
                ['id_barang' => $barang->id_barang, 'jumlah_masuk' => 1, 'harga_beli_satuan' => '1e5'],
                ['id_barang' => $barang->id_barang, 'jumlah_masuk' => 2, 'harga_beli_satuan' => '100000'],
            ],
        ])->assertSessionHasErrors(['items.1.id_barang']);

        // Hidden jatuh_tempo lebih awal dari tanggal_masuk diabaikan saat metode_bayar = Cash
        $this->post(route('owner.barang-masuk.store'), [
            'id_supplier' => $supplier->id_supplier,
            'no_nota_beli' => 'NB-TEST-002',
            'tanggal_masuk' => '2026-12-16',
            'metode_bayar' => MetodeBayar::Cash->value,
            'jatuh_tempo' => '2026-12-01',
            'nominal_dibayar' => '5000',
            'items' => [
                ['id_barang' => $barang->id_barang, 'jumlah_masuk' => 2, 'harga_beli_satuan' => '12550'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('barang_masuk', [
            'no_nota_beli' => 'NB-TEST-002',
            'status_bayar' => StatusPembayaran::Lunas->value,
            'jatuh_tempo' => null,
        ]);
    }

    public function test_security_headers_csp_and_authenticated_no_store_active(): void
    {
        $owner = User::factory()->owner()->create();

        $guestResp = $this->get(route('login'));
        $guestResp->assertOk()
            ->assertHeader('Content-Security-Policy')
            ->assertHeader('Permissions-Policy');

        $authResp = $this->actingAs($owner)->get(route('owner.dashboard'));
        $authResp->assertOk()
            ->assertHeader('Content-Security-Policy');

        $cacheControl = (string) $authResp->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_supplier_dan_pelanggan_service_mencatat_activity_log(): void
    {
        $owner = User::factory()->owner()->create();

        $supplier = app(SupplierService::class)->create($owner, [
            'nama_supplier' => 'PT Mebel Jaya',
        ]);
        $pelanggan = app(PelangganService::class)->create($owner, [
            'nama_pelanggan' => 'Siti Aminah',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'SUPPLIER_UBAH',
            'referensi_id' => (string) $supplier->id_supplier,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'PELANGGAN_UBAH',
            'referensi_id' => (string) $pelanggan->id_pelanggan,
        ]);
    }

    public function test_ui_pelunasan_forms_menggunakan_step_desimal_bukan_min1_step100(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $supplier = Supplier::factory()->create();
        $pelanggan = Pelanggan::factory()->create();
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '250000.00',
            'stok' => 10,
        ]);

        $masuk = BarangMasuk::factory()->create([
            'id_user' => $owner->id_user,
            'id_supplier' => $supplier->id_supplier,
            'metode_bayar' => MetodeBayar::Tempo,
            'status_bayar' => StatusPembayaran::BelumLunas,
            'total_beli' => '500000.00',
            'nominal_dibayar' => '0.00',
            'sisa_hutang' => '500000.00',
        ]);

        $this->actingAs($owner)
            ->get(route('owner.barang-masuk.show', $masuk))
            ->assertOk()
            ->assertSee('step="0.01"', false)
            ->assertDontSee('step="100"', false);

        $this->actingAs($owner)
            ->get(route('owner.hutang-supplier.index'))
            ->assertOk()
            ->assertSee('step="0.01"', false)
            ->assertDontSee('step="100"', false);

        $trx = app(PenjualanService::class)->buatTransaksiPenjualan(
            kasir: $kasir,
            data: [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'jenis_pembayaran' => JenisPembayaran::DP->value,
                'nominal_dibayar' => '100000.00',
            ],
            items: [[
                'tipe_item' => 'Satuan',
                'id_barang' => $barang->id_barang,
                'jumlah' => 1,
                'harga_deal' => '200000.50',
                'is_bonus' => false,
            ]],
        );

        $this->assertSame(StatusTransaksi::Selesai, $trx->status_transaksi);

        $this->actingAs($kasir)
            ->get(route('transaksi.show', $trx))
            ->assertOk()
            ->assertSee('step="0.01"', false)
            ->assertSee('max="100000.50"', false);
    }

    public function test_katalog_data_menghasilkan_foto_url_relatif_same_origin(): void
    {
        $kasir = User::factory()->kasir()->create();
        $kategori = Kategori::factory()->create();
        Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Kasur Same Origin',
            'foto_produk' => 'produk/contoh.png',
            'stok' => 3,
        ]);

        $resp = $this->actingAs($kasir)->getJson(route('katalog.data', ['jenis' => 'Satuan']));
        $resp->assertOk()
            ->assertJsonPath('data.0.foto_url', '/storage/produk/contoh.png');
    }
}
