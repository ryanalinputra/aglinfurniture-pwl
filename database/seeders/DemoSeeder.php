<?php

namespace Database\Seeders;

use App\Enums\AlasanKeluar;
use App\Enums\JenisPembayaran;
use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Enums\TipeItem;
use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\DetailPaket;
use App\Models\DetailPenjualan;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\Pelanggan;
use App\Models\Supplier;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $owner = User::query()->where('role', Role::Owner)->first();
        if ($owner === null) {
            $this->call(UserSeeder::class);
            $owner = User::query()->where('role', Role::Owner)->firstOrFail();
        }

        if (Kategori::query()->count() === 0) {
            $this->call(KategoriSeeder::class);
        }

        $katKasur = Kategori::query()->updateOrCreate(
            ['nama_kategori' => 'Kasur & Springbed'],
            [
                'label_atribut_1' => 'Warna / Motif',
                'label_atribut_2' => 'Ukuran',
                'label_atribut_3' => 'Ketebalan / Jenis',
                'keterangan' => 'Kasur busa, kasur lipat, matras pegas, dan springbed boxy.',
            ]
        );
        $katSofa = Kategori::query()->updateOrCreate(
            ['nama_kategori' => 'Sofa & Kursi'],
            [
                'label_atribut_1' => 'Warna / Motif',
                'label_atribut_2' => 'Kapasitas',
                'label_atribut_3' => 'Bahan',
                'keterangan' => 'Sofa ruang tamu, sofa bed, dan kursi aksen.',
            ]
        );
        $katLemari = Kategori::query()->updateOrCreate(
            ['nama_kategori' => 'Lemari & Meja'],
            [
                'label_atribut_1' => 'Warna / Finishing',
                'label_atribut_2' => 'Dimensi',
                'label_atribut_3' => null,
                'keterangan' => 'Lemari pakaian, meja makan, nakas, dan rak pajang.',
            ]
        );

        // 1. Akun Kasir aktif & nonaktif untuk uji login dan RBAC/active_user
        $kasirAktif = $this->upsertUser('kasir1', 'Rina Kusuma', '0812-7701-2001', true);
        $this->upsertUser('kasir2', 'Dimas Pratama', '0812-7701-2002', true);
        $this->upsertUser('kasir_nonaktif', 'Budi Santoso', '0812-7701-2099', false);

        // 2. Supplier furnitur realistis
        $supplierSpringindo = Supplier::query()->updateOrCreate(
            ['nama_supplier' => 'PT Springindo Jaya Makmur'],
            [
                'kontak_person' => 'Bpk. Hartono Wijaya',
                'no_hp' => '0811-2233-4401',
                'alamat' => 'Kawasan Industri Jababeka Blok C-14, Bekasi',
            ]
        );
        $supplierJepara = Supplier::query()->updateOrCreate(
            ['nama_supplier' => 'CV Kayu Jati Jepara Sentosa'],
            [
                'kontak_person' => 'Ibu Ratna Dewi',
                'no_hp' => '0813-8899-1122',
                'alamat' => 'Jl. Soekarno-Hatta KM 5, Jepara',
            ]
        );
        Supplier::query()->updateOrCreate(
            ['nama_supplier' => 'UD Busa & Tekstil Nusantara'],
            [
                'kontak_person' => 'Bpk. Agus Salim',
                'no_hp' => '0815-6677-8899',
                'alamat' => 'Jl. Raya Margomulyo No. 88, Surabaya',
            ]
        );

        // 3. Pelanggan contoh
        $pelangganAndi = Pelanggan::query()->updateOrCreate(
            ['no_hp' => '0812-3000-1001'],
            [
                'nama_pelanggan' => 'Andi Setiawan',
                'alamat' => 'Jl. Melati Indah No. 18, Jakarta Selatan',
                'catatan' => 'Kirim sore setelah pukul 16:00',
            ]
        );
        $pelangganSiti = Pelanggan::query()->updateOrCreate(
            ['no_hp' => '0813-3000-1002'],
            [
                'nama_pelanggan' => 'Siti Rahmawati',
                'alamat' => 'Perumahan Permata Hijau Blok D-7, Tangerang',
                'catatan' => 'Pelanggan DP kasur kamar utama',
            ]
        );
        Pelanggan::query()->updateOrCreate(
            ['no_hp' => '0856-3000-1003'],
            [
                'nama_pelanggan' => 'Keluarga Darmawan',
                'alamat' => 'Cluster Cendana No. 21, Depok',
                'catatan' => null,
            ]
        );
        Pelanggan::query()->updateOrCreate(
            ['no_hp' => '0819-3000-1004'],
            [
                'nama_pelanggan' => 'Hotel Melati Indah',
                'alamat' => 'Jl. Veteran No. 102, Bogor',
                'catatan' => 'Pembelian korporat proyek kamar',
            ]
        );

        // 4. Master Barang realistis (mencakup stok 0 · Habis, menipis, aman, kategori 2 & 3 atribut)
        $kasurQueenPutih = $this->upsertBarang([
            'id_kategori' => $katKasur->id_kategori,
            'nama_barang' => 'Kasur Orthopedic Grand',
            'tipe_barang' => 'Queen Putih',
            'nilai_atribut_1' => 'Putih Gading',
            'nilai_atribut_2' => '160x200 cm',
            'nilai_atribut_3' => '28 cm',
            'harga_modal' => '2100000.00',
            'harga_jual' => '3250000.00',
            'stok' => 7,
            'stok_minimum' => 3,
            'deskripsi' => 'Kasur ortopedi pegas kokoh dengan lapisan busa high-density untuk penopang tulang belakang.',
        ]);

        $this->upsertBarang([
            'id_kategori' => $katKasur->id_kategori,
            'nama_barang' => 'Kasur Orthopedic Grand',
            'tipe_barang' => 'King Abu',
            'nilai_atribut_1' => 'Abu Charcoal',
            'nilai_atribut_2' => '180x200 cm',
            'nilai_atribut_3' => '30 cm',
            'harga_modal' => '2550000.00',
            'harga_jual' => '3950000.00',
            'stok' => 2,
            'stok_minimum' => 3,
            'deskripsi' => 'Ukuran King dengan kain rajut dingin dan topangan tepi diperkuat.',
        ]);

        // Stok 0 · Habis agar langsung terlihat paling atas (D-04)
        $this->upsertBarang([
            'id_kategori' => $katKasur->id_kategori,
            'nama_barang' => 'Kasur Orthopedic Grand',
            'tipe_barang' => 'Single Krem',
            'nilai_atribut_1' => 'Krem Linen',
            'nilai_atribut_2' => '120x200 cm',
            'nilai_atribut_3' => '26 cm',
            'harga_modal' => '1450000.00',
            'harga_jual' => '2250000.00',
            'stok' => 0,
            'stok_minimum' => 2,
            'deskripsi' => 'Ukuran single untuk kamar anak atau tamu.',
        ]);

        $this->upsertBarang([
            'id_kategori' => $katKasur->id_kategori,
            'nama_barang' => 'Kasur Pocket Spring Elite',
            'tipe_barang' => 'Queen Plush',
            'nilai_atribut_1' => 'Putih Quilted',
            'nilai_atribut_2' => '160x200 cm',
            'nilai_atribut_3' => '32 cm',
            'harga_modal' => '2800000.00',
            'harga_jual' => '4400000.00',
            'stok' => 5,
            'stok_minimum' => 2,
            'deskripsi' => 'Pocket spring individual peredam guncangan dengan lapisan plush top.',
        ]);

        $bantalMemory = $this->upsertBarang([
            'id_kategori' => $katKasur->id_kategori,
            'nama_barang' => 'Bantal Memory Foam AGLIN',
            'tipe_barang' => 'Standard',
            'nilai_atribut_1' => 'Putih Polos',
            'nilai_atribut_2' => '50x70 cm',
            'nilai_atribut_3' => '12 cm',
            'harga_modal' => '85000.00',
            'harga_jual' => '175000.00',
            'stok' => 18,
            'stok_minimum' => 6,
            'deskripsi' => 'Bantal memory foam ergonomis lembut dengan sarung resleting mudah dicuci.',
        ]);

        $gulingDacron = $this->upsertBarang([
            'id_kategori' => $katKasur->id_kategori,
            'nama_barang' => 'Guling Dacron Premium',
            'tipe_barang' => 'Reguler',
            'nilai_atribut_1' => 'Putih Garis',
            'nilai_atribut_2' => '22x85 cm',
            'nilai_atribut_3' => 'Padat Sedang',
            'harga_modal' => '65000.00',
            'harga_jual' => '145000.00',
            'stok' => 16,
            'stok_minimum' => 5,
            'deskripsi' => 'Isi serat silikon hollow anti-kempes untuk kenyamanan tidur.',
        ]);

        $sofaOslo = $this->upsertBarang([
            'id_kategori' => $katSofa->id_kategori,
            'nama_barang' => 'Sofa Minimalis Oslo',
            'tipe_barang' => '3 Seater Abu',
            'nilai_atribut_1' => 'Abu Muda',
            'nilai_atribut_2' => '3 Dudukan',
            'nilai_atribut_3' => 'Kain Linen',
            'harga_modal' => '2600000.00',
            'harga_jual' => '4150000.00',
            'stok' => 6,
            'stok_minimum' => 2,
            'deskripsi' => 'Sofa minimalis kaki kayu solid cocok untuk ruang keluarga modern.',
        ]);

        $this->upsertBarang([
            'id_kategori' => $katSofa->id_kategori,
            'nama_barang' => 'Sofa Minimalis Oslo',
            'tipe_barang' => '2 Seater Navy',
            'nilai_atribut_1' => 'Biru Navy',
            'nilai_atribut_2' => '2 Dudukan',
            'nilai_atribut_3' => 'Kain Velvet',
            'harga_modal' => '1950000.00',
            'harga_jual' => '3100000.00',
            'stok' => 1,
            'stok_minimum' => 2,
            'deskripsi' => 'Sofa ringkas dua dudukan berlapis kain velvet halus.',
        ]);

        $this->upsertBarang([
            'id_kategori' => $katSofa->id_kategori,
            'nama_barang' => 'Sofa L-Shape Verona',
            'tipe_barang' => 'Sudut Kanan',
            'nilai_atribut_1' => 'Cokelat Taupe',
            'nilai_atribut_2' => '5 Dudukan',
            'nilai_atribut_3' => 'Kulit Sintetis',
            'harga_modal' => '4200000.00',
            'harga_jual' => '6450000.00',
            'stok' => 0,
            'stok_minimum' => 1,
            'deskripsi' => 'Sofa sudut keluarga berkapasitas besar mudah dibersihkan.',
        ]);

        // Kategori 2 atribut (slot 3 wajib NULL)
        $lemari3Pintu = $this->upsertBarang([
            'id_kategori' => $katLemari->id_kategori,
            'nama_barang' => 'Lemari Pakaian 3 Pintu Jati',
            'tipe_barang' => 'Natural Matte',
            'nilai_atribut_1' => 'Cokelat Jati',
            'nilai_atribut_2' => '150x55x200 cm',
            'nilai_atribut_3' => null,
            'harga_modal' => '3100000.00',
            'harga_jual' => '4750000.00',
            'stok' => 4,
            'stok_minimum' => 2,
            'deskripsi' => 'Lemari kayu jati dengan gantungan baju panjang dan laci kunci.',
        ]);

        $lemari2Pintu = $this->upsertBarang([
            'id_kategori' => $katLemari->id_kategori,
            'nama_barang' => 'Lemari Pakaian 2 Pintu Sliding',
            'tipe_barang' => 'Putih Matte',
            'nilai_atribut_1' => 'Putih Salju',
            'nilai_atribut_2' => '120x55x195 cm',
            'nilai_atribut_3' => null,
            'harga_modal' => '2150000.00',
            'harga_jual' => '3350000.00',
            'stok' => 2,
            'stok_minimum' => 3,
            'deskripsi' => 'Lemari pintu geser hemat tempat dengan cermin penuh.',
        ]);

        $mejaNakas = $this->upsertBarang([
            'id_kategori' => $katLemari->id_kategori,
            'nama_barang' => 'Meja Nakas Nordic',
            'tipe_barang' => '2 Laci',
            'nilai_atribut_1' => 'Oak & Putih',
            'nilai_atribut_2' => '45x40x52 cm',
            'nilai_atribut_3' => null,
            'harga_modal' => '320000.00',
            'harga_jual' => '550000.00',
            'stok' => 10,
            'stok_minimum' => 3,
            'deskripsi' => 'Nakas samping tempat tidur dengan dua laci rel halus.',
        ]);

        // 5. Paket Bundling (2 aktif, 1 nonaktif arsip)
        $paketKamarUtama = $this->upsertPaket(
            namaPaket: 'Paket Kamar Utama Queen',
            hargaPaket: '3650000.00',
            statusAktif: true,
            deskripsi: 'Hemat Rp 240.000: 1 Kasur Orthopedic Grand Queen + 2 Bantal Memory Foam + 2 Guling Dacron.',
            komposisi: [
                $kasurQueenPutih->id_barang => 1,
                $bantalMemory->id_barang => 2,
                $gulingDacron->id_barang => 2,
            ],
        );

        $this->upsertPaket(
            namaPaket: 'Paket Ruang Tamu & Nakas',
            hargaPaket: '4950000.00',
            statusAktif: true,
            deskripsi: 'Set ruang keluarga: 1 Sofa Minimalis Oslo 3 Seater + 2 Meja Nakas Nordic.',
            komposisi: [
                $sofaOslo->id_barang => 1,
                $mejaNakas->id_barang => 2,
            ],
        );

        $this->upsertPaket(
            namaPaket: 'Paket Promo Lama (Arsip)',
            hargaPaket: '3100000.00',
            statusAktif: false,
            deskripsi: 'Paket promosi lama yang sudah dinonaktifkan untuk arsip UAT.',
            komposisi: [
                $lemari2Pintu->id_barang => 1,
            ],
        );

        // 6. Barang Masuk (Cash Lunas, Tempo Terlambat, Tempo Berjalan) & Barang Keluar Non-Jual
        if (! BarangMasuk::query()->where('no_nota_beli', 'NB-DEMO-001')->exists()) {
            $bmCash = new BarangMasuk([
                'id_user' => $owner->id_user,
                'id_supplier' => $supplierSpringindo->id_supplier,
                'no_nota_beli' => 'NB-DEMO-001',
                'tanggal_masuk' => now()->subDays(12)->toDateString(),
                'jatuh_tempo' => null,
                'nominal_dibayar' => '6300000.00',
                'metode_bayar' => MetodeBayar::Cash,
                'status_bayar' => StatusPembayaran::Lunas,
                'keterangan' => 'Restok awal kasur orthopedic batch 1.',
            ]);
            $bmCash->total_beli = '6300000.00';
            $bmCash->sisa_hutang = '0.00';
            $bmCash->save();

            $d1 = new DetailBarangMasuk([
                'id_masuk' => $bmCash->id_masuk,
                'id_barang' => $kasurQueenPutih->id_barang,
                'jumlah_masuk' => 3,
                'harga_beli_satuan' => '2100000.00',
            ]);
            $d1->subtotal_beli = '6300000.00';
            $d1->save();
        }

        if (! BarangMasuk::query()->where('no_nota_beli', 'NB-DEMO-002')->exists()) {
            $bmTempoLewat = new BarangMasuk([
                'id_user' => $owner->id_user,
                'id_supplier' => $supplierJepara->id_supplier,
                'no_nota_beli' => 'NB-DEMO-002',
                'tanggal_masuk' => now()->subDays(20)->toDateString(),
                'jatuh_tempo' => now()->subDays(3)->toDateString(),
                'nominal_dibayar' => '2000000.00',
                'metode_bayar' => MetodeBayar::Tempo,
                'status_bayar' => StatusPembayaran::BelumLunas,
                'keterangan' => 'Pengiriman lemari jati termin 14 hari.',
            ]);
            $bmTempoLewat->total_beli = '6200000.00';
            $bmTempoLewat->sisa_hutang = '4200000.00';
            $bmTempoLewat->save();

            $d2 = new DetailBarangMasuk([
                'id_masuk' => $bmTempoLewat->id_masuk,
                'id_barang' => $lemari3Pintu->id_barang,
                'jumlah_masuk' => 2,
                'harga_beli_satuan' => '3100000.00',
            ]);
            $d2->subtotal_beli = '6200000.00';
            $d2->save();
        }

        if (! BarangMasuk::query()->where('no_nota_beli', 'NB-DEMO-003')->exists()) {
            $bmTempoAktif = new BarangMasuk([
                'id_user' => $owner->id_user,
                'id_supplier' => $supplierSpringindo->id_supplier,
                'no_nota_beli' => 'NB-DEMO-003',
                'tanggal_masuk' => now()->subDays(4)->toDateString(),
                'jatuh_tempo' => now()->addDays(10)->toDateString(),
                'nominal_dibayar' => '1500000.00',
                'metode_bayar' => MetodeBayar::Tempo,
                'status_bayar' => StatusPembayaran::BelumLunas,
                'keterangan' => 'Restok sofa minimalis showroom.',
            ]);
            $bmTempoAktif->total_beli = '5200000.00';
            $bmTempoAktif->sisa_hutang = '3700000.00';
            $bmTempoAktif->save();

            $d3 = new DetailBarangMasuk([
                'id_masuk' => $bmTempoAktif->id_masuk,
                'id_barang' => $sofaOslo->id_barang,
                'jumlah_masuk' => 2,
                'harga_beli_satuan' => '2600000.00',
            ]);
            $d3->subtotal_beli = '5200000.00';
            $d3->save();
        }

        BarangKeluar::query()->firstOrCreate(
            ['kode_keluar' => 'OUT-DEMO-0001'],
            [
                'id_user' => $owner->id_user,
                'id_barang' => $mejaNakas->id_barang,
                'tanggal_keluar' => now()->subDays(5)->toDateString(),
                'jumlah_keluar' => 1,
                'alasan_keluar' => AlasanKeluar::Display,
                'keterangan' => 'Unit contoh sudut showroom lantai 1.',
            ]
        );

        // 7. Transaksi Penjualan contoh (1 Lunas + diskon + bonus, 1 DP belum lunas)
        if (! TransaksiPenjualan::query()->where('no_faktur', 'INV-DEMO-0001')->exists()) {
            $trxLunas = new TransaksiPenjualan([
                'id_user' => $kasirAktif->id_user,
                'id_pelanggan' => $pelangganAndi->id_pelanggan,
                'no_faktur' => 'INV-DEMO-0001',
                'tanggal_transaksi' => now()->subDays(2),
                'jenis_pembayaran' => JenisPembayaran::Lunas,
                'nominal_dibayar' => '3100000.00',
                'status_pembayaran' => StatusPembayaran::Lunas,
                'status_barang' => StatusBarang::SudahDikirim,
                'status_transaksi' => StatusTransaksi::Selesai,
                'catatan_bonus' => 'Gratis 1 Bantal Memory Foam promo pembukaan.',
            ]);
            $trxLunas->total_harga_awal = '3250000.00';
            $trxLunas->total_diskon_nego = '150000.00';
            $trxLunas->total_akhir = '3100000.00';
            $trxLunas->total_modal = '2185000.00'; // 2.100.000 + 85.000 bonus
            $trxLunas->sisa_piutang = '0.00';
            $trxLunas->save();

            $dp1 = new DetailPenjualan([
                'id_transaksi' => $trxLunas->id_transaksi,
                'id_barang' => $kasurQueenPutih->id_barang,
                'id_paket' => null,
                'tipe_item' => TipeItem::Satuan,
                'jumlah' => 1,
                'harga_normal' => '3250000.00',
                'harga_deal' => '3100000.00',
                'is_bonus' => false,
            ]);
            $dp1->harga_modal_satuan = '2100000.00';
            $dp1->subtotal = '3100000.00';
            $dp1->save();

            $dpBonus = new DetailPenjualan([
                'id_transaksi' => $trxLunas->id_transaksi,
                'id_barang' => $bantalMemory->id_barang,
                'id_paket' => null,
                'tipe_item' => TipeItem::Satuan,
                'jumlah' => 1,
                'harga_normal' => '175000.00',
                'harga_deal' => '0.00',
                'is_bonus' => true,
            ]);
            $dpBonus->harga_modal_satuan = '85000.00';
            $dpBonus->subtotal = '0.00';
            $dpBonus->save();
        }

        if (! TransaksiPenjualan::query()->where('no_faktur', 'INV-DEMO-0002')->exists()) {
            $trxDp = new TransaksiPenjualan([
                'id_user' => $kasirAktif->id_user,
                'id_pelanggan' => $pelangganSiti->id_pelanggan,
                'no_faktur' => 'INV-DEMO-0002',
                'tanggal_transaksi' => now()->subDay(),
                'jenis_pembayaran' => JenisPembayaran::DP,
                'nominal_dibayar' => '1500000.00',
                'status_pembayaran' => StatusPembayaran::BelumLunas,
                'status_barang' => StatusBarang::BelumDiambil,
                'status_transaksi' => StatusTransaksi::Selesai,
                'catatan_bonus' => null,
            ]);
            $trxDp->total_harga_awal = '3650000.00';
            $trxDp->total_diskon_nego = '150000.00';
            $trxDp->total_akhir = '3500000.00';
            $trxDp->total_modal = '2400000.00'; // 2.100.000 + 2*85.000 + 2*65.000
            $trxDp->sisa_piutang = '2000000.00';
            $trxDp->save();

            $dpPaket = new DetailPenjualan([
                'id_transaksi' => $trxDp->id_transaksi,
                'id_barang' => null,
                'id_paket' => $paketKamarUtama->id_paket,
                'tipe_item' => TipeItem::Paket,
                'jumlah' => 1,
                'harga_normal' => '3650000.00',
                'harga_deal' => '3500000.00',
                'is_bonus' => false,
            ]);
            $dpPaket->harga_modal_satuan = '2400000.00';
            $dpPaket->subtotal = '3500000.00';
            $dpPaket->save();
        }

        // 8. ActivityLog demo awal agar Dashboard & Riwayat Aktivitas langsung informatif
        if (! ActivityLog::query()->where('referensi_id', 'INV-DEMO-0001')->exists()) {
            ActivityLogService::catat(
                aksi: 'BARANG_MASUK',
                modul: 'inventori',
                referensiId: 'NB-DEMO-002',
                data: [
                    'metode_bayar' => 'Tempo',
                    'status_bayar' => 'Belum Lunas',
                    'jumlah_item' => 1,
                    'total_beli' => '6200000.00',
                    'sisa_hutang' => '4200000.00',
                ],
                userId: $owner->id_user,
                ipAddress: '127.0.0.1',
            );

            ActivityLogService::catat(
                aksi: 'TRANSAKSI_BUAT',
                modul: 'penjualan',
                referensiId: 'INV-DEMO-0001',
                data: [
                    'jenis_pembayaran' => 'Lunas',
                    'status_pembayaran' => 'Lunas',
                    'total_akhir' => '3100000.00',
                    'jumlah_baris' => 2,
                    'ada_bonus' => true,
                ],
                userId: $kasirAktif->id_user,
                ipAddress: '127.0.0.1',
            );

            ActivityLogService::catat(
                aksi: 'TRANSAKSI_BUAT',
                modul: 'penjualan',
                referensiId: 'INV-DEMO-0002',
                data: [
                    'jenis_pembayaran' => 'DP',
                    'status_pembayaran' => 'Belum Lunas',
                    'total_akhir' => '3500000.00',
                    'sisa_piutang' => '2000000.00',
                    'jumlah_baris' => 1,
                    'ada_bonus' => false,
                ],
                userId: $kasirAktif->id_user,
                ipAddress: '127.0.0.1',
            );
        }
    }

    private function upsertUser(string $username, string $namaLengkap, string $noHp, bool $statusAktif): User
    {
        return User::query()->updateOrCreate(
            ['username' => $username],
            [
                'nama_lengkap' => $namaLengkap,
                'password' => Hash::make('KasirDemo123!'),
                'no_hp' => $noHp,
                'role' => Role::Kasir,
                'status_aktif' => $statusAktif,
            ]
        );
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

        $barang = $query->first() ?? new Barang;
        $barang->fill($attributes);
        $barang->stok = $stok;
        $barang->save();

        return $barang;
    }

    /**
     * @param  array<int, int>  $komposisi
     */
    private function upsertPaket(
        string $namaPaket,
        string $hargaPaket,
        bool $statusAktif,
        string $deskripsi,
        array $komposisi,
    ): PaketBundling {
        $paket = PaketBundling::query()->updateOrCreate(
            ['nama_paket' => $namaPaket],
            [
                'harga_paket' => $hargaPaket,
                'status_aktif' => $statusAktif,
                'deskripsi' => $deskripsi,
            ]
        );

        foreach ($komposisi as $idBarang => $jumlahItem) {
            DetailPaket::query()->updateOrCreate(
                [
                    'id_paket' => $paket->id_paket,
                    'id_barang' => $idBarang,
                ],
                [
                    'jumlah_item' => $jumlahItem,
                ]
            );
        }

        return $paket;
    }
}
