<?php

namespace App\Http\Requests;

use App\Enums\StatusBarang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusBarangRequest extends FormRequest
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
            'status_barang' => ['required', Rule::enum(StatusBarang::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_barang.required' => 'Status barang wajib dipilih.',
        ];
    }
}
