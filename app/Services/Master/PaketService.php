<?php

namespace App\Services\Master;

use App\Models\DetailPaket;
use App\Models\PaketBundling;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\MediaStorage;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaketService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data, ?UploadedFile $foto = null): PaketBundling
    {
        $this->ensureOwner($actor);

        $uploadedPath = $foto !== null ? $this->storeFoto($foto) : null;

        try {
            return DB::transaction(function () use ($actor, $data, $uploadedPath): PaketBundling {
                $paket = PaketBundling::query()->create([
                    'nama_paket' => trim((string) $data['nama_paket']),
                    'foto_paket' => $uploadedPath,
                    'harga_paket' => Money::normalize((string) $data['harga_paket']),
                    'status_aktif' => array_key_exists('status_aktif', $data) ? (bool) $data['status_aktif'] : true,
                    'deskripsi' => $this->nullableTrim($data['deskripsi'] ?? null),
                ]);

                $komposisi = $this->normalizeItems($data['items'] ?? []);

                foreach ($komposisi as $idBarang => $jumlahItem) {
                    DetailPaket::query()->create([
                        'id_paket' => $paket->id_paket,
                        'id_barang' => $idBarang,
                        'jumlah_item' => $jumlahItem,
                    ]);
                }

                $paket->load('detailPaket.barang');

                ActivityLogService::catat(
                    'PAKET_UBAH',
                    'master',
                    (string) $paket->id_paket,
                    [
                        'operasi' => 'buat',
                        'nama_paket' => $paket->nama_paket,
                        'harga_paket' => (string) $paket->harga_paket,
                        'status_aktif' => $paket->status_aktif,
                        'komposisi' => $komposisi,
                    ],
                    $actor->id_user,
                );

                return $paket;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                MediaStorage::delete($uploadedPath);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, PaketBundling $paket, array $data, ?UploadedFile $foto = null): PaketBundling
    {
        $this->ensureOwner($actor);

        $uploadedPath = $foto !== null ? $this->storeFoto($foto) : null;
        $oldPhotoPath = null;

        try {
            $updated = DB::transaction(function () use ($actor, $paket, $data, $uploadedPath, &$oldPhotoPath): PaketBundling {
                /** @var PaketBundling $paket */
                $paket = PaketBundling::query()
                    ->whereKey($paket->id_paket)
                    ->lockForUpdate()
                    ->firstOrFail();
                $paket->load('detailPaket');

                $komposisiLama = $this->canonicalDetailMap($paket);
                $komposisiBaru = $this->normalizeItems($data['items'] ?? []);
                $komposisiBerubah = $komposisiLama !== $komposisiBaru;

                if ($komposisiBerubah && $paket->sudahPernahTerjual()) {
                    throw ValidationException::withMessages([
                        'items' => 'Komposisi paket yang sudah pernah terjual tidak dapat diubah. Nonaktifkan paket ini dan buat paket baru.',
                    ]);
                }

                $sebelum = [
                    'nama_paket' => $paket->nama_paket,
                    'harga_paket' => (string) $paket->harga_paket,
                    'status_aktif' => $paket->status_aktif,
                    'komposisi' => $komposisiLama,
                ];

                if ($uploadedPath !== null && is_string($paket->foto_paket) && $paket->foto_paket !== '') {
                    $oldPhotoPath = $paket->foto_paket;
                }

                $paket->fill([
                    'nama_paket' => trim((string) $data['nama_paket']),
                    'foto_paket' => $uploadedPath ?? $paket->foto_paket,
                    'harga_paket' => Money::normalize((string) $data['harga_paket']),
                    'status_aktif' => array_key_exists('status_aktif', $data)
                        ? (bool) $data['status_aktif']
                        : $paket->status_aktif,
                    'deskripsi' => $this->nullableTrim($data['deskripsi'] ?? null),
                ]);
                $paket->save();

                if ($komposisiBerubah) {
                    DetailPaket::query()->where('id_paket', $paket->id_paket)->delete();

                    foreach ($komposisiBaru as $idBarang => $jumlahItem) {
                        DetailPaket::query()->create([
                            'id_paket' => $paket->id_paket,
                            'id_barang' => $idBarang,
                            'jumlah_item' => $jumlahItem,
                        ]);
                    }
                }

                $paket->load('detailPaket.barang');

                ActivityLogService::catat(
                    'PAKET_UBAH',
                    'master',
                    (string) $paket->id_paket,
                    [
                        'operasi' => 'ubah',
                        'nama_paket' => $paket->nama_paket,
                        'sebelum' => $sebelum,
                        'sesudah' => [
                            'nama_paket' => $paket->nama_paket,
                            'harga_paket' => (string) $paket->harga_paket,
                            'status_aktif' => $paket->status_aktif,
                            'komposisi' => $komposisiBaru,
                        ],
                    ],
                    $actor->id_user,
                );

                return $paket;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                MediaStorage::delete($uploadedPath);
            }

            throw $exception;
        }

        if ($oldPhotoPath !== null) {
            MediaStorage::delete($oldPhotoPath);
        }

        return $updated;
    }

    public function toggleAktif(User $actor, PaketBundling $paket): PaketBundling
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $paket): PaketBundling {
            $paket->refresh();
            $paket->status_aktif = ! $paket->status_aktif;
            $paket->save();

            ActivityLogService::catat(
                'PAKET_UBAH',
                'master',
                (string) $paket->id_paket,
                [
                    'operasi' => $paket->status_aktif ? 'aktifkan' : 'nonaktifkan',
                    'nama_paket' => $paket->nama_paket,
                    'status_aktif' => $paket->status_aktif,
                ],
                $actor->id_user,
            );

            return $paket;
        });
    }

    public function delete(User $actor, PaketBundling $paket): void
    {
        $this->ensureOwner($actor);

        $photoToDelete = null;

        DB::transaction(function () use ($actor, $paket, &$photoToDelete): void {
            /** @var PaketBundling $paket */
            $paket = PaketBundling::query()
                ->whereKey($paket->id_paket)
                ->lockForUpdate()
                ->firstOrFail();

            if ($paket->sudahPernahTerjual()) {
                throw ValidationException::withMessages([
                    'paket' => 'Paket yang sudah pernah terjual tidak dapat dihapus. Nonaktifkan paket ini sebagai gantinya.',
                ]);
            }

            $idPaket = (string) $paket->id_paket;
            $namaPaket = $paket->nama_paket;
            $photoToDelete = $paket->foto_paket;

            $paket->delete();

            ActivityLogService::catat(
                'PAKET_UBAH',
                'master',
                $idPaket,
                [
                    'operasi' => 'hapus',
                    'nama_paket' => $namaPaket,
                ],
                $actor->id_user,
            );
        });

        if (is_string($photoToDelete) && $photoToDelete !== '') {
            MediaStorage::delete($photoToDelete);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, int>
     */
    private function normalizeItems(array $items): array
    {
        $map = [];

        foreach ($items as $item) {
            $idBarang = (int) ($item['id_barang'] ?? 0);
            $jumlahItem = (int) ($item['jumlah_item'] ?? 0);

            if ($idBarang > 0 && $jumlahItem > 0) {
                $map[$idBarang] = $jumlahItem;
            }
        }

        ksort($map);

        if ($map === []) {
            throw ValidationException::withMessages([
                'items' => 'Paket bundling harus memuat minimal satu barang komponen yang valid.',
            ]);
        }

        return $map;
    }

    /**
     * @return array<int, int>
     */
    private function canonicalDetailMap(PaketBundling $paket): array
    {
        $map = [];

        foreach ($paket->detailPaket as $detail) {
            $map[(int) $detail->id_barang] = (int) $detail->jumlah_item;
        }

        ksort($map);

        if ($map === []) {
            throw ValidationException::withMessages([
                'items' => 'Paket bundling harus memuat minimal satu barang komponen yang valid.',
            ]);
        }

        return $map;
    }

    private function storeFoto(UploadedFile $foto): string
    {
        $ext = strtolower((string) $foto->extension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages([
                'foto_paket' => 'Format foto paket harus jpg, jpeg, png, atau webp.',
            ]);
        }

        $filename = Str::uuid()->toString().'.'.$ext;
        $stored = Storage::disk('public')->putFileAs('paket', $foto, $filename);

        if ($stored === false) {
            throw ValidationException::withMessages([
                'foto_paket' => 'Gagal menyimpan berkas foto paket.',
            ]);
        }

        MediaStorage::storeUploadedFile($stored, $foto);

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
            throw new AuthorizationException('Hanya Owner yang berwenang mengelola paket bundling.');
        }
    }
}
