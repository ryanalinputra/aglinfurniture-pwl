<?php

namespace App\Http\Controllers\Owner;

use App\Exceptions\TransaksiSudahDibatalkanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\BatalkanTransaksiRequest;
use App\Models\TransaksiPenjualan;
use App\Services\Penjualan\PembatalanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

class PembatalanController extends Controller
{
    public function __construct(
        private readonly PembatalanService $pembatalanService,
    ) {}

    public function store(BatalkanTransaksiRequest $request, TransaksiPenjualan $transaksi): JsonResponse|RedirectResponse
    {
        try {
            $dibatalkan = $this->pembatalanService->batalkanTransaksi(
                transaksi: $transaksi,
                owner: $request->user(),
                alasan: $request->validated('alasan'),
                ipAddress: $request->ip(),
            );
        } catch (TransaksiSudahDibatalkanException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'errors' => [
                        'alasan' => [$exception->getMessage()],
                    ],
                ], 422);
            }

            return redirect()->back()->withInput()->withErrors([
                'alasan' => $exception->getMessage(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id_transaksi' => $dibatalkan->id_transaksi,
                'no_faktur' => $dibatalkan->no_faktur,
                'status_transaksi' => $dibatalkan->status_transaksi->value,
                'sisa_piutang' => (string) $dibatalkan->sisa_piutang,
            ]);
        }

        return redirect()
            ->route('transaksi.show', $dibatalkan)
            ->with('success', "Faktur {$dibatalkan->no_faktur} berhasil dibatalkan dan stok telah dikembalikan.");
    }
}
