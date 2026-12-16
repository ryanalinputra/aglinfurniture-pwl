<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Models\DetailPenjualan;
use App\Models\Kategori;
use App\Models\PaketBundling;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use App\Services\Master\BarangService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use SplFileInfo;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_tidak_ada_unescaped_blade_dan_semua_form_post_memiliki_csrf(): void
    {
        $viewFiles = File::allFiles(resource_path('views'));
        $this->assertNotEmpty($viewFiles);

        /** @var SplFileInfo $file */
        foreach ($viewFiles as $file) {
            $path = $file->getRealPath();
            $content = File::get($path);

            $this->assertDoesNotMatchRegularExpression(
                '/\{!!/',
                $content,
                "Ditemukan unescaped Blade {!! !!} pada {$path} (melanggar AC-5.8)."
            );

            if (preg_match_all('/<form\b[^>]*method=["\']POST["\'][^>]*>/i', $content, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as [$tag, $offset]) {
                    $snippet = substr($content, $offset, 350);
                    $this->assertStringContainsString(
                        '@csrf',
                        $snippet,
                        "Form POST pada {$path} wajib menyertakan @csrf."
                    );
                }
            }
        }
    }

    public function test_semua_fetch_alpine_mengirim_header_x_csrf_token(): void
    {
        $files = [
            resource_path('js/alpine/katalogFilter.js'),
            resource_path('js/alpine/posCart.js'),
        ];

        foreach ($files as $path) {
            $content = File::get($path);
            $this->assertStringContainsString(
                'fetch(',
                $content,
                "Ekspektasi pemanggilan fetch() pada {$path}."
            );
            $this->assertStringContainsString(
                'X-CSRF-TOKEN',
                $content,
                "Pemanggilan fetch() pada {$path} wajib mengirim header X-CSRF-TOKEN."
            );
        }

        /** @var SplFileInfo $file */
        foreach (File::allFiles(resource_path('views')) as $file) {
            $path = $file->getRealPath();
            $content = File::get($path);

            if (str_contains($content, 'fetch(')) {
                $this->assertStringContainsString(
                    'X-CSRF-TOKEN',
                    $content,
                    "Pemanggilan fetch() pada {$path} wajib mengirim header X-CSRF-TOKEN."
                );
            }
        }
    }

    public function test_security_headers_aktif_pada_rute_publik_dan_privat(): void
    {
        $owner = User::factory()->owner()->create();

        $loginResponse = $this->get(route('login'));
        $loginResponse->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->actingAs($owner);

        $this->get(route('katalog.index'))
            ->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(route('owner.dashboard'))
            ->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_fillable_model_ketat_tanpa_field_turunan(): void
    {
        $this->assertNotContains('stok', (new Barang)->getFillable());

        $transaksiFillable = (new TransaksiPenjualan)->getFillable();
        foreach (['total_harga_awal', 'total_diskon_nego', 'total_akhir', 'total_modal', 'sisa_piutang'] as $derived) {
            $this->assertNotContains($derived, $transaksiFillable);
        }

        $detailJualFillable = (new DetailPenjualan)->getFillable();
        foreach (['harga_modal_satuan', 'subtotal'] as $derived) {
            $this->assertNotContains($derived, $detailJualFillable);
        }

        $masukFillable = (new BarangMasuk)->getFillable();
        foreach (['total_beli', 'sisa_hutang'] as $derived) {
            $this->assertNotContains($derived, $masukFillable);
        }

        $this->assertNotContains('subtotal_beli', (new DetailBarangMasuk)->getFillable());
    }

    public function test_upload_foto_hanya_menerima_ekstensi_gambar_whitelist(): void
    {
        Storage::fake('public');

        $owner = User::factory()->owner()->create();
        $kategori = Kategori::factory()->create([
            'label_atribut_1' => null,
            'label_atribut_2' => null,
            'label_atribut_3' => null,
        ]);

        $maliciousFile = UploadedFile::fake()->create('payload.php', 10, 'application/x-php');

        $this->actingAs($owner);

        $this->from(route('owner.barang.create'))
            ->post(route('owner.barang.store'), [
                'id_kategori' => $kategori->id_kategori,
                'nama_barang' => 'Uji Upload Berbahaya',
                'harga_modal' => '100000',
                'harga_jual' => '150000',
                'stok' => 1,
                'stok_minimum' => 1,
                'foto_produk' => $maliciousFile,
            ])
            ->assertSessionHasErrors('foto_produk');

        // Defense-in-depth di level Service jika dipanggil langsung melewati Request.
        $barangService = app(BarangService::class);
        $this->expectException(ValidationException::class);
        $barangService->create($owner, [
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Uji Service Upload',
            'harga_modal' => '100000',
            'harga_jual' => '150000',
            'stok' => 1,
            'stok_minimum' => 1,
        ], $maliciousFile);
    }

    public function test_template_dompdf_bebas_oklch_dan_css_grid(): void
    {
        $pdfTemplates = [
            resource_path('views/nota/faktur.blade.php'),
            resource_path('views/owner/laporan/pdf.blade.php'),
        ];

        foreach ($pdfTemplates as $path) {
            $content = File::get($path);

            $this->assertStringNotContainsString('oklch(', $content, "{$path} tidak boleh memakai oklch().");
            $this->assertDoesNotMatchRegularExpression('/display\s*:\s*grid/i', $content, "{$path} tidak boleh memakai CSS Grid.");
            $this->assertStringNotContainsString('grid-template', $content, "{$path} tidak boleh memakai grid-template.");
            $this->assertStringNotContainsString('var(--', $content, "{$path} wajib memakai warna Hex eksplisit, bukan CSS variable.");
        }
    }

    public function test_demo_seeder_hanya_berjalan_di_environment_local_dan_idempoten(): void
    {
        // Saat environment = testing (default PHPUnit), DemoSeeder tidak boleh menyisipkan data.
        $this->assertSame('testing', app()->environment());
        (new DemoSeeder)->run();
        $this->assertSame(0, Barang::query()->count());
        $this->assertSame(0, PaketBundling::query()->count());

        // Simulasikan environment local -> data realistis AGLIN terbentuk dan idempoten saat dipanggil ulang.
        $originalEnv = app()->environment();
        app()->detectEnvironment(fn (): string => 'local');

        try {
            $this->seed(DemoSeeder::class);

            $barangCountAfterFirst = Barang::query()->count();
            $paketCountAfterFirst = PaketBundling::query()->count();
            $userCountAfterFirst = User::query()->count();

            $this->assertGreaterThanOrEqual(10, $barangCountAfterFirst);
            $this->assertSame(3, $paketCountAfterFirst);
            $this->assertTrue(Barang::query()->where('stok', 0)->exists(), 'Harus tersedia barang stok 0 · Habis.');
            $this->assertTrue(
                Barang::query()->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum')->exists(),
                'Harus tersedia barang stok menipis.'
            );
            $this->assertTrue(
                User::query()->where('role', Role::Kasir)->where('status_aktif', true)->exists(),
                'Harus tersedia Kasir aktif.'
            );
            $this->assertTrue(
                User::query()->where('role', Role::Kasir)->where('status_aktif', false)->exists(),
                'Harus tersedia Kasir nonaktif.'
            );

            // Jalankan kedua kali: jumlah entitas tidak berduplikasi.
            $this->seed(DemoSeeder::class);
            $this->assertSame($barangCountAfterFirst, Barang::query()->count());
            $this->assertSame($paketCountAfterFirst, PaketBundling::query()->count());
            $this->assertSame($userCountAfterFirst, User::query()->count());
        } finally {
            app()->detectEnvironment(fn (): string => $originalEnv);
        }
    }
}
