<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use Pdo\Mysql;
use RuntimeException;
use Throwable;

class TiDbSyncCommand extends Command
{
    /**
     * Tabel runtime/antrean yang cukup disalin strukturnya tanpa isi baris lokal.
     *
     * @var list<string>
     */
    private const SCHEMA_ONLY_TABLES = [
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'failed_jobs',
        'job_batches',
    ];

    protected $signature = 'tidb:sync
        {--export=storage/app/private/tidb/aglin_pos_tidb.sql : Path file output SQL dump kompatibel TiDB Cloud}
        {--push : Langsung import hasil dump ke database TiDB Cloud}
        {--host= : Host TiDB Cloud (atau env TIDB_HOST)}
        {--port=4000 : Port TiDB Cloud (atau env TIDB_PORT)}
        {--database= : Nama database TiDB Cloud (atau env TIDB_DATABASE)}
        {--username= : Username TiDB Cloud (atau env TIDB_USERNAME)}
        {--password= : Password TiDB Cloud (atau env TIDB_PASSWORD)}
        {--ca= : Path file CA SSL opsional (atau env TIDB_SSL_CA)}
        {--drop-existing : Sertakan DROP TABLE IF EXISTS sebelum CREATE TABLE}';

    protected $description = 'Ekspor database MySQL lokal menjadi dump SQL kompatibel TiDB Cloud dan opsional langsung push ke TiDB Cloud.';

    public function handle(): int
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->error('Perintah ini hanya mendukung koneksi database lokal MySQL.');

