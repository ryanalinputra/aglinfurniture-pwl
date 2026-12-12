<?php

namespace App\Services\Inventori;

use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class PenomoranService
{
    public const MAX_RETRY = 3;

    /**
     * Membangkitkan nomor faktur penjualan unik berformat INV-YYYYMMDD-NNNN.
     */
    public function nomorFaktur(?CarbonInterface $tanggal = null): string
    {
        return $this->generateNomorDokumen(
            prefixKode: 'INV',
            table: 'transaksi_penjualan',
            column: 'no_faktur',
            tanggal: $tanggal,
        );
    }

    /**
     * Membangkitkan kode barang keluar non-jual unik berformat OUT-YYYYMMDD-NNNN.
     */
    public function kodeKeluar(?CarbonInterface $tanggal = null): string
    {
        return $this->generateNomorDokumen(
            prefixKode: 'OUT',
            table: 'barang_keluar',
            column: 'kode_keluar',
            tanggal: $tanggal,
        );
    }

    /**
     * Menjalankan operasi tulis bernomor dokumen dalam transaksi DB dengan retry maks 3x
     * apabila terjadi duplicate-key (benturan nomor) atau deadlock.
     *
     * @template TReturn
     *
     * @param  callable(self): TReturn  $callback
     * @return TReturn
     */
    public function eksekusiDenganRetry(callable $callback, int $maxAttempts = self::MAX_RETRY): mixed
    {
        if ($maxAttempts < 1) {
            throw new InvalidArgumentException('Maksimum percobaan retry penomoran minimal 1.');
        }

        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return DB::transaction(fn () => $callback($this));
            } catch (UniqueConstraintViolationException|QueryException $exception) {
                if (! $this->isRetryableConcurrencyException($exception) || $attempt >= $maxAttempts) {
                    throw $exception;
                }
            }
        }
    }

    private function generateNomorDokumen(
        string $prefixKode,
        string $table,
        string $column,
        ?CarbonInterface $tanggal = null,
    ): string {
        $dateSegment = ($tanggal ?? now())->format('Ymd');
        $prefix = "{$prefixKode}-{$dateSegment}-";

        $lookup = function () use ($table, $column, $prefix): string {
            if (! Schema::hasTable($table)) {
                return $prefix.'0001';
            }

            $lastCode = DB::table($table)
                ->where($column, 'like', $prefix.'%')
                ->orderByRaw("LENGTH({$column}) DESC")
                ->orderByDesc($column)
                ->lockForUpdate()
                ->value($column);

            $nextSequence = 1;
            if (is_string($lastCode) && str_starts_with($lastCode, $prefix)) {
                $suffix = substr($lastCode, strlen($prefix));
                if (ctype_digit($suffix)) {
                    $nextSequence = ((int) $suffix) + 1;
                }
            }

            return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        };

        if (DB::transactionLevel() > 0) {
            return $lookup();
        }

        return DB::transaction($lookup, self::MAX_RETRY);
    }

    private function isRetryableConcurrencyException(QueryException $exception): bool
    {
        if ($exception instanceof UniqueConstraintViolationException) {
            return true;
        }

        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        // 1062 = Duplicate entry, 1213 = Deadlock, 1205 = Lock wait timeout, 40001 = Serialization failure
        return $driverCode === 1062
            || $driverCode === 1213
            || $driverCode === 1205
            || $sqlState === '40001';
    }
}
