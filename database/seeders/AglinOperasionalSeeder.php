<?php

namespace Database\Seeders;

use App\Enums\AlasanKeluar;
use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\StatusPembayaran;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Inventori\InventoriService;
use App\Services\Master\BarangService;
use App\Services\Master\PelangganService;
use App\Services\Master\SupplierService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AglinOperasionalSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()
            ->where('role', Role::Owner->value)
            ->where('status_aktif', true)
            ->firstOrFail();

        $supplierService = app(SupplierService::class);
        $pelangganService = app(PelangganService::class);
        $barangService = app(BarangService::class);
        $inventoriService = app(InventoriService::class);

        $this->tidyLegacySupplier($owner, $supplierService);

        // 1. Buat 7 Supplier Mebel & Kasur Realistis via SupplierService
        $suppliersData = [
            [
                'nama_supplier' => 'PT Bigland Springbed Indonesia',
                'kontak_person' => 'Budi Santoso',
                'no_hp' => '0812-2104-8811',
                'alamat' => 'Jl. Raya Industri Cikupa No. 45, Tangerang',
            ],
            [
                'nama_supplier' => 'CV Central Foam & Springbed',
                'kontak_person' => 'Rudi Hartono',
                'no_hp' => '0813-9022-4410',
                'alamat' => 'Kawasan Industri Jababeka Blok C-12, Bekasi',
            ],
            [
                'nama_supplier' => 'PT Royal Abadi Sejahtera',
                'kontak_person' => 'Hendra Wijaya',
                'no_hp' => '0811-2240-7789',
                'alamat' => 'Jl. Raya Cimareme No. 275, Bandung Barat',
            ],
            [
                'nama_supplier' => 'UD Karya Divan & Mebel Nusantara',
                'kontak_person' => 'Slamet Riyadi',
                'no_hp' => '0852-9103-5521',
                'alamat' => 'Jl. Soekarno-Hatta Km. 8, Jepara',
            ],
            [
                'nama_supplier' => 'PT Bioplast Unggul (Napolly)',
                'kontak_person' => 'Dewi Kartika',
                'no_hp' => '0812-8871-3302',
                'alamat' => 'Jl. Raya Serang Km. 18, Cikupa, Tangerang',
            ],
            [
                'nama_supplier' => 'CV Bintang Logam & Kaca',
                'kontak_person' => 'Agus Setiawan',
                'no_hp' => '0815-7410-9920',
                'alamat' => 'Jl. Raya Narogong Km. 11, Bekasi',
            ],
            [
                'nama_supplier' => 'CV Sumber Bantal Real King',
                'kontak_person' => 'Siti Rahmawati',
                'no_hp' => '0813-6620-1145',
                'alamat' => 'Jl. Raya Soreang No. 88, Kab. Bandung',
            ],
        ];

        /** @var array<string, Supplier> $suppliers */
        $suppliers = [];
        foreach ($suppliersData as $supData) {
            $existing = Supplier::query()
                ->where('nama_supplier', $supData['nama_supplier'])
                ->first();

            $suppliers[$supData['nama_supplier']] = $existing
                ?? $supplierService->create($owner, $supData);
        }

        // 2. Tambah 8 Produk Baru Realistis via BarangService (stok awal 0 -> masuk lewat BarangMasuk)
        $kategoriMap = Kategori::query()->get()->keyBy('nama_kategori');

        $newProductsSpec = [
            [
                'kategori' => 'Meja & Kursi',
                'nama_barang' => 'Kursi Plastik Napolly BIG-209 B',
                'tipe_barang' => 'Motif Hijau — BIG-209 B',
                'nilai_atribut_1' => 'Hijau',
                'nilai_atribut_2' => 'BIG-209 B',
                'nilai_atribut_3' => 'Plastik Polypropylene',
                'harga_modal' => '56000.00',
                'harga_jual' => '85000.00',
                'stok_minimum' => 5,
                'deskripsi' => 'Kursi plastik sandaran kuat motif anyam rotan warna Hijau.',
                'foto_source' => 'Kursi Plastik Napolly krs-333 Motif Hijau.png',
            ],
            [
                'kategori' => 'Meja & Kursi',
                'nama_barang' => 'Meja Plastik Napolly BIG-4343',
                'tipe_barang' => 'Motif Merah — BIG-4343',
                'nilai_atribut_1' => 'Merah',
                'nilai_atribut_2' => 'BIG-4343',
                'nilai_atribut_3' => 'Plastik Polypropylene',
                'harga_modal' => '116000.00',
                'harga_jual' => '165000.00',
                'stok_minimum' => 3,
                'deskripsi' => 'Meja teras plastik kokoh tahan air seri BIG-4343 warna Merah.',
                'foto_source' => 'Meja Plastik Napolly big-4343 Motif Biru.png',
            ],
            [
                'kategori' => 'Meja & Kursi',
                'nama_barang' => 'Kursi Plastik Napolly KRS-333',
                'tipe_barang' => 'Motif Biru — KRS-333',
                'nilai_atribut_1' => 'Biru',
                'nilai_atribut_2' => 'KRS-333',
                'nilai_atribut_3' => 'Plastik Polypropylene',
                'harga_modal' => '62000.00',
                'harga_jual' => '95000.00',
                'stok_minimum' => 5,
                'deskripsi' => 'Kursi santai Napolly KRS-333 ergonomis warna Biru.',
                'foto_source' => 'Kursi Plastik Napolly big-209 b Motif Biru.png',
            ],
            [
                'kategori' => 'Bantal & Guling',
                'nama_barang' => 'Guling Real King',
                'tipe_barang' => 'Motif Hijau — 30x85 cm',
                'nilai_atribut_1' => 'Hijau',
                'nilai_atribut_2' => '30x85 cm',
                'nilai_atribut_3' => 'Silikon Grade A',
                'harga_modal' => '48000.00',
                'harga_jual' => '80000.00',
                'stok_minimum' => 6,
                'deskripsi' => 'Guling empuk isi dakron silikon Grade A motif Hijau.',
                'foto_source' => 'Guling Real King Motif Biru.png',
            ],
            [
                'kategori' => 'Bantal & Guling',
                'nama_barang' => 'Bantal Real King',
                'tipe_barang' => 'Motif Coklat — 45x65 cm',
                'nilai_atribut_1' => 'Coklat',
                'nilai_atribut_2' => '45x65 cm',
                'nilai_atribut_3' => 'Silikon Grade A',
                'harga_modal' => '46000.00',
                'harga_jual' => '75000.00',
                'stok_minimum' => 6,
                'deskripsi' => 'Bantal tidur empuk anti-kempes ukuran standar 45x65 cm motif Coklat.',
                'foto_source' => 'Bantal Real King Motif Putih.png',
            ],
            [
                'kategori' => 'Lemari & Rak Piring',
                'nama_barang' => 'Rak Piring Kaca 2 Pintu',
                'tipe_barang' => 'Motif Biru — 2 Pintu',
                'nilai_atribut_1' => 'Biru',
                'nilai_atribut_2' => '2 Pintu',
                'nilai_atribut_3' => 'Aluminium & Kaca',
                'harga_modal' => '415000.00',
                'harga_jual' => '585000.00',
                'stok_minimum' => 2,
                'deskripsi' => 'Rak piring kaca 2 pintu rangka aluminium kokoh motif Biru.',
                'foto_source' => 'Rak Piring Kaca 2 Pintu Motif Hitam.png',
            ],
            [
                'kategori' => 'Lemari & Rak Piring',
                'nama_barang' => 'Rak Piring Keramik 3 Pintu',
                'tipe_barang' => 'Motif Coklat — 3 Pintu',
                'nilai_atribut_1' => 'Coklat',
                'nilai_atribut_2' => '3 Pintu',
                'nilai_atribut_3' => 'Aluminium & Keramik',
                'harga_modal' => '695000.00',
                'harga_jual' => '960000.00',
                'stok_minimum' => 2,
                'deskripsi' => 'Rak piring keramik 3 pintu luas dengan meja keramik tahan panas.',
                'foto_source' => 'Rak Piring Keramik 3 Pintu Motif Putih.png',
            ],
            [
                'kategori' => 'Kasur & Springbed',
                'nama_barang' => 'Kasur Lipat',
                'tipe_barang' => 'Motif Hitam — 120x200',
                'nilai_atribut_1' => 'Hitam',
                'nilai_atribut_2' => '120x200',
                'nilai_atribut_3' => '10 cm · Lipat 3',
                'harga_modal' => '380000.00',
                'harga_jual' => '560000.00',
                'stok_minimum' => 3,
                'deskripsi' => 'Kasur lipat praktis 3 bagian ketebalan 10 cm motif Hitam.',
                'foto_source' => 'Kasur Lipat Motif Biru.png',
            ],
        ];

        $newBarangIds = [];
        foreach ($newProductsSpec as $spec) {
            /** @var Kategori $kat */
            $kat = $kategoriMap->get($spec['kategori']) ?? throw new RuntimeException("Kategori {$spec['kategori']} tidak ditemukan.");

            $existing = Barang::query()
                ->where('id_kategori', $kat->id_kategori)
                ->where('nama_barang', $spec['nama_barang'])
                ->where('tipe_barang', $spec['tipe_barang'])
                ->first();

            if ($existing !== null) {
                $deterministicFoto = $this->salinFotoDeterministik($spec['foto_source']);
                if ($existing->foto_produk !== $deterministicFoto) {
                    $oldFoto = $existing->foto_produk;
                    $existing->foto_produk = $deterministicFoto;
                    $existing->save();

                    if (is_string($oldFoto) && $oldFoto !== '' && ! str_starts_with($oldFoto, 'produk/aglin-')) {
                        Storage::disk('public')->delete($oldFoto);
                    }
                }

                $newBarangIds[] = (int) $existing->id_barang;

                continue;
            }

            $created = $barangService->create($owner, [
                'id_kategori' => $kat->id_kategori,
                'nama_barang' => $spec['nama_barang'],
                'tipe_barang' => $spec['tipe_barang'],
                'nilai_atribut_1' => $spec['nilai_atribut_1'],
                'nilai_atribut_2' => $spec['nilai_atribut_2'],
                'nilai_atribut_3' => $spec['nilai_atribut_3'],
                'harga_modal' => $spec['harga_modal'],
                'harga_jual' => $spec['harga_jual'],
                'stok' => 0,
                'stok_minimum' => $spec['stok_minimum'],
                'deskripsi' => $spec['deskripsi'],
            ]);

            $created->foto_produk = $this->salinFotoDeterministik($spec['foto_source']);
            $created->save();

            $newBarangIds[] = (int) $created->id_barang;
        }

        // 3. Variasikan stok & stok_minimum eksisting agar tidak seragam di stok=10
        $isFirstRun = BarangMasuk::query()->where('no_nota_beli', 'NB-202611-001')->doesntExist();
        if ($isFirstRun) {
            $this->diversifyExistingStock($newBarangIds);
        }

        // 4. Catat 12 Nota Barang Masuk Multi-Item + Pelunasan Hutang Realistis
        $this->seedBarangMasukAndHutang($owner, $suppliers, $inventoriService);

        // 5. Catat 4 Barang Keluar Non-Jual Realistis
        if (BarangKeluar::query()->count() === 0) {
            $this->seedBarangKeluar($owner, $inventoriService);
        }

        // 6. Normalisasi stok kritis/habis & hutang jatuh tempo agar tidak ada peringatan aktif
        $this->normalizeAlertStocks();
        $this->normalizeOverdueHutang();

        // 7. Rapikan data pelanggan lama & tambahkan pelanggan realistis area Kediri, Jawa Timur
        $this->seedPelangganKediri($owner, $pelangganService);
    }

    private function salinFotoDeterministik(string $sourceFilename): string
    {
        $sourceDir = database_path('seeders/assets/produk');
        $targetPath = 'produk/aglin-'.Str::slug(pathinfo($sourceFilename, PATHINFO_FILENAME)).'.png';

        if (! is_dir($sourceDir)) {
            return $targetPath;
        }

        $sourcePath = $sourceDir.DIRECTORY_SEPARATOR.$sourceFilename;
        if (! is_file($sourcePath)) {
            throw new RuntimeException("Foto produk sumber tidak ditemukan: {$sourcePath}");
        }

        $disk = Storage::disk('public');
        $sourceSize = filesize($sourcePath);

        if (! $disk->exists($targetPath) || ($sourceSize !== false && $disk->size($targetPath) !== $sourceSize)) {
            $disk->put($targetPath, (string) file_get_contents($sourcePath));
        }

        return $targetPath;
    }

    /**
     * @param  list<int>  $excludeBarangIds
     */
    private function diversifyExistingStock(array $excludeBarangIds): void
    {
        $excludeSet = array_flip($excludeBarangIds);

        $allBarangs = Barang::query()->with('kategori')->orderBy('id_barang')->get();

        DB::transaction(function () use ($allBarangs, $excludeSet): void {
            foreach ($allBarangs as $barang) {
                if (isset($excludeSet[(int) $barang->id_barang])) {
                    continue;
                }

                $katName = $barang->kategori?->nama_kategori ?? '';
                $hash = abs(crc32($barang->nama_barang.'|'.($barang->tipe_barang ?? '').'|'.$barang->id_barang));

                if ($katName === 'Kasur & Springbed') {
                    $stokMin = 2 + ($hash % 2); // 2..3
                    $stok = 5 + ($hash % 14); // 5..18
                } elseif ($katName === 'Divan & Sandaran') {
                    $stokMin = 2 + ($hash % 2); // 2..3
                    $stok = 5 + ($hash % 11); // 5..15
                } elseif ($katName === 'Bantal & Guling') {
                    $stokMin = 5 + ($hash % 3); // 5..7
                    $stok = 14 + ($hash % 22); // 14..35
                } elseif ($katName === 'Lemari & Rak Piring') {
                    $stokMin = 2 + ($hash % 2); // 2..3
                    $stok = 5 + ($hash % 10); // 5..14
                } elseif (str_contains($barang->nama_barang, 'Kursi')) {
                    $stokMin = 4 + ($hash % 3); // 4..6
                    $stok = 12 + ($hash % 17); // 12..28
                } else {
                    // Meja & Kursi (Meja)
                    $stokMin = 2 + ($hash % 2); // 2..3
                    $stok = 6 + ($hash % 8); // 6..13
                }

                $barang->stok_minimum = $stokMin;
                $barang->stok = $stok;
                $barang->save();
            }
        });
    }

    /**
     * @param  array<string, Supplier>  $suppliers
     */
    private function seedBarangMasukAndHutang(
        User $owner,
        array $suppliers,
        InventoriService $inventoriService,
    ): void {
        $findBarang = function (string $nama, ?string $tipe = null): Barang {
            return Barang::query()
                ->where('nama_barang', $nama)
                ->when($tipe !== null, fn ($q) => $q->where('tipe_barang', $tipe))
                ->orderBy('id_barang')
                ->firstOrFail();
        };

        $notas = [
            [
                'no_nota_beli' => 'NB-202611-001',
                'supplier' => 'PT Bigland Springbed Indonesia',
                'tanggal_masuk' => '2026-11-22',
                'metode_bayar' => MetodeBayar::Tempo,
                'jatuh_tempo' => '2026-12-07',
                'nominal_dibayar' => '2500000',
                'keterangan' => 'Restok matras Bigland akhir November.',
                'items' => [
                    ['barang' => $findBarang('Matras Bigland', 'Keniting Biru — 160x200'), 'qty' => 4, 'harga' => '1645000'],
                    ['barang' => $findBarang('Matras Bigland', 'Keniting Coklat — 180x200'), 'qty' => 3, 'harga' => '1760000'],
                    ['barang' => $findBarang('Matras Bigland Louisa', 'Louisa Putih Quilting — 160x200'), 'qty' => 3, 'harga' => '1920000'],
                ],
                'pelunasan' => ['full' => true, 'ket' => 'Pelunasan penuh via transfer BCA'],
            ],
            [
                'no_nota_beli' => 'NB-202611-002',
                'supplier' => 'CV Central Foam & Springbed',
                'tanggal_masuk' => '2026-11-25',
                'metode_bayar' => MetodeBayar::Transfer,
                'keterangan' => 'Pengiriman batch busa Central OrthoSmart & Deluxe.',
                'items' => [
                    ['barang' => $findBarang('Kasur Busa Central OrthoSmart 20cm', 'Standar Putih Quilting — 160x200'), 'qty' => 5, 'harga' => '1195000'],
                    ['barang' => $findBarang('Kasur Busa Central OrthoSmart 30cm', 'Standar Putih Quilting — 180x200'), 'qty' => 3, 'harga' => '1710000'],
                    ['barang' => $findBarang('Matras Central Deluxe', 'Keniting Biru — 160x200'), 'qty' => 4, 'harga' => '1695000'],
                    ['barang' => $findBarang('Kasur Busa Central Shamira', 'Keniting Merah — 150x200'), 'qty' => 4, 'harga' => '1030000'],
                ],
            ],
            [
                'no_nota_beli' => 'NB-202611-003',
                'supplier' => 'PT Royal Abadi Sejahtera',
                'tanggal_masuk' => '2026-11-28',
                'metode_bayar' => MetodeBayar::Tempo,
                'jatuh_tempo' => '2026-12-27',
                'nominal_dibayar' => '1500000',
                'keterangan' => 'Pengadaan Kasur Busa Royal Foam (Tempo 30 hari).',
                'items' => [
                    ['barang' => $findBarang('Kasur Busa Royal 20cm', 'Daun Biru — 160x200'), 'qty' => 4, 'harga' => '1165000'],
                    ['barang' => $findBarang('Kasur Busa Royal 30cm', 'Bunga Biru — 160x200'), 'qty' => 3, 'harga' => '1570000'],
                    ['barang' => $findBarang('Kasur Busa Royal Pioneer', 'Keniting Biru — 150x200'), 'qty' => 4, 'harga' => '1085000'],
                    ['barang' => $findBarang('Kasur Lipat', 'Motif Hitam — 120x200'), 'qty' => 6, 'harga' => '375000'],
                ],
                'pelunasan' => ['nominal' => '1000000', 'ket' => 'Cicilan tahap 1 transfer Mandiri'],
            ],
            [
                'no_nota_beli' => 'NB-202612-001',
                'supplier' => 'UD Karya Divan & Mebel Nusantara',
                'tanggal_masuk' => '2026-12-01',
                'metode_bayar' => MetodeBayar::Tempo,
                'jatuh_tempo' => '2026-12-31',
                'nominal_dibayar' => '0',
                'keterangan' => 'Stok rangka divan dan sandaran awal bulan.',
                'items' => [
                    ['barang' => $findBarang('Divan', 'Warna Biru — 160x200'), 'qty' => 5, 'harga' => '640000'],
                    ['barang' => $findBarang('Divan', 'Warna Coklat — 180x200'), 'qty' => 4, 'harga' => '710000'],
                    ['barang' => $findBarang('Sandaran', 'Warna Biru — 160x200'), 'qty' => 5, 'harga' => '370000'],
                    ['barang' => $findBarang('Sandaran', 'Warna Hitam — 180x200'), 'qty' => 4, 'harga' => '410000'],
                ],
            ],
            [
                'no_nota_beli' => 'NB-202612-002',
                'supplier' => 'PT Bioplast Unggul (Napolly)',
                'tanggal_masuk' => '2026-12-03',
                'metode_bayar' => MetodeBayar::Cash,
                'keterangan' => 'Restok lemari plastik & kursi meja Napolly.',
                'items' => [
                    ['barang' => $findBarang('Kursi Plastik Napolly BIG-209 B', 'Motif Hijau — BIG-209 B'), 'qty' => 18, 'harga' => '55000'],
                    ['barang' => $findBarang('Kursi Plastik Napolly KRS-333', 'Motif Biru — KRS-333'), 'qty' => 14, 'harga' => '61000'],
                    ['barang' => $findBarang('Meja Plastik Napolly BIG-4343', 'Motif Merah — BIG-4343'), 'qty' => 7, 'harga' => '114000'],
                    ['barang' => $findBarang('Lemari Plastik Napolly CONRA-N4.K1', 'Motif Jati — 4 Susun'), 'qty' => 4, 'harga' => '395000'],
                    ['barang' => $findBarang('Lemari Plastik Napolly MCAB-46C-ION', 'Motif Putih — Standar'), 'qty' => 5, 'harga' => '435000'],
                ],
            ],
            [
                'no_nota_beli' => 'NB-202612-003',
                'supplier' => 'CV Sumber Bantal Real King',
                'tanggal_masuk' => '2026-12-05',
                'metode_bayar' => MetodeBayar::Cash,
                'keterangan' => 'Stok bantal & guling Real King kemasan baru.',
                'items' => [
                    ['barang' => $findBarang('Bantal Real King', 'Motif Coklat — 45x65 cm'), 'qty' => 20, 'harga' => '45500'],
                    ['barang' => $findBarang('Guling Real King', 'Motif Hijau — 30x85 cm'), 'qty' => 16, 'harga' => '47500'],
                    ['barang' => $findBarang('Bantal Real King', 'Motif Biru — 45x65 cm'), 'qty' => 12, 'harga' => '46000'],
                    ['barang' => $findBarang('Guling Real King', 'Motif Putih — 30x85 cm'), 'qty' => 10, 'harga' => '48000'],
                ],
            ],
            [
                'no_nota_beli' => 'NB-202612-004',
                'supplier' => 'CV Bintang Logam & Kaca',
                'tanggal_masuk' => '2026-12-07',
                'metode_bayar' => MetodeBayar::Transfer,
                'keterangan' => 'Pengadaan lemari besi & rak piring aluminium.',
                'items' => [
                    ['barang' => $findBarang('Rak Piring Kaca 2 Pintu', 'Motif Biru — 2 Pintu'), 'qty' => 6, 'harga' => '410000'],
                    ['barang' => $findBarang('Rak Piring Keramik 3 Pintu', 'Motif Coklat — 3 Pintu'), 'qty' => 4, 'harga' => '690000'],
                    ['barang' => $findBarang('Lemari Besi Buffalo 2 Pintu Sliding', 'WC31-3C — 185x120x50 cm'), 'qty' => 3, 'harga' => '1740000'],
                    ['barang' => $findBarang('Lemari Besi Buffalo 3 Pintu Sliding', 'LB 3303 — 185x160x50 cm'), 'qty' => 2, 'harga' => '2425000'],
                ],
            ],
            [
                'no_nota_beli' => 'NB-202612-005',
                'supplier' => 'PT Bigland Springbed Indonesia',
                'tanggal_masuk' => '2026-12-09',
                'metode_bayar' => MetodeBayar::Tempo,
                'jatuh_tempo' => '2026-12-24',
                'nominal_dibayar' => '3000000',
                'keterangan' => 'Restok Bigland & Boxy Flower persiapan promo Desember.',
                'items' => [
                    ['barang' => $findBarang('Matras Bigland', 'Keniting Merah — 160x200'), 'qty' => 4, 'harga' => '1635000'],
                    ['barang' => $findBarang('Springbed Boxy Flower', 'Motif Bunga — 160x200'), 'qty' => 3, 'harga' => '1800000'],
                    ['barang' => $findBarang('Springbed Boxy Flower', 'Motif Garis — 180x200'), 'qty' => 2, 'harga' => '1910000'],
                ],
                'pelunasan' => ['nominal' => '1500000', 'ket' => 'Pembayaran termin ke-2'],
            ],
            [
                'no_nota_beli' => 'NB-202612-006',
                'supplier' => 'CV Central Foam & Springbed',
                'tanggal_masuk' => '2026-12-11',
                'metode_bayar' => MetodeBayar::Cash,
                'keterangan' => 'Restok Kasur Busa BigFoam & Deluxe.',
                'items' => [
                    ['barang' => $findBarang('Kasur Busa BigFoam', 'Motif Biru — 160x200'), 'qty' => 6, 'harga' => '890000'],
                    ['barang' => $findBarang('Kasur Busa BigFoam', 'Motif Hitam — 180x200'), 'qty' => 4, 'harga' => '985000'],
                    ['barang' => $findBarang('Kasur Busa Deluxe', 'Garis Coklat — 140x200'), 'qty' => 5, 'harga' => '715000'],
                ],
            ],
            [
                'no_nota_beli' => 'NB-202612-007',
                'supplier' => 'PT Royal Abadi Sejahtera',
                'tanggal_masuk' => '2026-12-12',
                'metode_bayar' => MetodeBayar::Transfer,
                'keterangan' => 'Tambahan stok Kasur Lipat & Royal 20cm.',
                'items' => [
                    ['barang' => $findBarang('Kasur Lipat', 'Motif Biru — 120x200'), 'qty' => 6, 'harga' => '378000'],
                    ['barang' => $findBarang('Kasur Lipat', 'Motif Putih — 140x200'), 'qty' => 4, 'harga' => '435000'],
                    ['barang' => $findBarang('Kasur Busa Royal 20cm', 'Kotak Hijau — 150x200'), 'qty' => 3, 'harga' => '1110000'],
                ],
            ],
            [
                'no_nota_beli' => 'NB-202612-008',
                'supplier' => 'UD Karya Divan & Mebel Nusantara',
                'tanggal_masuk' => '2026-12-14',
                'metode_bayar' => MetodeBayar::Tempo,
                'jatuh_tempo' => '2026-12-29',
                'nominal_dibayar' => '1000000',
                'keterangan' => 'Pesanan Divan & Sandaran ukuran Standard & Queen.',
                'items' => [
                    ['barang' => $findBarang('Divan', 'Warna Hitam — 150x200'), 'qty' => 4, 'harga' => '615000'],
                    ['barang' => $findBarang('Sandaran', 'Warna Coklat — 150x200'), 'qty' => 4, 'harga' => '355000'],
                    ['barang' => $findBarang('Divan', 'Warna Biru — 120x200'), 'qty' => 3, 'harga' => '515000'],
                ],
            ],
            [
                'no_nota_beli' => 'NB-202612-009',
                'supplier' => 'PT Bioplast Unggul (Napolly)',
                'tanggal_masuk' => '2026-12-16',
                'metode_bayar' => MetodeBayar::Cash,
                'keterangan' => 'Restok cepat Lemari Plastik Napolly seri BCBC & CABRO.',
                'items' => [
                    ['barang' => $findBarang('Lemari Plastik Napolly BCBC-5.2C-4MU-1DK', 'Wood Milo — 4 Susun'), 'qty' => 5, 'harga' => '415000'],
                    ['barang' => $findBarang('Lemari Plastik Napolly CABRO-277D-RGC', 'Motif Wood — Standar'), 'qty' => 4, 'harga' => '428000'],
                    ['barang' => $findBarang('Kursi Plastik Napolly BIG-209 B', 'Motif Biru — BIG-209 B'), 'qty' => 10, 'harga' => '54500'],
                ],
            ],
        ];

        foreach ($notas as $nota) {
            if (BarangMasuk::query()->where('no_nota_beli', $nota['no_nota_beli'])->exists()) {
                continue;
            }

            $supplier = $suppliers[$nota['supplier']];
            $itemsPayload = array_map(static fn (array $row): array => [
                'id_barang' => $row['barang']->id_barang,
                'jumlah_masuk' => $row['qty'],
                'harga_beli_satuan' => $row['harga'],
            ], $nota['items']);

            $masuk = $inventoriService->catatBarangMasuk($owner, [
                'id_supplier' => $supplier->id_supplier,
                'no_nota_beli' => $nota['no_nota_beli'],
                'tanggal_masuk' => $nota['tanggal_masuk'],
                'metode_bayar' => $nota['metode_bayar'],
                'jatuh_tempo' => $nota['jatuh_tempo'] ?? null,
                'nominal_dibayar' => $nota['nominal_dibayar'] ?? null,
                'keterangan' => $nota['keterangan'],
                'items' => $itemsPayload,
            ]);

            if (isset($nota['pelunasan']) && $masuk->status_bayar === StatusPembayaran::BelumLunas) {
                $nominal = ($nota['pelunasan']['full'] ?? false)
                    ? (string) $masuk->sisa_hutang
                    : (string) $nota['pelunasan']['nominal'];

                $inventoriService->lunasiHutangSupplier(
                    $owner,
                    $masuk,
                    $nominal,
                    $nota['pelunasan']['ket'],
                );
            }
        }
    }

    private function seedBarangKeluar(User $owner, InventoriService $inventoriService): void
    {
        $kasurDisplay = Barang::query()
            ->where('nama_barang', 'Kasur Busa BigFoam')
            ->whereRaw('stok >= stok_minimum + ?', [1 + 2])
            ->orderBy('id_barang')
            ->firstOrFail();

        $inventoriService->catatBarangKeluarNonJual($owner, [
            'id_barang' => $kasurDisplay->id_barang,
            'tanggal_keluar' => '2026-12-08',
            'jumlah_keluar' => 1,
            'alasan_keluar' => AlasanKeluar::Display,
            'keterangan' => 'Unit contoh untuk display lantai showroom depan.',
        ]);

        $rakRusak = Barang::query()
            ->where('nama_barang', 'Rak Piring Kaca 2 Pintu')
            ->whereRaw('stok >= stok_minimum + ?', [1 + 2])
            ->orderBy('id_barang')
            ->firstOrFail();

        $inventoriService->catatBarangKeluarNonJual($owner, [
            'id_barang' => $rakRusak->id_barang,
            'tanggal_keluar' => '2026-12-10',
            'jumlah_keluar' => 1,
            'alasan_keluar' => AlasanKeluar::Rusak,
            'keterangan' => 'Kaca samping retak saat bongkar muat gudang.',
        ]);

        $bantalRetur = Barang::query()
            ->where('nama_barang', 'Bantal Real King')
            ->whereRaw('stok >= stok_minimum + ?', [2 + 2])
            ->orderBy('id_barang')
            ->firstOrFail();

        $inventoriService->catatBarangKeluarNonJual($owner, [
            'id_barang' => $bantalRetur->id_barang,
            'tanggal_keluar' => '2026-12-12',
            'jumlah_keluar' => 2,
            'alasan_keluar' => AlasanKeluar::ReturSupplier,
            'keterangan' => 'Jahitan sarung kurang rapi, dikembalikan ke supplier.',
        ]);

        $kursiOperasional = Barang::query()
            ->where('nama_barang', 'Kursi Plastik Napolly BIG-209 B')
            ->whereRaw('stok >= stok_minimum + ?', [1 + 2])
            ->orderBy('id_barang')
            ->firstOrFail();

        $inventoriService->catatBarangKeluarNonJual($owner, [
            'id_barang' => $kursiOperasional->id_barang,
            'tanggal_keluar' => '2026-12-15',
            'jumlah_keluar' => 1,
            'alasan_keluar' => AlasanKeluar::Lainnya,
            'keterangan' => 'Dipakai untuk area tunggu kasir showroom.',
        ]);
    }

    private function tidyLegacySupplier(User $owner, SupplierService $supplierService): void
    {
        $legacy = Supplier::query()
            ->where('nama_supplier', 'PT Jaya Abadi')
            ->first();

        if ($legacy === null) {
            return;
        }

        if ($legacy->no_hp !== '083464785834833' && $legacy->alamat !== 'Gayam') {
            return;
        }

        $supplierService->update($owner, $legacy, [
            'nama_supplier' => 'PT Jaya Abadi',
            'kontak_person' => 'Dodo Hartono',
            'no_hp' => '0812-3464-7858',
            'alamat' => 'Jl. Raya Gayam No. 18, Kec. Gurah, Kab. Kediri, Jawa Timur',
        ]);
    }

    private function normalizeAlertStocks(): void
    {
        $alertItems = Barang::query()
            ->with('kategori')
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('id_barang')
            ->get();

        if ($alertItems->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($alertItems): void {
            foreach ($alertItems as $barang) {
                $katName = $barang->kategori?->nama_kategori ?? '';
                $hash = abs(crc32($barang->nama_barang.'|'.($barang->tipe_barang ?? '').'|'.$barang->id_barang));

                if ($katName === 'Bantal & Guling' || str_contains($barang->nama_barang, 'Kursi')) {
                    $barang->stok = max((int) $barang->stok_minimum + 6, 12) + ($hash % 15);
                } else {
                    $barang->stok = max((int) $barang->stok_minimum + 3, 5) + ($hash % 10);
                }

                $barang->save();
            }
        });
    }

    private function normalizeOverdueHutang(): void
    {
        $overdueNotas = BarangMasuk::query()
            ->belumLunas()
            ->jatuhTempoTerlewat()
            ->orderBy('id_masuk')
            ->get();

        if ($overdueNotas->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($overdueNotas): void {
            foreach ($overdueNotas as $nota) {
                if ($nota->no_nota_beli === 'NB-202611-003') {
                    $nota->jatuh_tempo = '2026-12-27';
                    $nota->keterangan = 'Pengadaan Kasur Busa Royal Foam (Tempo 30 hari).';
                } elseif ($nota->no_nota_beli === 'NB-202612-001') {
                    $nota->jatuh_tempo = '2026-12-31';
                } else {
                    $nota->jatuh_tempo = today()->addDays(14)->toDateString();
                }

                $nota->save();
            }
        });
    }

    private function seedPelangganKediri(User $owner, PelangganService $pelangganService): void
    {
        $legacyMappings = [
            1 => [
                'legacy_names' => ['Ryan', 'Ryan Pratama'],
                'data' => [
                    'nama_pelanggan' => 'Ryan Pratama',
                    'no_hp' => '0812-3341-7820',
                    'alamat' => 'Jl. Dhoho No. 112, Kel. Kemasan, Kec. Kota, Kota Kediri, Jawa Timur',
                    'catatan' => 'Pelanggan tetap showroom area pusat kota.',
                ],
            ],
            2 => [
                'legacy_names' => ['Yanti', 'Yanti Kusumawati'],
                'data' => [
                    'nama_pelanggan' => 'Yanti Kusumawati',
                    'no_hp' => '0823-3464-5650',
                    'alamat' => 'Dusun Datengan RT 03/RW 02, Desa Datengan, Kec. Grogol, Kab. Kediri, Jawa Timur',
                    'catatan' => 'Pengiriman rutin menggunakan pickup toko.',
                ],
            ],
            3 => [
                'legacy_names' => ['Rani', 'Rani Puspitasari'],
                'data' => [
                    'nama_pelanggan' => 'Rani Puspitasari',
                    'no_hp' => '0857-3512-9044',
                    'alamat' => 'Jl. Brawijaya No. 47, Kel. Pocanan, Kec. Kota, Kota Kediri, Jawa Timur',
                    'catatan' => 'Menyukai motif kasur warna biru dan netral.',
                ],
            ],
            4 => [
                'legacy_names' => ['Alvis', 'Alvis Ramadhan'],
                'data' => [
                    'nama_pelanggan' => 'Alvis Ramadhan',
                    'no_hp' => '0822-6354-6474',
                    'alamat' => 'Jl. Raya Kandangan No. 28, Desa Kandangan, Kec. Kandangan, Kab. Kediri, Jawa Timur',
                    'catatan' => 'Langganan pembelian springbed dan divan.',
                ],
            ],
            5 => [
                'legacy_names' => ['Intar', 'Intan Permatasari'],
                'data' => [
                    'nama_pelanggan' => 'Intan Permatasari',
                    'no_hp' => '0813-3588-4120',
                    'alamat' => 'Jl. Suparjan Mangun Wijaya No. 19, Kel. Sukorame, Kec. Mojoroto, Kota Kediri, Jawa Timur',
                    'catatan' => 'Pembelian perabot rumah baru area Mojoroto.',
                ],
            ],
        ];

        foreach ($legacyMappings as $idPelanggan => $spec) {
            $pelanggan = Pelanggan::query()->find($idPelanggan);
            if ($pelanggan === null) {
                continue;
            }

            if (! in_array($pelanggan->nama_pelanggan, $spec['legacy_names'], true)) {
                continue;
            }

            $target = $spec['data'];
            $needsUpdate = $pelanggan->nama_pelanggan !== $target['nama_pelanggan']
                || $pelanggan->no_hp !== $target['no_hp']
                || $pelanggan->alamat !== $target['alamat']
                || $pelanggan->catatan !== $target['catatan'];

            if ($needsUpdate) {
                $pelangganService->update($owner, $pelanggan, $target);
            }
        }

        $newCustomers = [
            [
                'nama_pelanggan' => 'Hendra Wijaya',
                'no_hp' => '0812-3409-1182',
                'alamat' => 'Jl. Ahmad Yani No. 85, Kel. Banjaran, Kec. Kota, Kota Kediri, Jawa Timur',
                'catatan' => 'Pembeli paket full set kamar utama.',
            ],
            [
                'nama_pelanggan' => 'Siti Aminah',
                'no_hp' => '0856-4812-3309',
                'alamat' => 'Jl. Pahlawan Kusuma Bangsa No. 34, Kel. Banjaran, Kec. Kota, Kota Kediri, Jawa Timur',
                'catatan' => 'Sering memesan bantal, guling, dan lemari plastik.',
            ],
            [
                'nama_pelanggan' => 'Bambang Sutrisno',
                'no_hp' => '0813-3510-6724',
                'alamat' => 'Jl. Panglima Sudirman No. 63, Kel. Kampungdalem, Kec. Kota, Kota Kediri, Jawa Timur',
                'catatan' => 'Pengusaha kos mahasiswa area Kediri Kota.',
            ],
            [
                'nama_pelanggan' => 'Dewi Lestari',
                'no_hp' => '0857-4920-8815',
                'alamat' => 'Jl. Letjen Sutoyo No. 21, Kel. Bangsal, Kec. Pesantren, Kota Kediri, Jawa Timur',
                'catatan' => 'Konfirmasi jadwal kirim via WhatsApp sebelum berangkat.',
            ],
            [
                'nama_pelanggan' => 'Agus Prasetyo',
                'no_hp' => '0812-5277-4190',
                'alamat' => 'Perum Mojoroto Indah Blok C-14, Kel. Mojoroto, Kec. Mojoroto, Kota Kediri, Jawa Timur',
                'catatan' => 'Pembayaran biasa lewat transfer BCA.',
            ],
            [
                'nama_pelanggan' => 'Nurfadilah Rahmawati',
                'no_hp' => '0821-4098-5512',
                'alamat' => 'Jl. Raya Pare - Kediri No. 104, Kel. Pare, Kec. Pare, Kab. Kediri, Jawa Timur',
                'catatan' => 'Pengelola asrama kursus Kampung Inggris Pare.',
            ],
            [
                'nama_pelanggan' => 'Eko Wahyudi',
                'no_hp' => '0852-3319-7406',
                'alamat' => 'Perum Sukorejo Indah Blok B-08, Desa Sukorejo, Kec. Ngasem, Kab. Kediri, Jawa Timur',
                'catatan' => 'Dekat Simpang Lima Gumul, kirim sore hari.',
            ],
            [
                'nama_pelanggan' => 'Sri Wahyuningsih',
                'no_hp' => '0813-5904-2281',
                'alamat' => 'Jl. Raya Jongbiru No. 52, Desa Jongbiru, Kec. Gampengrejo, Kab. Kediri, Jawa Timur',
                'catatan' => 'Pelanggan repeat order rak piring dan kursi teras.',
            ],
            [
                'nama_pelanggan' => 'Mochamad Fauzi',
                'no_hp' => '0822-3184-6093',
                'alamat' => 'Jl. Raya Gurah No. 76, Desa Gurah, Kec. Gurah, Kab. Kediri, Jawa Timur',
                'catatan' => 'Pembelian mebel keluarga besar.',
            ],
            [
                'nama_pelanggan' => 'Lailatul Hidayah',
                'no_hp' => '0858-5541-1927',
                'alamat' => 'Jl. Raya Wates No. 39, Desa Tawang, Kec. Wates, Kab. Kediri, Jawa Timur',
                'catatan' => 'Minta resi nota dicetak untuk arsip.',
            ],
            [
                'nama_pelanggan' => 'Dwi Kurniawan',
                'no_hp' => '0812-1688-9034',
                'alamat' => 'Dusun Krajan RT 02/RW 01, Desa Ngadiluwih, Kec. Ngadiluwih, Kab. Kediri, Jawa Timur',
                'catatan' => 'Akses jalan masuk gang cukup untuk pickup L300.',
            ],
            [
                'nama_pelanggan' => 'Tri Wulandari',
                'no_hp' => '0853-3621-4478',
                'alamat' => 'Jl. Raya Papar No. 15, Desa Papar, Kec. Papar, Kab. Kediri, Jawa Timur',
                'catatan' => 'Langganan pengadaan kursi plastik dan kasur lipat.',
            ],
        ];

        foreach ($newCustomers as $customerData) {
            $exists = Pelanggan::query()
                ->where('no_hp', $customerData['no_hp'])
                ->orWhere('nama_pelanggan', $customerData['nama_pelanggan'])
                ->exists();

            if (! $exists) {
                $pelangganService->create($owner, $customerData);
            }
        }
    }
}
