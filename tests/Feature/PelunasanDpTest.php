<?php

namespace Tests\Feature;

use App\Enums\JenisPembayaran;
use App\Enums\Role;
use App\Enums\StatusBarang;
use App\Enums\StatusTransaksi;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\Penjualan\PenjualanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelunasanDpTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;

    private User $owner;

    private Kategori $kategori;

    private Pelanggan $pelanggan;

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
        $this->pelanggan = Pelanggan::factory()->create([
            'nama_pelanggan' => 'Budi Santoso',
        ]);
    }

    private function buatTransaksiDp(string $suffix = ''): TransaksiPenjualan
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Kasur Serenity'.$suffix,
            'harga_modal' => '111222.00',
            'harga_jual' => '500000.00',
            'stok' => 10,
        ]);

        /** @var PenjualanService $service */
        $service = app(PenjualanService::class);

        return $service->buatTransaksiPenjualan(
            kasir: $this->kasir,
            data: [
                'id_pelanggan' => $this->pelanggan->id_pelanggan,
                'jenis_pembayaran' => JenisPembayaran::DP->value,
                'nominal_dibayar' => '150000.00',
            ],
            items: [
                [
                    'tipe_item' => 'Satuan',
                    'id_barang' => $barang->id_barang,
                    'jumlah' => 1,
                    'harga_deal' => '450000.00',
                    'is_bonus' => false,
                ],
            ],
        );
    }

    public function test_ac_4_8_pelunasan_dp_parsial_dan_penuh_serta_validasi(): void
    {
        $trx = $this->buatTransaksiDp();
        $this->assertSame('300000.00', (string) $trx->sisa_piutang);

        // Owner ditolak 403
        $this->actingAs($this->owner)
            ->postJson(route('transaksi.pelunasan', $trx), ['nominal_bayar' => 100000])
            ->assertForbidden();

        // Melebihi sisa ditolak 422
        $this->actingAs($this->kasir)
            ->postJson(route('transaksi.pelunasan', $trx), ['nominal_bayar' => 350000])
            ->assertStatus(422);

        // Pelunasan parsial 100.000
        $this->actingAs($this->kasir)
            ->postJson(route('transaksi.pelunasan', $trx), ['nominal_bayar' => 100000])
            ->assertOk()
            ->assertJson([
                'nominal_dibayar' => '250000.00',
                'sisa_piutang' => '200000.00',
                'status_pembayaran' => 'Belum Lunas',
            ]);

        // Pelunasan penuh sisa 200.000
        $this->actingAs($this->kasir)
            ->postJson(route('transaksi.pelunasan', $trx), ['nominal_bayar' => 200000])
            ->assertOk()
            ->assertJson([
                'nominal_dibayar' => '450000.00',
                'sisa_piutang' => '0.00',
                'status_pembayaran' => 'Lunas',
            ]);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'PELUNASAN_DP',
            'referensi_id' => $trx->no_faktur,
        ]);

        // Faktur sudah Lunas ditolak 422
        $this->actingAs($this->kasir)
            ->postJson(route('transaksi.pelunasan', $trx), ['nominal_bayar' => 10000])
            ->assertStatus(422);

        // Faktur Dibatalkan ditolak 422
        $trxBatal = $this->buatTransaksiDp(' Batal');
        $trxBatal->update(['status_transaksi' => StatusTransaksi::Dibatalkan, 'sisa_piutang' => '0.00']);

        $this->actingAs($this->kasir)
            ->postJson(route('transaksi.pelunasan', $trxBatal), ['nominal_bayar' => 50000])
            ->assertStatus(422);
    }

    public function test_ac_4_9_update_status_barang_oleh_kasir(): void
    {
        $trx = $this->buatTransaksiDp();

        $this->actingAs($this->owner)
            ->patchJson(route('transaksi.status-barang', $trx), ['status_barang' => StatusBarang::Dikirim->value])
            ->assertForbidden();

        $this->actingAs($this->kasir)
            ->patchJson(route('transaksi.status-barang', $trx), ['status_barang' => StatusBarang::Dikirim->value])
            ->assertOk()
            ->assertJson(['status_barang' => StatusBarang::Dikirim->value]);

        $this->assertSame(StatusBarang::Dikirim, $trx->fresh()->status_barang);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'STATUS_BARANG_UBAH',
            'referensi_id' => $trx->no_faktur,
        ]);

        $trx->update(['status_transaksi' => StatusTransaksi::Dibatalkan]);
        $this->actingAs($this->kasir)
            ->patchJson(route('transaksi.status-barang', $trx), ['status_barang' => StatusBarang::SudahDiambil->value])
            ->assertStatus(422);
    }

    public function test_ac_4_11_nota_pdf_a5_valid_dan_tanpa_modal(): void
    {
        $trx = $this->buatTransaksiDp();

        $stream = $this->actingAs($this->kasir)->get(route('nota.show', $trx));
        $stream->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $stream->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $stream->getContent());

        $download = $this->actingAs($this->kasir)->get(route('nota.download', $trx));
        $download->assertOk();
        $this->assertStringStartsWith('%PDF-', $download->getContent());

        $html = view('nota.faktur', [
            'transaksi' => $trx->load(['user', 'pelanggan', 'detailPenjualan.barang', 'detailPenjualan.paket']),
            'logoDataUri' => null,
        ])->render();

        $this->assertStringContainsString($trx->no_faktur, $html);
        $this->assertStringContainsString('Kasur Serenity', $html);
        $this->assertStringContainsString('450.000', $html);
        $this->assertStringContainsString('150.000', $html);
        $this->assertStringContainsString('300.000', $html);
        $this->assertStringNotContainsString('111.222', $html);
        $this->assertStringNotContainsString('harga_modal', $html);
        $this->assertStringNotContainsString('total_modal', $html);
    }

    public function test_ac_4_13_kasir_tidak_melihat_kolom_modal_di_riwayat_dan_detail(): void
    {
        $trx = $this->buatTransaksiDp();

        $indexKasir = $this->actingAs($this->kasir)->get(route('transaksi.index'));
        $indexKasir->assertOk();
        $indexKasir->assertSee($trx->no_faktur);
        $indexKasir->assertDontSee('Total Modal');
        $indexKasir->assertDontSee('Laba Kotor');
        $indexKasir->assertDontSee('111.222');

        $showKasir = $this->actingAs($this->kasir)->get(route('transaksi.show', $trx));
        $showKasir->assertOk();
        $showKasir->assertSee($trx->no_faktur);
        $showKasir->assertDontSee('Total Modal');
        $showKasir->assertDontSee('Modal Satuan');
        $showKasir->assertDontSee('Laba Kotor');
        $showKasir->assertDontSee('111.222');

        $showOwner = $this->actingAs($this->owner)->get(route('transaksi.show', $trx));
        $showOwner->assertOk();
        $showOwner->assertSee('Total Modal');
        $showOwner->assertSee('Laba Kotor');
        $showOwner->assertSee('111.222');
    }
}
