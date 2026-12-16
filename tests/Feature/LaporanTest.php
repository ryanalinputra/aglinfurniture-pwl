<?php

namespace Tests\Feature;

use App\Enums\JenisPembayaran;
use App\Enums\Role;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\Laporan\LaporanExportService;
use App\Services\Laporan\LaporanService;
use App\Services\Penjualan\PembatalanService;
use App\Services\Penjualan\PenjualanService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'role' => Role::Owner,
            'status_aktif' => true,
        ]);

        $this->kasir = User::factory()->create([
            'role' => Role::Kasir,
            'status_aktif' => true,
        ]);

        $this->kategori = Kategori::factory()->create();
    }

    public function test_dashboard_owner_menampilkan_4_kpi_dan_widget_serta_kasir_ditolak(): void
    {
        $this->actingAs($this->kasir)
            ->get(route('owner.dashboard'))
            ->assertForbidden();

        $response = $this->actingAs($this->owner)
            ->get(route('owner.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Owner');
        $response->assertSee('Penjualan Selesai (Bulan Ini)');
        $response->assertSee('Keuntungan Kotor');
        $response->assertSee('Tagihan DP Pelanggan');
        $response->assertSee('Hutang Supplier');
        $response->assertSee('Peringatan Stok Menipis');
        $response->assertSee('Hutang Supplier Jatuh Tempo');
        $response->assertSee('Aktivitas Terbaru');
    }

    public function test_ac_5_1_dan_5_2_dataset_20_skenario_rekap_dan_abaikan_dibatalkan(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Kasur Springbed',
            'harga_modal' => '100000.00',
            'harga_jual' => '150000.00',
            'stok' => 100,
        ]);
        $bonusItem = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'nama_barang' => 'Bantal Tidur',
            'harga_modal' => '20000.00',
            'harga_jual' => '40000.00',
            'stok' => 50,
        ]);

        $pelangganA = Pelanggan::factory()->create(['nama_pelanggan' => 'Pelanggan A']);
        $pelangganB = Pelanggan::factory()->create(['nama_pelanggan' => 'Pelanggan B']);

        /** @var PenjualanService $penjualanService */
        $penjualanService = app(PenjualanService::class);
        /** @var PembatalanService $pembatalanService */
        $pembatalanService = app(PembatalanService::class);

        $trxSelesai = [];

        // 1-6: Lunas normal
        for ($i = 0; $i < 6; $i++) {
            $trxSelesai[] = $penjualanService->buatTransaksiPenjualan($this->kasir, [
                'jenis_pembayaran' => JenisPembayaran::Lunas->value,
            ], [
                ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '150000.00', 'is_bonus' => false],
            ]);
        }

        // 7-10: Nego diskon (harga_deal 130.000)
        for ($i = 0; $i < 4; $i++) {
            $trxSelesai[] = $penjualanService->buatTransaksiPenjualan($this->kasir, [
                'jenis_pembayaran' => JenisPembayaran::Lunas->value,
            ], [
                ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '130000.00', 'is_bonus' => false],
            ]);
        }

        // 11-13: Penjualan dengan item bonus
        for ($i = 0; $i < 3; $i++) {
            $trxSelesai[] = $penjualanService->buatTransaksiPenjualan($this->kasir, [
                'jenis_pembayaran' => JenisPembayaran::Lunas->value,
                'catatan_bonus' => 'Promo bantal',
            ], [
                ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '150000.00', 'is_bonus' => false],
                ['tipe_item' => 'Satuan', 'id_barang' => $bonusItem->id_barang, 'jumlah' => 1, 'harga_deal' => '0.00', 'is_bonus' => true],
            ]);
        }

        // 14-15: Jual di bawah modal (harga_deal 80.000 vs modal 100.000 -> rugi 20.000)
        for ($i = 0; $i < 2; $i++) {
            $trxSelesai[] = $penjualanService->buatTransaksiPenjualan($this->kasir, [
                'jenis_pembayaran' => JenisPembayaran::Lunas->value,
            ], [
                ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '80000.00', 'is_bonus' => false],
            ]);
        }

        // 16: DP belum lunas (Pelanggan A)
        $trxSelesai[] = $penjualanService->buatTransaksiPenjualan($this->kasir, [
            'id_pelanggan' => $pelangganA->id_pelanggan,
            'jenis_pembayaran' => JenisPembayaran::DP->value,
            'nominal_dibayar' => '50000.00',
        ], [
            ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 2, 'harga_deal' => '140000.00', 'is_bonus' => false],
        ]);

        // 17: DP lalu pelunasan parsial (Pelanggan B)
        $dpParsial = $penjualanService->buatTransaksiPenjualan($this->kasir, [
            'id_pelanggan' => $pelangganB->id_pelanggan,
            'jenis_pembayaran' => JenisPembayaran::DP->value,
            'nominal_dibayar' => '50000.00',
        ], [
            ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '150000.00', 'is_bonus' => false],
        ]);
        $trxSelesai[] = $penjualanService->prosesPelunasanDP($dpParsial, $this->kasir, '40000.00');

        // 18: DP lalu dilunasi penuh
        $dpLunas = $penjualanService->buatTransaksiPenjualan($this->kasir, [
            'id_pelanggan' => $pelangganB->id_pelanggan,
            'jenis_pembayaran' => JenisPembayaran::DP->value,
            'nominal_dibayar' => '50000.00',
        ], [
            ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '150000.00', 'is_bonus' => false],
        ]);
        $trxSelesai[] = $penjualanService->prosesPelunasanDP($dpLunas, $this->kasir, '100000.00');

        // 19-20: Dibatalkan (tidak boleh masuk rekap maupun piutang)
        $batal1 = $penjualanService->buatTransaksiPenjualan($this->kasir, [
            'jenis_pembayaran' => JenisPembayaran::Lunas->value,
        ], [
            ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '150000.00', 'is_bonus' => false],
        ]);
        $pembatalanService->batalkanTransaksi($batal1, $this->owner, 'Batal uji 1');

        $batal2 = $penjualanService->buatTransaksiPenjualan($this->kasir, [
            'id_pelanggan' => $pelangganA->id_pelanggan,
            'jenis_pembayaran' => JenisPembayaran::DP->value,
            'nominal_dibayar' => '30000.00',
        ], [
            ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '150000.00', 'is_bonus' => false],
        ]);
        $pembatalanService->batalkanTransaksi($batal2, $this->owner, 'Batal uji 2');

        // Hitung manual pembanding dari 18 transaksi Selesai
        $expAwal = '0.00';
        $expDiskon = '0.00';
        $expAkhir = '0.00';
        $expModal = '0.00';
        $expDibayar = '0.00';
        $expPiutang = '0.00';

        foreach ($trxSelesai as $t) {
            $expAwal = Money::add($expAwal, (string) $t->total_harga_awal);
            $expDiskon = Money::add($expDiskon, (string) $t->total_diskon_nego);
            $expAkhir = Money::add($expAkhir, (string) $t->total_akhir);
            $expModal = Money::add($expModal, (string) $t->total_modal);
            $expDibayar = Money::add($expDibayar, (string) $t->nominal_dibayar);
            $expPiutang = Money::add($expPiutang, (string) $t->sisa_piutang);
        }

        /** @var LaporanService $laporanService */
        $laporanService = app(LaporanService::class);
        $rekap = $laporanService->rekapPeriode(today()->toDateString(), today()->toDateString());

        $this->assertSame(18, $rekap['jumlah_faktur']);
        $this->assertSame($expAwal, $rekap['total_harga_awal']);
        $this->assertSame($expDiskon, $rekap['total_diskon_nego']);
        $this->assertSame($expAkhir, $rekap['total_akhir']);
        $this->assertSame($expModal, $rekap['total_modal']);
        $this->assertSame(Money::sub($expAkhir, $expModal), $rekap['laba_kotor']);
        $this->assertSame($expDibayar, $rekap['nominal_dibayar']);
        $this->assertSame($expPiutang, $rekap['sisa_piutang']);
        $this->assertSame(2, $rekap['jumlah_faktur_rugi']);

        // Halaman laporan Owner menampilkan penanda rugi & tidak menampilkan faktur Dibatalkan
        $resp = $this->actingAs($this->owner)
            ->get(route('owner.laporan.index', [
                'dari' => today()->toDateString(),
                'sampai' => today()->toDateString(),
            ]));

        $resp->assertOk();
        $resp->assertSee('Di Bawah Modal');
        $resp->assertDontSee($batal1->no_faktur);
        $resp->assertDontSee($batal2->no_faktur);
    }

    public function test_ac_5_3_piutang_per_pelanggan_urut_terbesar_dan_update_setelah_pelunasan(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '200000.00',
            'stok' => 10,
        ]);

        $pelangganKecil = Pelanggan::factory()->create(['nama_pelanggan' => 'Piutang Kecil']);
        $pelangganBesar = Pelanggan::factory()->create(['nama_pelanggan' => 'Piutang Besar']);

        /** @var PenjualanService $penjualanService */
        $penjualanService = app(PenjualanService::class);

        $trxKecil = $penjualanService->buatTransaksiPenjualan($this->kasir, [
            'id_pelanggan' => $pelangganKecil->id_pelanggan,
            'jenis_pembayaran' => JenisPembayaran::DP->value,
            'nominal_dibayar' => '150000.00',
        ], [
            ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '200000.00', 'is_bonus' => false],
        ]);

        $trxBesar = $penjualanService->buatTransaksiPenjualan($this->kasir, [
            'id_pelanggan' => $pelangganBesar->id_pelanggan,
            'jenis_pembayaran' => JenisPembayaran::DP->value,
            'nominal_dibayar' => '50000.00',
        ], [
            ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 2, 'harga_deal' => '200000.00', 'is_bonus' => false],
        ]);

        /** @var LaporanService $laporanService */
        $laporanService = app(LaporanService::class);
        $daftar = $laporanService->daftarPiutangPerPelanggan();

        $this->assertCount(2, $daftar);
        $this->assertSame('Piutang Besar', $daftar->first()->nama_pelanggan);
        $this->assertSame('350000.00', Money::normalize((string) $daftar->first()->total_sisa_piutang));

        // Pelunasan penuh pada Piutang Kecil menghapusnya dari daftar piutang
        $penjualanService->prosesPelunasanDP($trxKecil, $this->kasir, '50000.00');
        $daftarSetelah = $laporanService->daftarPiutangPerPelanggan();
        $this->assertCount(1, $daftarSetelah);

        // Pembatalan Piutang Besar menghapus seluruh piutangnya
        app(PembatalanService::class)->batalkanTransaksi($trxBesar, $this->owner, 'Batal DP');
        $this->assertCount(0, $laporanService->daftarPiutangPerPelanggan());

        $this->actingAs($this->owner)
            ->get(route('owner.laporan.piutang'))
            ->assertOk()
            ->assertSee('Piutang per Pelanggan');
    }

    public function test_ac_5_4_ekspor_pdf_dan_xlsx_valid_serta_batas_2000_baris(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'harga_modal' => '100000.00',
            'harga_jual' => '150000.00',
            'stok' => 10,
        ]);

        $trx = app(PenjualanService::class)->buatTransaksiPenjualan($this->kasir, [
            'jenis_pembayaran' => JenisPembayaran::Lunas->value,
        ], [
            ['tipe_item' => 'Satuan', 'id_barang' => $barang->id_barang, 'jumlah' => 1, 'harga_deal' => '150000.00', 'is_bonus' => false],
        ]);

        // Ekspor PDF
        $pdfResp = $this->actingAs($this->owner)->get(route('owner.laporan.ekspor', [
            'format' => 'pdf',
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
        ]));

        $pdfResp->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResp->getContent());

        // Ekspor XLSX Rekap
        $xlsxResp = $this->actingAs($this->owner)->get(route('owner.laporan.ekspor', [
            'format' => 'xlsx',
            'jenis' => 'rekap',
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
        ]));

        $xlsxResp->assertOk();
        $file = $xlsxResp->getFile();
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $this->assertSame('No. Faktur', $sheet->getCell('A1')->getValue());
        $this->assertSame($trx->no_faktur, $sheet->getCell('A2')->getValue());
        $this->assertEquals(150000, $sheet->getCell('I2')->getValue());

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'LAPORAN_EKSPOR',
            'modul' => 'laporan',
        ]);
    }

    public function test_ac_5_4_ekspor_pdf_melebihi_2000_baris_diarahkan_ke_excel(): void
    {
        $mockLaporan = $this->partialMock(LaporanService::class, function ($mock): void {
            $mock->shouldReceive('hitungJumlahFaktur')->andReturn(LaporanExportService::MAX_PDF_ROWS + 1);
        });
        $this->app->instance(LaporanExportService::class, new LaporanExportService($mockLaporan));

        $overLimit = $this->actingAs($this->owner)->get(route('owner.laporan.ekspor', [
            'format' => 'pdf',
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
        ]));

        $overLimit->assertRedirect(route('owner.laporan.index', [
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
        ]));
        $overLimit->assertSessionHasErrors('ekspor');
    }

    public function test_ac_5_5_performa_agregasi_sql_laporan_responsif(): void
    {
        TransaksiPenjualan::factory()->count(150)->create([
            'id_user' => $this->kasir->id_user,
        ]);

        $mulai = microtime(true);
        $rekap = app(LaporanService::class)->rekapPeriode();
        $durasi = microtime(true) - $mulai;

        $this->assertSame(150, $rekap['jumlah_faktur']);
        $this->assertLessThan(1.0, $durasi);
    }
}
