<?php

namespace App\Services\Penjualan;

use App\Enums\JenisPembayaran;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Enums\TipeItem;
use App\Exceptions\PembayaranTidakValidException;
use App\Exceptions\TransaksiSudahDibatalkanException;
use App\Models\Barang;
use App\Models\DetailPenjualan;
use App\Models\PaketBundling;
use App\Models\Pelanggan;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Inventori\PenomoranService;
use App\Services\Inventori\StokLockService;
use App\Support\Money;
use App\Support\QueryFilter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PenjualanService
{
    public function __construct(
        private readonly StokLockService $stokLockService,
        private readonly PenomoranService $penomoranService,
        private readonly PerhitunganTransaksiService $perhitunganService,
    ) {}

    /**
     * Membuat transaksi penjualan POS sesuai pseudocode PRD B.1.5.
     *
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $items
     */
    public function buatTransaksiPenjualan(
        User $kasir,
        array $data,
        array $items,
        ?string $ipAddress = null,
    ): TransaksiPenjualan {
        if (! $kasir->isKasir()) {
            throw new InvalidArgumentException('Hanya pengguna dengan role Kasir yang dapat membuat transaksi POS.');
        }

        if ($items === []) {
            throw new InvalidArgumentException('Transaksi harus memuat minimal satu item.');
        }

        $idempotencyKey = isset($data['idempotency_key']) && is_string($data['idempotency_key'])
            ? trim($data['idempotency_key'])
            : '';

        if ($idempotencyKey !== '') {
            $cacheKey = $this->idempotencyCacheKey($kasir->id_user, $idempotencyKey);

            return Cache::lock($cacheKey.':lock', 15)->block(10, function () use ($cacheKey, $kasir, $data, $items, $ipAddress): TransaksiPenjualan {
                $existingId = Cache::get($cacheKey);

                if (is_int($existingId) || (is_string($existingId) && ctype_digit($existingId))) {
                    $existing = TransaksiPenjualan::with(['detailPenjualan', 'pelanggan', 'user'])
                        ->find((int) $existingId);

                    if ($existing !== null) {
                        return $existing;
                    }
                }

                $transaksi = $this->simpanTransaksiBaru($kasir, $data, $items, $ipAddress);

                Cache::put($cacheKey, $transaksi->id_transaksi, now()->addMinutes(10));

                return $transaksi;
            });
        }

        return $this->simpanTransaksiBaru($kasir, $data, $items, $ipAddress);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $items
     */
    private function simpanTransaksiBaru(
        User $kasir,
        array $data,
        array $items,
        ?string $ipAddress = null,
    ): TransaksiPenjualan {
        return $this->penomoranService->eksekusiDenganRetry(function () use ($kasir, $data, $items, $ipAddress): TransaksiPenjualan {
            $paketIds = collect($items)
                ->filter(fn (array $item): bool => ($item['tipe_item'] ?? '') === TipeItem::Paket->value)
                ->pluck('id_paket')
                ->filter()
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();

            /** @var Collection<int, PaketBundling> $paketMap */
            $paketMap = $paketIds === []
                ? new Collection
                : PaketBundling::query()
                    ->with('detailPaket')
                    ->whereIn('id_paket', $paketIds)
                    ->orderBy('id_paket')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_paket');

            $kebutuhan = $this->stokLockService->agregasiKebutuhan($items, $paketMap);
            $barangMap = $this->stokLockService->kunciDanValidasi($kebutuhan);

            $prepared = $this->siapkanBarisDariDatabase($items, $barangMap, $paketMap);
            $hasil = $this->perhitunganService->hitung($prepared['lines']);

            $catatanBonus = isset($data['catatan_bonus']) && is_string($data['catatan_bonus'])
                ? trim($data['catatan_bonus'])
                : null;

            if ($hasil->adaBonus && ($catatanBonus === null || $catatanBonus === '')) {
                throw new InvalidArgumentException('Catatan bonus wajib diisi apabila terdapat item bonus.');
            }

            $idPelanggan = isset($data['id_pelanggan']) && is_numeric($data['id_pelanggan'])
                ? (int) $data['id_pelanggan']
                : null;

            if ($idPelanggan !== null && ! Pelanggan::query()->where('id_pelanggan', $idPelanggan)->exists()) {
                throw new InvalidArgumentException('Pelanggan tidak ditemukan.');
            }

            $nominalInput = $data['nominal_dibayar'] ?? null;
            $nominalNormalized = $nominalInput !== null && $nominalInput !== ''
                ? QueryFilter::normalizeDecimalString($nominalInput)
                : null;

            $pembayaran = $this->perhitunganService->tentukanPembayaran(
                jenisPembayaran: (string) ($data['jenis_pembayaran'] ?? JenisPembayaran::Lunas->value),
                nominalDibayar: $nominalNormalized,
                totalAkhir: $hasil->totalAkhir,
                idPelanggan: $idPelanggan,
            );

            $noFaktur = $this->penomoranService->nomorFaktur();

            $statusBarangInput = $data['status_barang'] ?? null;
            $statusBarang = $statusBarangInput instanceof StatusBarang
                ? $statusBarangInput
                : (is_string($statusBarangInput) && trim($statusBarangInput) !== ''
                    ? StatusBarang::from(trim($statusBarangInput))
                    : StatusBarang::BelumDiambil);

            $trx = new TransaksiPenjualan([
                'id_user' => $kasir->id_user,
                'id_pelanggan' => $idPelanggan,
                'no_faktur' => $noFaktur,
                'tanggal_transaksi' => now(),
                'jenis_pembayaran' => $pembayaran->jenisPembayaran,
                'nominal_dibayar' => $pembayaran->nominalDibayar,
                'status_pembayaran' => $pembayaran->statusPembayaran,
                'status_barang' => $statusBarang,
                'status_transaksi' => StatusTransaksi::Selesai,
                'catatan_bonus' => $hasil->adaBonus ? $catatanBonus : null,
            ]);
            $trx->total_harga_awal = $hasil->totalHargaAwal;
            $trx->total_diskon_nego = $hasil->totalDiskonNego;
            $trx->total_akhir = $hasil->totalAkhir;
            $trx->total_modal = $hasil->totalModal;
            $trx->sisa_piutang = $pembayaran->sisaPiutang;
            $trx->save();

            foreach ($hasil->baris as $index => $baris) {
                $meta = $prepared['meta'][$index];

                $detailPenjualan = new DetailPenjualan([
                    'id_transaksi' => $trx->id_transaksi,
                    'id_barang' => $meta['id_barang'],
                    'id_paket' => $meta['id_paket'],
                    'tipe_item' => $meta['tipe_item'],
                    'jumlah' => $baris->jumlah,
                    'harga_normal' => $baris->hargaNormal,
                    'harga_deal' => $baris->hargaDeal,
                    'is_bonus' => $baris->isBonus,
                ]);
                $detailPenjualan->harga_modal_satuan = $baris->hargaModalSatuan;
                $detailPenjualan->subtotal = $baris->subtotal;
                $detailPenjualan->save();
            }

            foreach ($kebutuhan as $idBarang => $detail) {
                /** @var Barang $barang */
                $barang = $barangMap->get($idBarang);
                $barang->kurangiStok($detail['kebutuhan']);
            }

            ActivityLogService::catat(
                aksi: 'TRANSAKSI_BUAT',
                modul: 'penjualan',
                referensiId: $trx->no_faktur,
                data: [
                    'id_transaksi' => $trx->id_transaksi,
                    'jenis_pembayaran' => $pembayaran->jenisPembayaran->value,
                    'status_pembayaran' => $pembayaran->statusPembayaran->value,
                    'status_barang' => $statusBarang->value,
                    'total_akhir' => $hasil->totalAkhir,
                    'nominal_dibayar' => $pembayaran->nominalDibayar,
                    'sisa_piutang' => $pembayaran->sisaPiutang,
                    'jumlah_baris' => count($hasil->baris),
                    'ada_bonus' => $hasil->adaBonus,
                ],
                userId: $kasir->id_user,
                ipAddress: $ipAddress,
            );

            return $trx->load(['detailPenjualan', 'pelanggan', 'user']);
        });
    }

    /**
     * Memproses pelunasan DP (parsial maupun penuh) secara kumulatif (PRD A.4.7a, FR-HIS-03).
     */
    public function prosesPelunasanDP(
        TransaksiPenjualan $transaksi,
        User $kasir,
        string|int|float $nominalBayar,
        ?string $ipAddress = null,
    ): TransaksiPenjualan {
        if (! $kasir->isKasir()) {
            throw new InvalidArgumentException('Hanya Kasir yang dapat memproses pelunasan DP.');
        }

        $nominal = Money::normalize(QueryFilter::normalizeDecimalString($nominalBayar));

        if (Money::compare($nominal, '0.00') <= 0) {
            throw new PembayaranTidakValidException('Nominal pelunasan harus lebih dari Rp 0,00.');
        }

        return DB::transaction(function () use ($transaksi, $kasir, $nominal, $ipAddress): TransaksiPenjualan {
            /** @var TransaksiPenjualan $locked */
            $locked = TransaksiPenjualan::query()
                ->where('id_transaksi', $transaksi->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isDibatalkan()) {
                throw TransaksiSudahDibatalkanException::untukNomorFaktur($locked->no_faktur);
            }

            $sisaSebelum = Money::normalize((string) $locked->sisa_piutang);

            if ($locked->status_pembayaran === StatusPembayaran::Lunas || Money::isZero($sisaSebelum)) {
                throw new PembayaranTidakValidException(
                    "Faktur '{$locked->no_faktur}' sudah berstatus Lunas."
                );
            }

            if (Money::compare($nominal, $sisaSebelum) > 0) {
                throw new PembayaranTidakValidException(
                    "Nominal pelunasan Rp {$nominal} melebihi sisa piutang Rp {$sisaSebelum}."
                );
            }

            $dibayarBaru = Money::add((string) $locked->nominal_dibayar, $nominal);
            $sisaBaru = Money::sub($sisaSebelum, $nominal);
            $statusBaru = Money::isZero($sisaBaru)
                ? StatusPembayaran::Lunas
                : StatusPembayaran::BelumLunas;

            $locked->nominal_dibayar = $dibayarBaru;
            $locked->sisa_piutang = $sisaBaru;
            $locked->status_pembayaran = $statusBaru;
            $locked->save();

            ActivityLogService::catat(
                aksi: 'PELUNASAN_DP',
                modul: 'penjualan',
                referensiId: $locked->no_faktur,
                data: [
                    'id_transaksi' => $locked->id_transaksi,
                    'nominal_bayar' => $nominal,
                    'sisa_piutang_sebelum' => $sisaSebelum,
                    'sisa_piutang_sesudah' => $sisaBaru,
                    'status_pembayaran' => $statusBaru->value,
                ],
                userId: $kasir->id_user,
                ipAddress: $ipAddress,
            );

            return $locked->fresh(['detailPenjualan', 'pelanggan', 'user']);
        }, 3);
    }

    /**
     * Memperbarui status pengambilan/pengiriman barang pada faktur Selesai (FR-HIS-02).
     */
    public function updateStatusBarang(
        TransaksiPenjualan $transaksi,
        User $kasir,
        StatusBarang|string $statusBaru,
        ?string $ipAddress = null,
    ): TransaksiPenjualan {
        if (! $kasir->isKasir()) {
            throw new InvalidArgumentException('Hanya Kasir yang dapat memperbarui status barang.');
        }

        $status = $statusBaru instanceof StatusBarang
            ? $statusBaru
            : StatusBarang::from((string) $statusBaru);

        return DB::transaction(function () use ($transaksi, $kasir, $status, $ipAddress): TransaksiPenjualan {
            /** @var TransaksiPenjualan $locked */
            $locked = TransaksiPenjualan::query()
                ->where('id_transaksi', $transaksi->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isDibatalkan()) {
                throw TransaksiSudahDibatalkanException::untukNomorFaktur($locked->no_faktur);
            }

            if ($locked->status_barang === $status) {
                return $locked->fresh(['detailPenjualan', 'pelanggan', 'user']);
            }

            $statusLama = $locked->status_barang->value;
            $locked->status_barang = $status;
            $locked->save();

            ActivityLogService::catat(
                aksi: 'STATUS_BARANG_UBAH',
                modul: 'penjualan',
                referensiId: $locked->no_faktur,
                data: [
                    'id_transaksi' => $locked->id_transaksi,
                    'status_lama' => $statusLama,
                    'status_baru' => $status->value,
                ],
                userId: $kasir->id_user,
                ipAddress: $ipAddress,
            );

            return $locked->fresh(['detailPenjualan', 'pelanggan', 'user']);
        }, 3);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  Collection<int, Barang>  $barangMap
     * @param  Collection<int, PaketBundling>  $paketMap
     * @return array{lines: list<array<string, mixed>>, meta: list<array{tipe_item: TipeItem, id_barang: ?int, id_paket: ?int}>}
     */
    private function siapkanBarisDariDatabase(
        array $items,
        Collection $barangMap,
        Collection $paketMap,
    ): array {
        $lines = [];
        $meta = [];

        foreach ($items as $item) {
            $tipe = TipeItem::from((string) ($item['tipe_item'] ?? TipeItem::Satuan->value));
            $jumlah = (int) ($item['jumlah'] ?? 0);
            $isBonus = (bool) ($item['is_bonus'] ?? false);

            if ($tipe === TipeItem::Satuan) {
                $idBarang = (int) ($item['id_barang'] ?? 0);
                /** @var Barang $barang */
                $barang = $barangMap->get($idBarang);

                $hargaNormal = Money::normalize((string) $barang->harga_jual);
                $hargaModalSatuan = Money::normalize((string) $barang->harga_modal);
                $idPaket = null;
            } else {
                $idPaket = (int) ($item['id_paket'] ?? 0);
                /** @var PaketBundling $paket */
                $paket = $paketMap->get($idPaket);

                $hargaNormal = Money::normalize((string) $paket->harga_paket);
                $hargaModalSatuan = $this->hitungModalPaketDariBarangMap($paket, $barangMap);
                $idBarang = null;
            }

            $hargaDeal = $isBonus
                ? '0.00'
                : Money::normalize(QueryFilter::normalizeDecimalString($item['harga_deal'] ?? $hargaNormal));

            $lines[] = [
                'jumlah' => $jumlah,
                'harga_normal' => $hargaNormal,
                'harga_deal' => $hargaDeal,
                'harga_modal_satuan' => $hargaModalSatuan,
                'is_bonus' => $isBonus,
            ];

            $meta[] = [
                'tipe_item' => $tipe,
                'id_barang' => $idBarang,
                'id_paket' => $idPaket,
            ];
        }

        return [
            'lines' => $lines,
            'meta' => $meta,
        ];
    }

    /**
     * @param  Collection<int, Barang>  $barangMap
     */
    private function hitungModalPaketDariBarangMap(PaketBundling $paket, Collection $barangMap): string
    {
        $totalModal = '0.00';

        foreach ($paket->detailPaket as $detail) {
            /** @var Barang|null $komponen */
            $komponen = $barangMap->get((int) $detail->id_barang);
            if ($komponen === null) {
                continue;
            }

            $subtotal = Money::mul((string) $detail->jumlah_item, (string) $komponen->harga_modal);
            $totalModal = Money::add($totalModal, $subtotal);
        }

        return $totalModal;
    }

    private function idempotencyCacheKey(int $userId, string $idempotencyKey): string
    {
        return "pos_idempotency:{$userId}:".hash('sha256', $idempotencyKey);
    }
}
