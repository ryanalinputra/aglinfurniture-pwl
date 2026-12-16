<?php

namespace App\Models;

use App\Enums\AlasanKeluar;
use Database\Factories\BarangKeluarFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangKeluar extends Model
{
    /** @use HasFactory<BarangKeluarFactory> */
    use HasFactory;

    protected $table = 'barang_keluar';

    protected $primaryKey = 'id_keluar';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'id_barang',
        'kode_keluar',
        'tanggal_keluar',
        'jumlah_keluar',
        'alasan_keluar',
        'keterangan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_keluar' => 'date',
            'jumlah_keluar' => 'integer',
            'alasan_keluar' => AlasanKeluar::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }
}
