<?php

namespace App\Services\Master;

use App\Models\Pelanggan;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PelangganService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Pelanggan
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $data): Pelanggan {
            $pelanggan = Pelanggan::query()->create($this->normalizePayload($data));

            ActivityLogService::catat(
                'PELANGGAN_UBAH',
                'pelanggan',
                (string) $pelanggan->id_pelanggan,
                [
                    'operasi' => 'buat',
                    'nama_pelanggan' => $pelanggan->nama_pelanggan,
                ],
                $actor->id_user,
            );

            return $pelanggan;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Pelanggan $pelanggan, array $data): Pelanggan
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $pelanggan, $data): Pelanggan {
            $pelanggan->refresh();
            $pelanggan->fill($this->normalizePayload($data));
            $pelanggan->save();

            ActivityLogService::catat(
                'PELANGGAN_UBAH',
                'pelanggan',
                (string) $pelanggan->id_pelanggan,
                [
                    'operasi' => 'ubah',
                    'nama_pelanggan' => $pelanggan->nama_pelanggan,
                ],
                $actor->id_user,
            );

            return $pelanggan;
        });
    }

    public function delete(User $actor, Pelanggan $pelanggan): void
    {
        $this->ensureOwner($actor);

        DB::transaction(function () use ($actor, $pelanggan): void {
            $pelanggan->refresh();

            $hasTransaksi = DB::table('transaksi_penjualan')
                ->where('id_pelanggan', $pelanggan->id_pelanggan)
                ->exists();

            if ($hasTransaksi) {
                throw ValidationException::withMessages([
                    'pelanggan' => 'Pelanggan tidak dapat dihapus karena sudah memiliki riwayat transaksi penjualan.',
                ]);
            }

            $idPelanggan = (string) $pelanggan->id_pelanggan;
            $namaPelanggan = $pelanggan->nama_pelanggan;

            $pelanggan->delete();

            ActivityLogService::catat(
                'PELANGGAN_UBAH',
                'pelanggan',
                $idPelanggan,
                [
                    'operasi' => 'hapus',
                    'nama_pelanggan' => $namaPelanggan,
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
            'nama_pelanggan' => trim((string) $data['nama_pelanggan']),
            'no_hp' => $this->nullableTrim($data['no_hp'] ?? null),
            'alamat' => $this->nullableTrim($data['alamat'] ?? null),
            'catatan' => $this->nullableTrim($data['catatan'] ?? null),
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
            throw new AuthorizationException('Hanya Owner yang berwenang mengelola data pelanggan.');
        }
    }
}
