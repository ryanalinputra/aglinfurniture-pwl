<?php

namespace App\Http\Resources;

use App\Models\Barang;
use App\Support\Money;
use Illuminate\Http\Request;

/**
 * Resource barang untuk Owner — menyertakan harga_modal di samping payload dasar.
 *
 * @mixin Barang
 */
class BarangOwnerResource extends BarangKasirResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'harga_modal' => Money::normalize((string) $this->harga_modal),
            'harga_modal_formatted' => Money::formatRupiah((string) $this->harga_modal),
        ]);
    }
}
