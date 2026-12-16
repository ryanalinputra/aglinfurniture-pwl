<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PelunasanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isKasir();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nominal_bayar' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nominal_bayar.required' => 'Nominal pelunasan wajib diisi.',
            'nominal_bayar.numeric' => 'Nominal pelunasan harus berupa angka.',
            'nominal_bayar.gt' => 'Nominal pelunasan harus lebih dari 0.',
            'nominal_bayar.max' => 'Nominal pelunasan terlalu besar.',
            'nominal_bayar.decimal' => 'Nominal pelunasan maksimal 2 angka di belakang koma.',
        ];
    }
}
