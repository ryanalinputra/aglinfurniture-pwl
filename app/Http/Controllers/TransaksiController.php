<?php

namespace App\Http\Controllers;

use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Exceptions\TransaksiSudahDibatalkanException;
use App\Http\Requests\UpdateStatusBarangRequest;
use App\Models\ActivityLog;
use App\Models\TransaksiPenjualan;
use App\Services\Penjualan\PenjualanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class TransaksiController extends Controller
{
    public function __construct(
        private readonly PenjualanService $penjualanService,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $statusPembayaran = trim((string) $request->query('status_pembayaran', ''));
        $statusTransaksi = trim((string) $request->query('status_transaksi', ''));
        $statusBarang = trim((string) $request->query('status_barang', ''));
        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));

        $transaksi = TransaksiPenjualan::query()
            ->with(['user:id_user,nama_lengkap', 'pelanggan:id_pelanggan,nama_pelanggan,no_hp'])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('no_faktur', 'like', "%{$q}%")
                        ->orWhereHas('pelanggan', function ($pel) use ($q): void {
                            $pel->where('nama_pelanggan', 'like', "%{$q}%")
                                ->orWhere('no_hp', 'like', "%{$q}%");
                        });
                });
            })
            ->when($statusPembayaran !== '', fn ($query) => $query->where('status_pembayaran', $statusPembayaran))
            ->when($statusTransaksi !== '', fn ($query) => $query->where('status_transaksi', $statusTransaksi))
            ->when($statusBarang !== '', fn ($query) => $query->where('status_barang', $statusBarang))
            ->when($dari !== '', fn ($query) => $query->whereDate('tanggal_transaksi', '>=', $dari))
            ->when($sampai !== '', fn ($query) => $query->whereDate('tanggal_transaksi', '<=', $sampai))
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id_transaksi')
            ->paginate(15)
            ->withQueryString();

        return view('transaksi.index', [
            'transaksi' => $transaksi,
            'isOwner' => (bool) $request->user()?->isOwner(),
            'statusPembayaranList' => StatusPembayaran::cases(),
            'statusTransaksiList' => StatusTransaksi::cases(),
            'statusBarangList' => StatusBarang::opsiUi(),
            'filter' => [
                'q' => $q,
                'status_pembayaran' => $statusPembayaran,
                'status_transaksi' => $statusTransaksi,
                'status_barang' => $statusBarang,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
        ]);
    }

    public function show(Request $request, TransaksiPenjualan $transaksi): View
    {
        $transaksi->load([
            'user:id_user,nama_lengkap',
            'pelanggan',
            'detailPenjualan.barang.kategori',
            'detailPenjualan.paket.detailPaket.barang',
        ]);

        $riwayatPelunasan = ActivityLog::query()
            ->with('user:id_user,nama_lengkap')
            ->where('modul', 'penjualan')
            ->where('referensi_id', $transaksi->no_faktur)
            ->where('aksi', 'PELUNASAN_DP')
            ->orderBy('created_at')
            ->get();

        $statusBarangList = StatusBarang::opsiUi();

        if ($transaksi->status_barang === StatusBarang::Dikirim) {
            $statusBarangList[] = StatusBarang::Dikirim;
        }

        return view('transaksi.show', [
            'transaksi' => $transaksi,
            'isOwner' => (bool) $request->user()?->isOwner(),
            'statusBarangList' => $statusBarangList,
            'riwayatPelunasan' => $riwayatPelunasan,
        ]);
    }

    public function updateStatusBarang(
        UpdateStatusBarangRequest $request,
        TransaksiPenjualan $transaksi,
    ): JsonResponse|RedirectResponse {
        try {
            $updated = $this->penjualanService->updateStatusBarang(
                transaksi: $transaksi,
                kasir: $request->user(),
                statusBaru: $request->validated('status_barang'),
                ipAddress: $request->ip(),
            );
        } catch (TransaksiSudahDibatalkanException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return redirect()->back()->withErrors([
                'status_barang' => $exception->getMessage(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id_transaksi' => $updated->id_transaksi,
                'status_barang' => $updated->status_barang->value,
            ]);
        }

        return redirect()
            ->route('transaksi.show', $updated)
            ->with('success', "Status barang faktur {$updated->no_faktur} diperbarui menjadi {$updated->status_barang->value}.");
    }
}
