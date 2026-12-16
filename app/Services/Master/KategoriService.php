<?php

namespace App\Services\Master;

use App\Models\Kategori;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KategoriService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Kategori
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $data): Kategori {
            $kategori = Kategori::query()->create($this->normalizePayload($data));

            ActivityLogService::catat(
                'KATEGORI_UBAH',
                'master',
                (string) $kategori->id_kategori,
                [
                    'operasi' => 'buat',
                    'nama_kategori' => $kategori->nama_kategori,
                    'label_atribut' => $kategori->labelAtributAktif(),
                ],
                $actor->id_user,
            );

            return $kategori;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Kategori $kategori, array $data): Kategori
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $kategori, $data): Kategori {
            $kategori->refresh();

            $sebelum = [
                'nama_kategori' => $kategori->nama_kategori,
                'label_atribut_1' => $kategori->label_atribut_1,
                'label_atribut_2' => $kategori->label_atribut_2,
                'label_atribut_3' => $kategori->label_atribut_3,
            ];

            $kategori->fill($this->normalizePayload($data));
            $kategori->save();

            ActivityLogService::catat(
                'KATEGORI_UBAH',
                'master',
                (string) $kategori->id_kategori,
                [
                    'operasi' => 'ubah',
                    'nama_kategori' => $kategori->nama_kategori,
                    'sebelum' => $sebelum,
                    'sesudah' => [
                        'nama_kategori' => $kategori->nama_kategori,
                        'label_atribut_1' => $kategori->label_atribut_1,
                        'label_atribut_2' => $kategori->label_atribut_2,
                        'label_atribut_3' => $kategori->label_atribut_3,
                    ],
                ],
                $actor->id_user,
            );

            return $kategori;
        });
    }

    public function delete(User $actor, Kategori $kategori): void
    {
        $this->ensureOwner($actor);

        DB::transaction(function () use ($actor, $kategori): void {
            $kategori->refresh();

            if ($kategori->barang()->exists()) {
                throw ValidationException::withMessages([
                    'kategori' => 'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.',
                ]);
            }

            $idKategori = (string) $kategori->id_kategori;
            $namaKategori = $kategori->nama_kategori;

            $kategori->delete();

            ActivityLogService::catat(
                'KATEGORI_UBAH',
                'master',
                $idKategori,
                [
                    'operasi' => 'hapus',
                    'nama_kategori' => $namaKategori,
                ],
                $actor->id_user,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data): array
    {
        return [
            'nama_kategori' => trim((string) $data['nama_kategori']),
            'label_atribut_1' => $this->nullableTrim($data['label_atribut_1'] ?? null),
            'label_atribut_2' => $this->nullableTrim($data['label_atribut_2'] ?? null),
            'label_atribut_3' => $this->nullableTrim($data['label_atribut_3'] ?? null),
            'keterangan' => $this->nullableTrim($data['keterangan'] ?? null),
        ];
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
            throw new AuthorizationException('Hanya Owner yang berwenang mengelola kategori produk.');
        }
    }
}
