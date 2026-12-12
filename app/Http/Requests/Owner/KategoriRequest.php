<?php

namespace App\Http\Requests\Owner;

use App\Models\Kategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriRequest extends FormRequest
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
        $routeKategori = $this->route('kategori');
        $kategoriId = $routeKategori instanceof Kategori ? $routeKategori->id_kategori : $routeKategori;

        return [
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kategori', 'nama_kategori')->ignore($kategoriId, 'id_kategori'),
            ],
            'label_atribut_1' => ['nullable', 'string', 'max:50'],
            'label_atribut_2' => ['nullable', 'string', 'max:50'],
            'label_atribut_3' => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah terdaftar.',
            'label_atribut_1.max' => 'Label atribut 1 maksimal 50 karakter.',
            'label_atribut_2.max' => 'Label atribut 2 maksimal 50 karakter.',
            'label_atribut_3.max' => 'Label atribut 3 maksimal 50 karakter.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }
}
