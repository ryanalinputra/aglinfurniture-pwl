<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Enums\TipeItem;
use App\Models\ActivityLog;
use App\Models\Barang;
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
use App\Services\Master\UserService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Token field/label yang tidak boleh pernah muncul pada respons Kasir maupun nota.
     *
     * @var list<string>
     */
    private const FORBIDDEN_MODAL_TOKENS = [
        'harga_modal',
        'total_modal',
        'harga_modal_satuan',
        'laba_kotor',
        'harga_modal_formatted',
        'total_modal_formatted',
        'Total Modal',
        'Laba Kotor',
        'Modal Satuan',
        'Harga Modal',
    ];

    /**
     * Nominal sentinel (nilai modal/laba uji) untuk memastikan angka mentah tidak bocor.
     *
     * @var list<string>
     */
    private const FORBIDDEN_SENTINEL_NUMBERS = [
        '1357911',
        '1.357.911',
        '741853',
        '741.853',
        '1483706',
        '1.483.706',
        '654321',
        '654.321',
        '2841617',
        '2.841.617',
        '2058383',
        '2.058.383',
    ];

    public function test_seluruh_route_aplikasi_terpasang_middleware_auth_active_user_dan_role_sesuai_area(): void
    {
        $ownerCount = 0;
        $kasirCount = 0;
        $sharedCount = 0;
        $guestCount = 0;

        /** @var RoutingRoute $route */
        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');
            $name = $route->getName();

            if ($uri === 'up' || str_starts_with($uri, 'storage/')) {
                continue;
            }

            $middlewares = $route->gatherMiddleware();

            if (in_array($name, ['login', 'login.attempt'], true)) {
                $this->assertContains('guest', $middlewares, "Route {$uri} wajib memakai middleware guest.");
                $guestCount++;

                continue;
            }

            $this->assertContains('auth', $middlewares, "Route {$uri} ({$name}) wajib memakai middleware auth.");
            $this->assertContains('active_user', $middlewares, "Route {$uri} ({$name}) wajib memakai middleware active_user.");

            if ($uri === 'owner' || str_starts_with($uri, 'owner/')) {
                $this->assertContains('role:Owner', $middlewares, "Route {$uri} wajib memakai middleware role:Owner.");
                $ownerCount++;

                continue;
            }

            if (str_starts_with($uri, 'kasir/') || in_array($name, ['transaksi.status-barang', 'transaksi.pelunasan'], true)) {
                $this->assertContains('role:Kasir', $middlewares, "Route {$uri} wajib memakai middleware role:Kasir.");
                $kasirCount++;

                continue;
            }

            $sharedCount++;
        }

        $this->assertGreaterThanOrEqual(2, $guestCount);
        $this->assertGreaterThanOrEqual(54, $ownerCount);
        $this->assertGreaterThanOrEqual(6, $kasirCount);
        $this->assertGreaterThanOrEqual(8, $sharedCount);
    }

    public function test_seluruh_route_owner_menolak_tamu_dan_kasir_serta_mengizinkan_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $fixtures = $this->buatFixtureLengkap($owner, $kasir);
        $ownerEndpoints = $this->daftarEndpointOwner($fixtures);

        $this->assertGreaterThanOrEqual(54, count($ownerEndpoints));

        // 1. Tamu diarahkan ke halaman login pada seluruh route /owner/* (AC-1.5).
        foreach ($ownerEndpoints as [$method, $uri]) {
            $this->call($method, $uri)
                ->assertRedirect(route('login'));
        }

        // 2. Kasir mendapat 403 pada seluruh route /owner/* termasuk ID yang tidak ada (anti enumerasi ID).
        $this->actingAs($kasir);
        foreach ($ownerEndpoints as [$method, $uri]) {
            $response = $this->call($method, $uri);
            $this->assertSame(
                403,
                $response->getStatusCode(),
                "Kasir seharusnya mendapat 403 pada {$method} {$uri}, mendapat {$response->getStatusCode()}."
            );
        }

        $this->get('/owner/barang/999999/edit')->assertStatus(403);
        $this->post('/owner/transaksi/999999/batalkan', ['alasan' => 'Uji'])->assertStatus(403);

        // 3. Owner mendapat 200 pada seluruh route GET di /owner/*.
        $this->actingAs($owner);
        foreach ($ownerEndpoints as [$method, $uri]) {
            if ($method !== 'GET') {
                continue;
            }

            $response = $this->call($method, $uri);
            $this->assertSame(
                200,
                $response->getStatusCode(),
                "Owner seharusnya mendapat 200 pada GET {$uri}, mendapat {$response->getStatusCode()}."
            );
        }
    }

    public function test_seluruh_route_kasir_menolak_tamu_dan_owner_sesuai_a01(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $fixtures = $this->buatFixtureLengkap($owner, $kasir);
        $kasirEndpoints = $this->daftarEndpointKasir($fixtures['transaksi']);

        $this->assertCount(6, $kasirEndpoints);

        // 1. Tamu diarahkan ke login pada seluruh route kasir & mutasi transaksi kasir.
        foreach ($kasirEndpoints as [$method, $uri]) {
            $this->call($method, $uri)
                ->assertRedirect(route('login'));
        }

        // 2. Owner ditolak 403 pada seluruh route /kasir/* dan aksi transaksi khusus Kasir (A-01).
        $this->actingAs($owner);
        foreach ($kasirEndpoints as [$method, $uri]) {
            $response = $this->call($method, $uri);
            $this->assertSame(
                403,
                $response->getStatusCode(),
                "Owner seharusnya mendapat 403 pada {$method} {$uri}, mendapat {$response->getStatusCode()}."
            );
        }

        $this->patch('/transaksi/999999/status-barang', [])->assertStatus(403);
        $this->post('/transaksi/999999/pelunasan', [])->assertStatus(403);

        // 3. Kasir diizinkan mengakses POS kasir.
        $this->actingAs($kasir);
        $this->get(route('pos.index'))->assertStatus(200);
    }

    public function test_rute_bersama_dan_middleware_active_user_bekerja_konsisten(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $fixtures = $this->buatFixtureLengkap($owner, $kasir);
        $transaksi = $fixtures['transaksi'];

        $sharedGets = [
            route('home'),
            route('katalog.index'),
            route('katalog.data'),
            route('transaksi.index'),
            route('transaksi.show', $transaksi),
            route('nota.show', $transaksi),
            route('nota.download', $transaksi),
        ];

        // Tamu -> redirect /login
        foreach ($sharedGets as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }

        // Kasir aktif -> home redirect ke POS, rute bersama lainnya 200
        $this->actingAs($kasir);
        $this->get(route('home'))->assertRedirect(route('pos.index'));
        $this->get(route('katalog.index'))->assertStatus(200);
        $this->get(route('katalog.data'))->assertStatus(200);
        $this->get(route('transaksi.index'))->assertStatus(200);
        $this->get(route('transaksi.show', $transaksi))->assertStatus(200);
        $this->get(route('nota.show', $transaksi))->assertStatus(200);
        $this->get(route('nota.download', $transaksi))->assertStatus(200);

        // Owner aktif -> home redirect ke dashboard owner, rute bersama lainnya 200
        $this->actingAs($owner);
        $this->get(route('home'))->assertRedirect(route('owner.dashboard'));
        $this->get(route('katalog.index'))->assertStatus(200);
        $this->get(route('katalog.data'))->assertStatus(200);
        $this->get(route('transaksi.index'))->assertStatus(200);
        $this->get(route('transaksi.show', $transaksi))->assertStatus(200);
        $this->get(route('nota.show', $transaksi))->assertStatus(200);
        $this->get(route('nota.download', $transaksi))->assertStatus(200);

        // User nonaktif dipaksa logout & redirect ke /login (termasuk ID tidak ada), serta 403 untuk JSON
        foreach ([$kasir, $owner] as $userNonaktif) {
            $userNonaktif->update(['status_aktif' => false]);

            foreach ([
                route('katalog.index'),
                route('pos.index'),
                route('owner.dashboard'),
                route('transaksi.show', $transaksi),
                '/transaksi/999999',
            ] as $protectedUri) {
                $this->actingAs($userNonaktif);
                $this->get($protectedUri)->assertRedirect(route('login'));
                $this->assertGuest();
            }

            $this->actingAs($userNonaktif);
            $this->getJson(route('katalog.data'))->assertStatus(403);
            $this->assertGuest();
        }
    }

    public function test_respons_html_json_dan_nota_kasir_tidak_pernah_membocorkan_modal_atau_laba(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $kategori = Kategori::factory()->create(['nama_kategori' => 'Kasur Audit']);
        $pelanggan = Pelanggan::factory()->create(['nama_pelanggan' => 'Budi Santoso']);

        // Sentinel harga_modal sengaja unik agar kebocoran angka mentah langsung terdeteksi.
        $barangSatuan = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Kasur Sentinel Satuan',
            'harga_modal' => '1357911.00',
            'harga_jual' => '2500000.00',
            'stok' => 10,
        ]);

        $barangKomponen = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Bantal Komponen Sentinel',
            'harga_modal' => '741853.00',
            'harga_jual' => '1400000.00',
            'stok' => 10,
        ]);

        $barangBonus = Barang::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_barang' => 'Guling Bonus Sentinel',
            'harga_modal' => '654321.00',
            'harga_jual' => '150000.00',
            'stok' => 10,
        ]);

        $paket = PaketBundling::factory()->create([
            'nama_paket' => 'Paket Sentinel Hemat',
            'harga_paket' => '2600000.00',
            'status_aktif' => true,
        ]);

        DetailPaket::factory()->create([
            'id_paket' => $paket->id_paket,
            'id_barang' => $barangKomponen->id_barang,
            'jumlah_item' => 2, // total_modal paket = 2 x 741.853 = 1.483.706
        ]);

        $this->actingAs($kasir);

        // 1. Katalog HTML
        $katalogHtml = $this->get(route('katalog.index'));
        $katalogHtml->assertStatus(200);
        $this->assertTidakMengandungDataModal((string) $katalogHtml->getContent(), 'GET /katalog');

        // 2. Katalog JSON Satuan
        $katalogSatuanJson = $this->getJson(route('katalog.data', ['jenis' => 'Satuan']));
        $katalogSatuanJson->assertStatus(200);
        $this->assertJsonTidakMengandungDataModal($katalogSatuanJson, 'GET /katalog/data?jenis=Satuan');

        // 3. Katalog JSON Paket
        $katalogPaketJson = $this->getJson(route('katalog.data', ['jenis' => 'Paket']));
        $katalogPaketJson->assertStatus(200);
        $this->assertJsonTidakMengandungDataModal($katalogPaketJson, 'GET /katalog/data?jenis=Paket');

        // 4. POS Kasir HTML
        $posHtml = $this->get(route('pos.index'));
        $posHtml->assertStatus(200);
        $this->assertTidakMengandungDataModal((string) $posHtml->getContent(), 'GET /kasir/pos');

        // 5. Preview POS JSON (Satuan + Paket + Bonus)
        $previewJson = $this->postJson(route('pos.preview'), [
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'jenis_pembayaran' => 'DP',
            'nominal_dibayar' => 2000000,
            'catatan_bonus' => 'Gratis guling promosi',
            'items' => [
                [
                    'tipe_item' => TipeItem::Satuan->value,
                    'id_barang' => $barangSatuan->id_barang,
                    'jumlah' => 1,
                    'harga_deal' => 2400000,
                    'is_bonus' => false,
                ],
                [
                    'tipe_item' => TipeItem::Paket->value,
                    'id_paket' => $paket->id_paket,
                    'jumlah' => 1,
                    'harga_deal' => 2500000,
                    'is_bonus' => false,
                ],
                [
                    'tipe_item' => TipeItem::Satuan->value,
                    'id_barang' => $barangBonus->id_barang,
                    'jumlah' => 1,
                    'is_bonus' => true,
                ],
            ],
        ]);
        $previewJson->assertStatus(200);
        $this->assertJsonTidakMengandungDataModal($previewJson, 'POST /kasir/pos/preview');

        // 6. Simpan transaksi via POST /kasir/pos (JSON) dengan nominal modal total 1.357.911 + 1.483.706 = 2.841.617
        // dan laba kotor = 4.900.000 - 2.841.617 = 2.058.383.
        $storeJson = $this->postJson(route('pos.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'jenis_pembayaran' => 'DP',
            'nominal_dibayar' => 2000000,
            'items' => [
                [
                    'tipe_item' => TipeItem::Satuan->value,
                    'id_barang' => $barangSatuan->id_barang,
                    'jumlah' => 1,
                    'harga_deal' => 2400000,
                    'is_bonus' => false,
                ],
                [
                    'tipe_item' => TipeItem::Paket->value,
                    'id_paket' => $paket->id_paket,
                    'jumlah' => 1,
                    'harga_deal' => 2500000,
                    'is_bonus' => false,
                ],
            ],
        ]);
        $storeJson->assertStatus(201);
        $this->assertJsonTidakMengandungDataModal($storeJson, 'POST /kasir/pos');

        $transaksi = TransaksiPenjualan::query()
            ->with(['user:id_user,nama_lengkap', 'pelanggan', 'detailPenjualan.barang.kategori', 'detailPenjualan.paket'])
            ->findOrFail((int) $storeJson->json('id_transaksi'));

        $this->assertSame('2841617.00', (string) $transaksi->total_modal);

        // 7. Riwayat & Detail Transaksi HTML untuk Kasir
        $transaksiIndexHtml = $this->get(route('transaksi.index'));
        $transaksiIndexHtml->assertStatus(200);
        $this->assertTidakMengandungDataModal((string) $transaksiIndexHtml->getContent(), 'GET /transaksi');

        $transaksiShowHtml = $this->get(route('transaksi.show', $transaksi));
        $transaksiShowHtml->assertStatus(200);
        $this->assertTidakMengandungDataModal((string) $transaksiShowHtml->getContent(), 'GET /transaksi/{id}');

        // 8. Mutasi Status Barang & Pelunasan DP JSON untuk Kasir
        $statusBarangJson = $this->patchJson(route('transaksi.status-barang', $transaksi), [
            'status_barang' => StatusBarang::SudahDiambil->value,
        ]);
        $statusBarangJson->assertStatus(200);
        $this->assertJsonTidakMengandungDataModal($statusBarangJson, 'PATCH /transaksi/{id}/status-barang');

        $pelunasanJson = $this->postJson(route('transaksi.pelunasan', $transaksi), [
            'nominal_bayar' => 2900000,
        ]);
        $pelunasanJson->assertStatus(200);
        $this->assertJsonTidakMengandungDataModal($pelunasanJson, 'POST /transaksi/{id}/pelunasan');

        // 9. Nota PDF & HTML template nota.faktur (AC-4.11)
        $notaStream = $this->get(route('nota.show', $transaksi));
        $notaStream->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $notaStream->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $notaStream->getContent());

        $notaDownload = $this->get(route('nota.download', $transaksi));
        $notaDownload->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $notaDownload->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $notaDownload->getContent());

        $notaHtml = view('nota.faktur', [
            'transaksi' => $transaksi->fresh(['user:id_user,nama_lengkap', 'pelanggan', 'detailPenjualan.barang.kategori', 'detailPenjualan.paket']),
            'logoDataUri' => null,
        ])->render();
        $this->assertTidakMengandungDataModal($notaHtml, 'view nota.faktur');

        // 10. Kontras: Owner melihat data modal dan laba pada katalog JSON serta halaman transaksi.
        $this->actingAs($owner);

        $ownerSatuan = $this->getJson(route('katalog.data', ['jenis' => 'Satuan', 'q' => 'Kasur Sentinel']));
        $ownerSatuan->assertStatus(200);
        $this->assertSame('1357911.00', $ownerSatuan->json('data.0.harga_modal'));

        $ownerPaket = $this->getJson(route('katalog.data', ['jenis' => 'Paket', 'q' => 'Paket Sentinel']));
        $ownerPaket->assertStatus(200);
        $this->assertSame('1483706.00', $ownerPaket->json('data.0.total_modal'));

        $this->get(route('transaksi.index'))
            ->assertStatus(200)
            ->assertSee('2.841.617')
            ->assertSee('2.058.383');

        $this->get(route('transaksi.show', $transaksi))
            ->assertStatus(200)
            ->assertSee('2.841.617')
            ->assertSee('2.058.383')
            ->assertSee('1.357.911')
            ->assertSee('1.483.706');
    }

    public function test_owner_dapat_membuat_mengubah_menonaktifkan_dan_mereset_password_pengguna_tanpa_hapus(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        // Create
        $createResponse = $this->post(route('owner.users.store'), [
            'nama_lengkap' => 'Siti Rahma',
            'username' => 'siti_kasir',
            'no_hp' => '081299988877',
            'role' => Role::Kasir->value,
            'status_aktif' => '1',
            'password' => 'KasirBaru123!',
            'password_confirmation' => 'KasirBaru123!',
        ]);

        $createResponse->assertRedirect(route('owner.users.index'));
        $kasir = User::query()->where('username', 'siti_kasir')->firstOrFail();
        $this->assertTrue($kasir->isKasir());
        $this->assertTrue($kasir->status_aktif);
        $this->assertTrue(Hash::check('KasirBaru123!', $kasir->password));

        // Update
        $updateResponse = $this->put(route('owner.users.update', $kasir), [
            'nama_lengkap' => 'Siti Rahmawati',
            'username' => 'siti_kasir_2',
            'no_hp' => '081200011122',
            'role' => Role::Kasir->value,
            'status_aktif' => '1',
        ]);
        $updateResponse->assertRedirect(route('owner.users.index'));
        $kasir->refresh();
        $this->assertSame('Siti Rahmawati', $kasir->nama_lengkap);
        $this->assertSame('siti_kasir_2', $kasir->username);

        // Toggle aktif
        $this->patch(route('owner.users.toggle-aktif', $kasir))
            ->assertRedirect(route('owner.users.index'));
        $kasir->refresh();
        $this->assertFalse($kasir->status_aktif);

        $this->patch(route('owner.users.toggle-aktif', $kasir))
            ->assertRedirect(route('owner.users.index'));
        $kasir->refresh();
        $this->assertTrue($kasir->status_aktif);

        // Reset password
        $this->post(route('owner.users.reset-password', $kasir), [
            'password' => 'ResetBaru999!',
            'password_confirmation' => 'ResetBaru999!',
        ])->assertRedirect(route('owner.users.index'));
        $kasir->refresh();
        $this->assertTrue(Hash::check('ResetBaru999!', $kasir->password));

        // Tidak ada endpoint hapus user (FR-MST-09)
        $this->delete("/owner/users/{$kasir->id_user}")->assertStatus(405);

        // AC-1.6: seluruh perubahan user tercatat di activity_logs tanpa membocorkan password
        foreach (['USER_BUAT', 'USER_UBAH', 'USER_NONAKTIF', 'USER_AKTIF', 'USER_PASSWORD_RESET'] as $aksi) {
            $log = ActivityLog::query()
                ->where('aksi', $aksi)
                ->where('modul', 'user')
                ->where('referensi_id', (string) $kasir->id_user)
                ->first();

            $this->assertNotNull($log, "Log aksi {$aksi} tidak ditemukan.");
            $this->assertSame($owner->id_user, $log->id_user);
            $encoded = json_encode($log->deskripsi);
            $this->assertIsString($encoded);
            $this->assertStringNotContainsString('KasirBaru123!', $encoded);
            $this->assertStringNotContainsString('ResetBaru999!', $encoded);
        }
    }

    public function test_owner_tidak_dapat_menonaktifkan_dirinya_sendiri_atau_mengubah_peran_sendiri(): void
    {
        $owner1 = User::factory()->owner()->create();
        $owner2 = User::factory()->owner()->create();

        $this->actingAs($owner1);

        // Self-deactivation via toggleAktif
        $this->patch(route('owner.users.toggle-aktif', $owner1))
            ->assertRedirect(route('owner.users.index'))
            ->assertSessionHas('error');
        $owner1->refresh();
        $this->assertTrue($owner1->status_aktif);

        // Self-demotion via update
        $this->from(route('owner.users.edit', $owner1))
            ->put(route('owner.users.update', $owner1), [
                'nama_lengkap' => $owner1->nama_lengkap,
                'username' => $owner1->username,
                'no_hp' => $owner1->no_hp,
                'role' => Role::Kasir->value,
                'status_aktif' => '1',
            ])
            ->assertSessionHasErrors('role');
        $owner1->refresh();
        $this->assertTrue($owner1->isOwner());

        // Karena ada 2 Owner aktif, owner1 boleh menonaktifkan owner2
        $this->patch(route('owner.users.toggle-aktif', $owner2))
            ->assertRedirect(route('owner.users.index'))
            ->assertSessionHas('success');
        $owner2->refresh();
        $this->assertFalse($owner2->status_aktif);
    }

    public function test_guard_owner_aktif_terakhir_menolak_nonaktif_dan_perubahan_peran(): void
    {
        $owner = User::factory()->owner()->create(['status_aktif' => true]);
        $secondOwner = User::factory()->owner()->create(['status_aktif' => true]);

        $service = app(UserService::class);

        // Nonaktifkan secondOwner -> masih tersisa owner sebagai Owner aktif terakhir
        $service->toggleAktif($owner, $secondOwner);
        $secondOwner->refresh();
        $this->assertFalse($secondOwner->status_aktif);

        // Simulasikan aktor lain yang bertipe Owner namun tidak sedang menonaktifkan dirinya sendiri,
        // memastikan aturan last active Owner tetap terjaga di UserService.
        $demotionFailed = false;
        try {
            $service->update($secondOwner, $owner, [
                'nama_lengkap' => $owner->nama_lengkap,
                'username' => $owner->username,
                'no_hp' => $owner->no_hp,
                'role' => Role::Kasir->value,
                'status_aktif' => true,
            ]);
        } catch (ValidationException) {
            $demotionFailed = true;
        }
        $this->assertTrue($demotionFailed);

        $this->expectException(ValidationException::class);
        $service->toggleAktif($secondOwner, $owner);
    }

    public function test_defense_in_depth_user_service_menolak_aktor_non_owner(): void
    {
        $kasir = User::factory()->kasir()->create();
        $target = User::factory()->kasir()->create();

        $service = app(UserService::class);

        $this->expectException(AuthorizationException::class);
        $service->toggleAktif($kasir, $target);
    }

    /**
     * @return array{
     *     targetUser: User,
     *     kategori: Kategori,
     *     barang: Barang,
     *     paket: PaketBundling,
     *     supplier: Supplier,
     *     pelanggan: Pelanggan,
     *     barangMasuk: BarangMasuk,
     *     transaksi: TransaksiPenjualan,
     * }
     */
    private function buatFixtureLengkap(User $owner, User $kasir): array
    {
        $targetUser = User::factory()->kasir()->create();
        $kategori = Kategori::factory()->create();
        $barang = Barang::factory()->create(['id_kategori' => $kategori->id_kategori]);
        $paket = PaketBundling::factory()->create();
        DetailPaket::factory()->create([
            'id_paket' => $paket->id_paket,
            'id_barang' => $barang->id_barang,
            'jumlah_item' => 1,
        ]);

        $supplier = Supplier::factory()->create();
        $pelanggan = Pelanggan::factory()->create();

        $barangMasuk = BarangMasuk::factory()->tempo()->create([
            'id_user' => $owner->id_user,
            'id_supplier' => $supplier->id_supplier,
            'total_beli' => '1000000.00',
            'nominal_dibayar' => '250000.00',
            'sisa_hutang' => '750000.00',
            'status_bayar' => StatusPembayaran::BelumLunas,
        ]);
        DetailBarangMasuk::factory()->create([
            'id_masuk' => $barangMasuk->id_masuk,
            'id_barang' => $barang->id_barang,
            'jumlah_masuk' => 2,
            'harga_beli_satuan' => '500000.00',
            'subtotal_beli' => '1000000.00',
        ]);

        $transaksi = TransaksiPenjualan::factory()->create([
            'id_user' => $kasir->id_user,
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'total_harga_awal' => '1500000.00',
            'total_diskon_nego' => '0.00',
            'total_akhir' => '1500000.00',
            'total_modal' => '1000000.00',
            'nominal_dibayar' => '1500000.00',
            'sisa_piutang' => '0.00',
            'status_pembayaran' => StatusPembayaran::Lunas,
            'status_transaksi' => StatusTransaksi::Selesai,
        ]);
        DetailPenjualan::factory()->create([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_barang' => $barang->id_barang,
            'id_paket' => null,
            'tipe_item' => TipeItem::Satuan,
            'jumlah' => 1,
            'harga_normal' => '1500000.00',
            'harga_deal' => '1500000.00',
            'harga_modal_satuan' => '1000000.00',
            'subtotal' => '1500000.00',
            'is_bonus' => false,
        ]);

        return [
            'targetUser' => $targetUser,
            'kategori' => $kategori,
            'barang' => $barang,
            'paket' => $paket,
            'supplier' => $supplier,
            'pelanggan' => $pelanggan,
            'barangMasuk' => $barangMasuk,
            'transaksi' => $transaksi,
        ];
    }

    /**
     * @param  array<string, mixed>  $fixtures
     * @return list<array{0: string, 1: string}>
     */
    private function daftarEndpointOwner(array $fixtures): array
    {
        return [
            ['GET', route('owner.dashboard')],
            ['GET', route('owner.users.index')],
            ['GET', route('owner.users.create')],
            ['POST', route('owner.users.store')],
            ['GET', route('owner.users.edit', $fixtures['targetUser'])],
            ['PUT', route('owner.users.update', $fixtures['targetUser'])],
            ['PATCH', route('owner.users.toggle-aktif', $fixtures['targetUser'])],
            ['POST', route('owner.users.reset-password', $fixtures['targetUser'])],
            ['GET', route('owner.kategori.index')],
            ['GET', route('owner.kategori.create')],
            ['POST', route('owner.kategori.store')],
            ['GET', route('owner.kategori.edit', $fixtures['kategori'])],
            ['PUT', route('owner.kategori.update', $fixtures['kategori'])],
            ['DELETE', route('owner.kategori.destroy', $fixtures['kategori'])],
            ['GET', route('owner.barang.index')],
            ['GET', route('owner.barang.create')],
            ['POST', route('owner.barang.store')],
            ['GET', route('owner.barang.edit', $fixtures['barang'])],
            ['PUT', route('owner.barang.update', $fixtures['barang'])],
            ['DELETE', route('owner.barang.destroy', $fixtures['barang'])],
            ['GET', route('owner.paket.index')],
            ['GET', route('owner.paket.create')],
            ['POST', route('owner.paket.store')],
            ['GET', route('owner.paket.edit', $fixtures['paket'])],
            ['PUT', route('owner.paket.update', $fixtures['paket'])],
            ['DELETE', route('owner.paket.destroy', $fixtures['paket'])],
            ['PATCH', route('owner.paket.toggle-aktif', $fixtures['paket'])],
            ['GET', route('owner.supplier.index')],
            ['GET', route('owner.supplier.create')],
            ['POST', route('owner.supplier.store')],
            ['GET', route('owner.supplier.edit', $fixtures['supplier'])],
            ['PUT', route('owner.supplier.update', $fixtures['supplier'])],
            ['DELETE', route('owner.supplier.destroy', $fixtures['supplier'])],
            ['GET', route('owner.pelanggan.index')],
            ['GET', route('owner.pelanggan.create')],
            ['POST', route('owner.pelanggan.store')],
            ['GET', route('owner.pelanggan.edit', $fixtures['pelanggan'])],
            ['PUT', route('owner.pelanggan.update', $fixtures['pelanggan'])],
            ['DELETE', route('owner.pelanggan.destroy', $fixtures['pelanggan'])],
            ['GET', route('owner.barang-masuk.index')],
            ['GET', route('owner.barang-masuk.create')],
            ['POST', route('owner.barang-masuk.store')],
            ['GET', route('owner.barang-masuk.show', $fixtures['barangMasuk'])],
            ['POST', route('owner.barang-masuk.pelunasan', $fixtures['barangMasuk'])],
            ['GET', route('owner.hutang-supplier.index')],
            ['GET', route('owner.barang-keluar.index')],
            ['GET', route('owner.barang-keluar.create')],
            ['POST', route('owner.barang-keluar.store')],
            ['GET', route('owner.stok-menipis.index')],
            ['GET', route('owner.activity-logs.index')],
            ['POST', route('owner.transaksi.batalkan', $fixtures['transaksi'])],
            ['GET', route('owner.laporan.index')],
            ['GET', route('owner.laporan.piutang')],
            ['GET', route('owner.laporan.ekspor', ['format' => 'pdf'])],
        ];
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function daftarEndpointKasir(TransaksiPenjualan $transaksi): array
    {
        return [
            ['GET', route('pos.index')],
            ['POST', route('pos.preview')],
            ['POST', route('pos.store')],
            ['POST', route('pelanggan.quick-store')],
            ['PATCH', route('transaksi.status-barang', $transaksi)],
            ['POST', route('transaksi.pelunasan', $transaksi)],
        ];
    }

    private function assertJsonTidakMengandungDataModal(TestResponse $response, string $konteks): void
    {
        $this->assertTidakMengandungDataModal((string) $response->getContent(), $konteks);
        $this->assertArrayRekursifBebasKeyModal($response->json(), $konteks);
    }

    private function assertTidakMengandungDataModal(string $content, string $konteks): void
    {
        foreach (array_merge(self::FORBIDDEN_MODAL_TOKENS, self::FORBIDDEN_SENTINEL_NUMBERS) as $token) {
            $this->assertStringNotContainsString(
                $token,
                $content,
                "Respons {$konteks} tidak boleh mengandung '{$token}'."
            );
        }
    }

    private function assertArrayRekursifBebasKeyModal(mixed $data, string $konteks): void
    {
        if (! is_array($data)) {
            return;
        }

        foreach ($data as $key => $value) {
            if (is_string($key)) {
                $this->assertNotContains(
                    strtolower($key),
                    ['harga_modal', 'total_modal', 'harga_modal_satuan', 'laba_kotor', 'harga_modal_formatted', 'total_modal_formatted'],
                    "Payload JSON {$konteks} membocorkan key terlarang '{$key}'."
                );
            }

            if (is_array($value)) {
                $this->assertArrayRekursifBebasKeyModal($value, $konteks);
            }
        }
    }
}
