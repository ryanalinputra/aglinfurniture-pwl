<?php

namespace App\Exports;

use App\Services\Laporan\LaporanService;
use App\Support\Money;
use App\Support\SpreadsheetSanitizer;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements WithMapping<object>
 */
class PiutangExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection(): Collection
    {
        return app(LaporanService::class)->daftarPiutangPerPelanggan();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nama Pelanggan',
            'No. HP',
            'Jumlah Faktur',
            'Total Tagihan',
            'Total Dibayar',
            'Sisa Piutang',
        ];
    }

    /**
     * @param  object  $row
     * @return list<string|int|float>
     */
    public function map($row): array
    {
        return [
            SpreadsheetSanitizer::escapeFormula((string) $row->nama_pelanggan),
            SpreadsheetSanitizer::escapeFormula((string) $row->no_hp),
            (int) $row->jumlah_faktur,
            (float) Money::normalize((string) $row->total_tagihan),
            (float) Money::normalize((string) $row->total_dibayar),
            (float) Money::normalize((string) $row->total_sisa_piutang),
        ];
    }
}
