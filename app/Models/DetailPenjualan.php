<?php

namespace App\Models;

use App\Enums\TipeItem;
use Database\Factories\DetailPenjualanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenjualan extends Model
{
    /** @use HasFactory<DetailPenjualanFactory> */
    use HasFactory;

    protected $table = 'detail_penjualan';

    protected $primaryKey = 'id_detail';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_transaksi',
        'id_barang',
        'id_paket',
        'tipe_item',
        'jumlah',
        'harga_normal',
        'harga_deal',
        'harga_modal_satuan',
        'subtotal',
        'is_bonus',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe_item' => TipeItem::class,
            'jumlah' => 'integer',
            'harga_normal' => 'decimal:2',
            'harga_deal' => 'decimal:2',
            'harga_modal_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'is_bonus' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<TransaksiPenjualan, $this>
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiPenjualan::class, 'id_transaksi', 'id_transaksi');
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    /**
     * @return BelongsTo<PaketBundling, $this>
     */
    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketBundling::class, 'id_paket', 'id_paket');
    }
}
