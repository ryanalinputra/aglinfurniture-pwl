<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\DetailPaket;
use App\Models\DetailPenjualan;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterKatalogPhase2Test extends TestCase
{
    use RefreshDatabase;

    public function test_paket_bundling_crud_stok_efektif_dan_total_modal_akurat(): void
    {
        Storage::fake('public');

        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $barangA = Barang::factory()->create([
            'harga_modal' => '150000.00',
            'harga_jual' => '250000.00',
            'stok' => 7,
        ]);
        $barangB = Barang::factory()->create([
            'harga_modal' => '80000.00',
            'harga_jual' => '120000.00',
            'stok' => 5,
        ]);

        // Upload foto invalid -> ditolak (AC-2.6)
        $badFile = UploadedFile::fake()->create('dokumen.txt', 10, 'text/plain');
        $this->from(route('owner.paket.create'))
            ->post(route('owner.paket.store'), [
                'nama_paket' => 'Paket Kamar Utama',
                'harga_paket' => '580000',
                'status_aktif' => '1',
                'foto_paket' => $badFile,
                'items' => [
                    ['id_barang' => $barangA->id_barang, 'jumlah_item' => 2],
                    ['id_barang' => $barangB->id_barang, 'jumlah_item' => 1],
                ],
            ])
            ->assertSessionHasErrors('foto_paket');

        // Simpan paket valid dengan foto
        $foto = UploadedFile::fake()->image('paket-kamar.png', 800, 600)->size(300);
        $this->post(route('owner.paket.store'), [
            'nama_paket' => 'Paket Kamar Utama',
            'harga_paket' => '580000',
            'status_aktif' => '1',
            'foto_paket' => $foto,
            'deskripsi' => 'Kasur + bantal guling',
            'items' => [
                ['id_barang' => $barangA->id_barang, 'jumlah_item' => 2],
                ['id_barang' => $barangB->id_barang, 'jumlah_item' => 1],
            ],
        ])->assertRedirect(route('owner.paket.index'));

        $paket = PaketBundling::query()->where('nama_paket', 'Paket Kamar Utama')->firstOrFail();

        $this->assertNotNull($paket->foto_paket);
        $this->assertStringStartsWith('paket/', $paket->foto_paket);
        $this->assertStringNotContainsString('paket-kamar', $paket->foto_paket);
        Storage::disk('public')->assertExists($paket->foto_paket);

        // AC-2.4: barang A stok 7 (butuh 2 -> 3), barang B stok 5 (butuh 1 -> 5) => min = 3
        $this->assertSame(3, $paket->stokEfektif());
        // Modal = 2 * 150.000 + 1 * 80.000 = 380.000.00
        $this->assertSame('380000.00', $paket->hitungTotalModalPaket());

        // Ubah komposisi saat belum pernah terjual -> diizinkan
        $this->put(route('owner.paket.update', $paket), [
            'nama_paket' => 'Paket Kamar Utama Plus',
            'harga_paket' => '620000',
            'status_aktif' => '1',
            'items' => [
                ['id_barang' => $barangA->id_barang, 'jumlah_item' => 2],
                ['id_barang' => $barangB->id_barang, 'jumlah_item' => 2],
            ],
        ])->assertRedirect(route('owner.paket.index'));

        $paket->refresh();
        $this->assertSame('Paket Kamar Utama Plus', $paket->nama_paket);
        // 5 / 2 = 2
        $this->assertSame(2, $paket->stokEfektif());
        $this->assertSame('460000.00', $paket->hitungTotalModalPaket());

        // Toggle aktivasi
        $this->patch(route('owner.paket.toggle-aktif', $paket))
            ->assertRedirect(route('owner.paket.index'));
        $paket->refresh();
        $this->assertFalse($paket->status_aktif);

        // Log PAKET_UBAH tercatat
        $this->assertSame(
            3,
            ActivityLog::query()
                ->where('aksi', 'PAKET_UBAH')
                ->where('modul', 'master')
                ->where('referensi_id', (string) $paket->id_paket)
                ->count()
        );

        // Hapus paket yang belum terjual -> diizinkan dan membersihkan foto
        $fotoPath = $paket->foto_paket;
        $this->delete(route('owner.paket.destroy', $paket))
            ->assertRedirect(route('owner.paket.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('paket_bundling', ['id_paket' => $paket->id_paket]);
        Storage::disk('public')->assertMissing($fotoPath);
    }

    public function test_paket_yang_sudah_pernah_terjual_menolak_ubah_komposisi_dan_hapus_sesuai_br_11(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $barangA = Barang::factory()->create();
        $barangB = Barang::factory()->create();

        $paket = PaketBundling::factory()->create([
            'nama_paket' => 'Paket Terjual BR11',
            'harga_paket' => '900000.00',
            'status_aktif' => true,
        ]);

        DetailPaket::factory()->create([
            'id_paket' => $paket->id_paket,
            'id_barang' => $barangA->id_barang,
            'jumlah_item' => 1,
        ]);

        DetailPenjualan::factory()->paket()->create([
            'id_paket' => $paket->id_paket,
        ]);

        // Ubah komposisi -> ditolak dengan pesan mengarahkan nonaktifkan & buat paket baru (AC-2.5)
        $this->from(route('owner.paket.edit', $paket))
            ->put(route('owner.paket.update', $paket), [
                'nama_paket' => 'Paket Terjual BR11',
                'harga_paket' => '900000.00',
                'status_aktif' => true,
            ]);

            DetailPaket::factory()->create([
                'id_paket' => $paket->id_paket,
                'id_barang' => $barangA->id_barang,
                'jumlah_item' => 1,
            ]);

            if ($createdTempTable) {
                DB::table('detail_penjualan')->insert([
                    'id_paket' => $paket->id_paket,
                ]);
            } else {
                DetailPenjualan::factory()->paket()->create([
                    'id_paket' => $paket->id_paket,
                ]);
            }

            // Ubah komposisi -> ditolak dengan pesan mengarahkan nonaktifkan & buat paket baru (AC-2.5)
            $this->from(route('owner.paket.edit', $paket))
                ->put(route('owner.paket.update', $paket), [
                    'nama_paket' => 'Paket Terjual BR11',
                    'harga_paket' => '950000',
                    'status_aktif' => '1',
                    'items' => [
                        ['id_barang' => $barangA->id_barang, 'jumlah_item' => 1],
                        ['id_barang' => $barangB->id_barang, 'jumlah_item' => 1],
                    ],
                ])
                ->assertSessionHasErrors('items');

            // Hapus -> ditolak
            $this->delete(route('owner.paket.destroy', $paket))
                ->assertRedirect(route('owner.paket.index'))
                ->assertSessionHas('error');

            // Nonaktifkan tetap diizinkan
            $this->patch(route('owner.paket.toggle-aktif', $paket))
                ->assertRedirect(route('owner.paket.index'));
            $paket->refresh();
            $this->assertFalse($paket->status_aktif);
        } finally {
            if ($createdTempTable) {
                while (DB::transactionLevel() > 0) {
                    DB::rollBack();
                }

                Schema::dropIfExists('detail_penjualan');
                DB::beginTransaction();
            }
        }
    }

    public function test_katalog_filter_kombinasi_pada_1000_barang_cepat_dan_akurat(): void
    {
        $kasir = User::factory()->kasir()->create();
        $this->actingAs($kasir);

        $kategoriTarget = Kategori::factory()->create([
            'nama_kategori' => 'Springbed Uji',
            'label_atribut_1' => 'Warna',
            'label_atribut_2' => 'Ukuran',
            'label_atribut_3' => null,
        ]);
        $kategoriLain = Kategori::factory()->create([
            'nama_kategori' => 'Meja Uji',
        ]);

        // Barang target yang harus cocok dengan kombinasi kategori + atribut 1 + kata kunci
        Barang::factory()->create([
            'id_kategori' => $kategoriTarget->id_kategori,
            'nama_barang' => 'Serenity Orthopedic',
            'tipe_barang' => 'Plush Top',
            'nilai_atribut_1' => 'Putih Gading',
            'nilai_atribut_2' => '180x200 cm',
            'nilai_atribut_3' => null,
            'harga_modal' => '1900000.00',
            'harga_jual' => '2900000.00',
            'stok' => 6,
        ]);

        // Bulk insert 1.000 barang penguji performa & filter (AC-2.2)
        $now = now()->toDateTimeString();
        $rows = [];
        for ($i = 1; $i <= 1000; $i++) {
            $isTargetCat = $i % 2 === 0;
            $rows[] = [
                'id_kategori' => $isTargetCat ? $kategoriTarget->id_kategori : $kategoriLain->id_kategori,
                'nama_barang' => "Produk Massal {$i}",
                'tipe_barang' => $i % 3 === 0 ? 'Deluxe' : 'Standard',
                'nilai_atribut_1' => $i % 5 === 0 ? 'Abu Charcoal' : 'Cokelat Tua',
                'nilai_atribut_2' => '160x200 cm',
                'nilai_atribut_3' => null,
                'foto_produk' => null,
                'harga_modal' => '500000.00',
                'harga_jual' => '750000.00',
                'stok' => 10,
                'stok_minimum' => 2,
                'deskripsi' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('barang')->insert($rows);

        // Uji filter kombinasi (kategori + atribut[1] + kata kunci nilai atribut/nama/tipe) + waktu respons <= 500 ms
        $startedAt = microtime(true);
        $response = $this->getJson(route('katalog.data', [
            'jenis' => 'Satuan',
            'kategori' => $kategoriTarget->id_kategori,
            'atribut' => [1 => 'Putih Gading'],
            'q' => 'Plush',
        ]));
        $elapsedMs = (microtime(true) - $startedAt) * 1000;

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.per_page', 24)
            ->assertJsonPath('data.0.nama_barang', 'Serenity Orthopedic');

        $this->assertLessThanOrEqual(500, $elapsedMs, "Query katalog pada 1.000 barang memakan {$elapsedMs} ms (> 500 ms).");

        // Pencarian berdasarkan nilai_atribut tanpa kode barang
        $attrSearch = $this->getJson(route('katalog.data', [
            'jenis' => 'Satuan',
            'q' => '180x200',
        ]));
        $attrSearch->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama_barang', 'Serenity Orthopedic');
    }

    public function test_payload_katalog_kasir_tidak_pernah_mengandung_harga_modal_sedangkan_owner_ada(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();

        $kategori = Kategori::factory()->create([
            'label_atribut_1' => 'Warna',
            'label_atribut_2' => null,
            'label_atribut_3' => null,
        ]);

        $barangTersedia = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Sofa Minimalis 2 Seater',
            'nilai_atribut_1' => 'Biru',
            'harga_modal' => '1450000.00',
            'harga_jual' => '2300000.00',
            'stok' => 4,
        ]);

        $barangHabis = Barang::factory()->habis()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Kursi Santai Kosong',
            'nilai_atribut_1' => 'Cream',
            'harga_modal' => '350000.00',
            'harga_jual' => '550000.00',
        ]);

        $paketAktif = PaketBundling::factory()->create([
            'nama_paket' => 'Paket Ruang Tamu Aktif',
            'harga_paket' => '2600000.00',
            'status_aktif' => true,
        ]);
        DetailPaket::factory()->create([
            'id_paket' => $paketAktif->id_paket,
            'id_barang' => $barangTersedia->id_barang,
            'jumlah_item' => 1,
        ]);

        $paketNonaktif = PaketBundling::factory()->nonaktif()->create([
            'nama_paket' => 'Paket Arsip Nonaktif',
            'harga_paket' => '1900000.00',
        ]);
        DetailPaket::factory()->create([
            'id_paket' => $paketNonaktif->id_paket,
            'id_barang' => $barangTersedia->id_barang,
            'jumlah_item' => 1,
        ]);

        // 1. Halaman HTML Katalog untuk Kasir -> tanpa teks harga_modal & dapat diakses (200)
        $this->actingAs($kasir)
            ->get(route('katalog.index'))
            ->assertStatus(200)
            ->assertSee('Katalog Visual')
            ->assertDontSee('Harga Modal')
            ->assertDontSee('Total Modal Paket');

        // 2. JSON Satuan untuk Kasir -> WAJIB TANPA harga_modal (AC-2.3) & stok 0 tetap tampil (FR-CAT-03)
        $kasirSatuan = $this->actingAs($kasir)->getJson(route('katalog.data', ['jenis' => 'Satuan']));
        $kasirSatuan->assertStatus(200)
            ->assertJsonPath('meta.total', 2);

        $rawKasirSatuan = $kasirSatuan->getContent();
        $this->assertStringNotContainsString('harga_modal', $rawKasirSatuan);
        $this->assertStringNotContainsString('1450000', $rawKasirSatuan);
        $this->assertStringContainsString('Kursi Santai Kosong', $rawKasirSatuan);
        $this->assertArrayHasKey('habis', $kasirSatuan->json('data.1'));
        $this->assertTrue($kasirSatuan->json('data.1.habis'));

        // 3. JSON Paket untuk Kasir -> paket nonaktif disembunyikan & TANPA total_modal (FR-CAT-03, AC-2.3)
        $kasirPaket = $this->actingAs($kasir)->getJson(route('katalog.data', ['jenis' => 'Paket']));
        $kasirPaket->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama_paket', 'Paket Ruang Tamu Aktif');

        $rawKasirPaket = $kasirPaket->getContent();
        $this->assertStringNotContainsString('Paket Arsip Nonaktif', $rawKasirPaket);
        $this->assertStringNotContainsString('total_modal', $rawKasirPaket);
        $this->assertStringNotContainsString('harga_modal', $rawKasirPaket);

        // 4. JSON Satuan & Paket untuk Owner -> menyertakan harga_modal & total_modal serta paket nonaktif
        $ownerSatuan = $this->actingAs($owner)->getJson(route('katalog.data', ['jenis' => 'Satuan']));
        $ownerSatuan->assertStatus(200)
            ->assertJsonPath('data.0.harga_modal', '1450000.00');

        $ownerPaket = $this->actingAs($owner)->getJson(route('katalog.data', ['jenis' => 'Paket']));
        $ownerPaket->assertStatus(200)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.total_modal', '1450000.00');
    }
}
