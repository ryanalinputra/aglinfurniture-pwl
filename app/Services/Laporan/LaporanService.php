<?php

namespace App\Services\Laporan;

use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Models\TransaksiPenjualan;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanService
{
    /**
     * Agregasi SQL murni rekap periode hanya untuk faktur berstatus Selesai (FR-RPT-01, FR-RPT-03).
     *
     * @return array{
     *     jumlah_faktur: int,
     *     total_harga_awal: string,
     *     total_diskon_nego: string,
     *     total_akhir: string,
     *     total_modal: string,
     *     laba_kotor: string,
     *     nominal_dibayar: string,
     *     sisa_piutang: string,
     *     jumlah_faktur_rugi: int
     * }
     */
    public function rekapPeriode(?string $dari = null, ?string $sampai = null): array
    {
        [$dariAt, $sampaiAt] = $this->parseDateRange($dari, $sampai);

        $row = DB::table('transaksi_penjualan')
            ->where('status_transaksi', StatusTransaksi::Selesai->value)
            ->when($dariAt !== null, fn ($q) => $q->where('tanggal_transaksi', '>=', $dariAt))
            ->when($sampaiAt !== null, fn ($q) => $q->where('tanggal_transaksi', '<=', $sampaiAt))
            ->selectRaw('COUNT(*) as jumlah_faktur')
            ->selectRaw('COALESCE(SUM(total_harga_awal), 0) as total_harga_awal')
            ->selectRaw('COALESCE(SUM(total_diskon_nego), 0) as total_diskon_nego')
            ->selectRaw('COALESCE(SUM(total_akhir), 0) as total_akhir')
            ->selectRaw('COALESCE(SUM(total_modal), 0) as total_modal')
            ->selectRaw('COALESCE(SUM(nominal_dibayar), 0) as nominal_dibayar')
            ->selectRaw('COALESCE(SUM(sisa_piutang), 0) as sisa_piutang')
            ->selectRaw('SUM(CASE WHEN total_akhir < total_modal THEN 1 ELSE 0 END) as jumlah_faktur_rugi')
            ->first();

        $totalAkhir = Money::normalize((string) ($row->total_akhir ?? '0'));
        $totalModal = Money::normalize((string) ($row->total_modal ?? '0'));

        return [
            'jumlah_faktur' => (int) ($row->jumlah_faktur ?? 0),
            'total_harga_awal' => Money::normalize((string) ($row->total_harga_awal ?? '0')),
            'total_diskon_nego' => Money::normalize((string) ($row->total_diskon_nego ?? '0')),
            'total_akhir' => $totalAkhir,
            'total_modal' => $totalModal,
            'laba_kotor' => Money::sub($totalAkhir, $totalModal),
            'nominal_dibayar' => Money::normalize((string) ($row->nominal_dibayar ?? '0')),
            'sisa_piutang' => Money::normalize((string) ($row->sisa_piutang ?? '0')),
            'jumlah_faktur_rugi' => (int) ($row->jumlah_faktur_rugi ?? 0),
        ];
    }

    /**
     * Query dasar rincian faktur Selesai untuk layar maupun ekspor.
     *
     * @return Builder<TransaksiPenjualan>
     */
    public function queryRincianFaktur(?string $dari = null, ?string $sampai = null): Builder
    {
        [$dariAt, $sampaiAt] = $this->parseDateRange($dari, $sampai);

        return TransaksiPenjualan::query()
            ->with(['user:id_user,nama_lengkap', 'pelanggan:id_pelanggan,nama_pelanggan,no_hp'])
            ->where('status_transaksi', StatusTransaksi::Selesai->value)
            ->when($dariAt !== null, fn (Builder $q) => $q->where('tanggal_transaksi', '>=', $dariAt))
            ->when($sampaiAt !== null, fn (Builder $q) => $q->where('tanggal_transaksi', '<=', $sampaiAt))
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id_transaksi');
    }

    public function rincianFaktur(?string $dari = null, ?string $sampai = null, int $perPage = 20): LengthAwarePaginator
    {
        return $this->queryRincianFaktur($dari, $sampai)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function hitungJumlahFaktur(?string $dari = null, ?string $sampai = null): int
    {
        [$dariAt, $sampaiAt] = $this->parseDateRange($dari, $sampai);

        return DB::table('transaksi_penjualan')
            ->where('status_transaksi', StatusTransaksi::Selesai->value)
            ->when($dariAt !== null, fn ($q) => $q->where('tanggal_transaksi', '>=', $dariAt))
            ->when($sampaiAt !== null, fn ($q) => $q->where('tanggal_transaksi', '<=', $sampaiAt))
            ->count();
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function parseDateRange(?string $dari, ?string $sampai): array
    {
        $dariAt = null;
        if ($dari !== null && $dari !== '') {
            $parsed = Carbon::createFromFormat('!Y-m-d', $dari);
            if ($parsed !== false && $parsed->format('Y-m-d') === $dari) {
                $dariAt = $parsed->startOfDay();
            }
        }

        $sampaiAt = null;
        if ($sampai !== null && $sampai !== '') {
            $parsed = Carbon::createFromFormat('!Y-m-d', $sampai);
            if ($parsed !== false && $parsed->format('Y-m-d') === $sampai) {
                $sampaiAt = $parsed->endOfDay();
            }
        }

        return [$dariAt, $sampaiAt];
    }

    /**
     * Daftar piutang berjalan per pelanggan, diurutkan dari sisa terbesar (FR-RPT-02, AC-5.3).
     *
     * @return Collection<int, object>
     */
    public function daftarPiutangPerPelanggan(): Collection
    {
        return DB::table('transaksi_penjualan as tp')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 'tp.id_pelanggan')
            ->where('tp.status_transaksi', StatusTransaksi::Selesai->value)
            ->where('tp.status_pembayaran', StatusPembayaran::BelumLunas->value)
            ->where('tp.sisa_piutang', '>', 0)
            ->groupBy('p.id_pelanggan', 'p.nama_pelanggan', 'p.no_hp')
            ->selectRaw('p.id_pelanggan')
            ->selectRaw('p.nama_pelanggan')
            ->selectRaw('p.no_hp')
            ->selectRaw('COUNT(tp.id_transaksi) as jumlah_faktur')
            ->selectRaw('COALESCE(SUM(tp.total_akhir), 0) as total_tagihan')
            ->selectRaw('COALESCE(SUM(tp.nominal_dibayar), 0) as total_dibayar')
            ->selectRaw('COALESCE(SUM(tp.sisa_piutang), 0) as total_sisa_piutang')
            ->orderByDesc('total_sisa_piutang')
            ->get();
    }

    /**
     * @return array{jumlah_pelanggan: int, jumlah_faktur: int, total_piutang: string}
     */
    public function ringkasanPiutang(): array
    {
        $row = DB::table('transaksi_penjualan')
            ->where('status_transaksi', StatusTransaksi::Selesai->value)
            ->where('status_pembayaran', StatusPembayaran::BelumLunas->value)
            ->where('sisa_piutang', '>', 0)
            ->selectRaw('COUNT(*) as jumlah_faktur')
            ->selectRaw('COUNT(DISTINCT id_pelanggan) as jumlah_pelanggan')
            ->selectRaw('COALESCE(SUM(sisa_piutang), 0) as total_piutang')
            ->first();

        return [
            'jumlah_pelanggan' => (int) ($row->jumlah_pelanggan ?? 0),
            'jumlah_faktur' => (int) ($row->jumlah_faktur ?? 0),
            'total_piutang' => Money::normalize((string) ($row->total_piutang ?? '0')),
        ];
    }
}
