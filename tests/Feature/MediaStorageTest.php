<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\MediaFile;
use App\Models\PaketBundling;
use App\Models\User;
use App\Services\MediaStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
        $this->kategori = Kategori::factory()->create([
            'nama_kategori' => 'Bantal & Guling',
            'label_atribut_1' => 'Warna',
            'label_atribut_2' => null,
            'label_atribut_3' => null,
        ]);
    }

    public function test_upload_update_and_delete_barang_foto_stores_and_serves_from_database(): void
    {
        $firstImage = UploadedFile::fake()->image('bantal-1.png', 120, 120);

        $this->actingAs($this->owner)
            ->post(route('owner.barang.store'), [
                'id_kategori' => $this->kategori->id_kategori,
                'nama_barang' => 'Bantal Leher',
                'tipe_barang' => 'Orthopedic',
                'nilai_atribut_1' => 'Putih',
                'harga_modal' => '30000',
                'harga_jual' => '120000',
                'stok_minimum' => 2,
                'stok' => 5,
                'foto_produk' => $firstImage,
            ])
            ->assertRedirect(route('owner.barang.index'));

        /** @var Barang $barang */
        $barang = Barang::query()->where('nama_barang', 'Bantal Leher')->firstOrFail();

        $this->assertNotNull($barang->foto_produk);
        $this->assertStringStartsWith(MediaStorageService::PREFIX, $barang->foto_produk);

        $firstMediaId = substr($barang->foto_produk, strlen(MediaStorageService::PREFIX));
        $this->assertDatabaseHas('media_files', [
            'id' => $firstMediaId,
            'mime_type' => 'image/png',
        ]);

        $url = MediaStorageService::url($barang->foto_produk);
        $this->assertSame('/media/'.$firstMediaId, $url);

        $response = $this->get($url);
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('max-age=31536000', (string) $response->headers->get('Cache-Control'));

        // Ganti foto dengan gambar baru -> media lama harus terhapus
        $secondImage = UploadedFile::fake()->image('bantal-2.jpg', 100, 100);

        $this->actingAs($this->owner)
            ->put(route('owner.barang.update', $barang), [
                'id_kategori' => $this->kategori->id_kategori,
                'nama_barang' => 'Bantal Leher',
                'tipe_barang' => 'Orthopedic',
                'nilai_atribut_1' => 'Putih',
                'harga_modal' => '30000',
                'harga_jual' => '120000',
                'stok_minimum' => 2,
                'foto_produk' => $secondImage,
            ])
            ->assertRedirect(route('owner.barang.index'));

        $barang->refresh();
        $secondMediaId = substr((string) $barang->foto_produk, strlen(MediaStorageService::PREFIX));

        $this->assertNotSame($firstMediaId, $secondMediaId);
        $this->assertDatabaseMissing('media_files', ['id' => $firstMediaId]);
        $this->assertDatabaseHas('media_files', ['id' => $secondMediaId]);

        $this->get('/media/'.$secondMediaId)->assertOk();
        $this->get('/media/'.$firstMediaId)->assertNotFound();

        // Hapus barang -> media ikut terhapus
        $this->actingAs($this->owner)
            ->delete(route('owner.barang.destroy', $barang))
            ->assertRedirect(route('owner.barang.index'));

        $this->assertDatabaseMissing('media_files', ['id' => $secondMediaId]);
    }

    public function test_upload_paket_foto_stores_in_database_and_serves_media(): void
    {
        $barang = Barang::factory()->create([
            'id_kategori' => $this->kategori->id_kategori,
            'stok' => 10,
        ]);

        $fotoPaket = UploadedFile::fake()->image('paket.png', 100, 100);

        $this->actingAs($this->owner)
            ->post(route('owner.paket.store'), [
                'nama_paket' => 'Paket Tidur Nyaman',
                'harga_paket' => '250000',
                'status_aktif' => '1',
                'foto_paket' => $fotoPaket,
                'items' => [
                    ['id_barang' => $barang->id_barang, 'jumlah_item' => 1],
                ],
            ])
            ->assertRedirect(route('owner.paket.index'));

        /** @var PaketBundling $paket */
        $paket = PaketBundling::query()->where('nama_paket', 'Paket Tidur Nyaman')->firstOrFail();

        $this->assertNotNull($paket->foto_paket);
        $this->assertStringStartsWith(MediaStorageService::PREFIX, $paket->foto_paket);

        $mediaId = substr($paket->foto_paket, strlen(MediaStorageService::PREFIX));
        $this->assertSame(1, MediaFile::query()->whereKey($mediaId)->count());
        $this->get('/media/'.$mediaId)->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_invalid_or_missing_media_returns_404_and_legacy_path_still_resolves(): void
    {
        $this->get('/media/not-a-uuid')->assertNotFound();
        $this->get('/media/'.Str::uuid()->toString())->assertNotFound();

        $this->assertSame('/storage/produk/aglin-bantal-leher.png', MediaStorageService::url('produk/aglin-bantal-leher.png'));
        $this->assertNull(MediaStorageService::url(null));
        $this->assertNull(MediaStorageService::url(''));
    }
}
