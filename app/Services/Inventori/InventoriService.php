<?php

namespace App\Services\Inventori;

use App\Enums\AlasanKeluar;
use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\Money;
use App\Support\QueryFilter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoriService
{
    public function __construct(
        private readonly StokLockService $stokLockService,
        private readonly PenomoranService $penomoranService,
    ) {}

    /**
     * Mencatat pembelian / barang masuk multi-item, menghitung ulang HPP WAC,
     * serta memperbarui status hutang supplier secara atomik.
     *
     * @param  array<string, mixed>  $data
     */
    public function catatBarangMasuk(User $actor, array $data): BarangMasuk
    {
        $this->ensureOwner($actor);

        $rawItems = $data['items'] ?? [];
        if (! is_array($rawItems) || $rawItems === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal harus terdapat satu item barang masuk.',
            ]);
        }

        return DB::transaction(function () use ($actor, $data, $rawItems): BarangMasuk {
            $barangIds = [];
            $preparedItems = [];

            foreach ($rawItems as $index => $item) {
                $idBarang = (int) ($item['id_barang'] ?? 0);
                $jumlahMasuk = (int) ($item['jumlah_masuk'] ?? 0);
                $hargaBeliRaw = QueryFilter::normalizeDecimalString($item['harga_beli_satuan'] ?? '0');

                if (preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/', $hargaBeliRaw) !== 1) {
                    throw ValidationException::withMessages([
                        "items.{$index}.harga_beli_satuan" => 'Format harga beli satuan tidak valid.',
                    ]);
                }

                $hargaBeli = Money::normalize($hargaBeliRaw);

                if ($idBarang <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.id_barang" => 'Barang wajib dipilih.',
                    ]);
                }

                if ($jumlahMasuk <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.jumlah_masuk" => 'Jumlah masuk harus lebih dari 0.',
                    ]);
                }

                if (Money::isNegative($hargaBeli)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.harga_beli_satuan" => 'Harga beli satuan tidak boleh negatif.',
                    ]);
                }

                $subtotal = Money::mul((string) $jumlahMasuk, $hargaBeli);

                $barangIds[] = $idBarang;
                $preparedItems[] = [
                    'id_barang' => $idBarang,
                    'jumlah_masuk' => $jumlahMasuk,
                    'harga_beli_satuan' => $hargaBeli,
                    'subtotal_beli' => $subtotal,
                ];
            }

            $barangMap = $this->stokLockService->kunciBarang($barangIds);

            $totalBeli = Money::sum(array_column($preparedItems, 'subtotal_beli'));
            $metodeBayar = $data['metode_bayar'] instanceof MetodeBayar
                ? $data['metode_bayar']
                : MetodeBayar::from((string) $data['metode_bayar']);

            [$jatuhTempo, $nominalDibayar, $sisaHutang, $statusBayar] = $this->hitungPembayaranMasuk(
                metodeBayar: $metodeBayar,
                totalBeli: $totalBeli,
                jatuhTempoInput: $data['jatuh_tempo'] ?? null,
                nominalDibayarInput: $data['nominal_dibayar'] ?? null,
            );

            $barangMasuk = new BarangMasuk([
                'id_user' => $actor->id_user,
                'id_supplier' => (int) $data['id_supplier'],
                'no_nota_beli' => trim((string) $data['no_nota_beli']),
                'tanggal_masuk' => (string) $data['tanggal_masuk'],
                'jatuh_tempo' => $jatuhTempo,
                'nominal_dibayar' => $nominalDibayar,
                'metode_bayar' => $metodeBayar,
                'status_bayar' => $statusBayar,
                'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                    ? trim((string) $data['keterangan'])
                    : null,
            ]);
            $barangMasuk->total_beli = $totalBeli;
            $barangMasuk->sisa_hutang = $sisaHutang;
            $barangMasuk->save();

            $logItems = [];

            foreach ($preparedItems as $item) {
                $detailMasuk = new DetailBarangMasuk([
                    'id_masuk' => $barangMasuk->id_masuk,
                    'id_barang' => $item['id_barang'],
                    'jumlah_masuk' => $item['jumlah_masuk'],
                    'harga_beli_satuan' => $item['harga_beli_satuan'],
                ]);
                $detailMasuk->subtotal_beli = $item['subtotal_beli'];
                $detailMasuk->save();

                /** @var Barang $barang */
                $barang = $barangMap->get($item['id_barang']);
                $modalLama = (string) $barang->harga_modal;
                $stokLama = (int) $barang->stok;

                $barang->tambahStok($item['jumlah_masuk'], $item['harga_beli_satuan']);

                $logItems[] = [
                    'id_barang' => $barang->id_barang,
                    'nama_barang' => $barang->nama_barang,
                    'jumlah_masuk' => $item['jumlah_masuk'],
                    'harga_beli_satuan' => $item['harga_beli_satuan'],
                    'modal_lama' => $modalLama,
                    'modal_baru' => (string) $barang->harga_modal,
                    'stok_lama' => $stokLama,
                    'stok_baru' => (int) $barang->stok,
                ];
            }

            ActivityLogService::catat(
                aksi: 'BARANG_MASUK',
                modul: 'inventori',
                referensiId: $barangMasuk->no_nota_beli,
                data: [
                    'id_masuk' => $barangMasuk->id_masuk,
                    'id_supplier' => $barangMasuk->id_supplier,
                    'metode_bayar' => $metodeBayar->value,
                    'status_bayar' => $statusBayar->value,
                    'total_beli' => $totalBeli,
                    'nominal_dibayar' => $nominalDibayar,
                    'sisa_hutang' => $sisaHutang,
                    'jumlah_item' => count($logItems),
                    'items' => $logItems,
                ],
                userId: $actor->id_user,
            );

            return $barangMasuk->load(['supplier', 'user', 'detailBarangMasuk.barang']);
        }, PenomoranService::MAX_RETRY);
    }

    /**
     * Melunasi hutang supplier secara kumulatif dengan row locking pada barang_masuk.
     */
    public function lunasiHutangSupplier(
        User $actor,
        BarangMasuk $barangMasuk,
        int|float|string $nominal,
        ?string $keterangan = null,
    ): BarangMasuk {
        $this->ensureOwner($actor);

        $nominalRaw = QueryFilter::normalizeDecimalString($nominal);
        if (preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/', $nominalRaw) !== 1) {
            throw ValidationException::withMessages([
                'nominal' => 'Format nominal pelunasan tidak valid.',
            ]);
        }

        $jumlahBayar = Money::normalize($nominalRaw);
        if (! Money::isPositive($jumlahBayar)) {
            throw ValidationException::withMessages([
                'nominal' => 'Nominal pelunasan harus lebih besar dari Rp 0.',
            ]);
        }

        return DB::transaction(function () use ($actor, $barangMasuk, $jumlahBayar, $keterangan): BarangMasuk {
            /** @var BarangMasuk $locked */
            $locked = BarangMasuk::query()
                ->whereKey($barangMasuk->id_masuk)
                ->lockForUpdate()
                ->firstOrFail();

            $sisaLama = Money::normalize((string) $locked->sisa_hutang);

            if ($locked->status_bayar === StatusPembayaran::Lunas || Money::isZero($sisaLama)) {
                throw ValidationException::withMessages([
                    'nominal' => 'Nota pembelian ini sudah berstatus Lunas.',
                ]);
            }

            if (Money::compare($jumlahBayar, $sisaLama) > 0) {
                throw ValidationException::withMessages([
                    'nominal' => 'Nominal pelunasan tidak boleh melebihi sisa hutang ('.Money::formatRupiah($sisaLama).').',
                ]);
            }

            $dibayarBaru = Money::add((string) $locked->nominal_dibayar, $jumlahBayar);
            $sisaBaru = Money::sub($sisaLama, $jumlahBayar);
            $statusBaru = Money::isZero($sisaBaru)
                ? StatusPembayaran::Lunas
                : StatusPembayaran::BelumLunas;

            $locked->nominal_dibayar = $dibayarBaru;
            $locked->sisa_hutang = $sisaBaru;
            $locked->status_bayar = $statusBaru;
            $locked->save();

            $catatan = $keterangan !== null && trim($keterangan) !== '' ? trim($keterangan) : null;

            ActivityLogService::catat(
                aksi: 'PELUNASAN_HUTANG',
                modul: 'inventori',
                referensiId: $locked->no_nota_beli,
                data: [
                    'id_masuk' => $locked->id_masuk,
                    'nominal_bayar' => $jumlahBayar,
                    'nominal_dibayar_total' => $dibayarBaru,
                    'sisa_hutang_lama' => $sisaLama,
                    'sisa_hutang_baru' => $sisaBaru,
                    'status_bayar' => $statusBaru->value,
                    'keterangan' => $catatan,
                ],
                userId: $actor->id_user,
            );

            return $locked->load(['supplier', 'user']);
        }, PenomoranService::MAX_RETRY);
    }

    /**
     * Mencatat barang keluar non-jual dengan row lock + validasi stok tanpa mengubah harga_modal.
     *
     * @param  array<string, mixed>  $data
     */
    public function catatBarangKeluarNonJual(User $actor, array $data): BarangKeluar
    {
        $this->ensureOwner($actor);

        $idBarang = (int) ($data['id_barang'] ?? 0);
        $jumlahKeluar = (int) ($data['jumlah_keluar'] ?? 0);

        if ($idBarang <= 0) {
            throw ValidationException::withMessages([
                'id_barang' => 'Barang wajib dipilih.',
            ]);
        }

        if ($jumlahKeluar <= 0) {
            throw ValidationException::withMessages([
                'jumlah_keluar' => 'Jumlah keluar harus lebih dari 0.',
            ]);
        }

        $alasan = $data['alasan_keluar'] instanceof AlasanKeluar
            ? $data['alasan_keluar']
            : AlasanKeluar::from((string) $data['alasan_keluar']);
        $tanggalKeluar = (string) ($data['tanggal_keluar'] ?? now()->toDateString());
        $keterangan = isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
            ? trim((string) $data['keterangan'])
            : null;

        return $this->penomoranService->eksekusiDenganRetry(
            function (PenomoranService $penomoran) use ($actor, $idBarang, $jumlahKeluar, $alasan, $tanggalKeluar, $keterangan): BarangKeluar {
                $barangMap = $this->stokLockService->kunciDanValidasi([
                    $idBarang => $jumlahKeluar,
                ]);

                /** @var Barang $barang */
                $barang = $barangMap->get($idBarang);
                $stokLama = (int) $barang->stok;

                $barang->kurangiStok($jumlahKeluar);

                $kodeKeluar = $penomoran->kodeKeluar();

                $barangKeluar = BarangKeluar::query()->create([
                    'id_user' => $actor->id_user,
                    'id_barang' => $barang->id_barang,
                    'kode_keluar' => $kodeKeluar,
                    'tanggal_keluar' => $tanggalKeluar,
                    'jumlah_keluar' => $jumlahKeluar,
                    'alasan_keluar' => $alasan,
                    'keterangan' => $keterangan,
                ]);

                ActivityLogService::catat(
                    aksi: 'BARANG_KELUAR',
                    modul: 'inventori',
                    referensiId: $kodeKeluar,
                    data: [
                        'id_keluar' => $barangKeluar->id_keluar,
                        'id_barang' => $barang->id_barang,
                        'nama_barang' => $barang->nama_barang,
                        'jumlah_keluar' => $jumlahKeluar,
                        'stok_lama' => $stokLama,
                        'stok_baru' => (int) $barang->stok,
                        'alasan_keluar' => $alasan->value,
                        'keterangan' => $keterangan,
                    ],
                    userId: $actor->id_user,
                );

                return $barangKeluar->load(['barang', 'user']);
            },
        );
    }

    /**
     * Ringkasan widget stok menipis untuk Dashboard Owner (stok 0 · Habis di posisi teratas).
     *
     * @return array{total: int, habis_count: int, items: Collection<int, Barang>}
     */
    public function ringkasanStokMenipis(int $limit = 5): array
    {
        $stats = Barang::query()
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END), 0) as habis_count')
            ->toBase()
            ->first();

        return [
            'total' => (int) ($stats->total_count ?? 0),
            'habis_count' => (int) ($stats->habis_count ?? 0),
            'items' => $limit > 0
                ? Barang::query()->stokMenipis()->with('kategori')->limit($limit)->get()
                : new Collection,
        ];
    }

    /**
     * Ringkasan widget hutang supplier untuk Dashboard Owner & halaman Hutang Supplier.
     *
     * @return array{total_hutang: string, belum_lunas_count: int, lewat_jatuh_tempo_count: int}
     */
    public function ringkasanHutangSupplier(): array
    {
        $summary = BarangMasuk::query()
            ->belumLunas()
            ->selectRaw('COALESCE(SUM(sisa_hutang), 0) as total_hutang')
            ->selectRaw('COUNT(*) as belum_lunas_count')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN jatuh_tempo IS NOT NULL AND DATE(jatuh_tempo) < ? THEN 1 ELSE 0 END), 0) as lewat_jatuh_tempo_count',
                [today()->toDateString()],
            )
            ->toBase()
            ->first();

        return [
            'total_hutang' => Money::normalize((string) ($summary->total_hutang ?? '0.00')),
            'belum_lunas_count' => (int) ($summary->belum_lunas_count ?? 0),
            'lewat_jatuh_tempo_count' => (int) ($summary->lewat_jatuh_tempo_count ?? 0),
        ];
    }

    /**
     * @return array{0: ?string, 1: string, 2: string, 3: StatusPembayaran}
     */
    private function hitungPembayaranMasuk(
        MetodeBayar $metodeBayar,
        string $totalBeli,
        mixed $jatuhTempoInput,
        mixed $nominalDibayarInput,
    ): array {
        if ($metodeBayar === MetodeBayar::Cash || $metodeBayar === MetodeBayar::Transfer) {
            return [null, $totalBeli, '0.00', StatusPembayaran::Lunas];
        }

        $jatuhTempo = is_string($jatuhTempoInput) && trim($jatuhTempoInput) !== ''
            ? trim($jatuhTempoInput)
            : null;

        if ($jatuhTempo === null) {
            throw ValidationException::withMessages([
                'jatuh_tempo' => 'Tanggal jatuh tempo wajib diisi untuk metode pembayaran Tempo.',
            ]);
        }

        if ($nominalDibayarInput !== null && trim((string) $nominalDibayarInput) !== '') {
            $nominalRaw = QueryFilter::normalizeDecimalString($nominalDibayarInput);
            if (preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/', $nominalRaw) !== 1) {
                throw ValidationException::withMessages([
                    'nominal_dibayar' => 'Format nominal dibayar awal tidak valid.',
                ]);
            }
            $nominalDibayar = Money::normalize($nominalRaw);
        } else {
            $nominalDibayar = '0.00';
        }

        if (Money::isNegative($nominalDibayar)) {
            throw ValidationException::withMessages([
                'nominal_dibayar' => 'Nominal dibayar awal tidak boleh bernilai negatif.',
            ]);
        }

        if (Money::compare($nominalDibayar, $totalBeli) > 0) {
            throw ValidationException::withMessages([
                'nominal_dibayar' => 'Nominal dibayar awal tidak boleh melebihi total pembelian.',
            ]);
        }

        if (Money::isPositive($totalBeli) && Money::compare($nominalDibayar, $totalBeli) === 0) {
            throw ValidationException::withMessages([
                'nominal_dibayar' => 'Pembayaran Tempo harus memiliki sisa hutang (nominal dibayar harus kurang dari total pembelian).',
            ]);
        }

        $sisaHutang = Money::sub($totalBeli, $nominalDibayar);
        $statusBayar = Money::isZero($sisaHutang)
            ? StatusPembayaran::Lunas
            : StatusPembayaran::BelumLunas;

        return [$jatuhTempo, $nominalDibayar, $sisaHutang, $statusBayar];
    }

    private function ensureOwner(User $actor): void
    {
        if (! $actor->isOwner()) {
            throw new AuthorizationException('Hanya Owner yang berwenang melakukan mutasi inventori.');
        }
    }
}
