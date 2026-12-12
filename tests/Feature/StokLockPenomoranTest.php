<?php

namespace Tests\Feature;

use App\Enums\TipeItem;
use App\Exceptions\StokTidakCukupException;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\DetailPaket;
use App\Models\PaketBundling;
use App\Services\Inventori\PenomoranService;
use App\Services\Inventori\StokLockService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class StokLockPenomoranTest extends TestCase
{
    use RefreshDatabase;

    public function test_stok_lock_service_mengunci_urut_id_barang_dan_memvalidasi_kebutuhan_agregat(): void
    {
        $barang1 = Barang::factory()->create(['nama_barang' => 'Kursi Minimalis', 'stok' => 4]);
        $barang2 = Barang::factory()->create(['nama_barang' => 'Meja Tamu Jati', 'stok' => 10]);

        $paket = PaketBundling::factory()->create(['nama_paket' => 'Paket Ruang Tamu A']);
        DetailPaket::factory()->create([
            'id_paket' => $paket->id_paket,
            'id_barang' => $barang1->id_barang,
            'jumlah_item' => 2,
        ]);
        DetailPaket::factory()->create([
            'id_paket' => $paket->id_paket,
            'id_barang' => $barang2->id_barang,
            'jumlah_item' => 1,
        ]);

        $service = app(StokLockService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        // Kasus cukup: barang1 butuh 2 (satuan) + 2 (1 paket) = 4; barang2 butuh 1
        $locked = DB::transaction(fn () => $service->kunciDanValidasiDariItems([
            ['tipe_item' => TipeItem::Satuan->value, 'id_barang' => $barang1->id_barang, 'jumlah' => 2],
            ['tipe_item' => TipeItem::Paket->value, 'id_paket' => $paket->id_paket, 'jumlah' => 1],
        ]));

        $queries = array_column(DB::getQueryLog(), 'query');
        DB::disableQueryLog();

        $this->assertCount(2, $locked);
        $lockQuery = collect($queries)->first(
            static fn (string $sql): bool => str_contains($sql, 'from `barang`') && str_contains($sql, 'for update')
        );
        $this->assertNotNull($lockQuery, 'Harus menjalankan SELECT ... FOR UPDATE pada tabel barang.');
        $this->assertStringContainsString('order by `id_barang` asc', strtolower($lockQuery));

        // Kasus kurang: barang1 butuh 3 (satuan) + 2 (1 paket) = 5 > stok 4
        try {
            DB::transaction(fn () => $service->kunciDanValidasiDariItems([
                ['tipe_item' => TipeItem::Satuan->value, 'id_barang' => $barang1->id_barang, 'jumlah' => 3],
                ['tipe_item' => TipeItem::Paket->value, 'id_paket' => $paket->id_paket, 'jumlah' => 1],
            ]));
            $this->fail('Seharusnya melempar StokTidakCukupException.');
        } catch (StokTidakCukupException $e) {
            $this->assertSame($barang1->id_barang, $e->idBarang);
            $this->assertSame('Kursi Minimalis', $e->namaBarang);
            $this->assertSame(4, $e->stokTersedia);
            $this->assertSame(5, $e->kebutuhan);
            $this->assertSame(['Paket Ruang Tamu A'], $e->namaPaket);
            $this->assertStringContainsString('Kursi Minimalis', $e->getMessage());
            $this->assertStringContainsString('tersedia 4', $e->getMessage());
            $this->assertStringContainsString('dibutuhkan 5', $e->getMessage());
            $this->assertStringContainsString('Paket Ruang Tamu A', $e->getMessage());
        }
    }

    public function test_penomoran_service_menghasilkan_kode_keluar_dan_faktur_berurutan_reset_harian(): void
    {
        $service = app(PenomoranService::class);
        $tanggalA = CarbonImmutable::create(2026, 12, 12);
        $tanggalB = CarbonImmutable::create(2026, 12, 13);

        $this->assertSame('OUT-20261212-0001', $service->kodeKeluar($tanggalA));

        BarangKeluar::factory()->create([
            'kode_keluar' => 'OUT-20261212-0001',
            'tanggal_keluar' => $tanggalA->toDateString(),
        ]);
        BarangKeluar::factory()->create([
            'kode_keluar' => 'OUT-20261212-0009',
            'tanggal_keluar' => $tanggalA->toDateString(),
        ]);

        $this->assertSame('OUT-20261212-0010', $service->kodeKeluar($tanggalA));
        $this->assertSame('OUT-20261213-0001', $service->kodeKeluar($tanggalB));

        // Verifikasi nomorFaktur fallback ketika tabel transaksi_penjualan belum dimigrasikan
        $this->assertSame('INV-20261212-0001', $service->nomorFaktur($tanggalA));
        $this->assertSame('INV-20261213-0001', $service->nomorFaktur($tanggalB));
    }

    public function test_penomoran_service_retry_maksimal_tiga_kali_saat_duplicate_key(): void
    {
        $service = app(PenomoranService::class);
        $attempts = 0;

        $duplicatePdo = new PDOException('Duplicate entry', 23000);
        $duplicatePdo->errorInfo = ['23000', 1062, 'Duplicate entry'];

        $hasil = $service->eksekusiDenganRetry(function () use (&$attempts, $duplicatePdo): string {
            $attempts++;
            if ($attempts < 3) {
                throw new UniqueConstraintViolationException(
                    'mysql',
                    'insert into barang_keluar ...',
                    [],
                    $duplicatePdo,
                );
            }

            return 'OUT-20261212-0003';
        });

        $this->assertSame(3, $attempts);
        $this->assertSame('OUT-20261212-0003', $hasil);

        // Jika tetap gagal pada percobaan ke-3, exception dilempar keluar
        $failAttempts = 0;
        try {
            $service->eksekusiDenganRetry(function () use (&$failAttempts, $duplicatePdo): void {
                $failAttempts++;
                throw new QueryException(
                    'mysql',
                    'insert into barang_keluar ...',
                    [],
                    $duplicatePdo,
                );
            });
            $this->fail('Seharusnya melempar QueryException setelah 3x percobaan.');
        } catch (QueryException) {
            $this->assertSame(3, $failAttempts);
        }
    }
}
