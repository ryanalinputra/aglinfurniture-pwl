<?php

namespace App\Http\Resources;

use App\Models\PaketBundling;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Resource paket bundling — menyembunyikan total_modal saat diakses oleh Kasir.
 *
 * @mixin PaketBundling
 */
class PaketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isOwner = (bool) $request->user()?->isOwner();
        $stokEfektif = $this->stokEfektif();
        $fotoUrl = is_string($this->foto_paket) && $this->foto_paket !== ''
            ? Storage::disk('public')->url($this->foto_paket)
            : null;

        $komponen = $this->detailPaket
            ->map(function ($detail): array {
                return [
                    'id_barang' => $detail->id_barang,
                    'nama_barang' => $detail->barang?->nama_barang,
                    'tipe_barang' => $detail->barang?->tipe_barang,
                    'jumlah_item' => (int) $detail->jumlah_item,
                    'stok_barang' => (int) ($detail->barang?->stok ?? 0),
                ];
            })
            ->values()
            ->all();

        $payload = [
            'id_paket' => $this->id_paket,
            'nama_paket' => $this->nama_paket,
            'foto_url' => $fotoUrl,
            'harga_paket' => Money::normalize((string) $this->harga_paket),
            'harga_paket_formatted' => Money::formatRupiah((string) $this->harga_paket),
            'status_aktif' => (bool) $this->status_aktif,
            'stok_efektif' => $stokEfektif,
            'habis' => $stokEfektif <= 0,
            'deskripsi' => $this->deskripsi,
            'komponen' => $komponen,
            'jenis' => 'Paket',
        ];

        if ($isOwner) {
            $totalModal = $this->hitungTotalModalPaket();
            $payload['total_modal'] = $totalModal;
            $payload['total_modal_formatted'] = Money::formatRupiah($totalModal);
        }

        return $payload;
    }
}
