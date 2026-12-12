<?php

namespace App\Services\Master;

use App\Models\Supplier;
use App\Models\User;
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

        return DB::transaction(function () use ($data): Supplier {
            return Supplier::query()->create($this->normalizePayload($data));
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Supplier $supplier, array $data): Supplier
    {
        $this->ensureOwner($actor);

        return DB::transaction(function () use ($supplier, $data): Supplier {
            $supplier->refresh();
            $supplier->fill($this->normalizePayload($data));
            $supplier->save();

            return $supplier;
        });
    }

    public function delete(User $actor, Supplier $supplier): void
    {
        $this->ensureOwner($actor);

        DB::transaction(function () use ($supplier): void {
            $supplier->refresh();

            $hasBarangMasuk = DB::table('barang_masuk')
                ->where('id_supplier', $supplier->id_supplier)
                ->exists();

            if ($hasBarangMasuk) {
                throw ValidationException::withMessages([
                    'supplier' => 'Supplier tidak dapat dihapus karena sudah memiliki riwayat transaksi barang masuk.',
                ]);
            }

            $supplier->delete();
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
