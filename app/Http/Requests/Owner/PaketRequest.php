<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class PaketRequest extends FormRequest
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
            'nama_paket' => ['required', 'string', 'max:150'],
            'harga_paket' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'status_aktif' => ['sometimes', 'boolean'],
            'foto_paket' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'items.*.jumlah_item' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_paket.required' => 'Nama paket wajib diisi.',
            'nama_paket.max' => 'Nama paket maksimal 150 karakter.',
            'harga_paket.required' => 'Harga paket wajib diisi.',
            'harga_paket.numeric' => 'Harga paket harus berupa angka.',
            'harga_paket.min' => 'Harga paket tidak boleh negatif.',
            'harga_paket.decimal' => 'Harga paket maksimal 2 angka di belakang koma.',
            'foto_paket.image' => 'Berkas foto paket harus berupa gambar yang valid.',
            'foto_paket.mimes' => 'Format foto paket harus jpg, jpeg, png, atau webp.',
            'foto_paket.max' => 'Ukuran foto paket maksimal 2 MB.',
            'items.required' => 'Komposisi paket minimal berisi 1 barang.',
            'items.min' => 'Komposisi paket minimal berisi 1 barang.',
            'items.*.id_barang.required' => 'Barang komponen wajib dipilih.',
            'items.*.id_barang.distinct' => 'Barang komponen dalam satu paket tidak boleh duplikat.',
            'items.*.id_barang.exists' => 'Barang komponen tidak ditemukan.',
            'items.*.jumlah_item.required' => 'Jumlah item komponen wajib diisi.',
            'items.*.jumlah_item.integer' => 'Jumlah item komponen harus berupa bilangan bulat.',
            'items.*.jumlah_item.min' => 'Jumlah item komponen minimal 1.',
        ];
    }
}
