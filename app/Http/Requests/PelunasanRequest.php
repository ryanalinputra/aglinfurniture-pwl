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
            'nominal_bayar' => ['required', 'numeric', 'gt:0'],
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
        ];
    }
}
