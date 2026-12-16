<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusBarang;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTransaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UiComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_komponen_aglin_mark_dan_kartu_barang_sesuai_design_system(): void
    {
        $markHtml = Blade::render('<x-aglin-mark size="h-8 w-8" />');
        $this->assertStringContainsString('viewBox="145 115 210 210"', $markHtml);
        $this->assertStringContainsString('h-8 w-8', $markHtml);
        $this->assertStringContainsString('#E67824', $markHtml);
        $this->assertStringContainsString('#1D3557', $markHtml);

        $cardHtml = Blade::render('<x-kartu-barang nama="Springbed Serenity King" :habis="true"><span>Fallback</span></x-kartu-barang>');
        $this->assertStringContainsString('rounded-[20px]', $cardHtml);
        $this->assertStringContainsString('aspect-[4/3]', $cardHtml);
        $this->assertStringContainsString('outline-black/10', $cardHtml);
        $this->assertStringContainsString('opacity-60', $cardHtml);
        $this->assertStringContainsString('Springbed Serenity King', $cardHtml);
    }

    public function test_komponen_modal_badge_status_dan_input_rupiah_merender_dengan_benar(): void
    {
        $modalHtml = Blade::render('<x-modal name="uji-modal" title="Dialog Uji" size="lg"><p>Konten</p></x-modal>');
        $this->assertStringContainsString('max-w-[760px]', $modalHtml);
        $this->assertStringContainsString('modal-backdrop', $modalHtml);
        $this->assertStringContainsString('modal-dialog', $modalHtml);
        $this->assertStringContainsString('Dialog Uji', $modalHtml);

        $badgeLunas = Blade::render('<x-badge-status :status="$status" />', ['status' => StatusPembayaran::Lunas]);
        $badgeDp = Blade::render('<x-badge-status :status="$status" />', ['status' => StatusPembayaran::BelumLunas]);
        $badgeBatal = Blade::render('<x-badge-status :status="$status" />', ['status' => StatusTransaksi::Dibatalkan]);
        $badgeKirim = Blade::render('<x-badge-status :status="$status" />', ['status' => StatusBarang::Dikirim]);
        $badgeOwner = Blade::render('<x-badge-status :status="$status" />', ['status' => Role::Owner]);

        $this->assertStringContainsString('--color-success-bg', $badgeLunas);
        $this->assertStringContainsString('--color-warning-bg', $badgeDp);
        $this->assertStringContainsString('--color-danger-bg', $badgeBatal);
        $this->assertStringContainsString('--color-info-bg', $badgeKirim);
        $this->assertStringContainsString('--color-aglin-navy-soft', $badgeOwner);

        $rupiahHtml = Blade::render('<x-input-rupiah name="harga_jual" label="Harga Jual" :required="true" />');
        $this->assertStringContainsString('Harga Jual', $rupiahHtml);
        $this->assertStringContainsString('Rp', $rupiahHtml);
        $this->assertStringContainsString('type="number"', $rupiahHtml);
        $this->assertStringContainsString('tabular', $rupiahHtml);
    }

    public function test_halaman_login_sesuai_design_md_dan_bebas_tombol_demo(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200)
            ->assertSee('Masuk ke AGLIN POS')
            ->assertSee('viewBox="145 115 210 210"', false)
            ->assertSee('h-14 w-14', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('demo-btn-grid', false)
            ->assertDontSee('login-divider', false);
    }

    public function test_layout_shell_dan_halaman_user_crud_aman_terhadap_xss_serta_tanpa_hapus(): void
    {
        $owner = User::factory()->owner()->create([
            'nama_lengkap' => 'Hendra Pratama',
        ]);

        User::factory()->kasir()->create([
            'nama_lengkap' => "O'Connor <script>alert(1)</script>",
            'username' => 'kasir_xss',
        ]);

        $this->actingAs($owner);

        // Index dengan flash toast
        $indexResponse = $this->withSession(['success' => 'Data pengguna diperbarui.'])
            ->get(route('owner.users.index'));

        $indexResponse->assertStatus(200)
            ->assertSee('app-shell', false)
            ->assertSee('nav-rail', false)
            ->assertSee('topbar-user-capsule', false)
            ->assertSee('workspace-card', false)
            ->assertSee('toast-stack', false)
            ->assertSee('Data pengguna diperbarui.')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('value="DELETE"', false);

        // Create form
        $this->get(route('owner.users.create'))
            ->assertStatus(200)
            ->assertSee('Tambah Pengguna Baru')
            ->assertSee('name="password"', false);

        // Edit form untuk akun sendiri menampilkan guard note
        $this->get(route('owner.users.edit', $owner))
            ->assertStatus(200)
            ->assertSee('Ubah Data Pengguna')
            ->assertSee('Anda sedang menyunting akun Anda sendiri.');
    }
}
