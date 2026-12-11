<?php

namespace App\Models;

use Database\Factories\KategoriFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    /** @use HasFactory<KategoriFactory> */
    use HasFactory;

    protected $table = 'kategori';

    protected $primaryKey = 'id_kategori';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama_kategori',
        'label_atribut_1',
        'label_atribut_2',
        'label_atribut_3',
        'keterangan',
    ];

    /**
     * @return HasMany<Barang, $this>
     */
    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'id_kategori', 'id_kategori');
    }

    /**
     * Mengembalikan daftar slot label atribut yang terisi (indeks 1..3).
     *
     * @return array<int, string>
     */
    public function labelAtributAktif(): array
    {
        $labels = [];

        foreach ([1, 2, 3] as $slot) {
            $value = $this->{"label_atribut_{$slot}"};
            if (is_string($value) && trim($value) !== '') {
                $labels[$slot] = trim($value);
            }
        }

        return $labels;
    }
}
