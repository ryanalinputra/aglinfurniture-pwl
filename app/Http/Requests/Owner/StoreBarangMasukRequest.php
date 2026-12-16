<?php

namespace App\Http\Requests\Owner;

use App\Enums\MetodeBayar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBarangMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isOwner();
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('metode_bayar') !== MetodeBayar::Tempo->value) {
            $this->merge([
                'jatuh_tempo' => null,
                'nominal_dibayar' => null,
            ]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'id_supplier' => ['required', 'integer', Rule::exists('supplier', 'id_supplier')],
            'no_nota_beli' => ['required', 'string', 'max:50', Rule::unique('barang_masuk', 'no_nota_beli')],
            'tanggal_masuk' => ['required', 'date'],
            'metode_bayar' => ['required', Rule::enum(MetodeBayar::class)],
            'jatuh_tempo' => [
                'nullable',
                'date',
                Rule::requiredIf(fn (): bool => $this->input('metode_bayar') === MetodeBayar::Tempo->value),
                'after_or_equal:tanggal_masuk',
            ],
            'nominal_dibayar' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', Rule::exists('barang', 'id_barang')],
            'items.*.jumlah_masuk' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.harga_beli_satuan' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_supplier.required' => 'Supplier wajib dipilih.',
            'id_supplier.exists' => 'Supplier yang dipilih tidak valid.',
            'no_nota_beli.required' => 'Nomor nota beli wajib diisi.',
            'no_nota_beli.unique' => 'Nomor nota beli sudah pernah dicatat.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'metode_bayar.required' => 'Metode pembayaran wajib dipilih.',
            'jatuh_tempo.required' => 'Tanggal jatuh tempo wajib diisi untuk pembelian Tempo.',
            'jatuh_tempo.after_or_equal' => 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal masuk.',
            'nominal_dibayar.min' => 'Nominal dibayar tidak boleh negatif.',
            'nominal_dibayar.decimal' => 'Nominal dibayar maksimal 2 angka di belakang koma.',
            'nominal_dibayar.max' => 'Nominal dibayar melebihi batas maksimum.',
            'items.required' => 'Minimal harus ada satu item barang masuk.',
            'items.min' => 'Minimal harus ada satu item barang masuk.',
            'items.*.id_barang.required' => 'Barang pada baris item wajib dipilih.',
            'items.*.id_barang.distinct' => 'Barang yang sama tidak boleh diinput lebih dari satu baris pada nota yang sama.',
            'items.*.id_barang.exists' => 'Barang yang dipilih tidak ditemukan.',
            'items.*.jumlah_masuk.required' => 'Jumlah masuk wajib diisi.',
            'items.*.jumlah_masuk.min' => 'Jumlah masuk minimal 1 unit.',
            'items.*.jumlah_masuk.max' => 'Jumlah masuk terlalu besar.',
            'items.*.harga_beli_satuan.required' => 'Harga beli satuan wajib diisi.',
            'items.*.harga_beli_satuan.min' => 'Harga beli satuan tidak boleh negatif.',
            'items.*.harga_beli_satuan.decimal' => 'Harga beli satuan maksimal 2 angka di belakang koma.',
            'items.*.harga_beli_satuan.max' => 'Harga beli satuan melebihi batas maksimum.',
        ];
    }
}
