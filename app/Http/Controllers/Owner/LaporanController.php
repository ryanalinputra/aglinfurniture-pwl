<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Laporan\LaporanExportService;
use App\Services\Laporan\LaporanService;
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
        $dari = trim((string) $request->query('dari', now()->startOfMonth()->toDateString()));
        $sampai = trim((string) $request->query('sampai', now()->toDateString()));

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
        $format = strtolower(trim((string) $request->query('format', 'pdf')));
        $jenis = strtolower(trim((string) $request->query('jenis', 'rekap')));
        $dari = $request->query('dari') !== null ? trim((string) $request->query('dari')) : null;
        $sampai = $request->query('sampai') !== null ? trim((string) $request->query('sampai')) : null;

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
