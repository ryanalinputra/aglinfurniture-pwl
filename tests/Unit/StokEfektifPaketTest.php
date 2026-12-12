<?php

namespace Tests\Unit;

use App\Enums\TipeItem;
use App\Models\Barang;
use App\Models\DetailPaket;
use App\Models\PaketBundling;
use App\Services\Inventori\StokLockService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Tests\TestCase;

class StokEfektifPaketTest extends TestCase
{
    public function test_ac_2_4_stok_efektif_paket_mengikuti_komponen_paling_terbatas(): void
    {
        $barangA = new Barang(['nama_barang' => 'Kursi Jati']);
        $barangA->id_barang = 1;
        $barangA->stok = 7;

        $barangB = new Barang(['nama_barang' => 'Meja Jati']);
        $barangB->id_barang = 2;
        $barangB->stok = 5;

        $detailA = new DetailPaket(['id_barang' => 1, 'jumlah_item' => 2]);
        $detailA->setRelation('barang', $barangA);

        $detailB = new DetailPaket(['id_barang' => 2, 'jumlah_item' => 1]);
        $detailB->setRelation('barang', $barangB);

        $paket = new PaketBundling(['nama_paket' => 'Paket Makan Minimalis']);
        $paket->setRelation('detailPaket', new EloquentCollection([$detailA, $detailB]));

        $this->assertSame(3, $paket->stokEfektif());
    }

    public function test_stok_efektif_paket_nol_bila_komponen_kosong_atau_stok_kurang(): void
    {
        $paketKosong = new PaketBundling(['nama_paket' => 'Paket Kosong']);
        $paketKosong->setRelation('detailPaket', new EloquentCollection);
        $this->assertSame(0, $paketKosong->stokEfektif());

        $barangHabis = new Barang(['nama_barang' => 'Bantal Sofa']);
        $barangHabis->id_barang = 10;
        $barangHabis->stok = 1;

        $detail = new DetailPaket(['id_barang' => 10, 'jumlah_item' => 2]);
        $detail->setRelation('barang', $barangHabis);

        $paketKurang = new PaketBundling(['nama_paket' => 'Paket Bantal']);
        $paketKurang->setRelation('detailPaket', new EloquentCollection([$detail]));

        $this->assertSame(0, $paketKurang->stokEfektif());
    }

    public function test_agregasi_kebutuhan_menggabungkan_satuan_dan_beberapa_paket_secara_urut_id(): void
    {
        $paket1 = new PaketBundling(['nama_paket' => 'Paket Ruang Tamu', 'status_aktif' => true]);
        $paket1->id_paket = 1;
        $paket1->setRelation('detailPaket', new EloquentCollection([
            new DetailPaket(['id_barang' => 5, 'jumlah_item' => 2]),
            new DetailPaket(['id_barang' => 2, 'jumlah_item' => 1]),
        ]));

        $paket2 = new PaketBundling(['nama_paket' => 'Paket Hemat', 'status_aktif' => true]);
        $paket2->id_paket = 2;
        $paket2->setRelation('detailPaket', new EloquentCollection([
            new DetailPaket(['id_barang' => 5, 'jumlah_item' => 1]),
        ]));

        $service = new StokLockService;
        $kebutuhan = $service->agregasiKebutuhan(
            items: [
                ['tipe_item' => TipeItem::Satuan->value, 'id_barang' => 5, 'jumlah' => 1],
                ['tipe_item' => TipeItem::Paket->value, 'id_paket' => 1, 'jumlah' => 2],
                ['tipe_item' => TipeItem::Paket->value, 'id_paket' => 2, 'jumlah' => 3],
            ],
            paketMap: new EloquentCollection([$paket1, $paket2]),
        );

        // Kunci id_barang harus terurut menaik: 2 lalu 5
        $this->assertSame([2, 5], array_keys($kebutuhan));
        $this->assertSame(2, $kebutuhan[2]['kebutuhan']);
        $this->assertSame(['Paket Ruang Tamu'], $kebutuhan[2]['nama_paket']);

        // Barang 5: 1 (satuan) + 2*2 (paket1) + 3*1 (paket2) = 8
        $this->assertSame(8, $kebutuhan[5]['kebutuhan']);
        $this->assertSame(['Paket Ruang Tamu', 'Paket Hemat'], $kebutuhan[5]['nama_paket']);
    }
}
