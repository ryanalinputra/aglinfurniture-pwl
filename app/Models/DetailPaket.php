<?php

namespace App\Models;

use Database\Factories\DetailPaketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPaket extends Model
{
    /** @use HasFactory<DetailPaketFactory> */
    use HasFactory;

    protected $table = 'detail_paket';

    protected $primaryKey = 'id_detail_paket';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_paket',
        'id_barang',
        'jumlah_item',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_item' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PaketBundling, $this>
     */
    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketBundling::class, 'id_paket', 'id_paket');
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}
