<?php

namespace App\Http\Controllers\Owner;

use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Models\BarangMasuk;
use App\Models\Supplier;
use App\Services\Inventori\InventoriService;
use App\Support\QueryFilter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HutangSupplierController extends Controller
{
    public function __construct(
        private readonly InventoriService $inventoriService
    ) {}

    public function index(Request $request): View
    {
        $q = QueryFilter::scalarString($request, 'q');
        $statusFilter = QueryFilter::scalarString($request, 'status', 'belum_lunas');
        $supplierIdRaw = QueryFilter::scalarString($request, 'id_supplier', '0');
        $supplierId = ctype_digit($supplierIdRaw) ? (int) $supplierIdRaw : 0;
        $like = QueryFilter::escapeLike($q);

        $today = today()->toDateString();

        $hutangs = BarangMasuk::query()
            ->with(['supplier', 'user'])
            ->when($statusFilter === 'belum_lunas', function ($query): void {
                $query->where('status_bayar', StatusPembayaran::BelumLunas->value);
            })
            ->when($statusFilter === 'terlambat', function ($query) use ($today): void {
                $query->where('status_bayar', StatusPembayaran::BelumLunas->value)
                    ->whereNotNull('jatuh_tempo')
                    ->whereDate('jatuh_tempo', '<', $today);
            })
            ->when($statusFilter === 'lunas', function ($query): void {
                $query->where('status_bayar', StatusPembayaran::Lunas->value);
            })
            ->when($supplierId > 0, function ($query) use ($supplierId): void {
                $query->where('id_supplier', $supplierId);
            })
            ->when($q !== '', function ($query) use ($like): void {
                $query->where(function ($sub) use ($like): void {
                    $sub->where('no_nota_beli', 'like', "%{$like}%")
                        ->orWhereHas('supplier', function ($supplierQuery) use ($like): void {
                            $supplierQuery->where('nama_supplier', 'like', "%{$like}%");
                        });
                });
            })
            ->orderByRaw('CASE WHEN status_bayar = ? AND jatuh_tempo IS NOT NULL AND jatuh_tempo < ? THEN 0 WHEN status_bayar = ? THEN 1 ELSE 2 END ASC', [
                StatusPembayaran::BelumLunas->value,
                $today,
                StatusPembayaran::BelumLunas->value,
            ])
            ->orderByRaw('CASE WHEN jatuh_tempo IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('jatuh_tempo')
            ->orderByDesc('id_masuk')
            ->paginate(15)
            ->withQueryString();

        return view('owner.hutang-supplier.index', [
            'hutangs' => $hutangs,
            'ringkasan' => $this->inventoriService->ringkasanHutangSupplier(),
            'suppliers' => Supplier::query()->orderBy('nama_supplier')->get(),
            'filters' => [
                'q' => $q,
                'status' => $statusFilter,
                'id_supplier' => $supplierId,
            ],
        ]);
    }
}
