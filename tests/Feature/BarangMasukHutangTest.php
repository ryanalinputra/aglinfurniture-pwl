<?php

namespace Tests\Feature;

use App\Enums\AlasanKeluar;
use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use App\Exceptions\StokTidakCukupException;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Inventori\InventoriService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class BarangMasukHutangTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac_3_1_dan_ac_3_2_barang_masuk_cash_transfer_dan_tempo_serta_wac(): void
    {
        $owner = User::factory()->owner()->create();
        $supplier = Supplier::factory()->create();
        $barangA = Barang::factory()->create([
            'harga_modal' => '50000.00',
            'stok' => 10,
        ]);
        $barangB = Barang::factory()->create([
            'harga_modal' => '0.00',
            'stok' => 0,
        ]);

        $service = app(InventoriService::class);

        // Cash memaksa nominal_dibayar = total_beli dan status Lunas
        $masukCash = $service->catatBarangMasuk($owner, [
            'id_supplier' => $supplier->id_supplier,
            'no_nota_beli' => 'NB-CASH-001',
            'tanggal_masuk' => '2026-12-12',
            'metode_bayar' => MetodeBayar::Cash->value,
            'nominal_dibayar' => '1000.00',
            'items' => [
                ['id_barang' => $barangA->id_barang, 'jumlah_masuk' => 20, 'harga_beli_satuan' => '56000.00'],
                ['id_barang' => $barangB->id_barang, 'jumlah_masuk' => 5, 'harga_beli_satuan' => '120000.00'],
            ],
        ]);

        // Total: 20*56.000 + 5*120.000 = 1.120.000 + 600.000 = 1.720.000
        $this->assertSame('1720000.00', $masukCash->total_beli);
        $this->assertSame('1720000.00', $masukCash->nominal_dibayar);
        $this->assertSame('0.00', $masukCash->sisa_hutang);
        $this->assertSame(StatusPembayaran::Lunas, $masukCash->status_bayar);
        $this->assertNull($masukCash->jatuh_tempo);

        $barangA->refresh();
        $barangB->refresh();
        $this->assertSame(30, $barangA->stok);
        $this->assertSame('54000.00', $barangA->harga_modal);
        $this->assertSame(5, $barangB->stok);
        $this->assertSame('120000.00', $barangB->harga_modal);

        $this->assertDatabaseHas('activity_logs', [
            'id_user' => $owner->id_user,
            'aksi' => 'BARANG_MASUK',
            'modul' => 'inventori',
            'referensi_id' => 'NB-CASH-001',
        ]);

        // Tempo tanpa jatuh_tempo ditolak (AC-3.2)
        try {
            $service->catatBarangMasuk($owner, [
                'id_supplier' => $supplier->id_supplier,
                'no_nota_beli' => 'NB-TEMPO-ERR',
                'tanggal_masuk' => '2026-12-12',
                'metode_bayar' => MetodeBayar::Tempo->value,
                'nominal_dibayar' => '0',
                'items' => [
                    ['id_barang' => $barangB->id_barang, 'jumlah_masuk' => 2, 'harga_beli_satuan' => '100000.00'],
                ],
            ]);
            $this->fail('Tempo tanpa jatuh_tempo seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('jatuh_tempo', $e->errors());
        }

        // Tempo valid dengan DP sebagian
        $masukTempo = $service->catatBarangMasuk($owner, [
            'id_supplier' => $supplier->id_supplier,
            'no_nota_beli' => 'NB-TEMPO-001',
            'tanggal_masuk' => '2026-12-12',
            'metode_bayar' => MetodeBayar::Tempo->value,
            'jatuh_tempo' => '2027-01-12',
            'nominal_dibayar' => '200000.00',
            'items' => [
                ['id_barang' => $barangB->id_barang, 'jumlah_masuk' => 5, 'harga_beli_satuan' => '120000.00'],
            ],
        ]);

        $this->assertSame('600000.00', $masukTempo->total_beli);
        $this->assertSame('200000.00', $masukTempo->nominal_dibayar);
        $this->assertSame('400000.00', $masukTempo->sisa_hutang);
        $this->assertSame(StatusPembayaran::BelumLunas, $masukTempo->status_bayar);
    }

    public function test_ac_3_3_pelunasan_hutang_kumulatif_dan_validasi_nominal(): void
    {
        $owner = User::factory()->owner()->create();
        $pembelian = BarangMasuk::factory()->tempo('2027-01-15', '0.00')->create([
            'total_beli' => '1000000.00',
            'nominal_dibayar' => '0.00',
            'sisa_hutang' => '1000000.00',
            'no_nota_beli' => 'NB-HUTANG-001',
        ]);

        $service = app(InventoriService::class);

        // Nominal <= 0 dan > sisa_hutang ditolak
        foreach (['0', '-1000', '1000001.00'] as $invalid) {
            try {
                $service->lunasiHutangSupplier($owner, $pembelian, $invalid);
                $this->fail("Nominal {$invalid} seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('nominal', $e->errors());
            }
        }

        // Cicilan 1: 400.000
        $tahap1 = $service->lunasiHutangSupplier($owner, $pembelian, '400000.00', 'Transfer tahap 1');
        $this->assertSame('400000.00', $tahap1->nominal_dibayar);
        $this->assertSame('600000.00', $tahap1->sisa_hutang);
        $this->assertSame(StatusPembayaran::BelumLunas, $tahap1->status_bayar);

        // Cicilan 2: 600.000 -> Lunas
        $tahap2 = $service->lunasiHutangSupplier($owner, $pembelian, '600000.00', 'Pelunasan akhir');
        $this->assertSame('1000000.00', $tahap2->nominal_dibayar);
        $this->assertSame('0.00', $tahap2->sisa_hutang);
        $this->assertSame(StatusPembayaran::Lunas, $tahap2->status_bayar);

        $this->assertSame(2, DB::table('activity_logs')
            ->where('aksi', 'PELUNASAN_HUTANG')
            ->where('referensi_id', 'NB-HUTANG-001')
            ->count());
    }

    public function test_ac_3_4_dan_ac_3_7_barang_keluar_non_jual_tanpa_ubah_modal_serta_stok_menipis(): void
    {
        $owner = User::factory()->owner()->create();
        $barang = Barang::factory()->create([
            'nama_barang' => 'Lemari Kaca',
            'harga_modal' => '750000.00',
            'stok' => 5,
            'stok_minimum' => 4,
        ]);
        $habis = Barang::factory()->habis()->create([
            'nama_barang' => 'Kursi Lipat',
            'stok_minimum' => 2,
        ]);
        $aman = Barang::factory()->create([
            'nama_barang' => 'Meja Aman',
            'stok' => 15,
            'stok_minimum' => 3,
        ]);

        $service = app(InventoriService::class);

        // Keluar melebihi stok ditolak
        try {
            $service->catatBarangKeluarNonJual($owner, [
                'id_barang' => $barang->id_barang,
                'tanggal_keluar' => '2026-12-12',
                'jumlah_keluar' => 6,
                'alasan_keluar' => AlasanKeluar::Rusak->value,
            ]);
            $this->fail('Seharusnya melempar StokTidakCukupException.');
        } catch (StokTidakCukupException) {
            $barang->refresh();
            $this->assertSame(5, $barang->stok);
        }

        // Keluar 2 unit berhasil, modal tetap 750000.00
        $keluar = $service->catatBarangKeluarNonJual($owner, [
            'id_barang' => $barang->id_barang,
            'tanggal_keluar' => '2026-12-12',
            'jumlah_keluar' => 2,
            'alasan_keluar' => AlasanKeluar::Display->value,
            'keterangan' => 'Dipindah ke area display utama',
        ]);

        $barang->refresh();
        $this->assertSame(3, $barang->stok);
        $this->assertSame('750000.00', $barang->harga_modal);
        $this->assertStringStartsWith('OUT-', $keluar->kode_keluar);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'BARANG_KELUAR',
            'modul' => 'inventori',
            'referensi_id' => $keluar->kode_keluar,
        ]);

        // AC-3.7: stok menipis (stok <= stok_minimum) dengan stok 0 paling atas
        $ringkasan = $service->ringkasanStokMenipis();
        $ids = $ringkasan['items']->pluck('id_barang')->all();

        $this->assertSame([$habis->id_barang, $barang->id_barang], $ids);
        $this->assertNotContains($aman->id_barang, $ids);
        $this->assertSame(1, $ringkasan['habis_count']);
    }

    public function test_ac_3_8_kegagalan_pada_item_ketiga_melakukan_rollback_penuh(): void
    {
        $owner = User::factory()->owner()->create();
        $supplier = Supplier::factory()->create();
        $barang1 = Barang::factory()->create(['stok' => 10, 'harga_modal' => '100000.00']);
        $barang2 = Barang::factory()->create(['stok' => 5, 'harga_modal' => '200000.00']);
        $barang3 = Barang::factory()->create(['stok' => 8, 'harga_modal' => '300000.00']);

        $service = app(InventoriService::class);

        // Simulasikan exception saat item ke-3 diproses
        $listener = static function ($detail) use ($barang3): void {
            if ((int) $detail->id_barang === $barang3->id_barang) {
                throw new RuntimeException('Simulasi kegagalan pada item ke-3.');
            }
        };

        DB::table('detail_barang_masuk');
        DetailBarangMasuk::creating($listener);

        try {
            $service->catatBarangMasuk($owner, [
                'id_supplier' => $supplier->id_supplier,
                'no_nota_beli' => 'NB-ROLLBACK-003',
                'tanggal_masuk' => '2026-12-12',
                'metode_bayar' => MetodeBayar::Cash->value,
                'items' => [
                    ['id_barang' => $barang1->id_barang, 'jumlah_masuk' => 5, 'harga_beli_satuan' => '120000.00'],
                    ['id_barang' => $barang2->id_barang, 'jumlah_masuk' => 5, 'harga_beli_satuan' => '250000.00'],
                    ['id_barang' => $barang3->id_barang, 'jumlah_masuk' => 5, 'harga_beli_satuan' => '350000.00'],
                ],
            ]);
            $this->fail('Seharusnya melempar RuntimeException.');
        } catch (RuntimeException) {
            // Diharapkan
        } finally {
            DetailBarangMasuk::flushEventListeners();
        }

        $barang1->refresh();
        $barang2->refresh();
        $barang3->refresh();

        $this->assertSame(10, $barang1->stok);
        $this->assertSame('100000.00', $barang1->harga_modal);
        $this->assertSame(5, $barang2->stok);
        $this->assertSame('200000.00', $barang2->harga_modal);
        $this->assertSame(8, $barang3->stok);

        $this->assertDatabaseMissing('barang_masuk', ['no_nota_beli' => 'NB-ROLLBACK-003']);
        $this->assertDatabaseMissing('activity_logs', ['referensi_id' => 'NB-ROLLBACK-003']);
    }

    public function test_kasir_ditolak_memanggil_inventori_service(): void
    {
        $kasir = User::factory()->kasir()->create();
        $barang = Barang::factory()->create(['stok' => 10]);

        $this->expectException(AuthorizationException::class);

        app(InventoriService::class)->catatBarangKeluarNonJual($kasir, [
            'id_barang' => $barang->id_barang,
            'tanggal_keluar' => '2026-12-12',
            'jumlah_keluar' => 1,
            'alasan_keluar' => AlasanKeluar::Rusak->value,
        ]);
    }

    public function test_rute_http_inventori_owner_berjalan_lengkap_dan_menolak_kasir(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $supplier = Supplier::factory()->create(['nama_supplier' => 'PT Mebel Jaya']);
        $barangHabis = Barang::factory()->habis()->create([
            'nama_barang' => 'Rak Sepatu Habis',
            'stok_minimum' => 2,
        ]);
        $barangAman = Barang::factory()->create([
            'nama_barang' => 'Meja Kerja',
            'stok' => 10,
            'harga_modal' => '200000.00',
        ]);

        // Kasir dilarang mengakses modul inventori Owner (403)
        $this->actingAs($kasir)->get(route('owner.barang-masuk.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('owner.hutang-supplier.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('owner.barang-keluar.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('owner.stok-menipis.index'))->assertForbidden();

        // Owner create + store Barang Masuk Tempo
        $this->actingAs($owner)->get(route('owner.barang-masuk.create'))->assertOk();
        $this->actingAs($owner)->post(route('owner.barang-masuk.store'), [
            'id_supplier' => $supplier->id_supplier,
            'no_nota_beli' => 'NB-HTTP-001',
            'tanggal_masuk' => now()->subDays(10)->toDateString(),
            'metode_bayar' => MetodeBayar::Tempo->value,
            'jatuh_tempo' => now()->subDays(2)->toDateString(),
            'nominal_dibayar' => '100000',
            'items' => [
                ['id_barang' => $barangAman->id_barang, 'jumlah_masuk' => 5, 'harga_beli_satuan' => '200000'],
            ],
        ])->assertRedirect();

        $masuk = BarangMasuk::query()->where('no_nota_beli', 'NB-HTTP-001')->firstOrFail();

        $this->actingAs($owner)->get(route('owner.barang-masuk.index'))
            ->assertOk()
            ->assertSee('NB-HTTP-001');

        $this->actingAs($owner)->get(route('owner.barang-masuk.show', $masuk))
            ->assertOk()
            ->assertSee('NB-HTTP-001')
            ->assertSee('Lewat jatuh tempo');

        // Hutang Supplier menampilkan penanda terlambat & dapat dilunasi
        $this->actingAs($owner)->get(route('owner.hutang-supplier.index'))
            ->assertOk()
            ->assertSee('NB-HTTP-001')
            ->assertSee('Terlambat');

        $this->actingAs($owner)->post(route('owner.barang-masuk.pelunasan', $masuk), [
            'nominal' => '900000',
            'keterangan' => 'Pelunasan penuh via HTTP',
        ])->assertRedirect();

        $masuk->refresh();
        $this->assertSame(StatusPembayaran::Lunas, $masuk->status_bayar);

        // Barang Keluar HTTP + validasi stok tidak cukup
        $this->actingAs($owner)->get(route('owner.barang-keluar.create'))->assertOk();
        $this->actingAs($owner)->post(route('owner.barang-keluar.store'), [
            'id_barang' => $barangAman->id_barang,
            'tanggal_keluar' => now()->toDateString(),
            'jumlah_keluar' => 999,
            'alasan_keluar' => AlasanKeluar::Rusak->value,
        ])->assertSessionHasErrors('jumlah_keluar');

        $this->actingAs($owner)->post(route('owner.barang-keluar.store'), [
            'id_barang' => $barangAman->id_barang,
            'tanggal_keluar' => now()->toDateString(),
            'jumlah_keluar' => 3,
            'alasan_keluar' => AlasanKeluar::Display->value,
            'keterangan' => 'Display lantai 1',
        ])->assertRedirect(route('owner.barang-keluar.index'));

        $this->actingAs($owner)->get(route('owner.barang-keluar.index'))
            ->assertOk()
            ->assertSee('Display lantai 1');

        // Stok Menipis & widget partial
        $this->actingAs($owner)->get(route('owner.stok-menipis.index'))
            ->assertOk()
            ->assertSee('Rak Sepatu Habis')
            ->assertSee('0 · Habis');

        $widgetHtml = view('owner.partials.stok-menipis-widget')->render();
        $this->assertStringContainsString('Rak Sepatu Habis', $widgetHtml);
        $this->assertStringContainsString('0 · Habis', $widgetHtml);
    }
}
