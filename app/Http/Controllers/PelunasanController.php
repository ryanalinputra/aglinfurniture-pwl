<?php

namespace App\Http\Controllers;

use App\Exceptions\PembayaranTidakValidException;
use App\Exceptions\TransaksiSudahDibatalkanException;
use App\Http\Requests\PelunasanRequest;
use App\Models\TransaksiPenjualan;
use App\Services\Penjualan\PenjualanService;
use App\Support\Money;
use App\Support\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

class PelunasanController extends Controller
{
    public function __construct(
        private readonly PenjualanService $penjualanService,
    ) {}

    public function store(PelunasanRequest $request, TransaksiPenjualan $transaksi): JsonResponse|RedirectResponse
    {
        try {
            $updated = $this->penjualanService->prosesPelunasanDP(
                transaksi: $transaksi,
                kasir: $request->user(),
                nominalBayar: QueryFilter::normalizeDecimalString($request->validated('nominal_bayar')),
                ipAddress: $request->ip(),
            );
        } catch (TransaksiSudahDibatalkanException|PembayaranTidakValidException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'errors' => [
                        'nominal_bayar' => [$exception->getMessage()],
                    ],
                ], 422);
            }

            return redirect()->back()->withInput()->withErrors([
                'nominal_bayar' => $exception->getMessage(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id_transaksi' => $updated->id_transaksi,
                'no_faktur' => $updated->no_faktur,
                'nominal_dibayar' => Money::normalize((string) $updated->nominal_dibayar),
                'sisa_piutang' => Money::normalize((string) $updated->sisa_piutang),
                'status_pembayaran' => $updated->status_pembayaran->value,
            ]);
        }

        return redirect()
            ->route('transaksi.show', $updated)
            ->with('success', "Pelunasan untuk faktur {$updated->no_faktur} berhasil dicatat.");
    }
}
