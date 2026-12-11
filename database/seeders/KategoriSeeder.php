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
                'label_atribut_3' => 'Ketebalan',
                'keterangan' => 'Matras springbed, kasur busa ortopedi, dan divan.',
            ],
            [
                'nama_kategori' => 'Sofa & Kursi',
                'label_atribut_1' => 'Warna / Motif',
                'label_atribut_2' => 'Kapasitas',
                'label_atribut_3' => 'Bahan',
                'keterangan' => 'Sofa ruang tamu, sofa bed, dan kursi aksen.',
            ],
            [
                'nama_kategori' => 'Lemari & Meja',
                'label_atribut_1' => 'Warna / Finishing',
                'label_atribut_2' => 'Dimensi',
                'label_atribut_3' => null,
                'keterangan' => 'Lemari pakaian, meja makan, nakas, dan rak pajang.',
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
