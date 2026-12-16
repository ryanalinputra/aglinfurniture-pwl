<?php

namespace App\Http\Controllers\Owner;

use App\Enums\AlasanKeluar;
use App\Exceptions\StokTidakCukupException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreBarangKeluarRequest;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Services\Inventori\InventoriService;
use App\Support\QueryFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarangKeluarController extends Controller
{
    public function __construct(
        private readonly InventoriService $inventoriService
    ) {}

    public function index(Request $request): View
    {
        $q = QueryFilter::scalarString($request, 'q');
        $alasanRaw = QueryFilter::scalarString($request, 'alasan');
        $alasan = in_array($alasanRaw, AlasanKeluar::values(), true) ? $alasanRaw : '';
        $dari = QueryFilter::validDate($request, 'dari', '') ?? '';
        $sampai = QueryFilter::validDate($request, 'sampai', '') ?? '';
        $like = QueryFilter::escapeLike($q);

        $barangKeluars = BarangKeluar::query()
            ->with(['barang.kategori', 'user'])
            ->when($q !== '', function ($query) use ($like): void {
                $query->where(function ($sub) use ($like): void {
                    $sub->where('kode_keluar', 'like', "%{$like}%")
                        ->orWhere('keterangan', 'like', "%{$like}%")
                        ->orWhereHas('barang', function ($barangQuery) use ($like): void {
                            $barangQuery->where('nama_barang', 'like', "%{$like}%")
                                ->orWhere('tipe_barang', 'like', "%{$like}%");
                        });
                });
            })
            ->when(in_array($alasan, AlasanKeluar::values(), true), function ($query) use ($alasan): void {
                $query->where('alasan_keluar', $alasan);
            })
            ->when($dari !== '', function ($query) use ($dari): void {
                $query->whereDate('tanggal_keluar', '>=', $dari);
            })
            ->when($sampai !== '', function ($query) use ($sampai): void {
                $query->whereDate('tanggal_keluar', '<=', $sampai);
            })
            ->orderByDesc('tanggal_keluar')
            ->orderByDesc('id_keluar')
            ->paginate(15)
            ->withQueryString();

        return view('owner.barang-keluar.index', [
            'barangKeluars' => $barangKeluars,
            'alasanOptions' => AlasanKeluar::cases(),
            'filters' => [
                'q' => $q,
                'alasan' => $alasan,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $barangs = Barang::query()
            ->with('kategori')
            ->orderBy('nama_barang')
            ->orderBy('tipe_barang')
            ->get();

        return view('owner.barang-keluar.create', [
            'barangs' => $barangs,
            'alasanOptions' => AlasanKeluar::cases(),
            'preselectedBarangId' => (int) $request->query('id_barang', 0),
        ]);
    }

    public function store(StoreBarangKeluarRequest $request): RedirectResponse
    {
        try {
            $barangKeluar = $this->inventoriService->catatBarangKeluarNonJual(
                $request->user(),
                $request->validated(),
            );
        } catch (StokTidakCukupException $exception) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['jumlah_keluar' => $exception->getMessage()]);
        }

        return redirect()
            ->route('owner.barang-keluar.index')
            ->with('success', "Barang keluar {$barangKeluar->kode_keluar} berhasil dicatat.");
    }
}
