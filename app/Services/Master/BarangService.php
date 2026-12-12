<?php

namespace App\Services\Master;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class BarangService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data, ?UploadedFile $foto = null): Barang
    {
        $this->ensureOwner($actor);

        $uploadedPath = $foto !== null ? $this->storeFoto($foto) : null;

        try {
            return DB::transaction(function () use ($actor, $data, $uploadedPath): Barang {
                $kategori = Kategori::query()->findOrFail((int) $data['id_kategori']);
                $namaBarang = trim((string) $data['nama_barang']);
                $tipeBarang = $this->nullableTrim($data['tipe_barang'] ?? null);

                $this->assertUniqueIdentity((int) $kategori->id_kategori, $namaBarang, $tipeBarang);

                $atribut = $this->normalizeAtribut($kategori, $data);

                $barang = new Barang([
                    'id_kategori' => $kategori->id_kategori,
                    'nama_barang' => $namaBarang,
                    'tipe_barang' => $tipeBarang,
                    'nilai_atribut_1' => $atribut[1],
                    'nilai_atribut_2' => $atribut[2],
                    'nilai_atribut_3' => $atribut[3],
                    'foto_produk' => $uploadedPath,
                    'harga_modal' => Money::normalize((string) $data['harga_modal']),
                    'harga_jual' => Money::normalize((string) $data['harga_jual']),
                    'stok_minimum' => max(0, (int) ($data['stok_minimum'] ?? 0)),
                    'deskripsi' => $this->nullableTrim($data['deskripsi'] ?? null),
                ]);
                $barang->stok = max(0, (int) ($data['stok'] ?? 0));
                $barang->save();

                ActivityLogService::catat(
                    'BARANG_BUAT',
                    'master',
                    (string) $barang->id_barang,
                    [
                        'nama_barang' => $barang->nama_barang,
                        'tipe_barang' => $barang->tipe_barang,
                        'id_kategori' => $barang->id_kategori,
                        'harga_modal' => (string) $barang->harga_modal,
                        'harga_jual' => (string) $barang->harga_jual,
                        'stok_awal' => $barang->stok,
                    ],
                    $actor->id_user,
                );

                return $barang;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                Storage::disk('public')->delete($uploadedPath);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Barang $barang, array $data, ?UploadedFile $foto = null): Barang
    {
        $this->ensureOwner($actor);

        $uploadedPath = $foto !== null ? $this->storeFoto($foto) : null;
        $oldPhotoPath = null;

        try {
            $updated = DB::transaction(function () use ($actor, $barang, $data, $uploadedPath, &$oldPhotoPath): Barang {
                $barang->refresh();

                $kategori = Kategori::query()->findOrFail((int) $data['id_kategori']);
                $namaBarang = trim((string) $data['nama_barang']);
                $tipeBarang = $this->nullableTrim($data['tipe_barang'] ?? null);

                $this->assertUniqueIdentity(
                    (int) $kategori->id_kategori,
                    $namaBarang,
                    $tipeBarang,
                    (int) $barang->id_barang
                );

                $modalLama = Money::normalize((string) $barang->harga_modal);
                $jualLama = Money::normalize((string) $barang->harga_jual);
                $modalBaru = Money::normalize((string) $data['harga_modal']);
                $jualBaru = Money::normalize((string) $data['harga_jual']);

                $atribut = $this->normalizeAtribut($kategori, $data);

                if ($uploadedPath !== null && is_string($barang->foto_produk) && $barang->foto_produk !== '') {
                    $oldPhotoPath = $barang->foto_produk;
                }

                $barang->fill([
                    'id_kategori' => $kategori->id_kategori,
                    'nama_barang' => $namaBarang,
                    'tipe_barang' => $tipeBarang,
                    'nilai_atribut_1' => $atribut[1],
                    'nilai_atribut_2' => $atribut[2],
                    'nilai_atribut_3' => $atribut[3],
                    'foto_produk' => $uploadedPath ?? $barang->foto_produk,
                    'harga_modal' => $modalBaru,
                    'harga_jual' => $jualBaru,
                    'stok_minimum' => max(0, (int) ($data['stok_minimum'] ?? 0)),
                    'deskripsi' => $this->nullableTrim($data['deskripsi'] ?? null),
                ]);
                $barang->save();

                ActivityLogService::catat(
                    'BARANG_UBAH',
                    'master',
                    (string) $barang->id_barang,
                    [
                        'nama_barang' => $barang->nama_barang,
                        'tipe_barang' => $barang->tipe_barang,
                        'id_kategori' => $barang->id_kategori,
                    ],
                    $actor->id_user,
                );

                if (Money::compare($modalLama, $modalBaru) !== 0 || Money::compare($jualLama, $jualBaru) !== 0) {
                    ActivityLogService::catat(
                        'BARANG_HARGA_UBAH',
                        'master',
                        (string) $barang->id_barang,
                        [
                            'nama_barang' => $barang->nama_barang,
                            'harga_modal_lama' => $modalLama,
                            'harga_modal_baru' => $modalBaru,
                            'harga_jual_lama' => $jualLama,
                            'harga_jual_baru' => $jualBaru,
                        ],
                        $actor->id_user,
                    );
                }

                return $barang;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                Storage::disk('public')->delete($uploadedPath);
            }

            throw $exception;
        }

        if ($oldPhotoPath !== null) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return $updated;
    }

    public function delete(User $actor, Barang $barang): void
    {
        $this->ensureOwner($actor);

        $photoToDelete = null;

        DB::transaction(function () use ($actor, $barang, &$photoToDelete): void {
            $barang->refresh();

            $dipakaiPaket = DB::table('detail_paket')
                ->where('id_barang', $barang->id_barang)
                ->exists();

            $dipakaiMasuk = DB::table('detail_barang_masuk')
                ->where('id_barang', $barang->id_barang)
                ->exists();

            $dipakaiKeluar = DB::table('barang_keluar')
                ->where('id_barang', $barang->id_barang)
                ->exists();

            $dipakaiPenjualan = Schema::hasTable('detail_penjualan')
                && DB::table('detail_penjualan')
                    ->where('id_barang', $barang->id_barang)
                    ->exists();

            if ($dipakaiPaket || $dipakaiMasuk || $dipakaiKeluar || $dipakaiPenjualan) {
                throw ValidationException::withMessages([
                    'barang' => 'Barang tidak dapat dihapus permanen karena sudah memiliki riwayat paket bundling, inventori, atau transaksi.',
                ]);
            }

            $idBarang = (string) $barang->id_barang;
            $namaBarang = $barang->nama_barang;
            $photoToDelete = $barang->foto_produk;

            $barang->delete();

            ActivityLogService::catat(
                'BARANG_UBAH',
                'master',
                $idBarang,
                [
                    'operasi' => 'hapus',
                    'nama_barang' => $namaBarang,
                ],
                $actor->id_user,
            );
        });

        if (is_string($photoToDelete) && $photoToDelete !== '') {
            Storage::disk('public')->delete($photoToDelete);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string|null>
     */
    private function normalizeAtribut(Kategori $kategori, array $data): array
    {
        $result = [];

        foreach ([1, 2, 3] as $slot) {
            $label = $kategori->{"label_atribut_{$slot}"};
            $hasLabel = is_string($label) && trim($label) !== '';

            $result[$slot] = $hasLabel
                ? $this->nullableTrim($data["nilai_atribut_{$slot}"] ?? null)
                : null;
        }

        return $result;
    }

    private function assertUniqueIdentity(int $idKategori, string $namaBarang, ?string $tipeBarang, ?int $ignoreId = null): void
    {
        $exists = Barang::query()
            ->where('id_kategori', $idKategori)
            ->where('nama_barang', $namaBarang)
            ->when(
                $tipeBarang === null,
                fn ($query) => $query->whereNull('tipe_barang'),
                fn ($query) => $query->where('tipe_barang', $tipeBarang)
            )
            ->when($ignoreId !== null, fn ($query) => $query->where('id_barang', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'nama_barang' => 'Barang dengan kombinasi kategori, nama barang, dan tipe yang sama sudah terdaftar.',
            ]);
        }
    }

    private function storeFoto(UploadedFile $foto): string
    {
        $ext = strtolower((string) $foto->extension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages([
                'foto_produk' => 'Format foto produk harus jpg, jpeg, png, atau webp.',
            ]);
        }

        $filename = Str::uuid()->toString().'.'.$ext;
        $stored = Storage::disk('public')->putFileAs('produk', $foto, $filename);

        if ($stored === false) {
            throw ValidationException::withMessages([
                'foto_produk' => 'Gagal menyimpan berkas foto produk.',
            ]);
        }

        return $stored;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function ensureOwner(User $actor): void
    {
        if (! $actor->isOwner()) {
            throw new AuthorizationException('Hanya Owner yang berwenang mengelola data barang.');
        }
    }
}
