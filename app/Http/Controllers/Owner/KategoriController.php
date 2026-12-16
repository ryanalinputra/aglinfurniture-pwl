<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\KategoriRequest;
use App\Models\Kategori;
use App\Services\Master\KategoriService;
use App\Support\QueryFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function __construct(
        private readonly KategoriService $kategoriService
    ) {}

    public function index(Request $request): View
    {
        $q = QueryFilter::scalarString($request, 'q');
        $like = QueryFilter::escapeLike($q);

        $kategori = Kategori::query()
            ->withCount('barang')
            ->when($q !== '', function ($query) use ($like) {
                $query->where(function ($sub) use ($like) {
                    $sub->where('nama_kategori', 'like', "%{$like}%")
                        ->orWhere('label_atribut_1', 'like', "%{$like}%")
                        ->orWhere('label_atribut_2', 'like', "%{$like}%")
                        ->orWhere('label_atribut_3', 'like', "%{$like}%");
                });
            })
            ->orderBy('nama_kategori')
            ->paginate(15)
            ->withQueryString();

        return view('owner.kategori.index', [
            'kategoriList' => $kategori,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('owner.kategori.form', [
            'kategori' => new Kategori,
            'isEdit' => false,
        ]);
    }

    public function store(KategoriRequest $request): RedirectResponse
    {
        $kategori = $this->kategoriService->create($request->user(), $request->validated());

        return redirect()
            ->route('owner.kategori.index')
            ->with('success', "Kategori {$kategori->nama_kategori} berhasil ditambahkan.");
    }

    public function edit(Kategori $kategori): View
    {
        return view('owner.kategori.form', [
            'kategori' => $kategori,
            'isEdit' => true,
        ]);
    }

    public function update(KategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $updated = $this->kategoriService->update($request->user(), $kategori, $request->validated());

        return redirect()
            ->route('owner.kategori.index')
            ->with('success', "Kategori {$updated->nama_kategori} berhasil diperbarui.");
    }

    public function destroy(Request $request, Kategori $kategori): RedirectResponse
    {
        try {
            $nama = $kategori->nama_kategori;
            $this->kategoriService->delete($request->user(), $kategori);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first()
                ?? 'Kategori tidak dapat dihapus.';

            return redirect()
                ->route('owner.kategori.index')
                ->with('error', $message);
        }

        return redirect()
            ->route('owner.kategori.index')
            ->with('success', "Kategori {$nama} berhasil dihapus.");
    }
}
