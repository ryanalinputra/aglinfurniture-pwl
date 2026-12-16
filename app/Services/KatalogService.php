<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\User;
use App\Support\QueryFilter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class KatalogService
{
    public const PER_PAGE = 24;

    /**
     * @param  array<string, mixed>  $filter
     * @return array{
     *     jenis: string,
     *     paginator: LengthAwarePaginator,
     *     filter_opsi: array<string, mixed>
     * }
     */
    public function cari(array $filter, User $user): array
    {
        $jenis = is_scalar($filter['jenis'] ?? null) && (string) $filter['jenis'] === 'Paket' ? 'Paket' : 'Satuan';
        $perPage = isset($filter['per_page']) && is_scalar($filter['per_page']) && is_numeric($filter['per_page'])
            ? max(1, min(500, (int) $filter['per_page']))
            : self::PER_PAGE;
        $q = is_scalar($filter['q'] ?? null) ? trim((string) $filter['q']) : '';
        $qLike = QueryFilter::escapeLike($q);
        $idKategori = isset($filter['kategori']) && is_scalar($filter['kategori']) && is_numeric($filter['kategori'])
            ? (int) $filter['kategori']
            : null;
        $tipe = is_scalar($filter['tipe'] ?? null) ? trim((string) $filter['tipe']) : '';
        $atributInput = is_array($filter['atribut'] ?? null) ? $filter['atribut'] : [];

        if ($jenis === 'Paket') {
            $paginator = PaketBundling::query()
                ->with(['detailPaket.barang'])
                ->when(! $user->isOwner(), fn ($query) => $query->aktif())
                ->when($q !== '', function ($query) use ($qLike) {
                    $query->where(function ($sub) use ($qLike) {
                        $sub->where('nama_paket', 'like', "%{$qLike}%")
                            ->orWhere('deskripsi', 'like', "%{$qLike}%");
                    });
                })
                ->orderByDesc('status_aktif')
                ->orderBy('nama_paket')
                ->paginate($perPage);

            return [
                'jenis' => 'Paket',
                'paginator' => $paginator,
                'filter_opsi' => $this->opsiFilter(null),
            ];
        }

        $query = Barang::query()->with('kategori');

        if ($idKategori !== null) {
            $query->where('id_kategori', $idKategori);

            foreach ([1, 2, 3] as $slot) {
                $rawNilai = $atributInput[$slot] ?? null;
                $nilai = is_scalar($rawNilai) ? trim((string) $rawNilai) : '';
                if ($nilai !== '') {
                    $query->where("nilai_atribut_{$slot}", $nilai);
                }
            }
        }

        if ($tipe !== '') {
            $query->where('tipe_barang', $tipe);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($qLike) {
                $sub->where('nama_barang', 'like', "%{$qLike}%")
                    ->orWhere('tipe_barang', 'like', "%{$qLike}%")
                    ->orWhere('nilai_atribut_1', 'like', "%{$qLike}%")
                    ->orWhere('nilai_atribut_2', 'like', "%{$qLike}%")
                    ->orWhere('nilai_atribut_3', 'like', "%{$qLike}%");
            });
        }

        $paginator = $query
            ->orderByRaw('CASE WHEN stok > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('nama_barang')
            ->paginate($perPage);

        return [
            'jenis' => 'Satuan',
            'paginator' => $paginator,
            'filter_opsi' => $this->opsiFilter($idKategori),
        ];
    }

    /**
     * Mengembalikan opsi tipe barang & nilai atribut dinamis untuk kategori terpilih.
     *
     * @return array<string, mixed>
     */
    public function opsiFilter(?int $idKategori = null): array
    {
        $kategoriList = Kategori::query()
            ->orderBy('nama_kategori')
            ->get()
            ->map(fn (Kategori $kategori): array => [
                'id_kategori' => $kategori->id_kategori,
                'nama_kategori' => $kategori->nama_kategori,
                'label_atribut_1' => $kategori->label_atribut_1,
                'label_atribut_2' => $kategori->label_atribut_2,
                'label_atribut_3' => $kategori->label_atribut_3,
            ])
            ->values()
            ->all();

        $tipeList = Barang::query()
            ->when($idKategori !== null, fn ($query) => $query->where('id_kategori', $idKategori))
            ->whereNotNull('tipe_barang')
            ->where('tipe_barang', '!=', '')
            ->distinct()
            ->orderBy('tipe_barang')
            ->pluck('tipe_barang')
            ->values()
            ->all();

        $atributOpsi = [1 => [], 2 => [], 3 => []];
        $activeLabels = [1 => null, 2 => null, 3 => null];

        if ($idKategori !== null) {
            $selectedKategori = Kategori::query()->find($idKategori);

            if ($selectedKategori !== null) {
                foreach ([1, 2, 3] as $slot) {
                    $label = $selectedKategori->{"label_atribut_{$slot}"};
                    if (is_string($label) && trim($label) !== '') {
                        $activeLabels[$slot] = trim($label);
                        $atributOpsi[$slot] = Barang::query()
                            ->where('id_kategori', $idKategori)
                            ->whereNotNull("nilai_atribut_{$slot}")
                            ->where("nilai_atribut_{$slot}", '!=', '')
                            ->distinct()
                            ->orderBy("nilai_atribut_{$slot}")
                            ->pluck("nilai_atribut_{$slot}")
                            ->values()
                            ->all();
                    }
                }
            }
        }

        return [
            'kategori' => $kategoriList,
            'tipe' => $tipeList,
            'labels' => $activeLabels,
            'atribut' => $atributOpsi,
        ];
    }
}
