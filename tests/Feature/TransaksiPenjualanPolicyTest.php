<?php

namespace Tests\Feature;

use App\Models\TransaksiPenjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class TransaksiPenjualanPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_hanya_kasir_yang_boleh_membuat_transaksi_penjualan(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();

        $this->assertTrue(Gate::forUser($kasir)->allows('create', TransaksiPenjualan::class));
        $this->assertFalse(Gate::forUser($owner)->allows('create', TransaksiPenjualan::class));
    }

    public function test_owner_dan_kasir_boleh_melihat_seluruh_riwayat_transaksi(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiPenjualan::factory()->create();

        $this->assertTrue(Gate::forUser($owner)->allows('viewAny', TransaksiPenjualan::class));
        $this->assertTrue(Gate::forUser($kasir)->allows('viewAny', TransaksiPenjualan::class));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $transaksi));
        $this->assertTrue(Gate::forUser($kasir)->allows('view', $transaksi));
    }

    public function test_update_dan_delete_bebas_pada_faktur_selalu_ditolak(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiPenjualan::factory()->create();

        foreach ([$owner, $kasir] as $user) {
            $this->assertFalse(Gate::forUser($user)->allows('update', $transaksi));
            $this->assertFalse(Gate::forUser($user)->allows('delete', $transaksi));
        }
    }

    public function test_kasir_boleh_mengubah_status_barang_dan_melunasi_dp_pada_faktur_selesai(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksiDp = TransaksiPenjualan::factory()->dp()->create();
        $transaksiLunas = TransaksiPenjualan::factory()->create();

        $this->assertTrue(Gate::forUser($kasir)->allows('updateStatusBarang', $transaksiDp));
        $this->assertTrue(Gate::forUser($kasir)->allows('lunasi', $transaksiDp));

        $this->assertTrue(Gate::forUser($kasir)->allows('updateStatusBarang', $transaksiLunas));
        $this->assertFalse(Gate::forUser($kasir)->allows('lunasi', $transaksiLunas));
    }

    public function test_owner_tidak_boleh_mengubah_status_barang_atau_melunasi_dp(): void
    {
        $owner = User::factory()->owner()->create();
        $transaksiDp = TransaksiPenjualan::factory()->dp()->create();

        $this->assertFalse(Gate::forUser($owner)->allows('updateStatusBarang', $transaksiDp));
        $this->assertFalse(Gate::forUser($owner)->allows('lunasi', $transaksiDp));
    }

    public function test_hanya_owner_yang_boleh_membatalkan_faktur_selesai(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiPenjualan::factory()->create();

        $this->assertTrue(Gate::forUser($owner)->allows('batalkan', $transaksi));
        $this->assertFalse(Gate::forUser($kasir)->allows('batalkan', $transaksi));
    }

    public function test_faktur_dibatalkan_menolak_seluruh_aksi_domain(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiPenjualan::factory()->dibatalkan()->create();

        $this->assertFalse(Gate::forUser($kasir)->allows('updateStatusBarang', $transaksi));
        $this->assertFalse(Gate::forUser($kasir)->allows('lunasi', $transaksi));
        $this->assertFalse(Gate::forUser($owner)->allows('batalkan', $transaksi));
    }
}
