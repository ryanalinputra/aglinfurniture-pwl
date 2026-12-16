<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\PelangganRequest;
use App\Models\Pelanggan;
use App\Services\Master\PelangganService;
use App\Support\QueryFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function __construct(
        private readonly PelangganService $pelangganService
    ) {}

    public function index(Request $request): View
    {
        $q = QueryFilter::scalarString($request, 'q');
        $like = QueryFilter::escapeLike($q);

        $pelangganList = Pelanggan::query()
            ->when($q !== '', function ($query) use ($like) {
                $query->where(function ($sub) use ($like) {
                    $sub->where('nama_pelanggan', 'like', "%{$like}%")
                        ->orWhere('no_hp', 'like', "%{$like}%")
                        ->orWhere('alamat', 'like', "%{$like}%");
                });
            })
            ->orderBy('nama_pelanggan')
            ->paginate(15)
            ->withQueryString();

        return view('owner.pelanggan.index', [
            'pelangganList' => $pelangganList,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('owner.pelanggan.form', [
            'pelanggan' => new Pelanggan,
            'isEdit' => false,
        ]);
    }

    public function store(PelangganRequest $request): RedirectResponse
    {
        $pelanggan = $this->pelangganService->create($request->user(), $request->validated());

        return redirect()
            ->route('owner.pelanggan.index')
            ->with('success', "Pelanggan {$pelanggan->nama_pelanggan} berhasil ditambahkan.");
    }

    public function edit(Pelanggan $pelanggan): View
    {
        return view('owner.pelanggan.form', [
            'pelanggan' => $pelanggan,
            'isEdit' => true,
        ]);
    }

    public function update(PelangganRequest $request, Pelanggan $pelanggan): RedirectResponse
    {
        $updated = $this->pelangganService->update($request->user(), $pelanggan, $request->validated());

        return redirect()
            ->route('owner.pelanggan.index')
            ->with('success', "Data pelanggan {$updated->nama_pelanggan} berhasil diperbarui.");
    }

    public function destroy(Request $request, Pelanggan $pelanggan): RedirectResponse
    {
        try {
            $nama = $pelanggan->nama_pelanggan;
            $this->pelangganService->delete($request->user(), $pelanggan);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first()
                ?? 'Pelanggan tidak dapat dihapus.';

            return redirect()
                ->route('owner.pelanggan.index')
                ->with('error', $message);
        }

        return redirect()
            ->route('owner.pelanggan.index')
            ->with('success', "Pelanggan {$nama} berhasil dihapus.");
    }
}
