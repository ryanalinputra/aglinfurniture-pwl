<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\PaketBundling;
use App\Models\User;
use App\Services\Master\UserService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login_pada_seluruh_rute_privat(): void
    {
        $ownerUser = User::factory()->owner()->create();

        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('pos.index'))->assertRedirect(route('login'));
        $this->get(route('owner.dashboard'))->assertRedirect(route('login'));
        $this->get(route('owner.users.index'))->assertRedirect(route('login'));
        $this->get(route('owner.users.create'))->assertRedirect(route('login'));
        $this->get(route('owner.users.edit', $ownerUser))->assertRedirect(route('login'));
    }

    public function test_kasir_ditolak_403_saat_mengakses_rute_owner_dan_diizinkan_di_pos(): void
    {
        $kasir = User::factory()->kasir()->create();
        $targetUser = User::factory()->kasir()->create();

        $this->actingAs($kasir);

        $this->get(route('pos.index'))->assertStatus(200);
        $this->get(route('owner.dashboard'))->assertStatus(403);
        $this->get(route('owner.users.index'))->assertStatus(403);
        $this->get(route('owner.users.create'))->assertStatus(403);
        $this->post(route('owner.users.store'), [])->assertStatus(403);
        $this->get(route('owner.users.edit', $targetUser))->assertStatus(403);
        $this->put(route('owner.users.update', $targetUser), [])->assertStatus(403);
        $this->patch(route('owner.users.toggle-aktif', $targetUser))->assertStatus(403);
        $this->post(route('owner.users.reset-password', $targetUser), [])->assertStatus(403);

        $paket = PaketBundling::factory()->create();

        $this->get(route('owner.kategori.index'))->assertStatus(403);
        $this->get(route('owner.barang.index'))->assertStatus(403);
        $this->get(route('owner.paket.index'))->assertStatus(403);
        $this->patch(route('owner.paket.toggle-aktif', $paket))->assertStatus(403);
        $this->get(route('owner.supplier.index'))->assertStatus(403);
        $this->get(route('owner.pelanggan.index'))->assertStatus(403);
    }

    public function test_owner_diizinkan_di_area_owner_dan_ditolak_403_di_pos_kasir(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner);

        $this->get(route('owner.dashboard'))->assertStatus(200);
        $this->get(route('owner.users.index'))->assertStatus(200);
        $this->get(route('pos.index'))->assertStatus(403);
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
}
