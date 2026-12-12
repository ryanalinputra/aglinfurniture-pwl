<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dapat_diakses_dan_mengirim_security_headers(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200)
            ->assertSee('Masuk ke AGLIN POS')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_owner_login_berhasil_regenerasi_session_dan_redirect_ke_dashboard_owner(): void
    {
        $owner = User::factory()->owner()->create([
            'username' => 'owner_toko',
            'password' => 'Rahasia123!',
            'status_aktif' => true,
        ]);

        $this->get(route('login'));
        $sessionSebelum = session()->getId();

        $response = $this->post(route('login.attempt'), [
            'username' => 'owner_toko',
            'password' => 'Rahasia123!',
        ]);

        $response->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->assertNotSame($sessionSebelum, session()->getId());

        $this->assertDatabaseHas('activity_logs', [
            'id_user' => $owner->id_user,
            'aksi' => 'LOGIN',
            'modul' => 'auth',
            'referensi_id' => (string) $owner->id_user,
        ]);
    }

    public function test_kasir_login_berhasil_redirect_ke_pos_kasir(): void
    {
        $kasir = User::factory()->kasir()->create([
            'username' => 'kasir_pagi',
            'password' => 'KasirAman123!',
            'status_aktif' => true,
        ]);

        $response = $this->post(route('login.attempt'), [
            'username' => 'kasir_pagi',
            'password' => 'KasirAman123!',
        ]);

        $response->assertRedirect(route('pos.index'));
        $this->assertAuthenticatedAs($kasir);
    }

    public function test_kredensial_salah_username_tidak_ada_dan_akun_nonaktif_memberikan_pesan_error_identik(): void
    {
        $kasirAktif = User::factory()->kasir()->create([
            'username' => 'kasir_aktif',
            'password' => 'Benar12345!',
            'status_aktif' => true,
        ]);

        User::factory()->kasir()->nonaktif()->create([
            'username' => 'kasir_nonaktif',
            'password' => 'Benar12345!',
        ]);

        // 1. Password salah
        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'username' => 'kasir_aktif',
                'password' => 'SalahTotal!',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => AuthService::GENERIC_LOGIN_ERROR]);

        // 2. Username tidak terdaftar
        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'username' => 'tidak_terdaftar',
                'password' => 'Benar12345!',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => AuthService::GENERIC_LOGIN_ERROR]);

        // 3. Akun nonaktif dengan password benar
        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'username' => 'kasir_nonaktif',
                'password' => 'Benar12345!',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => AuthService::GENERIC_LOGIN_ERROR]);

        $this->assertGuest();

        $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login.attempt'), [
                'username' => 'kasir_nonaktif',
                'password' => 'Benar12345!',
            ])
            ->assertStatus(200)
            ->assertSee(AuthService::GENERIC_LOGIN_ERROR);

        $this->assertDatabaseHas('activity_logs', [
            'id_user' => $kasirAktif->id_user,
            'aksi' => 'LOGIN_GAGAL',
            'modul' => 'auth',
            'referensi_id' => 'kasir_aktif',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'id_user' => null,
            'aksi' => 'LOGIN_GAGAL',
            'modul' => 'auth',
            'referensi_id' => 'tidak_terdaftar',
        ]);

        $this->assertSame(4, ActivityLog::query()->where('aksi', 'LOGIN_GAGAL')->count());
    }

    public function test_rate_limiter_login_memblokir_percobaan_keenam_dalam_satu_menit(): void
    {
        User::factory()->kasir()->create([
            'username' => 'kasir_limit',
            'password' => 'PasswordBenar123!',
        ]);

        $throttleKey = Str::lower('kasir_limit').'|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 1; $i <= 5; $i++) {
            $response = $this->from(route('login'))->post(route('login.attempt'), [
                'username' => 'kasir_limit',
                'password' => 'SalahTerus!',
            ]);
            $response->assertRedirect(route('login'));
        }

        // Percobaan ke-6 pada kombinasi username + IP yang sama -> 429
        $blocked = $this->post(route('login.attempt'), [
            'username' => 'kasir_limit',
            'password' => 'PasswordBenar123!',
        ]);
        $blocked->assertStatus(429);

        // Username berbeda dari IP yang sama tidak ikut terkena throttle
        User::factory()->kasir()->create([
            'username' => 'kasir_lain',
            'password' => 'PasswordBenar123!',
        ]);

        $otherUser = $this->post(route('login.attempt'), [
            'username' => 'kasir_lain',
            'password' => 'PasswordBenar123!',
        ]);
        $otherUser->assertRedirect(route('pos.index'));
    }

    public function test_logout_menginvalidasi_session_dan_redirect_ke_login(): void
    {
        $kasir = User::factory()->kasir()->create();
        $this->actingAs($kasir);

        $sessionIdLama = session()->getId();

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($sessionIdLama, session()->getId());

        $this->assertDatabaseHas('activity_logs', [
            'id_user' => $kasir->id_user,
            'aksi' => 'LOGOUT',
            'modul' => 'auth',
            'referensi_id' => (string) $kasir->id_user,
        ]);
    }

    public function test_user_yang_dinonaktifkan_saat_sesi_berjalan_langsung_dikeluarkan(): void
    {
        $kasir = User::factory()->kasir()->create([
            'status_aktif' => true,
        ]);

        $this->actingAs($kasir);
        $this->get(route('pos.index'))->assertStatus(200);

        $kasir->update(['status_aktif' => false]);

        $response = $this->get(route('pos.index'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_nonaktif_pada_request_json_mendapat_403_dan_keluar(): void
    {
        $kasir = User::factory()->kasir()->create([
            'status_aktif' => true,
        ]);

        $this->actingAs($kasir);
        $kasir->update(['status_aktif' => false]);

        $response = $this->getJson(route('pos.index'));

        $response->assertStatus(403);
        $this->assertGuest();
    }
}
