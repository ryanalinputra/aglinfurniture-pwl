<?php

namespace App\Models;

use App\Enums\JenisPembayaran;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use Database\Factories\TransaksiPenjualanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiPenjualan extends Model
{
    /** @use HasFactory<TransaksiPenjualanFactory> */
    use HasFactory;

    protected $table = 'transaksi_penjualan';

    protected $primaryKey = 'id_transaksi';

    /**
     * Kolom turunan (total_*, nominal_dibayar, sisa_piutang, status_*) hanya
     * diisi oleh PenjualanService dari hasil PerhitunganTransaksiService,
     * bukan dari input klien.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'id_pelanggan',
        'no_faktur',
        'tanggal_transaksi',
        'jenis_pembayaran',
        'nominal_dibayar',
        'status_pembayaran',
        'status_barang',
        'status_transaksi',
        'catatan_bonus',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'datetime',
            'jenis_pembayaran' => JenisPembayaran::class,
            'status_pembayaran' => StatusPembayaran::class,
            'status_barang' => StatusBarang::class,
            'status_transaksi' => StatusTransaksi::class,
            'total_harga_awal' => 'decimal:2',
            'total_diskon_nego' => 'decimal:2',
            'total_akhir' => 'decimal:2',
            'total_modal' => 'decimal:2',
            'nominal_dibayar' => 'decimal:2',
            'sisa_piutang' => 'decimal:2',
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
     * @return BelongsTo<Pelanggan, $this>
     */
    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    /**
     * @return HasMany<DetailPenjualan, $this>
     */
    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'id_transaksi', 'id_transaksi')
            ->orderBy('id_detail');
    }

    public function scopeSelesai(Builder $query): Builder
    {
        return $query->where('status_transaksi', StatusTransaksi::Selesai->value);
    }

    public function scopeDibatalkan(Builder $query): Builder
    {
        return $query->where('status_transaksi', StatusTransaksi::Dibatalkan->value);
    }

    public function scopeBelumLunas(Builder $query): Builder
    {
        return $query
            ->where('status_transaksi', StatusTransaksi::Selesai->value)
            ->where('status_pembayaran', StatusPembayaran::BelumLunas->value)
            ->where('sisa_piutang', '>', 0);
    }

    public function isSelesai(): bool
    {
        return $this->status_transaksi === StatusTransaksi::Selesai;
    }

    public function isDibatalkan(): bool
    {
        return $this->status_transaksi === StatusTransaksi::Dibatalkan;
    }

    public function bisaDilunasi(): bool
    {
        return $this->isSelesai()
            && $this->status_pembayaran === StatusPembayaran::BelumLunas
            && bccomp((string) $this->sisa_piutang, '0', 2) === 1;
    }

    public function bisaDibatalkan(): bool
    {
        return $this->isSelesai();
    }

    public function sudahTuntas(): bool
    {
        return $this->isSelesai()
            && $this->status_pembayaran === StatusPembayaran::Lunas
            && in_array($this->status_barang, [
                StatusBarang::SudahDiambil,
                StatusBarang::SudahDikirim,
                StatusBarang::Dikirim,
            ], true);
    }

    public function statusTampilan(): string
    {
        if ($this->isDibatalkan()) {
            return StatusTransaksi::Dibatalkan->value;
        }

        return $this->sudahTuntas()
            ? StatusTransaksi::Selesai->value
            : 'Diproses';
    }
}
