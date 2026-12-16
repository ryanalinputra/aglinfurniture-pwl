<?php

namespace App\Models;

use App\Support\Money;
use App\Support\QueryFilter;
use Database\Factories\BarangFactory;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Barang extends Model
{
    /** @use HasFactory<BarangFactory> */
    use HasFactory;

    protected $table = 'barang';

    protected $primaryKey = 'id_barang';

    /**
     * Kolom stok sengaja tidak dimasukkan ke $fillable agar mutasi stok
     * hanya terjadi lewat method domain di dalam transaksi terkunci.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_kategori',
        'nama_barang',
        'tipe_barang',
        'nilai_atribut_1',
        'nilai_atribut_2',
        'nilai_atribut_3',
        'foto_produk',
        'harga_modal',
        'harga_jual',
        'stok_minimum',
        'deskripsi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_modal' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'stok' => 'integer',
            'stok_minimum' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Kategori, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    /**
     * Daftar barang stok menipis (stok <= stok_minimum) dengan stok 0 paling atas.
     */
    public function scopeStokMenipis(Builder $query): Builder
    {
        return $query
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderByRaw('CASE WHEN stok = 0 THEN 0 ELSE 1 END ASC')
            ->orderByRaw('(stok_minimum - stok) DESC')
            ->orderBy('stok')
            ->orderBy('nama_barang');
    }

    /**
     * Urutan prioritas stok untuk tabel inventori Owner: 0 · Habis di posisi paling atas.
     */
    public function scopeUrutPrioritasStok(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE WHEN stok = 0 THEN 0 WHEN stok <= stok_minimum THEN 1 ELSE 2 END ASC')
            ->orderByRaw('(stok_minimum - stok) DESC')
            ->orderBy('stok')
            ->orderBy('nama_barang');
    }

    /**
     * Mengurangi stok barang (harus dipanggil dari dalam DB::transaction + lockForUpdate).
     */
    public function kurangiStok(int $qty): void
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah pengurangan stok harus lebih dari 0.');
        }

        if ($this->stok < $qty) {
            throw new DomainException(
                "Stok '{$this->nama_barang}' tidak mencukupi: tersedia {$this->stok}, dibutuhkan {$qty}."
            );
        }

        $this->stok -= $qty;
        $this->save();
    }

    /**
     * Menambah stok barang dan menghitung ulang HPP Weighted Average Cost (WAC).
     * Harus dipanggil dari dalam DB::transaction + lockForUpdate.
     */
    public function tambahStok(int $qty, int|float|string $hargaBeliSatuan): void
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah penambahan stok harus lebih dari 0.');
        }

        $hargaBeli = QueryFilter::normalizeDecimalString($hargaBeliSatuan);
        if (preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/', $hargaBeli) !== 1 || Money::isNegative($hargaBeli)) {
            throw new InvalidArgumentException('Harga beli satuan tidak valid atau bernilai negatif.');
        }

        $hargaBeliNormalized = Money::normalize($hargaBeli, 6);
        $stokLama = (int) $this->stok;

        if ($stokLama <= 0) {
            $modalBaru = Money::normalize($hargaBeliNormalized);
        } else {
            $modalLama = Money::normalize((string) ($this->harga_modal ?? '0.00'));
            $totalNilaiLama = bcmul((string) $stokLama, $modalLama, 6);
            $totalNilaiMasuk = bcmul((string) $qty, $hargaBeliNormalized, 6);
            $totalNilai = bcadd($totalNilaiLama, $totalNilaiMasuk, 6);
            $totalStok = bcadd((string) $stokLama, (string) $qty, 0);

            $modalBaru = Money::div($totalNilai, $totalStok);
        }

        $this->harga_modal = $modalBaru;
        $this->stok = $stokLama + $qty;
        $this->save();
    }
}
