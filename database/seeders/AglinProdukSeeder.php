<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AglinProdukSeeder extends Seeder
{
    /**
     * Tambahan modal & harga jual per ukuran kasur/matras/divan/sandaran (dalam rupiah).
     *
     * @var array<string, array{modal: int, jual: int}>
     */
    private const UKURAN_TIDUR = [
        '120x200' => ['modal' => 0, 'jual' => 0],
        '140x200' => ['modal' => 120000, 'jual' => 150000],
        '150x200' => ['modal' => 200000, 'jual' => 250000],
        '160x200' => ['modal' => 280000, 'jual' => 350000],
        '180x200' => ['modal' => 440000, 'jual' => 550000],
    ];

    /**
     * Tambahan modal & harga jual yang lebih ringan untuk Divan, Sandaran, dan Kasur Lipat.
     *
     * @var array<string, array{modal: int, jual: int}>
     */
    private const UKURAN_RINGAN = [
        '120x200' => ['modal' => 0, 'jual' => 0],
        '140x200' => ['modal' => 60000, 'jual' => 80000],
        '150x200' => ['modal' => 100000, 'jual' => 130000],
        '160x200' => ['modal' => 140000, 'jual' => 180000],
        '180x200' => ['modal' => 220000, 'jual' => 280000],
    ];

    public function run(): void
    {
        if (Kategori::query()->count() === 0) {
            $this->call(KategoriSeeder::class);
        }

        if (app()->environment(['local', 'testing'])) {
            User::query()->firstOrCreate(
                ['username' => (string) config('seeding.kasir.username', 'kasir1')],
                [
                    'nama_lengkap' => (string) config('seeding.kasir.name', 'Rina Kusuma'),
                    'password' => Hash::make((string) config('seeding.kasir.password', 'kasir123')),
                    'no_hp' => (string) config('seeding.kasir.phone', '0813-7740-2002'),
                    'role' => Role::Kasir,
                    'status_aktif' => true,
                ]
            );
        }

        $katKasur = Kategori::query()->where('nama_kategori', 'Kasur & Springbed')->firstOrFail();
        $katDivan = Kategori::query()->where('nama_kategori', 'Divan & Sandaran')->firstOrFail();
        $katBantal = Kategori::query()->where('nama_kategori', 'Bantal & Guling')->firstOrFail();
        $katLemari = Kategori::query()->where('nama_kategori', 'Lemari & Rak Piring')->firstOrFail();
        $katMeja = Kategori::query()->where('nama_kategori', 'Meja & Kursi')->firstOrFail();

        // 1. Kasur & Springbed (13 merk/tipe, masing-masing tersedia dalam ukuran 120x200 s.d. 180x200)
        $produkKasur = [
            [
                'nama' => 'Kasur Busa BigFoam',
                'atribut3' => '20 cm',
                'base_modal' => 650000,
                'base_jual' => 890000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Kasur busa BigFoam density padat dengan pilihan sarung motif.',
                'motif' => [
                    'Motif Biru' => 'Kasur Busa BigFoam Motif Biru.png',
                    'Motif Coklat' => 'Kasur Busa BigFoam Motif Coklat.png',
                    'Motif Hitam' => 'Kasur Busa BigFoam Motif Hitam.png',
                ],
            ],
            [
                'nama' => 'Kasur Busa Central OrthoSmart 20cm',
                'atribut3' => '20 cm',
                'base_modal' => 950000,
                'base_jual' => 1290000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Kasur busa Central OrthoSmart ketebalan 20 cm penopang tulang belakang.',
                'motif' => [
                    'Standar Putih Quilting' => 'Kasur Busa Central OrthoSmart 20cm.png',
                ],
            ],
            [
                'nama' => 'Kasur Busa Central OrthoSmart 30cm',
                'atribut3' => '30 cm',
                'base_modal' => 1350000,
                'base_jual' => 1790000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Kasur busa Central OrthoSmart ketebalan ekstra 30 cm.',
                'motif' => [
                    'Standar Putih Quilting' => 'Kasur Busa Central OrthoSmart 30cm.png',
                ],
            ],
            [
                'nama' => 'Kasur Busa Central Shamira',
                'atribut3' => '20 cm',
                'base_modal' => 850000,
                'base_jual' => 1150000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Kasur busa Central Shamira dengan kain knitting lembut.',
                'motif' => [
                    'Keniting Biru' => 'Kasur Busa Central Shamira Motif Keniting Biru.png',
                    'Keniting Coklat' => 'Kasur Busa Central Shamira Motif Keniting Coklat.png',
                    'Keniting Merah' => 'Kasur Busa Central Shamira Motif Keniting Merah.png',
                ],
            ],
            [
                'nama' => 'Kasur Busa Deluxe',
                'atribut3' => '20 cm',
                'base_modal' => 600000,
                'base_jual' => 825000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Kasur busa Deluxe dengan pilihan motif modern.',
                'motif' => [
                    'Bulan Biru' => 'Kasur Busa Deluxe Motif Bulan Biru.png',
                    'Garis Coklat' => 'Kasur Busa Deluxe Motif Garis Coklat.png',
                    'Segitiga Kuning' => 'Kasur Busa Deluxe Motif Segitiga Kuning.png',
                ],
            ],
            [
                'nama' => 'Kasur Busa Royal 20cm',
                'atribut3' => '20 cm',
                'base_modal' => 920000,
                'base_jual' => 1250000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Kasur busa Royal Foam ketebalan 20 cm anti kempes.',
                'motif' => [
                    'Bunga Hitam' => 'Kasur Busa Royal 20cm Motif bunga hitam.png',
                    'Daun Biru' => 'Kasur Busa Royal 20cm Motif Daun Biru.png',
                    'Kotak Hijau' => 'Kasur Busa Royal 20cm Motif kotak hijau.png',
                ],
            ],
            [
                'nama' => 'Kasur Busa Royal 30cm',
                'atribut3' => '30 cm',
                'base_modal' => 1320000,
                'base_jual' => 1750000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Kasur busa Royal Foam ketebalan 30 cm premium.',
                'motif' => [
                    'Bunga Biru' => 'Kasur Busa Royal 30cm Motif bunga biru.png',
                    'Bunga Hitam' => 'Kasur Busa Royal 30cm Motif bunga hitam.png',
                    'Bunga Merah' => 'Kasur Busa Royal 30cm Motif bunga merah.png',
                ],
            ],
            [
                'nama' => 'Kasur Busa Royal Pioneer',
                'atribut3' => '20 cm',
                'base_modal' => 880000,
                'base_jual' => 1190000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Kasur busa Royal Pioneer kain knitting nyaman dan sejuk.',
                'motif' => [
                    'Keniting Biru' => 'Kasur Busa Royal Pioneer Motif Keniting Biru.png',
                    'Keniting Merah' => 'Kasur Busa Royal Pioneer Motif Keniting Merah.png',
                ],
            ],
            [
                'nama' => 'Kasur Lipat',
                'atribut3' => '10 cm (Lipat)',
                'base_modal' => 380000,
                'base_jual' => 520000,
                'skala' => self::UKURAN_RINGAN,
                'deskripsi' => 'Kasur busa lipat praktis mudah disimpan dan dibawa.',
                'motif' => [
                    'Motif Biru' => 'Kasur Lipat Motif Biru.png',
                    'Motif Coklat' => 'Kasur Lipat Motif Coklat.png',
                    'Motif Putih' => 'Kasur Lipat Motif Putih.png',
                ],
            ],
            [
                'nama' => 'Matras Bigland Louisa',
                'atribut3' => 'Springbed 28 cm',
                'base_modal' => 1650000,
                'base_jual' => 2190000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Matras springbed Bigland seri Louisa dengan lapisan plush empuk.',
                'motif' => [
                    'Louisa Putih Quilting' => 'Matras Bigland Louisa.png',
                ],
            ],
            [
                'nama' => 'Matras Bigland',
                'atribut3' => 'Springbed 26 cm',
                'base_modal' => 1380000,
                'base_jual' => 1850000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Matras springbed Bigland dengan pegas bonnell kokoh.',
                'motif' => [
                    'Keniting Biru' => 'Matras Bigland Motif Keniting Biru.png',
                    'Keniting Coklat' => 'Matras Bigland Motif Keniting Coklat.png',
                    'Keniting Merah' => 'Matras Bigland Motif Keniting Merah.png',
                    'Keniting Putih' => 'Matras Bigland Motif Keniting putih.png',
                ],
            ],
            [
                'nama' => 'Matras Central Deluxe',
                'atribut3' => 'Springbed 26 cm',
                'base_modal' => 1450000,
                'base_jual' => 1950000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Matras springbed Central Deluxe kain knitting klasik.',
                'motif' => [
                    'Keniting Biru' => 'Matras Central Deluxe Motif Keniting Biru.png',
                    'Keniting Coklat' => 'Matras Central Deluxe Motif Keniting Coklat.png',
                    'Keniting Merah' => 'Matras Central Deluxe Motif Keniting Merah.png',
                ],
            ],
            [
                'nama' => 'Springbed Boxy Flower',
                'atribut3' => 'Boxy 30 cm',
                'base_modal' => 1550000,
                'base_jual' => 2090000,
                'skala' => self::UKURAN_TIDUR,
                'deskripsi' => 'Springbed model boxy full set matras menyatu dengan rangka.',
                'motif' => [
                    'Motif Bunga' => 'Springbed Boxy Flower Motif Bunga.png',
                    'Motif Garis' => 'Springbed Boxy Flower Motif Garis.png',
                ],
            ],
        ];

        $this->seedKelompokTidur($katKasur->id_kategori, $produkKasur);

        // 2. Divan & Sandaran (masing-masing 3 motif × 5 ukuran 120x200 s.d. 180x200)
        $produkDivan = [
            [
                'nama' => 'Divan',
                'atribut3' => 'Divan Oscar',
                'base_modal' => 520000,
                'base_jual' => 720000,
                'skala' => self::UKURAN_RINGAN,
                'deskripsi' => 'Divan rangka kayu kokoh berlapis oscar.',
                'motif' => [
                    'Warna Biru' => 'Divan Motif Warna Biru.png',
                    'Warna Coklat' => 'Divan Motif Warna Coklat.png',
                    'Warna Hitam' => 'Divan Motif Warna Hitam.png',
                ],
            ],
            [
                'nama' => 'Sandaran',
                'atribut3' => 'Sandaran Oscar',
                'base_modal' => 280000,
                'base_jual' => 420000,
                'skala' => self::UKURAN_RINGAN,
                'deskripsi' => 'Sandaran headboard tempat tidur lapis oscar.',
                'motif' => [
                    'Warna Biru' => 'Sandaran Motif Warna Biru.png',
                    'Warna Coklat' => 'Sandaran Motif Warna Coklat.png',
                    'Warna Hitam' => 'Sandaran Motif Warna Hitam.png',
                ],
            ],
        ];

        $this->seedKelompokTidur($katDivan->id_kategori, $produkDivan);

        // 3. Bantal & Guling
        $produkBantalGuling = [
            ['nama' => 'Bantal Real King', 'motif' => 'Motif Biru', 'ukuran' => '45x65 cm', 'bahan' => 'Silikon', 'modal' => 45000, 'jual' => 75000, 'file' => 'Bantal Real King Motif Biru.png'],
            ['nama' => 'Bantal Real King', 'motif' => 'Motif Hijau', 'ukuran' => '45x65 cm', 'bahan' => 'Silikon', 'modal' => 45000, 'jual' => 75000, 'file' => 'Bantal Real King Motif Hijau.png'],
            ['nama' => 'Bantal Real King', 'motif' => 'Motif Hitam', 'ukuran' => '45x65 cm', 'bahan' => 'Silikon', 'modal' => 45000, 'jual' => 75000, 'file' => 'Bantal Real King Motif Hitam.png'],
            ['nama' => 'Bantal Real King', 'motif' => 'Motif Putih', 'ukuran' => '45x65 cm', 'bahan' => 'Silikon', 'modal' => 45000, 'jual' => 75000, 'file' => 'Bantal Real King Motif Putih.png'],
            ['nama' => 'Guling Real King', 'motif' => 'Motif Biru', 'ukuran' => '30x85 cm', 'bahan' => 'Silikon', 'modal' => 48000, 'jual' => 80000, 'file' => 'Guling Real King Motif Biru.png'],
            ['nama' => 'Guling Real King', 'motif' => 'Motif Hitam', 'ukuran' => '30x85 cm', 'bahan' => 'Silikon', 'modal' => 48000, 'jual' => 80000, 'file' => 'Guling Real King Motif Hitam.png'],
            ['nama' => 'Guling Real King', 'motif' => 'Motif Putih', 'ukuran' => '30x85 cm', 'bahan' => 'Silikon', 'modal' => 48000, 'jual' => 80000, 'file' => 'Guling Real King Motif Putih.png'],
        ];

        foreach ($produkBantalGuling as $item) {
            $this->upsertBarang([
                'id_kategori' => $katBantal->id_kategori,
                'nama_barang' => $item['nama'],
                'tipe_barang' => "{$item['motif']} — {$item['ukuran']}",
                'nilai_atribut_1' => $item['motif'],
                'nilai_atribut_2' => $item['ukuran'],
                'nilai_atribut_3' => $item['bahan'],
                'foto_produk' => $this->salinFoto($item['file']),
                'harga_modal' => $this->formatNominal($item['modal']),
                'harga_jual' => $this->formatNominal($item['jual']),
                'stok' => 10,
                'stok_minimum' => 3,
                'deskripsi' => "{$item['nama']} {$item['motif']} isi silikon empuk dan tidak mudah kempes.",
            ]);
        }

        // 4. Lemari & Rak Piring
        $produkLemariRak = [
            ['nama' => 'Lemari Besi Buffalo 2 Pintu Sliding', 'motif' => 'WC31-3C', 'dimensi' => '185x120x50 cm', 'material' => 'Plat Besi', 'modal' => 1750000, 'jual' => 2250000, 'file' => 'Lemari Besi Buffalo 2 Pintu Sliding — WC31-3C (185x120x50 cm).png'],
            ['nama' => 'Lemari Besi Buffalo 2 Pintu Sliding', 'motif' => 'WC31-4C', 'dimensi' => '185x120x50 cm', 'material' => 'Plat Besi', 'modal' => 1750000, 'jual' => 2250000, 'file' => 'Lemari Besi Buffalo 2 Pintu Sliding — WC31-4C (185x120x50 cm).png'],
            ['nama' => 'Lemari Besi Buffalo 2 Pintu Sliding', 'motif' => 'WC61-1C', 'dimensi' => '185x120x50 cm', 'material' => 'Plat Besi', 'modal' => 1750000, 'jual' => 2250000, 'file' => 'Lemari Besi Buffalo 2 Pintu Sliding — WC61-1C (185x120x50 cm).png'],
            ['nama' => 'Lemari Besi Buffalo 2 Pintu Sliding', 'motif' => 'WC61-1LC', 'dimensi' => '185x120x50 cm', 'material' => 'Plat Besi', 'modal' => 1800000, 'jual' => 2350000, 'file' => 'Lemari Besi Buffalo 2 Pintu Sliding — WC61-1LC (185x120x50 cm).png'],
            ['nama' => 'Lemari Besi Buffalo 2 Pintu Sliding', 'motif' => 'WC61-3C', 'dimensi' => '185x120x50 cm', 'material' => 'Plat Besi', 'modal' => 1750000, 'jual' => 2250000, 'file' => 'Lemari Besi Buffalo 2 Pintu Sliding — WC61-3C (185x120x50 cm).png'],
            ['nama' => 'Lemari Besi Buffalo 2 Pintu Sliding', 'motif' => 'WC61-3LC', 'dimensi' => '185x120x50 cm', 'material' => 'Plat Besi', 'modal' => 1800000, 'jual' => 2350000, 'file' => 'Lemari Besi Buffalo 2 Pintu Sliding — WC61-3LC (185x120x50 cm).png'],
            ['nama' => 'Lemari Besi Buffalo 2 Pintu Sliding', 'motif' => 'WC61-4C', 'dimensi' => '185x120x50 cm', 'material' => 'Plat Besi', 'modal' => 1750000, 'jual' => 2250000, 'file' => 'Lemari Besi Buffalo 2 Pintu Sliding — WC61-4C (185x120x50 cm).png'],
            ['nama' => 'Lemari Besi Buffalo 2 Pintu Sliding', 'motif' => 'WC61-4LC', 'dimensi' => '185x120x50 cm', 'material' => 'Plat Besi', 'modal' => 1800000, 'jual' => 2350000, 'file' => 'Lemari Besi Buffalo 2 Pintu Sliding — WC61-4LC (185x120x50 cm).png'],
            ['nama' => 'Lemari Besi Buffalo 3 Pintu Sliding', 'motif' => 'LB 3303', 'dimensi' => '185x160x50 cm', 'material' => 'Plat Besi', 'modal' => 2450000, 'jual' => 3150000, 'file' => 'Lemari Besi Buffalo 3 Pintu Sliding — LB 3303 (185x160x50 cm).png'],
            ['nama' => 'Lemari Besi Buffalo 3 Pintu Sliding', 'motif' => 'XR-3318', 'dimensi' => '185x160x50 cm', 'material' => 'Plat Besi', 'modal' => 2450000, 'jual' => 3150000, 'file' => 'Lemari Besi Buffalo 3 Pintu Sliding — XR-3318 (185x160x50 cm).png'],
            ['nama' => 'Lemari Plastik Napolly BCBC-5.2C-4MU-1DK', 'motif' => 'Wood Milo', 'dimensi' => '4 Susun', 'material' => 'Plastik Polypropylene', 'modal' => 420000, 'jual' => 575000, 'file' => 'Lemari Plastik Napolly bcbc-5.2c-4mu-1dk Motif Wood Milo.png'],
            ['nama' => 'Lemari Plastik Napolly BCBC-5.2C-4MU-1DK', 'motif' => 'Wood Puma', 'dimensi' => '4 Susun', 'material' => 'Plastik Polypropylene', 'modal' => 420000, 'jual' => 575000, 'file' => 'Lemari Plastik Napolly bcbc-5.2c-4mu-1dk Motif Wood Puma.png'],
            ['nama' => 'Lemari Plastik Napolly BCBC-MU.48-D', 'motif' => 'Motif Wood', 'dimensi' => 'Standar', 'material' => 'Plastik Polypropylene', 'modal' => 410000, 'jual' => 560000, 'file' => 'Lemari Plastik Napolly bcbc-mu.48-d Motif Wood.png'],
            ['nama' => 'Lemari Plastik Napolly CABRO-277D-RGC', 'motif' => 'Motif Wood', 'dimensi' => 'Standar', 'material' => 'Plastik Polypropylene', 'modal' => 430000, 'jual' => 590000, 'file' => 'Lemari Plastik Napolly cabro-277d-rgc Motif Wood.png'],
            ['nama' => 'Lemari Plastik Napolly CONRA-N4.K1', 'motif' => 'Motif Jati', 'dimensi' => '4 Susun', 'material' => 'Plastik Polypropylene', 'modal' => 400000, 'jual' => 550000, 'file' => 'Lemari Plastik Napolly conra-n4.k1 Motif Jati.png'],
            ['nama' => 'Lemari Plastik Napolly CONRA-N5.K1', 'motif' => 'Motif Jati', 'dimensi' => '5 Susun', 'material' => 'Plastik Polypropylene', 'modal' => 470000, 'jual' => 645000, 'file' => 'Lemari Plastik Napolly conra-n5.k1 Motif Jati.png'],
            ['nama' => 'Lemari Plastik Napolly MCAB-46C-ION', 'motif' => 'Motif Putih', 'dimensi' => 'Standar', 'material' => 'Plastik Polypropylene', 'modal' => 440000, 'jual' => 595000, 'file' => 'Lemari Plastik Napolly mcab-46c-ion Motif Putih.png'],
            ['nama' => 'Rak Piring Kaca 2 Pintu', 'motif' => 'Motif Hitam', 'dimensi' => '2 Pintu', 'material' => 'Aluminium & Kaca', 'modal' => 520000, 'jual' => 720000, 'file' => 'Rak Piring Kaca 2 Pintu Motif Hitam.png'],
            ['nama' => 'Rak Piring Kaca 2 Pintu', 'motif' => 'Motif Merah', 'dimensi' => '2 Pintu', 'material' => 'Aluminium & Kaca', 'modal' => 520000, 'jual' => 720000, 'file' => 'Rak Piring Kaca 2 Pintu Motif merah.png'],
            ['nama' => 'Rak Piring Kaca 3 Pintu', 'motif' => 'Standar', 'dimensi' => '3 Pintu', 'material' => 'Aluminium & Kaca', 'modal' => 720000, 'jual' => 980000, 'file' => 'Rak Piring Kaca 3 Pintu.png'],
            ['nama' => 'Rak Piring Keramik 2 Pintu', 'motif' => 'Motif Merah', 'dimensi' => '2 Pintu', 'material' => 'Aluminium & Keramik', 'modal' => 580000, 'jual' => 790000, 'file' => 'Rak Piring Keramik 2 Pintu Motif Merah.png'],
            ['nama' => 'Rak Piring Keramik 3 Pintu', 'motif' => 'Motif Hijau', 'dimensi' => '3 Pintu', 'material' => 'Aluminium & Keramik', 'modal' => 780000, 'jual' => 1050000, 'file' => 'Rak Piring Keramik 3 Pintu Motif Hijau.png'],
            ['nama' => 'Rak Piring Keramik 3 Pintu', 'motif' => 'Motif Putih', 'dimensi' => '3 Pintu', 'material' => 'Aluminium & Keramik', 'modal' => 780000, 'jual' => 1050000, 'file' => 'Rak Piring Keramik 3 Pintu Motif Putih.png'],
        ];

        foreach ($produkLemariRak as $item) {
            $this->upsertBarang([
                'id_kategori' => $katLemari->id_kategori,
                'nama_barang' => $item['nama'],
                'tipe_barang' => "{$item['motif']} — {$item['dimensi']}",
                'nilai_atribut_1' => $item['motif'],
                'nilai_atribut_2' => $item['dimensi'],
                'nilai_atribut_3' => $item['material'],
                'foto_produk' => $this->salinFoto($item['file']),
                'harga_modal' => $this->formatNominal($item['modal']),
                'harga_jual' => $this->formatNominal($item['jual']),
                'stok' => 10,
                'stok_minimum' => 3,
                'deskripsi' => "{$item['nama']} seri/motif {$item['motif']} ({$item['dimensi']}), bahan {$item['material']}.",
            ]);
        }

        // 5. Meja & Kursi
        $produkMejaKursi = [
            ['nama' => 'Kursi Plastik Napolly BIG-209 B', 'motif' => 'Motif Biru', 'seri' => 'BIG-209 B', 'material' => 'Plastik Polypropylene', 'modal' => 55000, 'jual' => 85000, 'file' => 'Kursi Plastik Napolly big-209 b Motif Biru.png'],
            ['nama' => 'Kursi Plastik Napolly BIG-209 B', 'motif' => 'Motif Merah', 'seri' => 'BIG-209 B', 'material' => 'Plastik Polypropylene', 'modal' => 55000, 'jual' => 85000, 'file' => 'Kursi Plastik Napolly big-209 b Motif Merah.png'],
            ['nama' => 'Kursi Plastik Napolly KRS-333', 'motif' => 'Motif Hijau', 'seri' => 'KRS-333', 'material' => 'Plastik Polypropylene', 'modal' => 62000, 'jual' => 95000, 'file' => 'Kursi Plastik Napolly krs-333 Motif Hijau.png'],
            ['nama' => 'Meja Plastik Napolly BIG-4343', 'motif' => 'Motif Biru', 'seri' => 'BIG-4343', 'material' => 'Plastik Polypropylene', 'modal' => 115000, 'jual' => 165000, 'file' => 'Meja Plastik Napolly big-4343 Motif Biru.png'],
        ];

        foreach ($produkMejaKursi as $item) {
            $this->upsertBarang([
                'id_kategori' => $katMeja->id_kategori,
                'nama_barang' => $item['nama'],
                'tipe_barang' => "{$item['motif']} — {$item['seri']}",
                'nilai_atribut_1' => $item['motif'],
                'nilai_atribut_2' => $item['seri'],
                'nilai_atribut_3' => $item['material'],
                'foto_produk' => $this->salinFoto($item['file']),
                'harga_modal' => $this->formatNominal($item['modal']),
                'harga_jual' => $this->formatNominal($item['jual']),
                'stok' => 10,
                'stok_minimum' => 3,
                'deskripsi' => "{$item['nama']} {$item['motif']} bahan plastik kokoh dan awet.",
            ]);
        }
    }

    /**
     * @param  array<int, array{
     *     nama: string,
     *     atribut3: string,
     *     base_modal: int,
     *     base_jual: int,
     *     skala: array<string, array{modal: int, jual: int}>,
     *     deskripsi: string,
     *     motif: array<string, string>
     * }>  $kelompok
     */
    private function seedKelompokTidur(int $idKategori, array $kelompok): void
    {
        foreach ($kelompok as $produk) {
            foreach ($produk['motif'] as $motifLabel => $sourceFile) {
                $fotoPath = $this->salinFoto($sourceFile);

                foreach ($produk['skala'] as $ukuran => $delta) {
                    $modal = $produk['base_modal'] + $delta['modal'];
                    $jual = $produk['base_jual'] + $delta['jual'];

                    $this->upsertBarang([
                        'id_kategori' => $idKategori,
                        'nama_barang' => $produk['nama'],
                        'tipe_barang' => "{$motifLabel} — {$ukuran}",
                        'nilai_atribut_1' => $motifLabel,
                        'nilai_atribut_2' => $ukuran,
                        'nilai_atribut_3' => $produk['atribut3'],
                        'foto_produk' => $fotoPath,
                        'harga_modal' => $this->formatNominal($modal),
                        'harga_jual' => $this->formatNominal($jual),
                        'stok' => 10,
                        'stok_minimum' => 3,
                        'deskripsi' => "{$produk['deskripsi']} Varian {$motifLabel} ukuran {$ukuran}.",
                    ]);
                }
            }
        }
    }

    private function salinFoto(string $sourceFilename): ?string
    {
        $sourceDir = database_path('seeders/assets/produk');
        $targetPath = 'produk/aglin-'.Str::slug(pathinfo($sourceFilename, PATHINFO_FILENAME)).'.png';

        if (! is_dir($sourceDir)) {
            return $targetPath;
        }

        $sourcePath = $sourceDir.DIRECTORY_SEPARATOR.$sourceFilename;
        if (! is_file($sourcePath)) {
            throw new RuntimeException("File gambar produk tidak ditemukan: {$sourcePath}");
        }

        $disk = Storage::disk('public');
        $sourceSize = filesize($sourcePath);

        if (! $disk->exists($targetPath) || ($sourceSize !== false && $disk->size($targetPath) !== $sourceSize)) {
            $disk->put($targetPath, (string) file_get_contents($sourcePath));
        }

        return $targetPath;
    }

    private function formatNominal(int $nominal): string
    {
        return bcadd((string) $nominal, '0', 2);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertBarang(array $attributes): Barang
    {
        $stok = (int) $attributes['stok'];
        unset($attributes['stok']);

        $query = Barang::query()
            ->where('id_kategori', $attributes['id_kategori'])
            ->where('nama_barang', $attributes['nama_barang']);

        if ($attributes['tipe_barang'] === null) {
            $query->whereNull('tipe_barang');
        } else {
            $query->where('tipe_barang', $attributes['tipe_barang']);
        }

        $existing = $query->first();

        if ($existing !== null) {
            unset($attributes['harga_modal'], $attributes['harga_jual']);
            $existing->fill($attributes);
            $existing->save();

            return $existing;
        }

        $barang = new Barang;
        $barang->fill($attributes);
        $barang->stok = $stok;
        $barang->save();

        return $barang;
    }
}
