<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class KonkurensiStokTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $driver = DB::connection()->getDriverName();
        $this->assertContains($driver, ['mysql', 'mariadb'], 'KonkurensiStokTest wajib berjalan di MySQL/MariaDB nyata.');

        if (! Schema::hasTable('barang_keluar')) {
            $this->artisan('migrate');
        }
    }

    public function test_ac_3_5_dua_proses_paralel_keluar_enam_dari_stok_sepuluh_hanya_satu_sukses(): void
    {
        $owner = User::factory()->owner()->create();
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sofa Konkurensi AC35',
            'stok' => 10,
            'harga_modal' => '500000.00',
        ]);

        $barrierFile = tempnam(sys_get_temp_dir(), 'aglin_barrier_');
        $scriptFile = tempnam(sys_get_temp_dir(), 'aglin_worker_');

        $workerCode = <<<'PHP'
<?php
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ownerId = (int) $argv[2];
$barangId = (int) $argv[3];
$barrierFile = $argv[4];
$targetStart = (float) $argv[5];

// Tunggu sinyal barrier agar kedua proses masuk transaksi secara bersamaan
while (! file_exists($barrierFile) || microtime(true) < $targetStart) {
    usleep(2000);
}

$owner = App\Models\User::findOrFail($ownerId);
$service = $app->make(App\Services\Inventori\InventoriService::class);

try {
    $keluar = $service->catatBarangKeluarNonJual($owner, [
        'id_barang' => $barangId,
        'tanggal_keluar' => date('Y-m-d'),
        'jumlah_keluar' => 6,
        'alasan_keluar' => App\Enums\AlasanKeluar::Rusak->value,
        'keterangan' => 'Uji konkurensi AC-3.5',
    ]);
    echo json_encode(['status' => 'ok', 'kode' => $keluar->kode_keluar]);
} catch (App\Exceptions\StokTidakCukupException $e) {
    echo json_encode(['status' => 'rejected', 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'class' => $e::class, 'message' => $e->getMessage()]);
}
PHP;

        file_put_contents($scriptFile, $workerCode);
        @unlink($barrierFile);

        $env = $this->workerDatabaseEnv();
        $basePath = base_path();
        $targetStart = sprintf('%.6f', microtime(true) + 0.35);

        $process1 = new Process(
            $this->workerPhpCommand($scriptFile, [$basePath, (string) $owner->id_user, (string) $barang->id_barang, $barrierFile, $targetStart]),
            $basePath,
            $env,
        );
        $process2 = new Process(
            $this->workerPhpCommand($scriptFile, [$basePath, (string) $owner->id_user, (string) $barang->id_barang, $barrierFile, $targetStart]),
            $basePath,
            $env,
        );

        try {
            $process1->start();
            $process2->start();
            file_put_contents($barrierFile, 'go');

            $process1->wait();
            $process2->wait();

            $this->assertTrue($process1->isSuccessful(), 'Proses 1 gagal: '.$process1->getErrorOutput());
            $this->assertTrue($process2->isSuccessful(), 'Proses 2 gagal: '.$process2->getErrorOutput());

            $res1 = json_decode(trim($process1->getOutput()), true);
            $res2 = json_decode(trim($process2->getOutput()), true);

            $statuses = [$res1['status'] ?? null, $res2['status'] ?? null];
            sort($statuses);

            $this->assertSame(['ok', 'rejected'], $statuses, json_encode([$res1, $res2]));

            $barang->refresh();
            $this->assertSame(4, $barang->stok);
            $this->assertGreaterThanOrEqual(0, $barang->stok);

            $jumlahKeluarRow = DB::table('barang_keluar')
                ->where('id_barang', $barang->id_barang)
                ->count();
            $this->assertSame(1, $jumlahKeluarRow);
        } finally {
            @unlink($barrierFile);
            @unlink($scriptFile);

            $kodeKeluar = DB::table('barang_keluar')
                ->where('id_barang', $barang->id_barang)
                ->pluck('kode_keluar')
                ->all();

            if ($kodeKeluar !== []) {
                DB::table('activity_logs')->whereIn('referensi_id', $kodeKeluar)->delete();
            }

            DB::table('barang_keluar')->where('id_barang', $barang->id_barang)->delete();
            DB::table('barang')->where('id_barang', $barang->id_barang)->delete();
            DB::table('kategori')->where('id_kategori', $kategori->id_kategori)->delete();
            DB::table('users')->where('id_user', $owner->id_user)->delete();
        }
    }

    public function test_ac_3_6_dua_proses_paralel_dengan_urutan_barang_berlawanan_bebas_deadlock(): void
    {
        $kategori = Kategori::factory()->create();
        $barangA = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Barang Lock A',
            'stok' => 10,
        ]);
        $barangB = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Barang Lock B',
            'stok' => 10,
        ]);

        $barrierFile = tempnam(sys_get_temp_dir(), 'aglin_lock_barrier_');
        $scriptFile = tempnam(sys_get_temp_dir(), 'aglin_lock_worker_');

        $workerCode = <<<'PHP'
