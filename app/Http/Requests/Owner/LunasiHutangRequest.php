<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class LunasiHutangRequest extends FormRequest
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
            'nominal' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99', 'decimal:0,2'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nominal.required' => 'Nominal pelunasan wajib diisi.',
            'nominal.numeric' => 'Nominal pelunasan harus berupa angka.',
            'nominal.gt' => 'Nominal pelunasan harus lebih besar dari Rp 0.',
            'nominal.max' => 'Nominal pelunasan terlalu besar.',
            'nominal.decimal' => 'Nominal pelunasan maksimal 2 angka di belakang koma.',
        ];
    }
}
