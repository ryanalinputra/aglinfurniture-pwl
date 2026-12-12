<?php

namespace Tests\Feature;

use App\Enums\AlasanKeluar;
use App\Enums\JenisPembayaran;
use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\StatusBarang;
use App\Enums\TipeItem;
use App\Http\Controllers\Owner\ActivityLogController;
use App\Models\ActivityLog;
use App\Models\Pelanggan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Auth\AuthService;
use App\Services\Inventori\InventoriService;
use App\Services\Master\BarangService;
use App\Services\Master\KategoriService;
use App\Services\Master\PaketService;
use App\Services\Master\UserService;
use App\Services\Penjualan\PembatalanService;
use App\Services\Penjualan\PenjualanService;
use App\Support\ActivityLogPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac_5_6_seluruh_aksi_katalog_a_3_7_menghasilkan_log_dengan_ip_dan_referensi(): void
    {
        $owner = User::factory()->owner()->create([
            'username' => 'owner_audit',
            'password' => 'Rahasia123!',
        ]);
        $kasir = User::factory()->kasir()->create([
            'username' => 'kasir_audit',
            'password' => 'Rahasia123!',
        ]);

        // 1. auth: LOGIN_GAGAL, LOGIN, LOGOUT
        $authService = app(AuthService::class);
        $this->assertNull($authService->attempt('username_tidak_ada', 'salah'));
        $this->assertNotNull($authService->attempt('kasir_audit', 'Rahasia123!'));
        $authService->logout();

        // 2. user: USER_BUAT, USER_UBAH, USER_NONAKTIF, USER_AKTIF, USER_PASSWORD_RESET
        $userService = app(UserService::class);
        $stafBaru = $userService->create($owner, [
            'nama_lengkap' => 'Staf Audit',
            'username' => 'staf_audit',
            'password' => 'StafAudit123!',
            'role' => Role::Kasir->value,
        ]);
        $userService->update($owner, $stafBaru, [
            'nama_lengkap' => 'Staf Audit Diubah',
            'username' => 'staf_audit',
            'role' => Role::Kasir->value,
            'status_aktif' => true,
        ]);
        $userService->toggleAktif($owner, $stafBaru); // USER_NONAKTIF
        $userService->toggleAktif($owner, $stafBaru); // USER_AKTIF
        $userService->resetPassword($owner, $stafBaru, 'StafBaru999!');

        // 3. master: KATEGORI_UBAH, BARANG_BUAT, BARANG_UBAH, BARANG_HARGA_UBAH, PAKET_UBAH
        $kategori = app(KategoriService::class)->create($owner, ['nama_kategori' => 'Sofa Audit']);

        $barangService = app(BarangService::class);
        $barang = $barangService->create($owner, [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sofa Audit 2 Dudukan',
            'tipe_barang' => 'Standard',
            'harga_modal' => '1000000',
            'harga_jual' => '1500000',
            'stok' => 10,
            'stok_minimum' => 2,
        ]);
        $barangService->update($owner, $barang, [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sofa Audit 2 Dudukan',
            'tipe_barang' => 'Standard',
            'harga_modal' => '1100000',
            'harga_jual' => '1650000',
            'stok_minimum' => 2,
        ]);

        app(PaketService::class)->create($owner, [
            'nama_paket' => 'Paket Audit Hemat',
            'harga_paket' => '1600000',
            'status_aktif' => true,
            'items' => [
                ['id_barang' => $barang->id_barang, 'jumlah_item' => 1],
            ],
        ]);

        // 4. inventori: BARANG_MASUK, PELUNASAN_HUTANG, BARANG_KELUAR
        $supplier = Supplier::factory()->create();
        $inventoriService = app(InventoriService::class);
        $masuk = $inventoriService->catatBarangMasuk($owner, [
            'id_supplier' => $supplier->id_supplier,
            'no_nota_beli' => 'NB-AUDIT-001',
            'tanggal_masuk' => now()->toDateString(),
            'metode_bayar' => MetodeBayar::Tempo->value,
            'jatuh_tempo' => now()->addDays(7)->toDateString(),
            'nominal_dibayar' => '100000',
            'items' => [
                ['id_barang' => $barang->id_barang, 'jumlah_masuk' => 2, 'harga_beli_satuan' => '1100000'],
            ],
        ]);
        $inventoriService->lunasiHutangSupplier($owner, $masuk, '2100000', 'Pelunasan audit');
        $keluar = $inventoriService->catatBarangKeluarNonJual($owner, [
            'id_barang' => $barang->id_barang,
            'tanggal_keluar' => now()->toDateString(),
            'jumlah_keluar' => 1,
            'alasan_keluar' => AlasanKeluar::Display->value,
            'keterangan' => 'Display audit',
        ]);

        // 5. penjualan: TRANSAKSI_BUAT, PELUNASAN_DP, STATUS_BARANG_UBAH, TRANSAKSI_BATAL
        $pelanggan = Pelanggan::factory()->create();
        $penjualanService = app(PenjualanService::class);
        $transaksi = $penjualanService->buatTransaksiPenjualan(
            $kasir,
            [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'jenis_pembayaran' => JenisPembayaran::DP->value,
                'nominal_dibayar' => '500000',
            ],
            [
                [
                    'tipe_item' => TipeItem::Satuan->value,
                    'id_barang' => $barang->id_barang,
                    'jumlah' => 1,
                    'harga_deal' => '1650000',
                    'is_bonus' => false,
                ],
            ],
            '192.168.10.25',
        );
        $penjualanService->prosesPelunasanDP($transaksi, $kasir, '1150000', '192.168.10.25');
        $penjualanService->updateStatusBarang($transaksi, $kasir, StatusBarang::Dikirim, '192.168.10.25');
        app(PembatalanService::class)->batalkanTransaksi($transaksi, $owner, 'Pembatalan audit', '192.168.10.99');

        // 6. laporan: LAPORAN_EKSPOR
        ActivityLogService::catat(
            'LAPORAN_EKSPOR',
            'laporan',
            'rekap-2026-12',
            ['jenis' => 'penjualan', 'format' => 'xlsx', 'dari' => '2026-12-01', 'sampai' => '2026-12-12'],
            $owner->id_user,
            '192.168.10.99',
        );

        $expectedCatalog = [
            'LOGIN' => (string) $kasir->id_user,
            'LOGIN_GAGAL' => 'username_tidak_ada',
            'LOGOUT' => (string) $kasir->id_user,
            'USER_BUAT' => (string) $stafBaru->id_user,
            'USER_UBAH' => (string) $stafBaru->id_user,
            'USER_NONAKTIF' => (string) $stafBaru->id_user,
            'USER_AKTIF' => (string) $stafBaru->id_user,
            'USER_PASSWORD_RESET' => (string) $stafBaru->id_user,
            'KATEGORI_UBAH' => (string) $kategori->id_kategori,
            'BARANG_BUAT' => (string) $barang->id_barang,
            'BARANG_UBAH' => (string) $barang->id_barang,
            'BARANG_HARGA_UBAH' => (string) $barang->id_barang,
            'PAKET_UBAH' => null,
            'BARANG_MASUK' => 'NB-AUDIT-001',
            'PELUNASAN_HUTANG' => 'NB-AUDIT-001',
            'BARANG_KELUAR' => $keluar->kode_keluar,
            'TRANSAKSI_BUAT' => $transaksi->no_faktur,
            'PELUNASAN_DP' => $transaksi->no_faktur,
            'STATUS_BARANG_UBAH' => $transaksi->no_faktur,
            'TRANSAKSI_BATAL' => $transaksi->no_faktur,
            'LAPORAN_EKSPOR' => 'rekap-2026-12',
        ];

        foreach ($expectedCatalog as $aksi => $expectedRef) {
            /** @var ActivityLog|null $log */
            $log = ActivityLog::query()->where('aksi', $aksi)->latest('id_log')->first();

            $this->assertNotNull($log, "Aksi {$aksi} wajib menghasilkan baris di activity_logs.");
            $this->assertNotSame('', trim((string) $log->ip_address), "Aksi {$aksi} wajib mencatat ip_address.");
            $this->assertNotNull($log->referensi_id, "Aksi {$aksi} wajib memuat referensi_id.");

            if ($expectedRef !== null) {
                $this->assertSame($expectedRef, $log->referensi_id, "referensi_id aksi {$aksi} tidak cocok.");
            }

            $kalimat = ActivityLogPresenter::ringkasan($log);
            $this->assertNotSame('', trim($kalimat));
            $this->assertStringNotContainsString('{', $kalimat, "Presenter aksi {$aksi} tidak boleh menampilkan raw JSON.");
            $this->assertStringNotContainsString('}', $kalimat, "Presenter aksi {$aksi} tidak boleh menampilkan raw JSON.");
        }
    }

    public function test_halaman_activity_logs_hanya_baca_filter_berfungsi_dan_tidak_menampilkan_raw_json(): void
    {
        $owner = User::factory()->owner()->create(['nama_lengkap' => 'Hendra Owner']);
        $kasir = User::factory()->kasir()->create(['nama_lengkap' => 'Sari Kasir']);

        $this->actingAs($kasir)
            ->get(route('owner.activity-logs.index'))
            ->assertForbidden();

        ActivityLogService::catat(
            'LOGIN_GAGAL',
            'auth',
            'tamu_salah',
            ['username' => 'tamu_salah', 'alasan' => 'akun_tidak_ditemukan'],
            userId: null,
            ipAddress: '10.0.0.11',
        );

        ActivityLogService::catat(
            'TRANSAKSI_BUAT',
            'penjualan',
            'INV-20261212-0001',
            [
                'jenis_pembayaran' => 'Lunas',
                'status_pembayaran' => 'Lunas',
                'total_akhir' => '2500000.00',
                'sisa_piutang' => '0.00',
                'jumlah_baris' => 2,
                'ada_bonus' => false,
            ],
            userId: $kasir->id_user,
            ipAddress: '10.0.0.22',
        );

        // Tampilan default ramah pengguna non-IT tanpa raw JSON
        $response = $this->actingAs($owner)->get(route('owner.activity-logs.index'));
        $response->assertOk()
            ->assertSee('Percobaan masuk gagal untuk username')
            ->assertSee('Mencatat transaksi Lunas (Lunas) senilai Rp 2.500.000')
            ->assertDontSee('"total_akhir"')
            ->assertDontSee('"akun_tidak_ditemukan"');

        // Filter berdasarkan modul, aksi, user, referensi, dan tanggal
        $this->actingAs($owner)
            ->get(route('owner.activity-logs.index', [
                'modul' => 'penjualan',
                'aksi' => 'TRANSAKSI_BUAT',
                'id_user' => (string) $kasir->id_user,
                'referensi' => 'INV-20261212-0001',
                'dari' => now()->toDateString(),
                'sampai' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('INV-20261212-0001')
            ->assertDontSee('tamu_salah');

        // Filter user anonim (LOGIN_GAGAL tanpa user)
        $this->actingAs($owner)
            ->get(route('owner.activity-logs.index', ['id_user' => 'anonim']))
            ->assertOk()
            ->assertSee('tamu_salah')
            ->assertDontSee('INV-20261212-0001');
    }

    public function test_tidak_ada_route_atau_method_untuk_mengubah_atau_menghapus_activity_logs(): void
    {
        $activityRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(static fn ($route): bool => str_contains($route->uri(), 'activity-logs'))
            ->values();

        $this->assertCount(1, $activityRoutes);
        $this->assertSame(['GET', 'HEAD'], $activityRoutes->first()->methods());
        $this->assertSame('owner.activity-logs.index', $activityRoutes->first()->getName());

        $controllerMethods = get_class_methods(ActivityLogController::class);
        foreach (['create', 'store', 'edit', 'update', 'destroy'] as $forbiddenMethod) {
            $this->assertNotContains($forbiddenMethod, $controllerMethods);
        }

        $owner = User::factory()->owner()->create();
        $log = ActivityLog::factory()->create();

        $this->actingAs($owner)->post('/owner/activity-logs', [])->assertStatus(405);
        $this->actingAs($owner)->put('/owner/activity-logs/'.$log->id_log, [])->assertNotFound();
        $this->actingAs($owner)->patch('/owner/activity-logs/'.$log->id_log, [])->assertNotFound();
        $this->actingAs($owner)->delete('/owner/activity-logs/'.$log->id_log)->assertNotFound();
    }
}
