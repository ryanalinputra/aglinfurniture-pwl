<?php

namespace App\Services\Laporan;

use App\Exports\PiutangExport;
use App\Exports\RekapPenjualanExport;
use App\Models\User;
use App\Services\ActivityLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use DomainException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanExportService
{
    public const MAX_PDF_ROWS = 2000;

    public function __construct(
        private readonly LaporanService $laporanService,
    ) {}

    public function eksporPdf(
        User $owner,
        ?string $dari = null,
        ?string $sampai = null,
        ?string $ipAddress = null,
    ): DomPdfInstance {
        $jumlahBaris = $this->laporanService->hitungJumlahFaktur($dari, $sampai);

        if ($jumlahBaris > self::MAX_PDF_ROWS) {
            throw new DomainException(
                "Jumlah baris ({$jumlahBaris}) melebihi batas ekspor PDF maksimal ".self::MAX_PDF_ROWS.' baris. Silakan gunakan ekspor Excel (.xlsx).'
            );
        }

        $rekap = $this->laporanService->rekapPeriode($dari, $sampai);
        $faktur = $this->laporanService->queryRincianFaktur($dari, $sampai)->get();

        ActivityLogService::catat(
            aksi: 'LAPORAN_EKSPOR',
            modul: 'laporan',
            referensiId: 'pdf',
            data: [
                'format' => 'pdf',
                'dari' => $dari,
                'sampai' => $sampai,
                'jumlah_baris' => $jumlahBaris,
            ],
            userId: $owner->id_user,
            ipAddress: $ipAddress,
        );

        return Pdf::loadView('owner.laporan.pdf', [
            'rekap' => $rekap,
            'faktur' => $faktur,
            'dari' => $dari,
            'sampai' => $sampai,
        ])->setPaper('a4', 'portrait');
    }

    public function eksporExcel(
        User $owner,
        string $jenis = 'rekap',
        ?string $dari = null,
        ?string $sampai = null,
        ?string $ipAddress = null,
    ): BinaryFileResponse {
        $isPiutang = $jenis === 'piutang';
        $filename = $isPiutang
            ? 'laporan-piutang-'.now()->format('Ymd-His').'.xlsx'
            : 'laporan-penjualan-'.now()->format('Ymd-His').'.xlsx';

        ActivityLogService::catat(
            aksi: 'LAPORAN_EKSPOR',
            modul: 'laporan',
            referensiId: $isPiutang ? 'xlsx-piutang' : 'xlsx-rekap',
            data: [
                'format' => 'xlsx',
                'jenis' => $jenis,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
            userId: $owner->id_user,
            ipAddress: $ipAddress,
        );

        $export = $isPiutang
            ? new PiutangExport
            : new RekapPenjualanExport($dari, $sampai);

        return Excel::download($export, $filename);
    }
}
