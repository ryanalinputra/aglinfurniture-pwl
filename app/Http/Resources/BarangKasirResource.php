<?php

namespace App\Http\Resources;

use App\Models\Barang;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Resource barang untuk Kasir — WAJIB tidak pernah menyertakan harga_modal (FR-CAT-04, AC-2.3).
 *
 * @mixin Barang
 */
class BarangKasirResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $atribut = [];
        $labels = $this->kategori?->labelAtributAktif() ?? [];

        foreach ($labels as $slot => $label) {
            $nilai = $this->{"nilai_atribut_{$slot}"};
            if (is_string($nilai) && trim($nilai) !== '') {
                $atribut[] = [
                    'slot' => $slot,
                    'label' => $label,
                    'nilai' => $nilai,
                ];
            }
        }

        $fotoUrl = is_string($this->foto_produk) && $this->foto_produk !== ''
            ? Storage::disk('public')->url($this->foto_produk)
            : null;

        return [
            'id_barang' => $this->id_barang,
            'id_kategori' => $this->id_kategori,
            'kategori_nama' => $this->kategori?->nama_kategori,
            'nama_barang' => $this->nama_barang,
            'tipe_barang' => $this->tipe_barang,
            'atribut' => $atribut,
            'nilai_atribut_1' => $this->nilai_atribut_1,
            'nilai_atribut_2' => $this->nilai_atribut_2,
            'nilai_atribut_3' => $this->nilai_atribut_3,
            'foto_url' => $fotoUrl,
            'harga_jual' => Money::normalize((string) $this->harga_jual),
            'harga_jual_formatted' => Money::formatRupiah((string) $this->harga_jual),
            'stok' => (int) $this->stok,
            'stok_minimum' => (int) $this->stok_minimum,
            'habis' => (int) $this->stok <= 0,
            'deskripsi' => $this->deskripsi,
            'jenis' => 'Satuan',
        ];
    }
}
