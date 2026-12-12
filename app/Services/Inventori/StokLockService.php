<?php

namespace App\Services\Inventori;

use App\Enums\TipeItem;
use App\Exceptions\StokTidakCukupException;
use App\Models\Barang;
use App\Models\PaketBundling;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class StokLockService
{
    /**
     * Mengunci baris barang secara berurutan menaik berdasarkan id_barang (mencegah deadlock).
     * Harus dipanggil di dalam DB::transaction().
     *
     * @param  array<int, int|string>  $barangIds
     * @return Collection<int, Barang>
     */
    public function kunciBarang(array $barangIds): Collection
    {
        $ids = array_values(array_unique(array_map(static fn (int|string $id): int => (int) $id, $barangIds)));

        foreach ($ids as $id) {
            if ($id <= 0) {
                throw new InvalidArgumentException('ID barang harus berupa bilangan bulat positif.');
            }
        }

        if ($ids === []) {
            return new Collection;
        }

        sort($ids);

        $barangMap = Barang::query()
            ->whereIn('id_barang', $ids)
            ->orderBy('id_barang')
            ->lockForUpdate()
            ->get()
            ->keyBy('id_barang');

        foreach ($ids as $id) {
            if (! $barangMap->has($id)) {
                throw new InvalidArgumentException("Barang dengan ID {$id} tidak ditemukan.");
            }
        }

        return $barangMap;
    }

    /**
     * Mengagregasi kebutuhan stok satuan dan komponen paket per id_barang, terurut id_barang menaik.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  Collection<int, PaketBundling>|array<int, PaketBundling>  $paketMap
     * @return array<int, array{id_barang: int, kebutuhan: int, nama_paket: list<string>}>
     */
    public function agregasiKebutuhan(array $items, Collection|array $paketMap = []): array
    {
        $resolvedPaketMap = $this->resolvePaketMap($items, $paketMap);
        $kebutuhan = [];

        foreach ($items as $item) {
            $tipeRaw = $item['tipe_item'] ?? TipeItem::Satuan->value;
            $tipe = $tipeRaw instanceof TipeItem ? $tipeRaw : TipeItem::from((string) $tipeRaw);
            $jumlah = (int) ($item['jumlah'] ?? 0);

            if ($jumlah <= 0) {
                throw new InvalidArgumentException('Jumlah item harus lebih dari 0.');
            }

            if ($tipe === TipeItem::Satuan) {
                $idBarang = (int) ($item['id_barang'] ?? 0);
                if ($idBarang <= 0) {
                    throw new InvalidArgumentException('ID barang pada item satuan tidak valid.');
                }

                $this->tambahKebutuhan($kebutuhan, $idBarang, $jumlah);

                continue;
            }

            $idPaket = (int) ($item['id_paket'] ?? 0);
            $paket = $resolvedPaketMap[$idPaket] ?? null;

            if (! $paket instanceof PaketBundling) {
                throw new InvalidArgumentException("Paket bundling dengan ID {$idPaket} tidak ditemukan.");
            }

            if (! $paket->status_aktif) {
                throw new DomainException("Paket bundling '{$paket->nama_paket}' tidak aktif.");
            }

            $details = $paket->relationLoaded('detailPaket')
                ? $paket->detailPaket
                : $paket->detailPaket()->get();

            if ($details->isEmpty()) {
                throw new DomainException("Paket bundling '{$paket->nama_paket}' belum memiliki komponen barang.");
            }

            foreach ($details as $detail) {
                $qtyKomponen = $jumlah * (int) $detail->jumlah_item;
                $this->tambahKebutuhan($kebutuhan, (int) $detail->id_barang, $qtyKomponen, $paket->nama_paket);
            }
        }

        ksort($kebutuhan);

        return $kebutuhan;
    }

    /**
     * Mengunci seluruh barang yang dibutuhkan secara urut id_barang lalu memvalidasi kecukupan stok.
     *
     * @param  array<int, int|array{id_barang?: int, kebutuhan: int, nama_paket?: list<string>}>  $kebutuhan
     * @return Collection<int, Barang>
     */
    public function kunciDanValidasi(array $kebutuhan): Collection
    {
        $normalized = $this->normalisasiKebutuhan($kebutuhan);

        if ($normalized === []) {
            return new Collection;
        }

        $barangMap = $this->kunciBarang(array_keys($normalized));

        foreach ($normalized as $idBarang => $detail) {
            /** @var Barang $barang */
            $barang = $barangMap->get($idBarang);
            $tersedia = (int) $barang->stok;

            if ($tersedia < $detail['kebutuhan']) {
                throw new StokTidakCukupException(
                    idBarang: (int) $barang->id_barang,
                    namaBarang: $barang->nama_barang,
                    stokTersedia: $tersedia,
                    kebutuhan: $detail['kebutuhan'],
                    namaPaket: $detail['nama_paket'],
                );
            }
        }

        return $barangMap;
    }

    /**
     * Agregasi kebutuhan satuan + komponen paket lalu kunci dan validasi stok dalam satu panggilan.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  Collection<int, PaketBundling>|array<int, PaketBundling>  $paketMap
     * @return Collection<int, Barang>
     */
    public function kunciDanValidasiDariItems(array $items, Collection|array $paketMap = []): Collection
    {
        $kebutuhan = $this->agregasiKebutuhan($items, $paketMap);

        return $this->kunciDanValidasi($kebutuhan);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  Collection<int, PaketBundling>|array<int, PaketBundling>  $paketMap
     * @return array<int, PaketBundling>
     */
    private function resolvePaketMap(array $items, Collection|array $paketMap): array
    {
        $resolved = [];
        foreach ($paketMap as $key => $paket) {
            if ($paket instanceof PaketBundling) {
                $resolved[(int) $paket->id_paket] = $paket;
            } elseif (is_int($key) && $paket instanceof PaketBundling) {
                $resolved[$key] = $paket;
            }
        }

        $missingPaketIds = [];
        foreach ($items as $item) {
            $tipeRaw = $item['tipe_item'] ?? TipeItem::Satuan->value;
            $tipe = $tipeRaw instanceof TipeItem ? $tipeRaw : TipeItem::from((string) $tipeRaw);

            if ($tipe !== TipeItem::Paket) {
                continue;
            }

            $idPaket = (int) ($item['id_paket'] ?? 0);
            if ($idPaket > 0 && ! isset($resolved[$idPaket])) {
                $missingPaketIds[] = $idPaket;
            }
        }

        $missingPaketIds = array_values(array_unique($missingPaketIds));
        if ($missingPaketIds !== []) {
            $loaded = PaketBundling::query()
                ->with('detailPaket')
                ->whereIn('id_paket', $missingPaketIds)
                ->get();

            foreach ($loaded as $paket) {
                $resolved[(int) $paket->id_paket] = $paket;
            }
        }

        return $resolved;
    }

    /**
     * @param  array<int, array{id_barang: int, kebutuhan: int, nama_paket: list<string>}>  $kebutuhan
     */
    private function tambahKebutuhan(array &$kebutuhan, int $idBarang, int $jumlah, ?string $namaPaket = null): void
    {
        if (! isset($kebutuhan[$idBarang])) {
            $kebutuhan[$idBarang] = [
                'id_barang' => $idBarang,
                'kebutuhan' => 0,
                'nama_paket' => [],
            ];
        }

        $kebutuhan[$idBarang]['kebutuhan'] += $jumlah;

        if ($namaPaket !== null && ! in_array($namaPaket, $kebutuhan[$idBarang]['nama_paket'], true)) {
            $kebutuhan[$idBarang]['nama_paket'][] = $namaPaket;
        }
    }

    /**
     * @param  array<int, int|array{id_barang?: int, kebutuhan: int, nama_paket?: list<string>}>  $kebutuhan
     * @return array<int, array{kebutuhan: int, nama_paket: list<string>}>
     */
    private function normalisasiKebutuhan(array $kebutuhan): array
    {
        $normalized = [];

        foreach ($kebutuhan as $idBarangKey => $entry) {
            $idBarang = is_array($entry) && isset($entry['id_barang'])
                ? (int) $entry['id_barang']
                : (int) $idBarangKey;

            $qty = is_array($entry) ? (int) ($entry['kebutuhan'] ?? 0) : (int) $entry;
            $namaPaket = is_array($entry) && isset($entry['nama_paket']) && is_array($entry['nama_paket'])
                ? array_values(array_unique(array_map('strval', $entry['nama_paket'])))
                : [];

            if ($idBarang <= 0) {
                throw new InvalidArgumentException('ID barang pada kebutuhan stok tidak valid.');
            }

            if ($qty <= 0) {
                throw new InvalidArgumentException("Kebutuhan stok untuk barang ID {$idBarang} harus lebih dari 0.");
            }

            if (! isset($normalized[$idBarang])) {
                $normalized[$idBarang] = [
                    'kebutuhan' => 0,
                    'nama_paket' => [],
                ];
            }

            $normalized[$idBarang]['kebutuhan'] += $qty;
            foreach ($namaPaket as $nama) {
                if ($nama !== '' && ! in_array($nama, $normalized[$idBarang]['nama_paket'], true)) {
                    $normalized[$idBarang]['nama_paket'][] = $nama;
                }
            }
        }

        ksort($normalized);

        return $normalized;
    }
}
