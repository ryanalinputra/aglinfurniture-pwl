<?php

namespace App\Models;

use Database\Factories\DetailBarangMasukFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailBarangMasuk extends Model
{
    /** @use HasFactory<DetailBarangMasukFactory> */
    use HasFactory;

    protected $table = 'detail_barang_masuk';

    protected $primaryKey = 'id_detail_masuk';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_masuk',
        'id_barang',
        'jumlah_masuk',
        'harga_beli_satuan',
        'subtotal_beli',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_masuk' => 'integer',
            'harga_beli_satuan' => 'decimal:2',
            'subtotal_beli' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<BarangMasuk, $this>
     */
    public function barangMasuk(): BelongsTo
    {
        return $this->belongsTo(BarangMasuk::class, 'id_masuk', 'id_masuk');
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}
