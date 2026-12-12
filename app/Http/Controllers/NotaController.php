<?php

namespace App\Http\Controllers;

use App\Models\TransaksiPenjualan;
use App\Services\Penjualan\NotaService;
use Illuminate\Http\Response;

class NotaController extends Controller
{
    public function __construct(
        private readonly NotaService $notaService,
    ) {}

    public function show(TransaksiPenjualan $transaksi): Response
    {
        $pdf = $this->notaService->buatPdf($transaksi);

        return $pdf->stream("nota-{$transaksi->no_faktur}.pdf");
    }

    public function download(TransaksiPenjualan $transaksi): Response
    {
        $pdf = $this->notaService->buatPdf($transaksi);

        return $pdf->download("nota-{$transaksi->no_faktur}.pdf");
    }
}
