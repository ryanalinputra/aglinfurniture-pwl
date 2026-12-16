<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\BarangRequest;
use App\Models\Barang;
use App\Models\Kategori;
use App\Services\Master\BarangService;
use App\Support\QueryFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function __construct(
        private readonly BarangService $barangService
    ) {}

    public function index(Request $request): View
    {
        $q = QueryFilter::scalarString($request, 'q');
        $idKategori = QueryFilter::scalarString($request, 'kategori');
        $statusStok = QueryFilter::scalarString($request, 'status_stok');
        $like = QueryFilter::escapeLike($q);

        $barangList = Barang::query()
            ->with('kategori')
            ->when($q !== '', function ($query) use ($like) {
                $query->where(function ($sub) use ($like) {
                    $sub->where('nama_barang', 'like', "%{$like}%")
                        ->orWhere('tipe_barang', 'like', "%{$like}%")
                        ->orWhere('nilai_atribut_1', 'like', "%{$like}%")
                        ->orWhere('nilai_atribut_2', 'like', "%{$like}%")
                        ->orWhere('nilai_atribut_3', 'like', "%{$like}%");
                });
            })
            ->when(is_numeric($idKategori), function ($query) use ($idKategori) {
                $query->where('id_kategori', (int) $idKategori);
            })
            ->when($statusStok === 'habis', fn ($query) => $query->where('stok', 0))
            ->when($statusStok === 'menipis', fn ($query) => $query->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum'))
            ->when($statusStok === 'aman', fn ($query) => $query->whereColumn('stok', '>', 'stok_minimum'))
            ->urutPrioritasStok()
            ->paginate(15)
            ->withQueryString();

        $kategoriList = Kategori::query()->orderBy('nama_kategori')->get();

        return view('owner.barang.index', [
            'barangList' => $barangList,
            'kategoriList' => $kategoriList,
            'filters' => [
                'q' => $q,
                'kategori' => $idKategori,
                'status_stok' => $statusStok,
            ],
        ]);
    }

    public function create(): View
    {
        $kategoriList = Kategori::query()->orderBy('nama_kategori')->get();

        return view('owner.barang.form', [
            'barang' => new Barang([
                'harga_modal' => '0.00',
                'harga_jual' => '0.00',
                'stok_minimum' => 0,
            ]),
            'kategoriList' => $kategoriList,
            'kategoriAtributMap' => $this->buildKategoriAtributMap($kategoriList),
            'isEdit' => false,
        ]);
    }

    public function store(BarangRequest $request): RedirectResponse
    {
        $barang = $this->barangService->create(
            $request->user(),
            $request->validated(),
            $request->file('foto_produk'),
        );

        return redirect()
            ->route('owner.barang.index')
            ->with('success', "Barang {$barang->nama_barang} berhasil ditambahkan.");
    }

    public function edit(Barang $barang): View
    {
        $kategoriList = Kategori::query()->orderBy('nama_kategori')->get();

        return view('owner.barang.form', [
            'barang' => $barang,
            'kategoriList' => $kategoriList,
            'kategoriAtributMap' => $this->buildKategoriAtributMap($kategoriList),
            'isEdit' => true,
        ]);
    }

    public function update(BarangRequest $request, Barang $barang): RedirectResponse
    {
        $updated = $this->barangService->update(
            $request->user(),
            $barang,
            $request->validated(),
            $request->file('foto_produk'),
        );

        return redirect()
            ->route('owner.barang.index')
            ->with('success', "Data barang {$updated->nama_barang} berhasil diperbarui.");
    }

    public function destroy(Request $request, Barang $barang): RedirectResponse
    {
        try {
            $nama = $barang->nama_barang;
            $this->barangService->delete($request->user(), $barang);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first()
                ?? 'Barang tidak dapat dihapus.';

            return redirect()
                ->route('owner.barang.index')
                ->with('error', $message);
        }

        return redirect()
            ->route('owner.barang.index')
            ->with('success', "Barang {$nama} berhasil dihapus.");
    }

    /**
     * @param  Collection<int, Kategori>  $kategoriList
     * @return array<int, array<int, string|null>>
     */
    private function buildKategoriAtributMap($kategoriList): array
    {
        $map = [];

        foreach ($kategoriList as $kategori) {
            $map[$kategori->id_kategori] = [
                1 => is_string($kategori->label_atribut_1) && trim($kategori->label_atribut_1) !== ''
                    ? trim($kategori->label_atribut_1)
                    : null,
                2 => is_string($kategori->label_atribut_2) && trim($kategori->label_atribut_2) !== ''
                    ? trim($kategori->label_atribut_2)
                    : null,
                3 => is_string($kategori->label_atribut_3) && trim($kategori->label_atribut_3) !== ''
                    ? trim($kategori->label_atribut_3)
                    : null,
            ];
        }

        return $map;
    }
}
