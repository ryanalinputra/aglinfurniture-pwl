<?php

namespace App\Http\Controllers\Owner;

use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BarangMasuk;
use App\Services\Inventori\InventoriService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly InventoriService $inventoriService,
    ) {}

    public function __invoke(): View
    {
        $awalBulan = now()->startOfMonth();
        $akhirBulan = now()->endOfMonth();

        $agregatBulanIni = DB::table('transaksi_penjualan')
            ->where('status_transaksi', StatusTransaksi::Selesai->value)
            ->whereBetween('tanggal_transaksi', [$awalBulan, $akhirBulan])
            ->selectRaw('COUNT(*) as jumlah_faktur')
            ->selectRaw('COALESCE(SUM(total_akhir), 0) as total_penjualan')
            ->selectRaw('COALESCE(SUM(total_modal), 0) as total_modal')
            ->first();

        $totalPenjualan = Money::normalize((string) ($agregatBulanIni->total_penjualan ?? '0'));
        $totalModal = Money::normalize((string) ($agregatBulanIni->total_modal ?? '0'));
        $keuntunganKotor = Money::sub($totalPenjualan, $totalModal);

        $tagihanDp = DB::table('transaksi_penjualan')
            ->where('status_transaksi', StatusTransaksi::Selesai->value)
            ->where('status_pembayaran', StatusPembayaran::BelumLunas->value)
            ->where('sisa_piutang', '>', 0)
            ->selectRaw('COUNT(*) as jumlah_faktur')
            ->selectRaw('COALESCE(SUM(sisa_piutang), 0) as total_piutang')
            ->first();

        $stokMenipis = $this->inventoriService->ringkasanStokMenipis(5);
        $ringkasanHutang = $this->inventoriService->ringkasanHutangSupplier();

        $jatuhTempoItems = BarangMasuk::query()
            ->with('supplier')
            ->belumLunas()
            ->orderByRaw('CASE WHEN jatuh_tempo IS NOT NULL AND jatuh_tempo < ? THEN 0 ELSE 1 END ASC', [today()->toDateString()])
            ->orderBy('jatuh_tempo')
            ->limit(5)
            ->get();

        $aktivitasTerbaru = ActivityLog::query()
            ->with('user:id_user,nama_lengkap')
            ->orderByDesc('created_at')
            ->orderByDesc('id_log')
            ->limit(8)
            ->get();

        return view('owner.dashboard', [
            'kpi' => [
                'jumlah_faktur' => (int) ($agregatBulanIni->jumlah_faktur ?? 0),
                'total_penjualan' => $totalPenjualan,
                'keuntungan_kotor' => $keuntunganKotor,
                'jumlah_dp' => (int) ($tagihanDp->jumlah_faktur ?? 0),
                'total_piutang' => Money::normalize((string) ($tagihanDp->total_piutang ?? '0')),
                'hutang_supplier' => Money::normalize((string) ($ringkasanHutang['total_hutang'] ?? '0')),
                'hutang_terlambat' => (int) ($ringkasanHutang['lewat_jatuh_tempo_count'] ?? 0),
            ],
            'stokMenipis' => $stokMenipis,
            'ringkasanHutang' => $ringkasanHutang,
            'jatuhTempoItems' => $jatuhTempoItems,
            'aktivitasTerbaru' => $aktivitasTerbaru,
        ]);
    }
}