            return self::FAILURE;
        }

        $exportOption = trim((string) $this->option('export'));
        if ($exportOption === '') {
            $this->error('Path file --export tidak boleh kosong.');

            return self::FAILURE;
        }

        $exportPath = $this->resolvePath($exportOption);
        $exportDir = dirname($exportPath);
        if (! is_dir($exportDir) && ! @mkdir($exportDir, 0755, true)) {
            $this->error("Gagal membuat direktori output: {$exportDir}");

            return self::FAILURE;
        }

        $dropExisting = (bool) $this->option('drop-existing');
        $pdo = DB::connection()->getPdo();

        $this->info('Mengekspor skema dan data MySQL lokal ke format kompatibel TiDB Cloud...');
        $exportResult = $this->generateDumpFile($pdo, $exportPath, $dropExisting);

        $this->line(sprintf(
            'Dump tersimpan di %s (%d tabel, %d baris data).',
            $exportPath,
            $exportResult['tables'],
            $exportResult['rows'],
        ));

        if (! (bool) $this->option('push')) {
            $this->newLine();
            $this->info('Untuk langsung mengirim ke TiDB Cloud, jalankan:');
            $this->line('php artisan tidb:sync --push --drop-existing');

            return self::SUCCESS;
        }

        return $this->pushDumpToTiDb($exportPath);
    }

    /**
     * @return array{tables: int, rows: int}
     */
    private function generateDumpFile(PDO $pdo, string $exportPath, bool $dropExisting): array
    {
        $tables = $this->fetchBaseTables($pdo);
        $orderedTables = $this->sortTablesForExport($tables);

        $handle = fopen($exportPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException("Tidak dapat membuka file untuk ditulis: {$exportPath}");
        }

        $totalRows = 0;

        try {
            fwrite($handle, "-- AGLIN Furniture POS - TiDB Cloud Compatible SQL Dump\n");
            fwrite($handle, '-- Generated at: '.now()->toIso8601String()."\n");
            fwrite($handle, "SET NAMES utf8mb4;\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n");
            fwrite($handle, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

            if ($dropExisting) {
                foreach (array_reverse($orderedTables) as $table) {
                    $quotedTable = $this->quoteIdentifier($table);
                    fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
                }
                fwrite($handle, "\n");
            }

            foreach ($orderedTables as $table) {
                $quotedTable = $this->quoteIdentifier($table);
                $createSql = $this->fetchNormalizedCreateTable($pdo, $table);

                fwrite($handle, "-- --------------------------------------------------------\n");
                fwrite($handle, "-- Table: {$table}\n");
                fwrite($handle, "-- --------------------------------------------------------\n");
                fwrite($handle, "{$createSql};\n\n");

                if (in_array($table, self::SCHEMA_ONLY_TABLES, true)) {
                    fwrite($handle, "-- (Baris data tabel runtime '{$table}' dilewati)\n\n");

                    continue;
                }

                $insertableColumns = $this->fetchInsertableColumns($pdo, $table);
                if ($insertableColumns === []) {
                    continue;
                }

                $totalRows += $this->writeTableInserts($pdo, $handle, $quotedTable, $insertableColumns);
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
        } finally {
            fclose($handle);
        }

        return [
            'tables' => count($orderedTables),
            'rows' => $totalRows,
        ];
    }

    /**
     * @return list<string>
     */
    private function fetchBaseTables(PDO $pdo): array
    {
        $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        if ($stmt === false) {
            throw new RuntimeException('Gagal membaca daftar tabel dari database lokal.');
        }

        $tables = [];
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            if (isset($row[0]) && is_string($row[0])) {
                $tables[] = $row[0];
            }
        }

        return $tables;
    }

    /**
     * Pastikan migrations, master data, lalu tabel transaksi terurut rapi.
     *
     * @param  list<string>  $tables
     * @return list<string>
     */
    private function sortTablesForExport(array $tables): array
    {
        $priority = [
            'migrations',
            'users',
            'kategori',
            'supplier',
            'pelanggan',
            'barang',
            'paket_bundling',
            'detail_paket',
            'barang_masuk',
            'detail_barang_masuk',
            'barang_keluar',
            'transaksi_penjualan',
            'detail_penjualan',
            'activity_logs',
        ];

        $rank = array_flip($priority);

        usort($tables, static function (string $a, string $b) use ($rank): int {
            $rankA = $rank[$a] ?? 999;
            $rankB = $rank[$b] ?? 999;

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            return $a <=> $b;
        });

        return $tables;
    }

    private function fetchNormalizedCreateTable(PDO $pdo, string $table): string
    {
        $quotedTable = $this->quoteIdentifier($table);
        $stmt = $pdo->query("SHOW CREATE TABLE {$quotedTable}");
        if ($stmt === false) {
            throw new RuntimeException("Gagal mengambil definisi CREATE TABLE untuk {$table}.");
        }

        $row = $stmt->fetch(PDO::FETCH_NUM);
        if (! is_array($row) || ! isset($row[1]) || ! is_string($row[1])) {
            throw new RuntimeException("Definisi CREATE TABLE tidak ditemukan untuk {$table}.");
        }

        $sql = $row[1];
        $sql = preg_replace('/^CREATE TABLE\s+/i', 'CREATE TABLE IF NOT EXISTS ', $sql) ?? $sql;
        $sql = str_replace(
            ['utf8mb4_0900_ai_ci', 'utf8mb4_0900_as_cs'],
            'utf8mb4_unicode_ci',
            $sql,
        );
        $sql = preg_replace('/\s+DEFINER=`[^`]+`@`[^`]+`/i', '', $sql) ?? $sql;
        $sql = preg_replace('/\/\*!50001\s+CREATE ALGORITHM=.*?\*\//s', '', $sql) ?? $sql;

        return trim($sql);
    }

    /**
     * Kecualikan kolom GENERATED (seperti barang.tipe_barang_key) agar INSERT valid di MySQL & TiDB Cloud.
     *
     * @return list<string>
     */
    private function fetchInsertableColumns(PDO $pdo, string $table): array
    {
        $quotedTable = $this->quoteIdentifier($table);
        $stmt = $pdo->query("SHOW COLUMNS FROM {$quotedTable}");
        if ($stmt === false) {
            throw new RuntimeException("Gagal membaca kolom tabel {$table}.");
        }

        $columns = [];
        while ($col = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $extra = strtoupper((string) ($col['Extra'] ?? ''));
            if (str_contains($extra, 'GENERATED')) {
                continue;
            }

            if (isset($col['Field']) && is_string($col['Field'])) {
                $columns[] = $col['Field'];
            }
        }

        return $columns;
    }

    /**
     * @param  resource  $handle
     * @param  list<string>  $columns
     */
    private function writeTableInserts(PDO $pdo, mixed $handle, string $quotedTable, array $columns): int
    {
        $quotedCols = array_map(fn (string $col): string => $this->quoteIdentifier($col), $columns);
        $selectCols = implode(', ', $quotedCols);
        $stmt = $pdo->query("SELECT {$selectCols} FROM {$quotedTable}");
        if ($stmt === false) {
            throw new RuntimeException("Gagal membaca baris data dari {$quotedTable}.");
        }

        $rowCount = 0;
        $batch = [];
        $batchSize = 100;
        $insertPrefix = "INSERT INTO {$quotedTable} ({$selectCols}) VALUES\n";

        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $values = [];
            foreach ($row as $value) {
                if ($value === null) {
                    $values[] = 'NULL';
                } elseif (is_bool($value)) {
                    $values[] = $value ? '1' : '0';
                } else {
                    $values[] = (string) $pdo->quote((string) $value);
                }
            }

            $batch[] = '('.implode(', ', $values).')';
            $rowCount++;

            if (count($batch) >= $batchSize) {
                fwrite($handle, $insertPrefix.implode(",\n", $batch).";\n");
                $batch = [];
            }
        }

        if ($batch !== []) {
            fwrite($handle, $insertPrefix.implode(",\n", $batch).";\n");
        }

        return $rowCount;
    }

    private function pushDumpToTiDb(string $exportPath): int
    {
        $host = trim((string) ($this->option('host') ?: env('TIDB_HOST', '')));
        if ($host === '') {
            $host = trim((string) $this->ask('Host TiDB Cloud (mis. gateway01.ap-southeast-1.prod.aws.tidbcloud.com)'));
        }

        $port = (int) ($this->option('port') ?: env('TIDB_PORT', 4000));

        $database = trim((string) ($this->option('database') ?: env('TIDB_DATABASE', 'aglin_pos')));
        if ($database === '') {
            $database = trim((string) $this->ask('Nama database di TiDB Cloud', 'aglin_pos'));
        }

        $username = trim((string) ($this->option('username') ?: env('TIDB_USERNAME', '')));
        if ($username === '') {
            $username = trim((string) $this->ask('Username TiDB Cloud (mis. 2abcXYZ.root)'));
        }

        $password = (string) ($this->option('password') ?: env('TIDB_PASSWORD', ''));
        if ($password === '') {
            $password = (string) $this->secret('Password TiDB Cloud');
        }

        if ($host === '' || $database === '' || $username === '') {
            $this->error('Host, nama database, dan username TiDB Cloud wajib diisi.');

            return self::FAILURE;
        }

        $caPath = $this->resolveCaPath($this->option('ca') ? (string) $this->option('ca') : env('TIDB_SSL_CA'));
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            Mysql::ATTR_SSL_VERIFY_SERVER_CERT => true,
        ];

        if ($caPath !== null) {
            $options[Mysql::ATTR_SSL_CA] = $caPath;
        }

        $this->info("Menghubungkan ke TiDB Cloud ({$host}:{$port}) via SSL...");

        try {
            $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);
            $remotePdo = new PDO($dsn, $username, $password, $options);

            $quotedDb = $this->quoteIdentifier($database);
            $remotePdo->exec("CREATE DATABASE IF NOT EXISTS {$quotedDb} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $remotePdo->exec("USE {$quotedDb}");

            $sql = file_get_contents($exportPath);
            if ($sql === false) {
                throw new RuntimeException("Gagal membaca file dump: {$exportPath}");
            }

            $statements = $this->splitSqlStatements($sql);
            $this->info('Mengirim '.count($statements).' statement SQL ke TiDB Cloud...');

            $executed = 0;
            foreach ($statements as $statement) {
                $remotePdo->exec($statement);
                $executed++;
            }

            $this->info("Sinkronisasi ke TiDB Cloud selesai ({$executed} statement berhasil dijalankan di database '{$database}').");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Gagal sinkronisasi ke TiDB Cloud: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Memecah isi file SQL menjadi statement individual sambil menjaga string literal tetap utuh.
     *
     * @return list<string>
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $inSingleQuote = false;
        $inDoubleQuote = false;
        $inBacktick = false;
        $escaped = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if (! $inSingleQuote && ! $inDoubleQuote && ! $inBacktick) {
                // Lewati komentar `-- ...`
                if ($char === '-' && $next === '-') {
                    $newlinePos = strpos($sql, "\n", $i);
                    if ($newlinePos === false) {
                        break;
                    }
                    $i = $newlinePos;

                    continue;
                }
            }

            $buffer .= $char;

            if ($escaped) {
                $escaped = false;

                continue;
            }

            if ($char === '\\' && ($inSingleQuote || $inDoubleQuote)) {
                $escaped = true;

                continue;
            }

            if ($char === "'" && ! $inDoubleQuote && ! $inBacktick) {
                $inSingleQuote = ! $inSingleQuote;
            } elseif ($char === '"' && ! $inSingleQuote && ! $inBacktick) {
                $inDoubleQuote = ! $inDoubleQuote;
            } elseif ($char === '`' && ! $inSingleQuote && ! $inDoubleQuote) {
                $inBacktick = ! $inBacktick;
            } elseif ($char === ';' && ! $inSingleQuote && ! $inDoubleQuote && ! $inBacktick) {
                $trimmed = trim(substr($buffer, 0, -1));
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
            }
        }

        $trailing = trim($buffer);
        if ($trailing !== '') {
            $statements[] = $trailing;
        }

        return $statements;
    }

    private function resolveCaPath(?string $customCa): ?string
    {
        $candidates = array_filter([
            is_string($customCa) ? trim($customCa) : null,
            env('MYSQL_ATTR_SSL_CA') ?: null,
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
            '/etc/ssl/cert.pem',
            ini_get('openssl.cafile') ?: null,
            ini_get('curl.cainfo') ?: null,
            openssl_get_cert_locations()['default_cert_file'] ?? null,
            base_path('database/certs/tidb-ca.pem'),
        ]);

        foreach ($candidates as $path) {
            if (is_string($path) && $path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function resolvePath(string $path): string
    {
        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
}
