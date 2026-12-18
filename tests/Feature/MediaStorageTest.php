<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\MediaFile;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_foto_barang_tersimpan_di_media_files_dan_dapat_diakses_via_route_media(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => Role::Owner, 'status_aktif' => true]);
        $kategori = Kategori::query()->create(['nama_kategori' => 'Kasur Uji']);
        $foto = UploadedFile::fake()->image('bantal-leher.jpg', 300, 300);

        $this->actingAs($owner)
            ->post(route('owner.barang.store'), [
                'id_kategori' => $kategori->id_kategori,
                'nama_barang' => 'Bantal Leher',
                'tipe_barang' => 'Orthopedic',
                'foto_produk' => $foto,
                'harga_modal' => '28666.67',
                'harga_jual' => '120000.00',
                'stok' => 2,
                'stok_minimum' => 0,
            ])
            ->assertRedirect(route('owner.barang.index'));

        $barang = Barang::query()->where('nama_barang', 'Bantal Leher')->firstOrFail();
        $this->assertNotNull($barang->foto_produk);
        $this->assertSame('/media/'.$barang->foto_produk, MediaStorage::url($barang->foto_produk));

        $media = MediaFile::query()->where('path', $barang->foto_produk)->first();
        $this->assertNotNull($media);
        $this->assertSame('image/jpeg', $media->mime_type);

        // Simulasikan filesystem ephemeral Vercel yang kosong: hapus dari disk public, harus tetap terlayani dari DB
        Storage::disk('public')->delete($barang->foto_produk);

        $response = $this->get('/media/'.$barang->foto_produk);
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');

        // Hapus barang harus ikut menghapus baris media_files
        $this->actingAs($owner)
            ->delete(route('owner.barang.destroy', $barang))
            ->assertRedirect(route('owner.barang.index'));

        $this->assertDatabaseMissing('media_files', ['path' => $barang->foto_produk]);
    }

    public function test_route_media_menolak_path_traversal_dan_path_tidak_ada(): void
    {
        $this->get('/media/../.env')->assertNotFound();
        $this->get('/media/produk/tidak-ada.jpg')->assertNotFound();
    }

    public function test_url_aset_seeder_tetap_mengarah_ke_storage_statis(): void
    {
        $this->assertSame(
            '/storage/produk/aglin-matras-bigland.png',
            MediaStorage::url('produk/aglin-matras-bigland.png')
        );
        $this->assertSame(
            '/storage/paket/aglin-full-set.png',
            MediaStorage::url('paket/aglin-full-set.png')
        );
    }
}
