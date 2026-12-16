<?php

namespace App\Services\Penjualan;

use App\Enums\StatusTransaksi;
use App\Enums\TipeItem;
use App\Exceptions\TransaksiSudahDibatalkanException;
use App\Models\Barang;
use App\Models\DetailPenjualan;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Inventori\StokLockService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PembatalanService
{
    public function __construct(
        private readonly StokLockService $stokLockService,
    ) {}

    /**
     * Membatalkan satu faktur penuh oleh Owner (PRD A.4.8, FR-RET-01..03).
     *
     * Mengunci header transaksi lebih dulu, memvalidasi status masih Selesai,
     * mengunci barang urut ID menaik, mengembalikan stok satuan + komponen
     * paket (termasuk item bonus) tanpa mengubah WAC, serta menolkan sisa_piutang.
     */
    public function batalkanTransaksi(
        TransaksiPenjualan $transaksi,
        User $owner,
        string $alasan,
        ?string $ipAddress = null,
    ): TransaksiPenjualan {
        if (! $owner->isOwner()) {
            throw new InvalidArgumentException('Hanya Owner yang berwenang membatalkan transaksi penjualan.');
        }

        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        }

        return DB::transaction(function () use ($transaksi, $owner, $alasanBersih, $ipAddress): TransaksiPenjualan {
            $snapshot = TransaksiPenjualan::query()
                ->with(['detailPenjualan.paket.detailPaket'])
                ->where('id_transaksi', $transaksi->id_transaksi)
                ->firstOrFail();

            $pengembalianAwal = $this->agregasiPengembalianStok($snapshot);
            $barangMap = $pengembalianAwal !== []
                ? $this->stokLockService->kunciBarang(array_keys($pengembalianAwal))
                : collect();

            /** @var TransaksiPenjualan $locked */
            $locked = TransaksiPenjualan::query()
                ->with(['detailPenjualan.paket.detailPaket'])
                ->where('id_transaksi', $transaksi->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isDibatalkan()) {
                throw TransaksiSudahDibatalkanException::untukNomorFaktur($locked->no_faktur);
            }

            $pengembalian = $this->agregasiPengembalianStok($locked);

            foreach ($pengembalian as $idBarang => $qty) {
                /** @var Barang $barang */
                $barang = $barangMap->get($idBarang)
                    ?? Barang::query()->whereKey($idBarang)->lockForUpdate()->firstOrFail();
                $barang->stok += $qty;
                $barang->save();
            }

            $sisaPiutangSebelumnya = Money::normalize((string) $locked->sisa_piutang);

            $locked->status_transaksi = StatusTransaksi::Dibatalkan;
            $locked->sisa_piutang = '0.00';
            $locked->save();

            ActivityLogService::catat(
                aksi: 'TRANSAKSI_BATAL',
                modul: 'penjualan',
                referensiId: $locked->no_faktur,
                data: [
                    'id_transaksi' => $locked->id_transaksi,
                    'alasan' => $alasanBersih,
                    'total_akhir' => Money::normalize((string) $locked->total_akhir),
                    'sisa_piutang_dinolkan' => $sisaPiutangSebelumnya,
                    'stok_dikembalikan' => $pengembalian,
                ],
                userId: $owner->id_user,
                ipAddress: $ipAddress,
            );

            return $locked->fresh(['detailPenjualan', 'pelanggan', 'user']);
        }, 3);
    }

    /**
     * @return array<int, int> [id_barang => qty]
     */
    private function agregasiPengembalianStok(TransaksiPenjualan $transaksi): array
    {
        $pengembalian = [];

        /** @var DetailPenjualan $detail */
        foreach ($transaksi->detailPenjualan as $detail) {
            if ($detail->tipe_item === TipeItem::Satuan) {
                $idBarang = (int) $detail->id_barang;
                $pengembalian[$idBarang] = ($pengembalian[$idBarang] ?? 0) + (int) $detail->jumlah;

                continue;
            }

            $paket = $detail->paket;
            if ($paket === null) {
                continue;
            }

            foreach ($paket->detailPaket as $komponen) {
                $idBarang = (int) $komponen->id_barang;
                $qty = (int) $detail->jumlah * (int) $komponen->jumlah_item;
                $pengembalian[$idBarang] = ($pengembalian[$idBarang] ?? 0) + $qty;
            }
        }

        ksort($pengembalian);

        return $pengembalian;
    }
}
