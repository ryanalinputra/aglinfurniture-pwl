<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\DetailPaket;
use App\Models\PaketBundling;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AglinPaketBundlingSeeder extends Seeder
{
    private const UKURAN_PAKET = [
        '120x200' => ['selisih' => 0, 'label' => 'Single 120x200'],
        '140x200' => ['selisih' => 280000, 'label' => 'Double 140x200'],
        '150x200' => ['selisih' => 460000, 'label' => 'Standard 150x200'],
        '160x200' => ['selisih' => 640000, 'label' => 'Queen 160x200'],
        '180x200' => ['selisih' => 990000, 'label' => 'King 180x200'],
    ];

    public function run(): void
    {
        if (Barang::query()->count() === 0) {
            $this->call(AglinProdukSeeder::class);
        }

        $keluargaPaket = [
            [
                'keluarga' => 'Full Set Divan + Kasur BigFoam + Sandaran',
                'base_harga' => 1850000,
                'varian' => [
                    [
                        'motif' => 'Biru',
                        'file' => 'Full Set Divan Kasur BigFoam Sandaran motif Biru.png',
                        'deskripsi' => 'Paket hemat full set kamar tidur ukuran {label}: Divan Oscar Biru, Sandaran Biru, dan Kasur Busa BigFoam Motif Biru 20 cm.',
                        'komponen' => [
                            ['nama' => 'Divan', 'tipe' => 'Warna Biru — {ukuran}', 'qty' => 1],
                            ['nama' => 'Sandaran', 'tipe' => 'Warna Biru — {ukuran}', 'qty' => 1],
                            ['nama' => 'Kasur Busa BigFoam', 'tipe' => 'Motif Biru — {ukuran}', 'qty' => 1],
                        ],
                    ],
                    [
                        'motif' => 'Coklat',
                        'file' => 'Full Set Divan Kasur BigFoam Sandaran motif Coklat.png',
                        'deskripsi' => 'Paket hemat full set kamar tidur ukuran {label}: Divan Oscar Coklat, Sandaran Coklat, dan Kasur Busa BigFoam Motif Coklat 20 cm.',
                        'komponen' => [
                            ['nama' => 'Divan', 'tipe' => 'Warna Coklat — {ukuran}', 'qty' => 1],
                            ['nama' => 'Sandaran', 'tipe' => 'Warna Coklat — {ukuran}', 'qty' => 1],
                            ['nama' => 'Kasur Busa BigFoam', 'tipe' => 'Motif Coklat — {ukuran}', 'qty' => 1],
                        ],
                    ],
                    [
                        'motif' => 'Hitam',
                        'file' => 'Full Set Divan Kasur BigFoam Sandaran motif Hitam.png',
                        'deskripsi' => 'Paket hemat full set kamar tidur ukuran {label}: Divan Oscar Hitam, Sandaran Hitam, dan Kasur Busa BigFoam Motif Hitam 20 cm.',
                        'komponen' => [
                            ['nama' => 'Divan', 'tipe' => 'Warna Hitam — {ukuran}', 'qty' => 1],
                            ['nama' => 'Sandaran', 'tipe' => 'Warna Hitam — {ukuran}', 'qty' => 1],
                            ['nama' => 'Kasur Busa BigFoam', 'tipe' => 'Motif Hitam — {ukuran}', 'qty' => 1],
                        ],
                    ],
                ],
            ],
            [
                'keluarga' => 'Full Set Divan + Matras Bigland + Sandaran',
                'base_harga' => 2750000,
                'varian' => [
                    [
                        'motif' => 'Biru',
                        'file' => 'Full Set Divan Matras Bigland Sandaran motif Biru.png',
                        'deskripsi' => 'Paket full set springbed Bigland ukuran {label} lengkap dengan Divan dan Sandaran senada warna Biru.',
                        'komponen' => [
                            ['nama' => 'Divan', 'tipe' => 'Warna Biru — {ukuran}', 'qty' => 1],
                            ['nama' => 'Sandaran', 'tipe' => 'Warna Biru — {ukuran}', 'qty' => 1],
                            ['nama' => 'Matras Bigland', 'tipe' => 'Keniting Biru — {ukuran}', 'qty' => 1],
                        ],
                    ],
                    [
                        'motif' => 'Coklat',
                        'file' => 'Full Set Divan Matras Bigland Sandaran motif Coklat.png',
                        'deskripsi' => 'Paket full set springbed Bigland ukuran {label} lengkap dengan Divan dan Sandaran senada warna Coklat.',
                        'komponen' => [
                            ['nama' => 'Divan', 'tipe' => 'Warna Coklat — {ukuran}', 'qty' => 1],
                            ['nama' => 'Sandaran', 'tipe' => 'Warna Coklat — {ukuran}', 'qty' => 1],
                            ['nama' => 'Matras Bigland', 'tipe' => 'Keniting Coklat — {ukuran}', 'qty' => 1],
                        ],
                    ],
                    [
                        'motif' => 'Merah',
                        'file' => 'Full Set Divan Matras Bigland Sandaran motif Merah.png',
                        'deskripsi' => 'Paket full set springbed Bigland Keniting Merah ukuran {label} lengkap dengan Divan & Sandaran Oscar Hitam.',
                        'komponen' => [
                            ['nama' => 'Divan', 'tipe' => 'Warna Hitam — {ukuran}', 'qty' => 1],
                            ['nama' => 'Sandaran', 'tipe' => 'Warna Hitam — {ukuran}', 'qty' => 1],
                            ['nama' => 'Matras Bigland', 'tipe' => 'Keniting Merah — {ukuran}', 'qty' => 1],
                        ],
                    ],
                ],
            ],
            [
                'keluarga' => 'Full Set Bigland Komplit + Bantal Guling',
                'base_harga' => 3010000,
                'varian' => [
                    [
                        'motif' => 'Biru',
                        'file' => 'Full Set Divan Matras Bigland Sandaran Bantal Guling motif Biru.png',
                        'deskripsi' => 'Paket komplit siap pakai: Divan, Sandaran, Matras Springbed Bigland {label} warna Biru plus 2 Bantal dan 2 Guling Real King.',
                        'komponen' => [
                            ['nama' => 'Divan', 'tipe' => 'Warna Biru — {ukuran}', 'qty' => 1],
                            ['nama' => 'Sandaran', 'tipe' => 'Warna Biru — {ukuran}', 'qty' => 1],
                            ['nama' => 'Matras Bigland', 'tipe' => 'Keniting Biru — {ukuran}', 'qty' => 1],
                            ['nama' => 'Bantal Real King', 'tipe' => 'Motif Biru — 45x65 cm', 'qty' => 2],
                            ['nama' => 'Guling Real King', 'tipe' => 'Motif Biru — 30x85 cm', 'qty' => 2],
                        ],
                    ],
                    [
                        'motif' => 'Coklat',
                        'file' => 'Full Set Divan Matras Bigland Sandaran Bantal Guling motif Coklat.png',
                        'deskripsi' => 'Paket komplit siap pakai: Divan, Sandaran, Matras Springbed Bigland {label} warna Coklat plus 2 Bantal dan 2 Guling Real King.',
                        'komponen' => [
                            ['nama' => 'Divan', 'tipe' => 'Warna Coklat — {ukuran}', 'qty' => 1],
                            ['nama' => 'Sandaran', 'tipe' => 'Warna Coklat — {ukuran}', 'qty' => 1],
                            ['nama' => 'Matras Bigland', 'tipe' => 'Keniting Coklat — {ukuran}', 'qty' => 1],
                            ['nama' => 'Bantal Real King', 'tipe' => 'Motif Putih — 45x65 cm', 'qty' => 2],
                            ['nama' => 'Guling Real King', 'tipe' => 'Motif Putih — 30x85 cm', 'qty' => 2],
                        ],
                    ],
                    [
                        'motif' => 'Hitam',
                        'file' => 'Full Set Divan Matras Bigland Sandaran Bantal Guling motif Hitam.png',
                        'deskripsi' => 'Paket komplit siap pakai: Divan & Sandaran Hitam, Matras Springbed Bigland {label}, plus 2 Bantal dan 2 Guling Real King Hitam.',
                        'komponen' => [
                            ['nama' => 'Divan', 'tipe' => 'Warna Hitam — {ukuran}', 'qty' => 1],
                            ['nama' => 'Sandaran', 'tipe' => 'Warna Hitam — {ukuran}', 'qty' => 1],
                            ['nama' => 'Matras Bigland', 'tipe' => 'Keniting Putih — {ukuran}', 'qty' => 1],
                            ['nama' => 'Bantal Real King', 'tipe' => 'Motif Hitam — 45x65 cm', 'qty' => 2],
                            ['nama' => 'Guling Real King', 'tipe' => 'Motif Hitam — 30x85 cm', 'qty' => 2],
                        ],
                    ],
                ],
            ],
        ];

        $paketList = [];
        foreach ($keluargaPaket as $grup) {
            foreach ($grup['varian'] as $varian) {
                foreach (self::UKURAN_PAKET as $ukuran => $ukuranInfo) {
                    $hargaPaket = bcadd((string) $grup['base_harga'], (string) $ukuranInfo['selisih'], 2);

                    $paketList[] = [
                        'nama_paket' => "{$grup['keluarga']} — {$varian['motif']} ({$ukuran})",
                        'harga_paket' => $hargaPaket,
                        'file' => $varian['file'],
                        'deskripsi' => str_replace('{label}', $ukuranInfo['label'], $varian['deskripsi']),
                        'komponen' => array_map(
                            static fn (array $komponen): array => [
                                'nama' => $komponen['nama'],
                                'tipe' => str_replace('{ukuran}', $ukuran, $komponen['tipe']),
                                'qty' => $komponen['qty'],
                            ],
                            $varian['komponen']
                        ),
                    ];
                }
            }
        }

        foreach ($paketList as $item) {
            $existing = PaketBundling::query()
                ->where('nama_paket', $item['nama_paket'])
                ->first();

            if ($existing !== null && $existing->sudahPernahTerjual()) {
                continue;
            }

            $fotoPath = $this->salinFoto($item['file']);

            $paket = PaketBundling::query()->updateOrCreate(
                ['nama_paket' => $item['nama_paket']],
                [
                    'foto_paket' => $fotoPath,
                    'harga_paket' => $item['harga_paket'],
                    'status_aktif' => true,
                    'deskripsi' => $item['deskripsi'],
                ]
            );

            $komponenIds = [];

            foreach ($item['komponen'] as $komponen) {
                $barang = Barang::query()
                    ->where('nama_barang', $komponen['nama'])
                    ->where('tipe_barang', $komponen['tipe'])
                    ->first();

                if ($barang === null) {
                    throw new RuntimeException(
                        "Barang komponen paket tidak ditemukan: {$komponen['nama']} ({$komponen['tipe']})"
                    );
                }

                $komponenIds[] = $barang->id_barang;

                DetailPaket::query()->updateOrCreate(
                    [
                        'id_paket' => $paket->id_paket,
                        'id_barang' => $barang->id_barang,
                    ],
                    [
                        'jumlah_item' => $komponen['qty'],
                    ]
                );
            }

            DetailPaket::query()
                ->where('id_paket', $paket->id_paket)
                ->whereNotIn('id_barang', $komponenIds)
                ->delete();
        }
    }

    private function salinFoto(string $sourceFilename): string
    {
        $sourceDir = database_path('seeders/assets/paket');
        $targetPath = 'paket/aglin-'.Str::slug(pathinfo($sourceFilename, PATHINFO_FILENAME)).'.png';

        if (! is_dir($sourceDir)) {
            return $targetPath;
        }

        $sourcePath = $sourceDir.DIRECTORY_SEPARATOR.$sourceFilename;
        if (! is_file($sourcePath)) {
            throw new RuntimeException("File gambar paket tidak ditemukan: {$sourcePath}");
        }

        $disk = Storage::disk('public');
        $sourceSize = filesize($sourcePath);

        if (! $disk->exists($targetPath) || ($sourceSize !== false && $disk->size($targetPath) !== $sourceSize)) {
            $disk->put($targetPath, (string) file_get_contents($sourcePath));
        }

        return $targetPath;
    }
}
