<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Services\Inventori\InventoriService;
use App\Support\QueryFilter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StokMenipisController extends Controller
{
    public function __construct(
        private readonly InventoriService $inventoriService
    ) {}

    public function index(Request $request): View
    {
        $q = QueryFilter::scalarString($request, 'q');
        $kondisi = QueryFilter::scalarString($request, 'kondisi', 'semua');
        $like = QueryFilter::escapeLike($q);

        $barangs = Barang::query()
            ->with('kategori')
            ->stokMenipis()
            ->when($kondisi === 'habis', function ($query): void {
                $query->where('stok', 0);
            })
            ->when($kondisi === 'menipis', function ($query): void {
                $query->where('stok', '>', 0);
            })
            ->when($q !== '', function ($query) use ($like): void {
                $query->where(function ($sub) use ($like): void {
                    $sub->where('nama_barang', 'like', "%{$like}%")
                        ->orWhere('tipe_barang', 'like', "%{$like}%")
                        ->orWhereHas('kategori', function ($kategoriQuery) use ($like): void {
                            $kategoriQuery->where('nama_kategori', 'like', "%{$like}%");
                        });
                });
            })
            ->paginate(15)
            ->withQueryString();

        return view('owner.stok-menipis.index', [
            'barangs' => $barangs,
            'ringkasan' => $this->inventoriService->ringkasanStokMenipis(limit: 0),
            'filters' => [
                'q' => $q,
                'kondisi' => $kondisi,
            ],
        ]);
    }
}
