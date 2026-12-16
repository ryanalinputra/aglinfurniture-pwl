<?php

namespace App\Http\Requests;

use App\Enums\JenisPembayaran;
use App\Enums\StatusBarang;
use App\Enums\TipeItem;
use App\Support\Money;
use App\Support\QueryFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTransaksiRequest extends FormRequest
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
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'id_pelanggan' => [
                'nullable',
                'integer',
                'exists:pelanggan,id_pelanggan',
                'required_if:jenis_pembayaran,'.JenisPembayaran::DP->value,
            ],
            'jenis_pembayaran' => ['required', Rule::enum(JenisPembayaran::class)],
            'nominal_dibayar' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'status_barang' => ['nullable', Rule::in(array_column(StatusBarang::opsiUi(), 'value'))],
            'catatan_bonus' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tipe_item' => ['required', Rule::enum(TipeItem::class)],
            'items.*.id_barang' => [
                'nullable',
                'integer',
                'exists:barang,id_barang',
                'required_if:items.*.tipe_item,'.TipeItem::Satuan->value,
                'prohibited_if:items.*.tipe_item,'.TipeItem::Paket->value,
            ],
            'items.*.id_paket' => [
                'nullable',
                'integer',
                'exists:paket_bundling,id_paket',
                'required_if:items.*.tipe_item,'.TipeItem::Paket->value,
                'prohibited_if:items.*.tipe_item,'.TipeItem::Satuan->value,
            ],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.harga_deal' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'items.*.is_bonus' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_pelanggan.required_if' => 'Pembayaran DP wajib memilih atau menambahkan pelanggan terlebih dahulu.',
            'items.required' => 'Keranjang transaksi harus memuat minimal satu item.',
            'items.min' => 'Keranjang transaksi harus memuat minimal satu item.',
            'items.*.id_barang.required_if' => 'Item satuan wajib menyertakan barang.',
            'items.*.id_paket.required_if' => 'Item paket wajib menyertakan paket bundling.',
            'items.*.jumlah.min' => 'Jumlah item minimal 1.',
            'items.*.harga_deal.min' => 'Harga deal tidak boleh bernilai negatif.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->input('items', []);

            if (! is_array($items)) {
                return;
            }

            $adaBonus = false;

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $isBonus = filter_var($item['is_bonus'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($isBonus) {
                    $adaBonus = true;

                    continue;
                }

                if (! array_key_exists('harga_deal', $item) || $item['harga_deal'] === null || $item['harga_deal'] === '') {
                    $validator->errors()->add(
                        "items.{$index}.harga_deal",
                        'Harga deal wajib diisi untuk item non-bonus.'
                    );

                    continue;
                }

                if (is_numeric($item['harga_deal'])) {
                    $normalizedDeal = QueryFilter::normalizeDecimalString($item['harga_deal']);
                    if (preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/', $normalizedDeal) === 1 && Money::isZero($normalizedDeal)) {
                        $validator->errors()->add(
                            "items.{$index}.harga_deal",
                            'Item dengan harga deal Rp 0 harus ditandai sebagai Bonus dan disertai catatan bonus.'
                        );
                    }
                }
            }

            if ($adaBonus && trim((string) $this->input('catatan_bonus', '')) === '') {
                $validator->errors()->add(
                    'catatan_bonus',
                    'Catatan bonus wajib diisi apabila terdapat item bonus.'
                );
            }
        });
    }
}
