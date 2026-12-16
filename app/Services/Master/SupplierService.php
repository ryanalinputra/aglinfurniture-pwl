<?php

namespace App\Services\Master;

use App\Models\Supplier;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Supplier
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $data): Supplier {
            $supplier = Supplier::query()->create($this->normalizePayload($data));

            ActivityLogService::catat(
                'SUPPLIER_UBAH',
                'master',
                (string) $supplier->id_supplier,
                [
                    'operasi' => 'buat',
                    'nama_supplier' => $supplier->nama_supplier,
                ],
                $actor->id_user,
            );

            return $supplier;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Supplier $supplier, array $data): Supplier
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($actor, $supplier, $data): Supplier {
            $supplier->refresh();
            $supplier->fill($this->normalizePayload($data));
            $supplier->save();

            ActivityLogService::catat(
                'SUPPLIER_UBAH',
                'master',
                (string) $supplier->id_supplier,
                [
                    'operasi' => 'ubah',
                    'nama_supplier' => $supplier->nama_supplier,
                ],
                $actor->id_user,
            );

            return $supplier;
        });
    }

    public function delete(User $actor, Supplier $supplier): void
    {
        $this->ensureOwner($actor);

        DB::transaction(function () use ($actor, $supplier): void {
            $supplier->refresh();

            $hasBarangMasuk = DB::table('barang_masuk')
                ->where('id_supplier', $supplier->id_supplier)
                ->exists();

            if ($hasBarangMasuk) {
                throw ValidationException::withMessages([
                    'supplier' => 'Supplier tidak dapat dihapus karena sudah memiliki riwayat transaksi barang masuk.',
                ]);
            }

            $idSupplier = (string) $supplier->id_supplier;
            $namaSupplier = $supplier->nama_supplier;

            $supplier->delete();

            ActivityLogService::catat(
                'SUPPLIER_UBAH',
                'master',
                $idSupplier,
                [
                    'operasi' => 'hapus',
                    'nama_supplier' => $namaSupplier,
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
            'nama_supplier' => trim((string) $data['nama_supplier']),
            'kontak_person' => $this->nullableTrim($data['kontak_person'] ?? null),
            'no_hp' => $this->nullableTrim($data['no_hp'] ?? null),
            'alamat' => $this->nullableTrim($data['alamat'] ?? null),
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
            throw new AuthorizationException('Hanya Owner yang berwenang mengelola data supplier.');
        }
    }
}
