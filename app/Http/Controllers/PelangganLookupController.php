<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PelangganLookupController extends Controller
{
    /**
     * Quick-add atau lookup pelanggan langsung dari Keranjang Kasir (A-02, FR-POS-11).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:120'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
        ]);

        $noHp = isset($validated['no_hp']) && trim((string) $validated['no_hp']) !== ''
            ? trim((string) $validated['no_hp'])
            : null;
        $nama = trim($validated['nama_pelanggan']);
        $alamat = isset($validated['alamat']) && trim((string) $validated['alamat']) !== ''
            ? trim((string) $validated['alamat'])
            : null;

        if ($noHp !== null) {
            $existing = Pelanggan::query()->where('no_hp', $noHp)->first();

            if ($existing !== null) {
                if ($alamat !== null && $existing->alamat !== $alamat) {
                    $existing->alamat = $alamat;
                    $existing->save();
                }

                $nameMismatch = strcasecmp($existing->nama_pelanggan, $nama) !== 0;

                return response()->json([
                    'id_pelanggan' => $existing->id_pelanggan,
                    'nama_pelanggan' => $existing->nama_pelanggan,
                    'no_hp' => $existing->no_hp,
                    'alamat' => $existing->alamat,
                    'created' => false,
                    'existing_mismatch' => $nameMismatch,
                ]);
            }
        }

        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => $nama,
            'no_hp' => $noHp,
            'alamat' => $alamat,
        ]);

        ActivityLogService::catat(
            aksi: 'PELANGGAN_QUICK_ADD',
            modul: 'pelanggan',
            referensiId: $pelanggan->id_pelanggan,
            data: [
                'nama_pelanggan' => $pelanggan->nama_pelanggan,
                'no_hp' => $pelanggan->no_hp,
            ],
            userId: $request->user()?->id_user,
            ipAddress: $request->ip(),
        );

        return response()->json([
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'nama_pelanggan' => $pelanggan->nama_pelanggan,
            'no_hp' => $pelanggan->no_hp,
            'alamat' => $pelanggan->alamat,
            'created' => true,
        ], 201);
    }
}
