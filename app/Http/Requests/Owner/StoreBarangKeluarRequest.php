<?php

namespace App\Http\Requests\Owner;

use App\Enums\AlasanKeluar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBarangKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isOwner();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'id_barang' => ['required', 'integer', Rule::exists('barang', 'id_barang')],
            'tanggal_keluar' => ['required', 'date'],
            'jumlah_keluar' => ['required', 'integer', 'min:1'],
            'alasan_keluar' => ['required', Rule::enum(AlasanKeluar::class)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_barang.required' => 'Barang wajib dipilih.',
            'id_barang.exists' => 'Barang yang dipilih tidak ditemukan.',
            'tanggal_keluar.required' => 'Tanggal keluar wajib diisi.',
            'jumlah_keluar.required' => 'Jumlah keluar wajib diisi.',
            'jumlah_keluar.min' => 'Jumlah keluar minimal 1 unit.',
            'alasan_keluar.required' => 'Alasan keluar wajib dipilih.',
            'alasan_keluar.enum' => 'Alasan keluar tidak valid.',
        ];
    }
}
