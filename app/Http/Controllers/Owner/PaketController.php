<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\PaketRequest;
use App\Models\Barang;
use App\Models\PaketBundling;
use App\Services\Master\PaketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaketController extends Controller
{
    public function __construct(
        private readonly PaketService $paketService
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $paketList = PaketBundling::query()
            ->with(['detailPaket.barang'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where('nama_paket', 'like', "%{$q}%");
            })
            ->when($status === 'aktif' || $status === 'nonaktif', function ($query) use ($status) {
                $query->where('status_aktif', $status === 'aktif');
            })
            ->orderByDesc('status_aktif')
            ->orderBy('nama_paket')
            ->paginate(15)
            ->withQueryString();

        return view('owner.paket.index', [
            'paketList' => $paketList,
            'filters' => [
                'q' => $q,
                'status' => $status,
            ],
        ]);
    }

    public function create(): View
    {
        $barangList = Barang::query()
            ->with('kategori')
            ->orderBy('nama_barang')
            ->get();

        return view('owner.paket.form', [
            'paket' => new PaketBundling([
                'harga_paket' => '0.00',
                'status_aktif' => true,
            ]),
            'barangList' => $barangList,
            'sudahTerjual' => false,
            'isEdit' => false,
        ]);
    }

    public function store(PaketRequest $request): RedirectResponse
    {
        $paket = $this->paketService->create(
            $request->user(),
            $request->validated(),
            $request->file('foto_paket'),
        );

        return redirect()
            ->route('owner.paket.index')
            ->with('success', "Paket {$paket->nama_paket} berhasil ditambahkan.");
    }

    public function edit(PaketBundling $paket): View
    {
        $paket->load('detailPaket.barang');

        $barangList = Barang::query()
            ->with('kategori')
            ->orderBy('nama_barang')
            ->get();

        return view('owner.paket.form', [
            'paket' => $paket,
            'barangList' => $barangList,
            'sudahTerjual' => $paket->sudahPernahTerjual(),
            'isEdit' => true,
        ]);
    }

    public function update(PaketRequest $request, PaketBundling $paket): RedirectResponse
    {
        try {
            $updated = $this->paketService->update(
                $request->user(),
                $paket,
                $request->validated(),
                $request->file('foto_paket'),
            );
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('owner.paket.index')
            ->with('success', "Paket {$updated->nama_paket} berhasil diperbarui.");
    }

    public function toggleAktif(Request $request, PaketBundling $paket): RedirectResponse
    {
        $updated = $this->paketService->toggleAktif($request->user(), $paket);
        $label = $updated->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('owner.paket.index')
            ->with('success', "Paket {$updated->nama_paket} berhasil {$label}.");
    }

    public function destroy(Request $request, PaketBundling $paket): RedirectResponse
    {
        try {
            $nama = $paket->nama_paket;
            $this->paketService->delete($request->user(), $paket);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first()
                ?? 'Paket tidak dapat dihapus.';

            return redirect()
                ->route('owner.paket.index')
                ->with('error', $message);
        }

        return redirect()
            ->route('owner.paket.index')
            ->with('success', "Paket {$nama} berhasil dihapus.");
    }
}
