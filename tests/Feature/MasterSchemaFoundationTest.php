<?php

namespace Tests\Feature;

use App\Enums\AlasanKeluar;
use App\Enums\JenisPembayaran;
use App\Enums\MetodeBayar;
use App\Enums\Role;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Enums\TipeItem;
use App\Models\Barang;
use App\Models\DetailPaket;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\Pelanggan;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MasterSchemaFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seluruh_php_enum_sesuai_kamus_enum_prd(): void
    {
        $this->assertSame(['Owner', 'Kasir'], Role::values());
        $this->assertSame(['Lunas', 'DP'], JenisPembayaran::values());
        $this->assertSame(['Lunas', 'Belum Lunas'], StatusPembayaran::values());
        $this->assertSame(
            ['Belum Diambil', 'Sudah Diambil', 'Belum Dikirim', 'Sedang Dikirim', 'Sudah Dikirim', 'Dikirim'],
            StatusBarang::values()
        );
        $this->assertSame(['Selesai', 'Dibatalkan'], StatusTransaksi::values());
        $this->assertSame(['Satuan', 'Paket'], TipeItem::values());
        $this->assertSame(['Cash', 'Transfer', 'Tempo'], MetodeBayar::values());
        $this->assertSame(['Rusak', 'Display', 'Hilang', 'Retur Supplier', 'Lainnya'], AlasanKeluar::values());
    }

    public function test_migrasi_fase_1_ryan_membentuk_tabel_terkunci_tanpa_kode_barang(): void
    {
        $expectedTables = [
            'users',
            'supplier',
            'pelanggan',
            'kategori',
            'barang',
            'paket_bundling',
            'detail_paket',
            'sessions',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ditemukan.");
        }

        $this->assertFalse(Schema::hasColumn('barang', 'kode_barang'));
        $this->assertFalse(Schema::hasTable('cache'));
        $this->assertFalse(Schema::hasTable('jobs'));
    }

    public function test_database_check_constraint_menolak_stok_negatif_dan_jumlah_paket_nol(): void
    {
        $kategori = Kategori::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('barang')->insert([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Kasur Uji Negatif',
            'tipe_barang' => 'Standard',
            'harga_modal' => 100000,
            'harga_jual' => 150000,
            'stok' => -1,
            'stok_minimum' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_check_constraint_menolak_jumlah_item_detail_paket_nol(): void
    {
        $paket = PaketBundling::factory()->create();
        $barang = Barang::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('detail_paket')->insert([
            'id_paket' => $paket->id_paket,
            'id_barang' => $barang->id_barang,
            'jumlah_item' => 0,
        ]);
    }

    public function test_keunikan_identitas_barang_per_kategori_nama_dan_tipe(): void
    {
        $kategoriA = Kategori::factory()->create();
        $kategoriB = Kategori::factory()->create();

        Barang::factory()->create([
            'id_kategori' => $kategoriA->id_kategori,
            'nama_barang' => 'Springbed Serenity',
            'tipe_barang' => 'Queen',
        ]);

        // Nama sama pada tipe berbeda harus diizinkan
        Barang::factory()->create([
            'id_kategori' => $kategoriA->id_kategori,
            'nama_barang' => 'Springbed Serenity',
            'tipe_barang' => 'King',
        ]);

        // Nama dan tipe sama pada kategori berbeda harus diizinkan
        Barang::factory()->create([
            'id_kategori' => $kategoriB->id_kategori,
            'nama_barang' => 'Springbed Serenity',
            'tipe_barang' => 'Queen',
        ]);

        $this->expectException(QueryException::class);

        Barang::factory()->create([
            'id_kategori' => $kategoriA->id_kategori,
            'nama_barang' => 'Springbed Serenity',
            'tipe_barang' => 'Queen',
        ]);
    }

    public function test_mass_assignment_barang_tidak_menerima_stok_dan_domain_method_wac_akurat(): void
    {
        $kategori = Kategori::factory()->create();

        $barang = Barang::create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sofa L Minimalis',
            'tipe_barang' => '3 Seater',
            'harga_modal' => '0.00',
            'harga_jual' => '3500000.00',
            'stok' => 99,
            'stok_minimum' => 2,
        ]);

        $barang->refresh();
        $this->assertSame(0, $barang->stok);

        // Stok 0 -> modal = harga beli
        $barang->tambahStok(10, '50000.00');
        $barang->refresh();
        $this->assertSame(10, $barang->stok);
        $this->assertSame('50000.00', $barang->harga_modal);

        // Stok 10 @ 50.000 + masuk 20 @ 56.000 -> 54.000, stok 30 (AC-3.1)
        $barang->tambahStok(20, '56000.00');
        $barang->refresh();
        $this->assertSame(30, $barang->stok);
        $this->assertSame('54000.00', $barang->harga_modal);

        $barang->kurangiStok(5);
        $barang->refresh();
        $this->assertSame(25, $barang->stok);

        $this->expectException(DomainException::class);
        $barang->kurangiStok(26);
    }

    public function test_urutan_stok_menipis_menempatkan_stok_habis_paling_atas(): void
    {
        $kategori = Kategori::factory()->create();

        $normal = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Meja Aman',
            'stok' => 10,
            'stok_minimum' => 3,
        ]);

        $menipisKecil = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Kursi Menipis Ringan',
            'stok' => 3,
            'stok_minimum' => 5,
        ]);

        $habis = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Kasur Habis',
            'stok' => 0,
            'stok_minimum' => 2,
        ]);

        $menipisBerat = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Lemari Menipis Berat',
            'stok' => 1,
            'stok_minimum' => 6,
        ]);

        $hasil = Barang::query()->stokMenipis()->pluck('id_barang')->all();

        $this->assertSame([
            $habis->id_barang,
            $menipisBerat->id_barang,
            $menipisKecil->id_barang,
        ], $hasil);
        $this->assertNotContains($normal->id_barang, $hasil);
    }

    public function test_perhitungan_modal_dan_stok_efektif_paket_bundling(): void
    {
        $barangA = Barang::factory()->create([
            'harga_modal' => '100000.00',
            'stok' => 7,
        ]);
        $barangB = Barang::factory()->create([
            'harga_modal' => '50000.00',
            'stok' => 5,
        ]);

        $paket = PaketBundling::factory()->create([
            'harga_paket' => '320000.00',
        ]);

        DetailPaket::factory()->create([
            'id_paket' => $paket->id_paket,
            'id_barang' => $barangA->id_barang,
            'jumlah_item' => 2,
        ]);
        DetailPaket::factory()->create([
            'id_paket' => $paket->id_paket,
            'id_barang' => $barangB->id_barang,
            'jumlah_item' => 1,
        ]);

        $this->assertSame('250000.00', $paket->hitungTotalModalPaket());
        $this->assertSame(3, $paket->stokEfektif());
    }

    public function test_database_seeder_dan_seluruh_factory_berjalan_idempoten(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->where('role', Role::Owner->value)->count());
        $this->assertSame(5, Kategori::query()->count());

        $supplier = Supplier::factory()->create();
        $pelanggan = Pelanggan::factory()->create();
        $kasir = User::factory()->kasir()->create();

        $this->assertNotNull($supplier->id_supplier);
        $this->assertNotNull($pelanggan->id_pelanggan);
        $this->assertTrue($kasir->isKasir());
        $this->assertSame('Kasir', $kasir->cekRole());
    }
}
