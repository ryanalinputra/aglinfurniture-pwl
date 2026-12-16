<?php

namespace Tests\Feature;

use App\Enums\AlasanKeluar;
use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class InventoryAuditFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrasi_inventori_dan_activity_logs_terbentuk_sesuai_prd(): void
    {
        foreach (['barang_masuk', 'detail_barang_masuk', 'barang_keluar', 'activity_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} harus tersedia.");
        }

        $this->assertTrue(Schema::hasColumns('barang_masuk', [
            'id_masuk',
            'id_user',
            'id_supplier',
            'no_nota_beli',
            'tanggal_masuk',
            'jatuh_tempo',
            'total_beli',
            'nominal_dibayar',
            'sisa_hutang',
            'metode_bayar',
            'status_bayar',
            'keterangan',
        ]));

        $this->assertTrue(Schema::hasColumns('detail_barang_masuk', [
            'id_detail_masuk',
            'id_masuk',
            'id_barang',
            'jumlah_masuk',
            'harga_beli_satuan',
            'subtotal_beli',
        ]));

        $this->assertTrue(Schema::hasColumns('barang_keluar', [
            'id_keluar',
            'id_user',
            'id_barang',
            'kode_keluar',
            'tanggal_keluar',
            'jumlah_keluar',
            'alasan_keluar',
            'keterangan',
        ]));

        $this->assertTrue(Schema::hasColumns('activity_logs', [
            'id_log',
            'id_user',
            'aksi',
            'modul',
            'referensi_id',
            'deskripsi',
            'ip_address',
            'created_at',
        ]));

        $this->assertFalse(Schema::hasColumn('activity_logs', 'updated_at'));
        $this->assertNull(ActivityLog::UPDATED_AT);
    }

    public function test_check_constraint_barang_masuk_menolak_pembayaran_tidak_konsisten(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('barang_masuk')->insert([
            'id_user' => $user->id_user,
            'id_supplier' => $supplier->id_supplier,
            'no_nota_beli' => 'NB-ERR-001',
            'tanggal_masuk' => now()->toDateString(),
            'total_beli' => 100000.00,
            'nominal_dibayar' => 40000.00,
            'sisa_hutang' => 50000.00,
            'metode_bayar' => MetodeBayar::Tempo->value,
            'status_bayar' => StatusPembayaran::BelumLunas->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_check_constraint_detail_masuk_dan_barang_keluar_menolak_jumlah_nol(): void
    {
        $barangMasuk = BarangMasuk::factory()->create();
        $barang = Barang::factory()->create();

        try {
            DB::table('detail_barang_masuk')->insert([
                'id_masuk' => $barangMasuk->id_masuk,
                'id_barang' => $barang->id_barang,
                'jumlah_masuk' => 0,
                'harga_beli_satuan' => 50000.00,
                'subtotal_beli' => 0.00,
            ]);
            $this->fail('detail_barang_masuk seharusnya menolak jumlah_masuk = 0.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('chk_detail_masuk_jumlah', $e->getMessage());
        }

        $this->expectException(QueryException::class);

        DB::table('barang_keluar')->insert([
            'id_user' => $barangMasuk->id_user,
            'id_barang' => $barang->id_barang,
            'kode_keluar' => 'OUT-ERR-001',
            'tanggal_keluar' => now()->toDateString(),
            'jumlah_keluar' => 0,
            'alasan_keluar' => AlasanKeluar::Rusak->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_factory_dan_relasi_model_inventori_berjalan_benar(): void
    {
        $barangMasuk = BarangMasuk::factory()->tempo()->create();
        $detail = DetailBarangMasuk::factory()->create([
            'id_masuk' => $barangMasuk->id_masuk,
        ]);
        $barangKeluar = BarangKeluar::factory()->create();
        $logTanpaUser = ActivityLog::factory()->tanpaUser()->create();

        $this->assertSame($barangMasuk->id_masuk, $detail->barangMasuk->id_masuk);
        $this->assertSame(1, $barangMasuk->detailBarangMasuk()->count());
        $this->assertNotNull($barangKeluar->barang);
        $this->assertNotNull($barangKeluar->user);
        $this->assertNull($logTanpaUser->id_user);
    }

    public function test_activity_log_bersifat_append_only_menolak_update_save_dan_delete(): void
    {
        $log = ActivityLog::factory()->create([
            'aksi' => 'BARANG_BUAT',
            'modul' => 'master',
        ]);

        try {
            $log->update(['aksi' => 'DIUBAH']);
            $this->fail('ActivityLog::update() harus ditolak.');
        } catch (LogicException) {
            // Diharapkan
        }

        try {
            $log->aksi = 'DIUBAH';
            $log->save();
            $this->fail('ActivityLog::save() pada baris existing harus ditolak.');
        } catch (LogicException) {
            // Diharapkan
        }

        try {
            $log->delete();
            $this->fail('ActivityLog::delete() harus ditolak.');
        } catch (LogicException) {
            // Diharapkan
        }

        try {
            ActivityLog::destroy($log->id_log);
            $this->fail('ActivityLog::destroy() harus ditolak.');
        } catch (LogicException) {
            // Diharapkan
        }

        $fresh = ActivityLog::query()->findOrFail($log->id_log);
        $this->assertSame('BARANG_BUAT', $fresh->aksi);
    }

    public function test_activity_log_service_catat_mendukung_user_nullable_sanitasi_dan_transaksi_pemanggil(): void
    {
        // 1. User nullable (contoh LOGIN_GAGAL sesuai A-05) dan sanitasi field sensitif
        $logAnonim = ActivityLogService::catat(
            'LOGIN_GAGAL',
            'auth',
            'user_tidak_ada',
            [
                'username' => 'user_tidak_ada',
                'password' => 'rahasia',
                'token' => 'secret-token',
            ],
            ipAddress: '10.10.0.5'
        );

        $this->assertNull($logAnonim->id_user);
        $this->assertSame('LOGIN_GAGAL', $logAnonim->aksi);
        $this->assertSame('auth', $logAnonim->modul);
        $this->assertSame('user_tidak_ada', $logAnonim->referensi_id);
        $this->assertSame('10.10.0.5', $logAnonim->ip_address);
        $this->assertSame(['username' => 'user_tidak_ada'], $logAnonim->deskripsi);

        // 2. Mengikuti user yang login + rollback saat transaksi pemanggil gagal
        $user = User::factory()->owner()->create();
        $this->actingAs($user);

        try {
            DB::transaction(function (): void {
                ActivityLogService::catat('BARANG_MASUK', 'inventori', 'NB-ROLLBACK-1', ['total' => '500000.00']);

                throw new RuntimeException('Simulasi kegagalan di tengah transaksi.');
            });
            $this->fail('Transaksi seharusnya melempar exception.');
        } catch (RuntimeException) {
            // Diharapkan
        }

        $this->assertDatabaseMissing('activity_logs', [
            'referensi_id' => 'NB-ROLLBACK-1',
        ]);

        // 3. Commit sukses mencatat id_user aktif
        DB::transaction(function (): void {
            ActivityLogService::catat('BARANG_MASUK', 'inventori', 'NB-SUKSES-1', ['total' => '750000.00']);
        });

        $this->assertDatabaseHas('activity_logs', [
            'id_user' => $user->id_user,
            'aksi' => 'BARANG_MASUK',
            'modul' => 'inventori',
            'referensi_id' => 'NB-SUKSES-1',
        ]);
    }
}
