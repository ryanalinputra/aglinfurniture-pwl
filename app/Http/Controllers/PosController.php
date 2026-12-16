<?php

namespace App\Http\Controllers;

use App\Enums\JenisPembayaran;
use App\Enums\TipeItem;
use App\Exceptions\PembayaranTidakValidException;
use App\Exceptions\StokTidakCukupException;
use App\Http\Requests\StoreTransaksiRequest;
use App\Models\Barang;
use App\Models\PaketBundling;
use App\Models\TransaksiPenjualan;
use App\Services\KatalogService;
use App\Services\Penjualan\BarisHitung;
use App\Services\Penjualan\PenjualanService;
use App\Services\Penjualan\PerhitunganTransaksiService;
use App\Support\Money;
use App\Support\QueryFilter;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class PosController extends Controller
{
    public function __construct(
        private readonly KatalogService $katalogService,
        private readonly PenjualanService $penjualanService,
        private readonly PerhitunganTransaksiService $perhitunganService,
    ) {}

    public function index(): View
    {
        Gate::authorize('create', TransaksiPenjualan::class);

        return view('kasir.pos.index', [
            'initialOpsi' => $this->katalogService->opsiFilter(),
            'urls' => [
                'katalogData' => route('katalog.data'),
                'preview' => route('pos.preview'),
                'store' => route('pos.store'),
                'pelanggan' => route('pelanggan.quick-store'),
            ],
        ]);
    }

    /**
     * Menghitung preview total transaksi tanpa menulis ke DB dan tanpa membocorkan modal (PRD B.3.3).
     */
    public function preview(StoreTransaksiRequest $request): JsonResponse
    {
        Gate::authorize('create', TransaksiPenjualan::class);

        $validated = $request->validated();
        $items = $validated['items'];

        $barangIds = collect($items)
            ->filter(fn (array $item): bool => ($item['tipe_item'] ?? '') === TipeItem::Satuan->value)
            ->pluck('id_barang')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->all();

        $paketIds = collect($items)
            ->filter(fn (array $item): bool => ($item['tipe_item'] ?? '') === TipeItem::Paket->value)
            ->pluck('id_paket')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->all();

        $barangMap = Barang::query()->whereIn('id_barang', $barangIds)->get()->keyBy('id_barang');
        $paketMap = PaketBundling::query()->whereIn('id_paket', $paketIds)->get()->keyBy('id_paket');

        try {
            $lines = [];

            foreach ($items as $item) {
                $tipe = TipeItem::from((string) $item['tipe_item']);
                $isBonus = (bool) ($item['is_bonus'] ?? false);

                if ($tipe === TipeItem::Satuan) {
                    $barang = $barangMap->get((int) $item['id_barang']);
                    if ($barang === null) {
                        throw new InvalidArgumentException('Barang tidak ditemukan.');
                    }
                    $hargaNormal = Money::normalize((string) $barang->harga_jual);
                } else {
                    $paket = $paketMap->get((int) $item['id_paket']);
                    if ($paket === null || ! $paket->status_aktif) {
                        throw new DomainException('Paket bundling tidak ditemukan atau tidak aktif.');
                    }
                    $hargaNormal = Money::normalize((string) $paket->harga_paket);
                }

                $lines[] = [
                    'jumlah' => (int) $item['jumlah'],
                    'harga_normal' => $hargaNormal,
                    'harga_deal' => $isBonus ? '0.00' : Money::normalize(QueryFilter::normalizeDecimalString($item['harga_deal'])),
                    'harga_modal_satuan' => '0.00',
                    'is_bonus' => $isBonus,
                ];
            }

            $hasil = $this->perhitunganService->hitung($lines);
            $nominalInput = $validated['nominal_dibayar'] ?? null;
            $pembayaran = $this->perhitunganService->tentukanPembayaran(
                jenisPembayaran: (string) $validated['jenis_pembayaran'],
                nominalDibayar: $nominalInput !== null && $nominalInput !== '' ? QueryFilter::normalizeDecimalString($nominalInput) : null,
                totalAkhir: $hasil->totalAkhir,
                idPelanggan: isset($validated['id_pelanggan']) ? (int) $validated['id_pelanggan'] : null,
            );
        } catch (PembayaranTidakValidException|InvalidArgumentException|DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => [
                    'preview' => [$exception->getMessage()],
                ],
            ], 422);
        }

        return response()->json([
            'total_harga_awal' => $hasil->totalHargaAwal,
            'total_diskon_nego' => $hasil->totalDiskonNego,
            'total_akhir' => $hasil->totalAkhir,
            'jenis_pembayaran' => $pembayaran->jenisPembayaran->value,
            'nominal_dibayar' => $pembayaran->nominalDibayar,
            'sisa_piutang' => $pembayaran->sisaPiutang,
            'status_pembayaran' => $pembayaran->statusPembayaran->value,
            'ada_bonus' => $hasil->adaBonus,
            'baris' => array_map(
                static fn (BarisHitung $baris): array => [
                    'baris_ke' => $baris->barisKe,
                    'jumlah' => $baris->jumlah,
                    'harga_normal' => $baris->hargaNormal,
                    'harga_deal' => $baris->hargaDeal,
                    'subtotal' => $baris->subtotal,
                    'diskon' => $baris->diskon,
                    'is_bonus' => $baris->isBonus,
                ],
                $hasil->baris,
            ),
        ]);
    }

    public function store(StoreTransaksiRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', TransaksiPenjualan::class);

        $validated = $request->validated();

        try {
            $transaksi = $this->penjualanService->buatTransaksiPenjualan(
                kasir: $request->user(),
                data: [
                    'idempotency_key' => $validated['idempotency_key'] ?? null,
                    'id_pelanggan' => $validated['id_pelanggan'] ?? null,
                    'jenis_pembayaran' => $validated['jenis_pembayaran'] ?? JenisPembayaran::Lunas->value,
                    'nominal_dibayar' => $validated['nominal_dibayar'] ?? null,
                    'status_barang' => $validated['status_barang'] ?? null,
                    'catatan_bonus' => $validated['catatan_bonus'] ?? null,
                ],
                items: $validated['items'],
                ipAddress: $request->ip(),
            );
        } catch (StokTidakCukupException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Stok tidak cukup',
                    'errors' => [
                        'items.0' => [$exception->getMessage()],
                    ],
                ], 422);
            }

            return redirect()->back()->withInput()->withErrors([
                'items' => $exception->getMessage(),
            ]);
        } catch (PembayaranTidakValidException|InvalidArgumentException|DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'errors' => [
                        'transaksi' => [$exception->getMessage()],
                    ],
                ], 422);
            }

            return redirect()->back()->withInput()->withErrors([
                'transaksi' => $exception->getMessage(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id_transaksi' => $transaksi->id_transaksi,
                'no_faktur' => $transaksi->no_faktur,
                'status_pembayaran' => $transaksi->status_pembayaran->value,
                'status_barang' => $transaksi->status_barang->value,
                'total_akhir' => Money::normalize((string) $transaksi->total_akhir),
                'sisa_piutang' => Money::normalize((string) $transaksi->sisa_piutang),
            ], 201);
        }

        return redirect("/transaksi/{$transaksi->id_transaksi}")
            ->with('success', "Transaksi {$transaksi->no_faktur} berhasil disimpan.")
            ->with('no_faktur', $transaksi->no_faktur);
    }
}
