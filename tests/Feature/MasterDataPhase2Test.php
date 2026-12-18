<?php

namespace Tests\Feature;

use App\Enums\AlasanKeluar;
use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaran;
use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\DetailPaket;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\Pelanggan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataPhase2Test extends TestCase
{
    use RefreshDatabase;

    public function test_owner_dapat_crud_kategori_dan_mencatat_log_serta_menolak_hapus_jika_dipakai_barang(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $this->post(route('owner.kategori.store'), [
            'nama_kategori' => 'Kasur Busa',
            'label_atribut_1' => 'Warna / Motif',
            'label_atribut_2' => 'Ukuran',
            'label_atribut_3' => '',
            'keterangan' => 'Kategori matras busa',
        ])->assertRedirect(route('owner.kategori.index'));

        $kategori = Kategori::query()->where('nama_kategori', 'Kasur Busa')->firstOrFail();
        $this->assertSame('Warna / Motif', $kategori->label_atribut_1);
        $this->assertSame('Ukuran', $kategori->label_atribut_2);
        $this->assertNull($kategori->label_atribut_3);

        $this->put(route('owner.kategori.update', $kategori), [
            'nama_kategori' => 'Kasur & Matras',
            'label_atribut_1' => 'Warna / Motif',
            'label_atribut_2' => 'Ukuran',
            'label_atribut_3' => 'Ketebalan',
            'keterangan' => 'Diperbarui',
        ])->assertRedirect(route('owner.kategori.index'));

        $kategori->refresh();
        $this->assertSame('Kasur & Matras', $kategori->nama_kategori);
        $this->assertSame('Ketebalan', $kategori->label_atribut_3);

        $this->assertSame(
            2,
            ActivityLog::query()
                ->where('aksi', 'KATEGORI_UBAH')
                ->where('modul', 'master')
                ->where('referensi_id', (string) $kategori->id_kategori)
                ->count()
        );

        Barang::factory()->create(['id_kategori' => $kategori->id_kategori]);

        $this->delete(route('owner.kategori.destroy', $kategori))
            ->assertRedirect(route('owner.kategori.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kategori', ['id_kategori' => $kategori->id_kategori]);
    }

    public function test_barang_atribut_dinamis_wajib_sesuai_label_kategori_dan_slot_kosong_disimpan_null(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $kategori = Kategori::factory()->create([
            'label_atribut_1' => 'Warna / Finishing',
            'label_atribut_2' => 'Dimensi',
            'label_atribut_3' => null,
        ]);

        // Slot 2 kosong -> ditolak (AC-2.1)
        $this->from(route('owner.barang.create'))
            ->post(route('owner.barang.store'), [
                'id_kategori' => $kategori->id_kategori,
                'nama_barang' => 'Meja Makan Jati',
                'tipe_barang' => 'Minimalis',
                'nilai_atribut_1' => 'Natural Oak',
                'nilai_atribut_2' => '',
                'nilai_atribut_3' => 'Seharusnya Diabaikan',
                'harga_modal' => '1200000',
                'harga_jual' => '1800000',
                'stok' => 5,
                'stok_minimum' => 1,
            ])
            ->assertSessionHasErrors('nilai_atribut_2');

        // Slot 1 & 2 terisi -> berhasil, slot 3 tetap NULL walau klien mengirim nilai (AC-2.1)
        $this->post(route('owner.barang.store'), [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Meja Makan Jati',
            'tipe_barang' => 'Minimalis',
            'nilai_atribut_1' => 'Natural Oak',
            'nilai_atribut_2' => '160x90 cm',
            'nilai_atribut_3' => 'Harus Jadi Null',
            'harga_modal' => '1200000',
            'harga_jual' => '1800000',
            'stok' => 5,
            'stok_minimum' => 1,
        ])->assertRedirect(route('owner.barang.index'));

        $barang = Barang::query()->where('nama_barang', 'Meja Makan Jati')->firstOrFail();
        $this->assertSame('Natural Oak', $barang->nilai_atribut_1);
        $this->assertSame('160x90 cm', $barang->nilai_atribut_2);
        $this->assertNull($barang->nilai_atribut_3);
        $this->assertSame(5, $barang->stok);
    }

    public function test_keunikan_nama_barang_per_kategori_dan_tipe_termasuk_saat_tipe_null(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $kategoriA = Kategori::factory()->create([
            'label_atribut_1' => 'Warna',
            'label_atribut_2' => null,
            'label_atribut_3' => null,
        ]);
        $kategoriB = Kategori::factory()->create([
            'label_atribut_1' => 'Warna',
            'label_atribut_2' => null,
            'label_atribut_3' => null,
        ]);

        // Simpan tanpa tipe_barang (NULL)
        $this->post(route('owner.barang.store'), [
            'id_kategori' => $kategoriA->id_kategori,
            'nama_barang' => 'Nakas Rotan',
            'tipe_barang' => '',
            'nilai_atribut_1' => 'Cokelat',
            'harga_modal' => '250000',
            'harga_jual' => '400000',
            'stok' => 4,
            'stok_minimum' => 1,
        ])->assertRedirect(route('owner.barang.index'));

        // Duplikat dengan tipe_barang kosong/NULL di kategori sama -> ditolak (AC-2.8)
        $this->from(route('owner.barang.create'))
            ->post(route('owner.barang.store'), [
                'id_kategori' => $kategoriA->id_kategori,
                'nama_barang' => 'Nakas Rotan',
                'tipe_barang' => '',
                'nilai_atribut_1' => 'Putih',
                'harga_modal' => '250000',
                'harga_jual' => '420000',
                'stok' => 2,
                'stok_minimum' => 1,
            ])
            ->assertSessionHasErrors('nama_barang');

        // Nama sama dengan tipe berbeda -> diterima
        $this->post(route('owner.barang.store'), [
            'id_kategori' => $kategoriA->id_kategori,
            'nama_barang' => 'Nakas Rotan',
            'tipe_barang' => '2 Laci',
            'nilai_atribut_1' => 'Cokelat',
            'harga_modal' => '300000',
            'harga_jual' => '480000',
            'stok' => 3,
            'stok_minimum' => 1,
        ])->assertRedirect(route('owner.barang.index'));

        // Nama sama dan tipe NULL di kategori berbeda -> diterima
        $this->post(route('owner.barang.store'), [
            'id_kategori' => $kategoriB->id_kategori,
            'nama_barang' => 'Nakas Rotan',
            'tipe_barang' => '',
            'nilai_atribut_1' => 'Cokelat',
            'harga_modal' => '250000',
            'harga_jual' => '400000',
            'stok' => 3,
            'stok_minimum' => 1,
        ])->assertRedirect(route('owner.barang.index'));
    }

    public function test_upload_foto_produk_valid_dan_menolak_non_gambar_atau_terlalu_besar(): void
    {
        Storage::fake('public');

        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $kategori = Kategori::factory()->create([
            'label_atribut_1' => null,
            'label_atribut_2' => null,
            'label_atribut_3' => null,
        ]);

        // File non-gambar ditolak (AC-2.6)
        $pdfFile = UploadedFile::fake()->create('katalog.pdf', 100, 'application/pdf');
        $this->from(route('owner.barang.create'))
            ->post(route('owner.barang.store'), [
                'id_kategori' => $kategori->id_kategori,
                'nama_barang' => 'Lemari Pakaian 3 Pintu',
                'foto_produk' => $pdfFile,
                'harga_modal' => '1500000',
                'harga_jual' => '2200000',
                'stok' => 2,
                'stok_minimum' => 1,
            ])
            ->assertSessionHasErrors('foto_produk');

        // Gambar > 2 MB ditolak (AC-2.6)
        $bigImage = UploadedFile::fake()->image('besar.jpg', 800, 600)->size(2500);
        $this->from(route('owner.barang.create'))
            ->post(route('owner.barang.store'), [
                'id_kategori' => $kategori->id_kategori,
                'nama_barang' => 'Lemari Pakaian 3 Pintu',
                'foto_produk' => $bigImage,
                'harga_modal' => '1500000',
                'harga_jual' => '2200000',
                'stok' => 2,
                'stok_minimum' => 1,
            ])
            ->assertSessionHasErrors('foto_produk');

        // Gambar valid tersimpan dengan nama acak di disk public/produk
        $validImage = UploadedFile::fake()->image('lemari-asli.webp', 800, 600)->size(400);
        $this->post(route('owner.barang.store'), [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Lemari Pakaian 3 Pintu',
            'foto_produk' => $validImage,
            'harga_modal' => '1500000',
            'harga_jual' => '2200000',
            'stok' => 2,
            'stok_minimum' => 1,
        ])->assertRedirect(route('owner.barang.index'));

        $barang = Barang::query()->where('nama_barang', 'Lemari Pakaian 3 Pintu')->firstOrFail();
        $this->assertNotNull($barang->foto_produk);
        $this->assertStringStartsWith('media/', $barang->foto_produk);
        $this->assertStringNotContainsString('lemari-asli', $barang->foto_produk);
        $this->assertDatabaseHas('media_files', [
            'id' => substr($barang->foto_produk, strlen('media/')),
        ]);
    }

    public function test_edit_barang_tidak_menyediakan_atau_mengubah_stok_dan_mencatat_log_perubahan_harga(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $kategori = Kategori::factory()->create([
            'label_atribut_1' => 'Warna',
            'label_atribut_2' => null,
            'label_atribut_3' => null,
        ]);

        $barang = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sofa Bed Velour',
            'tipe_barang' => 'L-Shape',
            'nilai_atribut_1' => 'Abu-abu',
            'harga_modal' => '2000000.00',
            'harga_jual' => '2850000.00',
            'stok' => 7,
            'stok_minimum' => 2,
        ]);

        // Form edit tidak menyediakan input name="stok" (FR-MST-04)
        $this->get(route('owner.barang.edit', $barang))
            ->assertStatus(200)
            ->assertDontSee('name="stok"', false);

        // Walau request mengirim stok=999, stok tetap 7 dan perubahan harga tercatat (AC-2.7)
        $this->put(route('owner.barang.update', $barang), [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sofa Bed Velour',
            'tipe_barang' => 'L-Shape',
            'nilai_atribut_1' => 'Biru Navy',
            'harga_modal' => '2100000.00',
            'harga_jual' => '2990000.00',
            'stok' => 999,
            'stok_minimum' => 3,
        ])->assertRedirect(route('owner.barang.index'));

        $barang->refresh();
        $this->assertSame(7, $barang->stok);
        $this->assertSame('2100000.00', $barang->harga_modal);
        $this->assertSame('2990000.00', $barang->harga_jual);
        $this->assertSame('Biru Navy', $barang->nilai_atribut_1);

        $hargaLog = ActivityLog::query()
            ->where('aksi', 'BARANG_HARGA_UBAH')
            ->where('modul', 'master')
            ->where('referensi_id', (string) $barang->id_barang)
            ->first();

        $this->assertNotNull($hargaLog);
        $this->assertSame('2000000.00', $hargaLog->deskripsi['harga_modal_lama']);
        $this->assertSame('2100000.00', $hargaLog->deskripsi['harga_modal_baru']);
        $this->assertSame('2850000.00', $hargaLog->deskripsi['harga_jual_lama']);
        $this->assertSame('2990000.00', $hargaLog->deskripsi['harga_jual_baru']);
    }

    public function test_hapus_barang_ditolak_bila_berelasi_dan_daftar_mengurutkan_stok_habis_paling_atas(): void
    {
        Storage::fake('public');

        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $kategori = Kategori::factory()->create([
            'label_atribut_1' => null,
            'label_atribut_2' => null,
            'label_atribut_3' => null,
        ]);

        // 1. Barang aman + barang habis untuk verifikasi urutan D-04
        $barangAman = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Alpha Meja Aman',
            'stok' => 12,
            'stok_minimum' => 2,
        ]);

        $barangHabis = Barang::factory()->habis()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Zeta Kursi Habis',
            'stok_minimum' => 3,
        ]);

        $indexResponse = $this->get(route('owner.barang.index'));
        $indexResponse->assertStatus(200);
        $html = $indexResponse->getContent();
        $this->assertLessThan(
            strpos($html, 'Alpha Meja Aman'),
            strpos($html, 'Zeta Kursi Habis')
        );

        // 2. Barang dipakai di detail_paket -> tolak hapus (AC-2.5)
        $paket = PaketBundling::factory()->create();
        DetailPaket::factory()->create([
            'id_paket' => $paket->id_paket,
            'id_barang' => $barangAman->id_barang,
            'jumlah_item' => 1,
        ]);

        $this->delete(route('owner.barang.destroy', $barangAman))
            ->assertRedirect(route('owner.barang.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('barang', ['id_barang' => $barangAman->id_barang]);

        // 3. Barang dipakai di barang_keluar -> tolak hapus
        BarangKeluar::query()->create([
            'id_user' => $owner->id_user,
            'id_barang' => $barangHabis->id_barang,
            'kode_keluar' => 'OUT-20261212-0001',
            'tanggal_keluar' => '2026-12-12',
            'jumlah_keluar' => 1,
            'alasan_keluar' => AlasanKeluar::Display,
            'keterangan' => 'Contoh pajangan',
        ]);

        $this->delete(route('owner.barang.destroy', $barangHabis))
            ->assertRedirect(route('owner.barang.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('barang', ['id_barang' => $barangHabis->id_barang]);

        // 4. Barang belum berelasi + punya foto -> boleh dihapus dan foto dibersihkan
        $foto = UploadedFile::fake()->image('hapus.png', 400, 300);
        $this->post(route('owner.barang.store'), [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Barang Sementara',
            'foto_produk' => $foto,
            'harga_modal' => '100000',
            'harga_jual' => '150000',
            'stok' => 1,
            'stok_minimum' => 0,
        ])->assertRedirect(route('owner.barang.index'));

        $barangBebas = Barang::query()->where('nama_barang', 'Barang Sementara')->firstOrFail();
        $fotoPath = $barangBebas->foto_produk;

        $this->delete(route('owner.barang.destroy', $barangBebas))
            ->assertRedirect(route('owner.barang.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('barang', ['id_barang' => $barangBebas->id_barang]);
        Storage::disk('public')->assertMissing($fotoPath);
    }

    public function test_owner_dapat_crud_supplier_dan_pelanggan_serta_tolak_hapus_supplier_berelasi(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        // Supplier CRUD
        $this->post(route('owner.supplier.store'), [
            'nama_supplier' => 'PT Mebel Jaya',
            'kontak_person' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Industri No. 10',
        ])->assertRedirect(route('owner.supplier.index'));

        $supplier = Supplier::query()->where('nama_supplier', 'PT Mebel Jaya')->firstOrFail();

        $this->put(route('owner.supplier.update', $supplier), [
            'nama_supplier' => 'PT Mebel Jaya Abadi',
            'kontak_person' => 'Budi',
            'no_hp' => '081234567891',
            'alamat' => 'Jl. Industri No. 12',
        ])->assertRedirect(route('owner.supplier.index'));

        $supplier->refresh();
        $this->assertSame('PT Mebel Jaya Abadi', $supplier->nama_supplier);

        // Buat barang_masuk terkait supplier -> hapus harus ditolak
        $barang = Barang::factory()->create();
        $masuk = BarangMasuk::factory()->create([
            'id_user' => $owner->id_user,
            'id_supplier' => $supplier->id_supplier,
            'no_nota_beli' => 'NB-20261212-001',
            'tanggal_masuk' => '2026-12-12',
            'total_beli' => '500000.00',
            'nominal_dibayar' => '500000.00',
            'sisa_hutang' => '0.00',
            'metode_bayar' => MetodeBayar::Cash,
            'status_bayar' => StatusPembayaran::Lunas,
        ]);
        DetailBarangMasuk::factory()->create([
            'id_masuk' => $masuk->id_masuk,
            'id_barang' => $barang->id_barang,
            'jumlah_masuk' => 1,
            'harga_beli_satuan' => '500000.00',
            'subtotal_beli' => '500000.00',
        ]);

        $this->delete(route('owner.supplier.destroy', $supplier))
            ->assertRedirect(route('owner.supplier.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('supplier', ['id_supplier' => $supplier->id_supplier]);

        // Pelanggan CRUD
        $this->post(route('owner.pelanggan.store'), [
            'nama_pelanggan' => 'Ibu Sari',
            'no_hp' => '081355566677',
            'alamat' => 'Perum Asri Blok B2',
            'catatan' => 'Kirim sore',
        ])->assertRedirect(route('owner.pelanggan.index'));

        $pelanggan = Pelanggan::query()->where('nama_pelanggan', 'Ibu Sari')->firstOrFail();

        $this->put(route('owner.pelanggan.update', $pelanggan), [
            'nama_pelanggan' => 'Ibu Sari Dewi',
            'no_hp' => '081355566677',
            'alamat' => 'Perum Asri Blok B3',
            'catatan' => 'Kirim pagi',
        ])->assertRedirect(route('owner.pelanggan.index'));

        $pelanggan->refresh();
        $this->assertSame('Ibu Sari Dewi', $pelanggan->nama_pelanggan);

        $this->delete(route('owner.pelanggan.destroy', $pelanggan))
            ->assertRedirect(route('owner.pelanggan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pelanggan', ['id_pelanggan' => $pelanggan->id_pelanggan]);
    }
}
