<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use Database\Factories\BarangMasukFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BarangMasuk extends Model
{
    /** @use HasFactory<BarangMasukFactory> */
    use HasFactory;

    protected $table = 'barang_masuk';

    protected $primaryKey = 'id_masuk';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'id_supplier',
        'no_nota_beli',
        'tanggal_masuk',
        'jatuh_tempo',
        'total_beli',
        'nominal_dibayar',
        'sisa_hutang',
        'metode_bayar',
        'status_bayar',
        'keterangan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'jatuh_tempo' => 'date',
            'total_beli' => 'decimal:2',
            'nominal_dibayar' => 'decimal:2',
            'sisa_hutang' => 'decimal:2',
            'metode_bayar' => MetodeBayar::class,
            'status_bayar' => StatusPembayaran::class,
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
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'id_supplier', 'id_supplier');
    }

    /**
     * @return HasMany<DetailBarangMasuk, $this>
     */
    public function detailBarangMasuk(): HasMany
    {
        return $this->hasMany(DetailBarangMasuk::class, 'id_masuk', 'id_masuk');
    }

    public function scopeBelumLunas(Builder $query): Builder
    {
        return $query->where('status_bayar', StatusPembayaran::BelumLunas->value);
    }

    public function scopeJatuhTempoTerlewat(Builder $query): Builder
    {
        return $query
            ->belumLunas()
            ->whereNotNull('jatuh_tempo')
            ->whereDate('jatuh_tempo', '<', today());
    }
}
