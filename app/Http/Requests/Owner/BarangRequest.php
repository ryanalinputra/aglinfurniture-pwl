<?php

namespace App\Http\Requests\Owner;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BarangRequest extends FormRequest
{
    private ?Kategori $cachedKategori = null;

    private bool $kategoriLoaded = false;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isOwner();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $isEdit = $this->resolveBarangId() !== null;
        $kategori = $this->selectedKategori();

        $rules = [
            'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
            'nama_barang' => ['required', 'string', 'max:150'],
            'tipe_barang' => ['nullable', 'string', 'max:100'],
            'foto_produk' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'harga_modal' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'harga_jual' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ];

        if (! $isEdit) {
            $rules['stok'] = ['nullable', 'integer', 'min:0'];
        }

        foreach ([1, 2, 3] as $slot) {
            $label = $kategori?->{"label_atribut_{$slot}"};
            $isRequired = is_string($label) && trim($label) !== '';

            $rules["nilai_atribut_{$slot}"] = $isRequired
                ? ['required', 'string', 'max:100']
                : ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $kategori = $this->selectedKategori();
        $messages = [
            'id_kategori.required' => 'Kategori produk wajib dipilih.',
            'id_kategori.exists' => 'Kategori produk tidak ditemukan.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'nama_barang.max' => 'Nama barang maksimal 150 karakter.',
            'tipe_barang.max' => 'Tipe barang maksimal 100 karakter.',
            'foto_produk.image' => 'Berkas foto harus berupa gambar yang valid.',
            'foto_produk.mimes' => 'Format foto produk harus jpg, jpeg, png, atau webp.',
            'foto_produk.max' => 'Ukuran foto produk maksimal 2 MB.',
            'harga_modal.required' => 'Harga modal wajib diisi.',
            'harga_modal.numeric' => 'Harga modal harus berupa angka.',
            'harga_modal.min' => 'Harga modal tidak boleh negatif.',
            'harga_modal.decimal' => 'Harga modal maksimal 2 angka di belakang koma.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.numeric' => 'Harga jual harus berupa angka.',
            'harga_jual.min' => 'Harga jual tidak boleh negatif.',
            'harga_jual.decimal' => 'Harga jual maksimal 2 angka di belakang koma.',
            'stok.integer' => 'Stok awal harus berupa bilangan bulat.',
            'stok.min' => 'Stok awal tidak boleh negatif.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'stok_minimum.integer' => 'Stok minimum harus berupa bilangan bulat.',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif.',
        ];

        foreach ([1, 2, 3] as $slot) {
            $label = $kategori?->{"label_atribut_{$slot}"};
            $namaAtribut = is_string($label) && trim($label) !== '' ? trim($label) : "Atribut {$slot}";
            $messages["nilai_atribut_{$slot}.required"] = "{$namaAtribut} wajib diisi.";
            $messages["nilai_atribut_{$slot}.max"] = "{$namaAtribut} maksimal 100 karakter.";
        }

        return $messages;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $idKategori = $this->input('id_kategori');
            $namaBarang = trim((string) $this->input('nama_barang', ''));

            if (! is_numeric($idKategori) || $namaBarang === '') {
                return;
            }

            $rawTipe = trim((string) $this->input('tipe_barang', ''));
            $tipeBarang = $rawTipe !== '' ? $rawTipe : null;
            $ignoreId = $this->resolveBarangId();

            $duplicateExists = Barang::query()
                ->where('id_kategori', (int) $idKategori)
                ->where('nama_barang', $namaBarang)
                ->when(
                    $tipeBarang === null,
                    fn ($query) => $query->whereNull('tipe_barang'),
                    fn ($query) => $query->where('tipe_barang', $tipeBarang)
                )
                ->when($ignoreId !== null, fn ($query) => $query->where('id_barang', '!=', $ignoreId))
                ->exists();

            if ($duplicateExists) {
                $validator->errors()->add(
                    'nama_barang',
                    'Barang dengan kombinasi kategori, nama barang, dan tipe yang sama sudah terdaftar.'
                );
            }
        });
    }

    private function resolveBarangId(): ?int
    {
        $routeBarang = $this->route('barang');

        if ($routeBarang instanceof Barang) {
            return (int) $routeBarang->id_barang;
        }

        return is_numeric($routeBarang) ? (int) $routeBarang : null;
    }

    private function selectedKategori(): ?Kategori
    {
        if (! $this->kategoriLoaded) {
            $idKategori = $this->input('id_kategori');
            $this->cachedKategori = is_numeric($idKategori)
                ? Kategori::query()->find((int) $idKategori)
                : null;
            $this->kategoriLoaded = true;
        }

        return $this->cachedKategori;
    }
}
