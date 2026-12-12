<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Services\Inventori\InventoriService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StokMenipisController extends Controller
{
    public function __construct(
        private readonly InventoriService $inventoriService
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $kondisi = (string) $request->query('kondisi', 'semua');

        $barangs = Barang::query()
            ->with('kategori')
            ->stokMenipis()
            ->when($kondisi === 'habis', function ($query): void {
                $query->where('stok', 0);
            })
            ->when($kondisi === 'menipis', function ($query): void {
                $query->where('stok', '>', 0);
            })
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($sub) use ($q): void {
                    $sub->where('nama_barang', 'like', "%{$q}%")
                        ->orWhere('tipe_barang', 'like', "%{$q}%")
                        ->orWhereHas('kategori', function ($kategoriQuery) use ($q): void {
                            $kategoriQuery->where('nama_kategori', 'like', "%{$q}%");
                        });
                });
            })
            ->paginate(15)
            ->withQueryString();

        return view('owner.stok-menipis.index', [
            'barangs' => $barangs,
            'ringkasan' => $this->inventoriService->ringkasanStokMenipis(limit: 5),
            'filters' => [
                'q' => $q,
                'kondisi' => $kondisi,
            ],
        ]);
    }
}
