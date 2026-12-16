<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Laporan\LaporanExportService;
use App\Services\Laporan\LaporanService;
use App\Support\QueryFilter;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService,
        private readonly LaporanExportService $exportService,
    ) {}

    public function index(Request $request): View
    {
        $dari = QueryFilter::validDate($request, 'dari', now()->startOfMonth()->toDateString()) ?? now()->startOfMonth()->toDateString();
        $sampai = QueryFilter::validDate($request, 'sampai', now()->toDateString()) ?? now()->toDateString();

        $rekap = $this->laporanService->rekapPeriode($dari, $sampai);
        $faktur = $this->laporanService->rincianFaktur($dari, $sampai);

        return view('owner.laporan.index', [
            'rekap' => $rekap,
            'faktur' => $faktur,
            'dari' => $dari,
            'sampai' => $sampai,
            'maxPdfRows' => LaporanExportService::MAX_PDF_ROWS,
        ]);
    }

    public function piutang(): View
    {
        return view('owner.laporan.piutang', [
            'ringkasan' => $this->laporanService->ringkasanPiutang(),
            'piutang' => $this->laporanService->daftarPiutangPerPelanggan(),
        ]);
    }

    public function ekspor(Request $request): Response|BinaryFileResponse|RedirectResponse
    {
        $formatRaw = strtolower(QueryFilter::scalarString($request, 'format', 'pdf'));
        $format = in_array($formatRaw, ['pdf', 'xlsx'], true) ? $formatRaw : 'pdf';

        $jenisRaw = strtolower(QueryFilter::scalarString($request, 'jenis', 'rekap'));
        $jenis = in_array($jenisRaw, ['rekap', 'piutang'], true) ? $jenisRaw : 'rekap';

        $dari = QueryFilter::validDate($request, 'dari');
        $sampai = QueryFilter::validDate($request, 'sampai');

        if ($format === 'pdf' && $jenis === 'piutang') {
            return redirect()
                ->route('owner.laporan.piutang')
                ->withErrors(['ekspor' => 'Ekspor laporan piutang hanya tersedia dalam format Excel (.xlsx).']);
        }

        if ($format === 'xlsx') {
            return $this->exportService->eksporExcel(
                owner: $request->user(),
                jenis: $jenis,
                dari: $dari,
                sampai: $sampai,
                ipAddress: $request->ip(),
            );
        }

        try {
            $pdf = $this->exportService->eksporPdf(
                owner: $request->user(),
                dari: $dari,
                sampai: $sampai,
                ipAddress: $request->ip(),
            );
        } catch (DomainException $exception) {
            return redirect()
                ->route('owner.laporan.index', ['dari' => $dari, 'sampai' => $sampai])
                ->withErrors(['ekspor' => $exception->getMessage()]);
        }

        return $pdf->download('laporan-penjualan-'.now()->format('Ymd-His').'.pdf');
    }
}
