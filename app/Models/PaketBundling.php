<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\PaketBundlingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PaketBundling extends Model
{
    /** @use HasFactory<PaketBundlingFactory> */
    use HasFactory;

    protected $table = 'paket_bundling';

    protected $primaryKey = 'id_paket';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama_paket',
        'foto_paket',
        'harga_paket',
        'status_aktif',
        'deskripsi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_paket' => 'decimal:2',
            'status_aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<DetailPaket, $this>
     */
    public function detailPaket(): HasMany
    {
        return $this->hasMany(DetailPaket::class, 'id_paket', 'id_paket');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    /**
     * Menghitung total modal untuk 1 unit paket berdasarkan harga_modal komponen saat ini.
     */
    public function hitungTotalModalPaket(): string
    {
        $details = $this->relationLoaded('detailPaket')
            ? $this->detailPaket
            : $this->detailPaket()->with('barang')->get();

        $totalModal = '0.00';

        foreach ($details as $detail) {
            if (! $detail->relationLoaded('barang')) {
                $detail->load('barang');
            }

            if ($detail->barang === null) {
                continue;
            }

            $subtotalKomponen = Money::mul(
                (string) $detail->jumlah_item,
                (string) $detail->barang->harga_modal,
            );
            $totalModal = Money::add($totalModal, $subtotalKomponen);
        }

        return $totalModal;
    }

    /**
     * Menghitung stok efektif paket = min_k floor(barang_k.stok / jumlah_item_k).
     */
    public function stokEfektif(): int
    {
        $details = $this->relationLoaded('detailPaket')
            ? $this->detailPaket
            : $this->detailPaket()->with('barang')->get();

        if ($details->isEmpty()) {
            return 0;
        }

        $minStok = null;

        foreach ($details as $detail) {
            if (! $detail->relationLoaded('barang')) {
                $detail->load('barang');
            }

            if ($detail->barang === null || $detail->jumlah_item <= 0) {
                return 0;
            }

            $kapasitas = intdiv(max(0, (int) $detail->barang->stok), (int) $detail->jumlah_item);
            $minStok = $minStok === null ? $kapasitas : min($minStok, $kapasitas);
        }

        return $minStok ?? 0;
    }

    /**
     * Menentukan apakah paket sudah pernah terjual di detail_penjualan (aturan immutable BR-11).
     */
    public function sudahPernahTerjual(): bool
    {
        return DB::table('detail_penjualan')
            ->where('id_paket', $this->id_paket)
            ->exists();
    }
}
