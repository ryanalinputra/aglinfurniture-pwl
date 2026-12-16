<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $daftarKategori = [
            [
                'nama_kategori' => 'Kasur & Springbed',
                'label_atribut_1' => 'Warna / Motif',
                'label_atribut_2' => 'Ukuran',
                'label_atribut_3' => 'Ketebalan / Jenis',
                'keterangan' => 'Kasur busa, kasur lipat, matras pegas, dan springbed boxy.',
            ],
            [
                'nama_kategori' => 'Divan & Sandaran',
                'label_atribut_1' => 'Warna / Motif',
                'label_atribut_2' => 'Ukuran',
                'label_atribut_3' => 'Tipe',
                'keterangan' => 'Rangka divan oscar dan sandaran tempat tidur.',
            ],
            [
                'nama_kategori' => 'Bantal & Guling',
                'label_atribut_1' => 'Warna / Motif',
                'label_atribut_2' => 'Ukuran',
                'label_atribut_3' => 'Bahan',
                'keterangan' => 'Bantal dan guling tidur berbagai motif.',
            ],
            [
                'nama_kategori' => 'Lemari & Rak Piring',
                'label_atribut_1' => 'Warna / Motif',
                'label_atribut_2' => 'Dimensi',
                'label_atribut_3' => 'Material',
                'keterangan' => 'Lemari besi sliding, lemari plastik Napolly, dan rak piring.',
            ],
            [
                'nama_kategori' => 'Meja & Kursi',
                'label_atribut_1' => 'Warna / Motif',
                'label_atribut_2' => 'Seri / Tipe',
                'label_atribut_3' => 'Material',
                'keterangan' => 'Meja dan kursi plastik ruang tamu/makan.',
            ],
        ];

        foreach ($daftarKategori as $item) {
            Kategori::query()->updateOrCreate(
                ['nama_kategori' => $item['nama_kategori']],
                [
                    'label_atribut_1' => $item['label_atribut_1'],
                    'label_atribut_2' => $item['label_atribut_2'],
                    'label_atribut_3' => $item['label_atribut_3'],
                    'keterangan' => $item['keterangan'],
                ]
            );
        }
    }
}
