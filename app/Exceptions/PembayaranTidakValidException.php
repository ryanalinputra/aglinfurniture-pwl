<?php

namespace App\Exceptions;

use App\Enums\JenisPembayaran;
use DomainException;

/**
 * Dilempar saat aturan pembayaran Lunas/DP dilanggar (FR-POS-04, A.4.6).
 * Pesan sengaja dalam bahasa Indonesia dan aman ditampilkan ke pengguna.
 */
class PembayaranTidakValidException extends DomainException
{
    public static function dpTanpaPelanggan(): self
    {
        return new self('Pembayaran DP wajib memilih atau menambahkan pelanggan terlebih dahulu.');
    }

    public static function nominalDpTidakValid(string $nominalDibayar, string $totalAkhir): self
    {
        return new self(
            "Nominal DP Rp {$nominalDibayar} tidak valid. "
            ."Nominal harus lebih dari Rp 0,00 dan kurang dari total akhir Rp {$totalAkhir}."
        );
    }

    public static function jenisTidakDikenal(string $jenisPembayaran): self
    {
        return new self(
            "Jenis pembayaran '{$jenisPembayaran}' tidak dikenal. "
            .'Gunakan '.JenisPembayaran::Lunas->value.' atau '.JenisPembayaran::DP->value.'.'
        );
    }
}