<?php
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$firstId = (int) $argv[2];
$secondId = (int) $argv[3];
$barrierFile = $argv[4];
$targetStart = (float) $argv[5];

while (! file_exists($barrierFile) || microtime(true) < $targetStart) {
    usleep(2000);
}

$lockService = $app->make(App\Services\Inventori\StokLockService::class);

try {
    Illuminate\Support\Facades\DB::transaction(function () use ($lockService, $firstId, $secondId): void {
        $locked = $lockService->kunciDanValidasi([
            $firstId => 3,
            $secondId => 3,
        ]);

        usleep(50000);

        $locked->get($firstId)->kurangiStok(3);
        $locked->get($secondId)->kurangiStok(3);
    }, 3);

    echo json_encode(['status' => 'ok']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
PHP;

        file_put_contents($scriptFile, $workerCode);
        @unlink($barrierFile);

        $env = $this->workerDatabaseEnv();
        $basePath = base_path();
        $targetStart = sprintf('%.6f', microtime(true) + 0.35);

        // Proses 1 kirim [A, B], Proses 2 kirim urutan terbalik [B, A]
        $process1 = new Process(
            $this->workerPhpCommand($scriptFile, [$basePath, (string) $barangA->id_barang, (string) $barangB->id_barang, $barrierFile, $targetStart]),
            $basePath,
            $env,
        );
        $process2 = new Process(
            $this->workerPhpCommand($scriptFile, [$basePath, (string) $barangB->id_barang, (string) $barangA->id_barang, $barrierFile, $targetStart]),
            $basePath,
            $env,
        );

        try {
            $process1->start();
            $process2->start();
            file_put_contents($barrierFile, 'go');

            $process1->wait();
            $process2->wait();

            $res1 = json_decode(trim($process1->getOutput()), true);
            $res2 = json_decode(trim($process2->getOutput()), true);

            $this->assertSame('ok', $res1['status'] ?? null, json_encode($res1));
            $this->assertSame('ok', $res2['status'] ?? null, json_encode($res2));

            $barangA->refresh();
            $barangB->refresh();
            $this->assertSame(4, $barangA->stok);
            $this->assertSame(4, $barangB->stok);
        } finally {
            @unlink($barrierFile);
            @unlink($scriptFile);

            DB::table('barang')->whereIn('id_barang', [$barangA->id_barang, $barangB->id_barang])->delete();
            DB::table('kategori')->where('id_kategori', $kategori->id_kategori)->delete();
        }
    }

    public function test_ac_4_7a_enam_proses_paralel_penjualan_pos_pada_stok_terbatas(): void
    {
        $kasir = User::factory()->kasir()->create();
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sofa POS Konkurensi',
            'stok' => 3,
            'harga_modal' => '200000.00',
            'harga_jual' => '350000.00',
        ]);

        $barrierFile = tempnam(sys_get_temp_dir(), 'aglin_pos_barrier_');
        $scriptFile = tempnam(sys_get_temp_dir(), 'aglin_pos_worker_');

        $workerCode = <<<'PHP'
<?php
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$kasirId = (int) $argv[2];
$barangId = (int) $argv[3];
$barrierFile = $argv[4];
$targetStart = (float) $argv[5];

while (! file_exists($barrierFile) || microtime(true) < $targetStart) {
    usleep(2000);
}

$kasir = App\Models\User::findOrFail($kasirId);
$service = $app->make(App\Services\Penjualan\PenjualanService::class);

