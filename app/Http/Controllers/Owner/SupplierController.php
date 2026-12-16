<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SupplierRequest;
use App\Models\Supplier;
use App\Services\Master\SupplierService;
use App\Support\QueryFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function __construct(
        private readonly SupplierService $supplierService
    ) {}

    public function index(Request $request): View
    {
        $q = QueryFilter::scalarString($request, 'q');
        $like = QueryFilter::escapeLike($q);

        $supplierList = Supplier::query()
            ->when($q !== '', function ($query) use ($like) {
                $query->where(function ($sub) use ($like) {
                    $sub->where('nama_supplier', 'like', "%{$like}%")
                        ->orWhere('kontak_person', 'like', "%{$like}%")
                        ->orWhere('no_hp', 'like', "%{$like}%");
                });
            })
            ->orderBy('nama_supplier')
            ->paginate(15)
            ->withQueryString();

        return view('owner.supplier.index', [
            'supplierList' => $supplierList,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('owner.supplier.form', [
            'supplier' => new Supplier,
            'isEdit' => false,
        ]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $supplier = $this->supplierService->create($request->user(), $request->validated());

        return redirect()
            ->route('owner.supplier.index')
            ->with('success', "Supplier {$supplier->nama_supplier} berhasil ditambahkan.");
    }

    public function edit(Supplier $supplier): View
    {
        return view('owner.supplier.form', [
            'supplier' => $supplier,
            'isEdit' => true,
        ]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $updated = $this->supplierService->update($request->user(), $supplier, $request->validated());

        return redirect()
            ->route('owner.supplier.index')
            ->with('success', "Data supplier {$updated->nama_supplier} berhasil diperbarui.");
    }

    public function destroy(Request $request, Supplier $supplier): RedirectResponse
    {
        try {
            $nama = $supplier->nama_supplier;
            $this->supplierService->delete($request->user(), $supplier);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first()
                ?? 'Supplier tidak dapat dihapus.';

            return redirect()
                ->route('owner.supplier.index')
                ->with('error', $message);
        }

        return redirect()
            ->route('owner.supplier.index')
            ->with('success', "Supplier {$nama} berhasil dihapus.");
    }
}
