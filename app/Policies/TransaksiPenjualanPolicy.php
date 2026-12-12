<?php

namespace App\Policies;

use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Models\TransaksiPenjualan;
use App\Models\User;

class TransaksiPenjualanPolicy
{
    /**
     * A-03: Owner dan Kasir boleh membaca seluruh riwayat transaksi.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() || $user->isKasir();
    }

    /**
     * A-03: Kasir melihat seluruh faktur (lintas shift), bukan hanya miliknya.
     */
    public function view(User $user, TransaksiPenjualan $transaksi): bool
    {
        return $user->isOwner() || $user->isKasir();
    }

    /**
     * A-01: hanya Kasir yang boleh membuat transaksi penjualan POS.
     */
    public function create(User $user): bool
    {
        return $user->isKasir();
    }

    /**
     * Mutasi transaksi dilakukan lewat alur domain (status barang, pelunasan,
     * pembatalan), bukan update bebas pada baris faktur.
     */
    public function update(User $user, TransaksiPenjualan $transaksi): bool
    {
        return false;
    }

    public function delete(User $user, TransaksiPenjualan $transaksi): bool
    {
        return false;
    }

    /**
     * FR-HIS-02: Kasir mengubah status barang hanya pada faktur Selesai.
     */
    public function updateStatusBarang(User $user, TransaksiPenjualan $transaksi): bool
    {
        return $user->isKasir()
            && $transaksi->status_transaksi === StatusTransaksi::Selesai;
    }

    /**
     * FR-HIS-03: pelunasan DP hanya pada faktur Selesai dan Belum Lunas.
     */
    public function lunasi(User $user, TransaksiPenjualan $transaksi): bool
    {
        return $user->isKasir()
            && $transaksi->status_transaksi === StatusTransaksi::Selesai
            && $transaksi->status_pembayaran === StatusPembayaran::BelumLunas
            && bccomp((string) $transaksi->sisa_piutang, '0', 2) === 1;
    }

    /**
     * FR-RET-01: pembatalan/retur satu faktur penuh hanya oleh Owner dan
     * hanya untuk faktur yang masih Selesai.
     */
    public function batalkan(User $user, TransaksiPenjualan $transaksi): bool
    {
        return $user->isOwner()
            && $transaksi->status_transaksi === StatusTransaksi::Selesai;
    }
}
