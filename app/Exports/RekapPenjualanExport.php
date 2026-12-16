<?php

namespace App\Exports;

use App\Models\TransaksiPenjualan;
use App\Services\Laporan\LaporanService;
use App\Support\Money;
use App\Support\SpreadsheetSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements WithMapping<TransaksiPenjualan>
 */
class RekapPenjualanExport implements FromQuery, WithCustomChunkSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?string $dari = null,
        private readonly ?string $sampai = null,
    ) {}

    public function query(): Builder
    {
        return app(LaporanService::class)->queryRincianFaktur($this->dari, $this->sampai);
    }

    public function chunkSize(): int
    {
        return 500;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'No. Faktur',
            'Tanggal',
            'Pelanggan',
            'Kasir',
            'Jenis Pembayaran',
            'Status Pembayaran',
            'Total Harga Awal',
            'Diskon Nego',
            'Total Akhir',
            'Total Modal',
            'Laba Kotor',
            'Penanda Rugi',
            'Nominal Dibayar',
            'Sisa Piutang',
        ];
    }

    /**
     * @param  TransaksiPenjualan  $row
     * @return list<string|float>
     */
    public function map($row): array
    {
        $totalAkhir = Money::normalize((string) $row->total_akhir);
        $totalModal = Money::normalize((string) $row->total_modal);
        $labaKotor = Money::sub($totalAkhir, $totalModal);
        $isRugi = Money::compare($labaKotor, '0.00') < 0;

        return [
            SpreadsheetSanitizer::escapeFormula((string) $row->no_faktur),
            $row->tanggal_transaksi?->translatedFormat('d M Y, H:i') ?? '',
            SpreadsheetSanitizer::escapeFormula($row->pelanggan?->nama_pelanggan ?? 'Umum'),
            SpreadsheetSanitizer::escapeFormula($row->user?->nama_lengkap ?? '-'),
            $row->jenis_pembayaran->value,
            $row->status_pembayaran->value,
            (float) Money::normalize((string) $row->total_harga_awal),
            (float) Money::normalize((string) $row->total_diskon_nego),
            (float) $totalAkhir,
            (float) $totalModal,
            (float) $labaKotor,
            $isRugi ? 'Rugi (Di Bawah Modal)' : 'Normal',
            (float) Money::normalize((string) $row->nominal_dibayar),
            (float) Money::normalize((string) $row->sisa_piutang),
        ];
    }
}