try {
    $trx = $service->buatTransaksiPenjualan(
        $kasir,
        ['jenis_pembayaran' => App\Enums\JenisPembayaran::Lunas->value],
        [[
            'tipe_item' => App\Enums\TipeItem::Satuan->value,
            'id_barang' => $barangId,
            'jumlah' => 1,
            'harga_deal' => '350000.00',
            'is_bonus' => false,
        ]],
        '127.0.0.1',
    );
    echo json_encode(['status' => 'ok', 'id_transaksi' => $trx->id_transaksi, 'no_faktur' => $trx->no_faktur]);
} catch (App\Exceptions\StokTidakCukupException $e) {
    echo json_encode(['status' => 'rejected', 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'class' => $e::class, 'message' => $e->getMessage()]);
}
PHP;

        file_put_contents($scriptFile, $workerCode);
        @unlink($barrierFile);

        $env = $this->workerDatabaseEnv();
        $basePath = base_path();
        $targetStart = sprintf('%.6f', microtime(true) + 0.45);
        $totalProses = 6;

        $processes = [];
        for ($i = 0; $i < $totalProses; $i++) {
            $processes[] = new Process(
                $this->workerPhpCommand($scriptFile, [$basePath, (string) $kasir->id_user, (string) $barang->id_barang, $barrierFile, $targetStart]),
                $basePath,
                $env,
            );
        }

        try {
            foreach ($processes as $process) {
                $process->start();
            }
            file_put_contents($barrierFile, 'go');

            $results = [];
            foreach ($processes as $index => $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), "Proses POS {$index} gagal: ".$process->getErrorOutput());
                $results[] = json_decode(trim($process->getOutput()), true);
            }

            $sukses = array_values(array_filter($results, static fn (?array $r): bool => ($r['status'] ?? null) === 'ok'));
            $ditolak = array_values(array_filter($results, static fn (?array $r): bool => ($r['status'] ?? null) === 'rejected'));
            $errorLain = array_values(array_filter($results, static fn (?array $r): bool => ($r['status'] ?? null) === 'error'));

            $this->assertCount(0, $errorLain, 'Tidak boleh ada error tak terduga: '.json_encode($errorLain));
            $this->assertCount(3, $sukses, 'Harus tepat 3 transaksi sukses sesuai stok awal 3: '.json_encode($results));
            $this->assertCount(3, $ditolak, 'Sisa 3 permintaan harus ditolak karena stok habis: '.json_encode($results));

            foreach ($ditolak as $tolak) {
                $this->assertStringContainsString('Sofa POS Konkurensi', (string) ($tolak['message'] ?? ''));
            }

            $barang->refresh();
            $this->assertSame(0, $barang->stok);
            $this->assertGreaterThanOrEqual(0, $barang->stok);

            $transaksiIds = array_column($sukses, 'id_transaksi');
            $this->assertCount(3, DB::table('transaksi_penjualan')->whereIn('id_transaksi', $transaksiIds)->get());
            $this->assertSame(3, (int) DB::table('detail_penjualan')->whereIn('id_transaksi', $transaksiIds)->sum('jumlah'));
        } finally {
            @unlink($barrierFile);
            @unlink($scriptFile);

            $transaksiIds = DB::table('detail_penjualan')
                ->where('id_barang', $barang->id_barang)
                ->pluck('id_transaksi')
                ->all();

            if ($transaksiIds !== []) {
                $noFakturs = DB::table('transaksi_penjualan')
                    ->whereIn('id_transaksi', $transaksiIds)
                    ->pluck('no_faktur')
                    ->all();

                if ($noFakturs !== []) {
                    DB::table('activity_logs')->whereIn('referensi_id', $noFakturs)->delete();
                }

                DB::table('detail_penjualan')->whereIn('id_transaksi', $transaksiIds)->delete();
                DB::table('transaksi_penjualan')->whereIn('id_transaksi', $transaksiIds)->delete();
            }

            DB::table('barang')->where('id_barang', $barang->id_barang)->delete();
            DB::table('kategori')->where('id_kategori', $kategori->id_kategori)->delete();
            DB::table('users')->where('id_user', $kasir->id_user)->delete();
        }
    }

    /**
     * @param  list<string>  $args
     * @return list<string>
     */
    private function workerPhpCommand(string $scriptFile, array $args): array
    {
        $cmd = [PHP_BINARY];

        if (! extension_loaded('bcmath')) {
            $cmd[] = '-d';
            $cmd[] = 'extension=bcmath';
        }

        $cmd[] = $scriptFile;

        return array_merge($cmd, $args);
    }

    /**
     * @return array<string, string>
     */
    private function workerDatabaseEnv(): array
    {
        $conn = config('database.connections.'.config('database.default'));

        return [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => (string) config('database.default'),
            'DB_HOST' => (string) ($conn['host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($conn['port'] ?? '3306'),
            'DB_DATABASE' => (string) ($conn['database'] ?? 'aglin_pos_test'),
            'DB_USERNAME' => (string) ($conn['username'] ?? 'root'),
            'DB_PASSWORD' => (string) ($conn['password'] ?? ''),
        ];
    }
}
