<?php

namespace App\Http\Controllers\Owner;

use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\LunasiHutangRequest;
use App\Http\Requests\Owner\StoreBarangMasukRequest;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Supplier;
use App\Services\Inventori\InventoriService;
use App\Support\QueryFilter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarangMasukController extends Controller
{
    public function __construct(
        private readonly InventoriService $inventoriService
    ) {}

    public function index(Request $request): View
    {
        $q = QueryFilter::scalarString($request, 'q');
        $metodeRaw = QueryFilter::scalarString($request, 'metode');
        $statusRaw = QueryFilter::scalarString($request, 'status');
        $metode = in_array($metodeRaw, MetodeBayar::values(), true) ? $metodeRaw : '';
        $status = in_array($statusRaw, StatusPembayaran::values(), true) ? $statusRaw : '';
        $dari = QueryFilter::validDate($request, 'dari', '') ?? '';
        $sampai = QueryFilter::validDate($request, 'sampai', '') ?? '';
        $like = QueryFilter::escapeLike($q);

        $barangMasuks = BarangMasuk::query()
            ->with(['supplier', 'user'])
            ->withCount('detailBarangMasuk')
            ->when($q !== '', function ($query) use ($like): void {
                $query->where(function ($sub) use ($like): void {
                    $sub->where('no_nota_beli', 'like', "%{$like}%")
                        ->orWhereHas('supplier', function ($supplierQuery) use ($like): void {
                            $supplierQuery->where('nama_supplier', 'like', "%{$like}%");
                        });
                });
            })
            ->when(in_array($metode, MetodeBayar::values(), true), function ($query) use ($metode): void {
                $query->where('metode_bayar', $metode);
            })
            ->when(in_array($status, StatusPembayaran::values(), true), function ($query) use ($status): void {
                $query->where('status_bayar', $status);
            })
            ->when($dari !== '', function ($query) use ($dari): void {
                $query->whereDate('tanggal_masuk', '>=', $dari);
            })
            ->when($sampai !== '', function ($query) use ($sampai): void {
                $query->whereDate('tanggal_masuk', '<=', $sampai);
            })
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_masuk')
            ->paginate(15)
            ->withQueryString();

        return view('owner.barang-masuk.index', [
            'barangMasuks' => $barangMasuks,
            'metodeOptions' => MetodeBayar::cases(),
            'statusOptions' => StatusPembayaran::cases(),
            'filters' => [
                'q' => $q,
                'metode' => $metode,
                'status' => $status,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $suppliers = Supplier::query()->orderBy('nama_supplier')->get();
        $barangs = Barang::query()
            ->with('kategori')
            ->urutPrioritasStok()
            ->get();

        return view('owner.barang-masuk.create', [
            'suppliers' => $suppliers,
            'barangs' => $barangs,
            'metodeOptions' => MetodeBayar::cases(),
            'preselectedBarangId' => (int) $request->query('id_barang', 0),
        ]);
    }

    public function store(StoreBarangMasukRequest $request): RedirectResponse
    {
        try {
            $barangMasuk = $this->inventoriService->catatBarangMasuk(
                $request->user(),
                $request->validated(),
            );
        } catch (UniqueConstraintViolationException) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['no_nota_beli' => 'Nomor nota beli sudah pernah dicatat.']);
        }

        return redirect()
            ->route('owner.barang-masuk.show', $barangMasuk)
            ->with('success', "Barang masuk {$barangMasuk->no_nota_beli} berhasil dicatat dan HPP WAC telah diperbarui.");
    }

    public function show(BarangMasuk $masuk): View
    {
        $masuk->load(['supplier', 'user', 'detailBarangMasuk.barang.kategori']);

        return view('owner.barang-masuk.show', [
            'barangMasuk' => $masuk,
        ]);
    }

    public function lunasi(LunasiHutangRequest $request, BarangMasuk $masuk): RedirectResponse
    {
        $updated = $this->inventoriService->lunasiHutangSupplier(
            $request->user(),
            $masuk,
            $request->validated('nominal'),
            $request->validated('keterangan'),
        );

        $statusInfo = $updated->status_bayar === StatusPembayaran::Lunas
            ? 'Nota pembelian kini berstatus Lunas.'
            : 'Pembayaran cicilan berhasil dicatat.';

        return redirect()
            ->back(fallback: route('owner.barang-masuk.show', $updated))
            ->with('success', $statusInfo);
    }
}
