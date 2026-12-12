<?php

namespace App\Services\Penjualan;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Exceptions\PembayaranTidakValidException;
use InvalidArgumentException;

/**
 * Perhitungan murni transaksi penjualan (PRD A.4.2–A.4.6).
 *
 * Service ini tidak menyentuh database, request, maupun session sehingga mudah
 * diuji. PenjualanService bertugas mengambil harga normal/modal dari database
 * lalu menyerahkan baris tervalidasi ke sini.
 *
 * Catatan integrasi: sampai App\Support\Money (milik Alvis) tersedia di branch
 * dev, helper privat di bawah memakai bcmath dengan pembulatan ROUND_HALF_UP
 * 2 desimal. Begitu Money masuk, pemanggilan helper ini cukup didelegasikan ke
 * App\Support\Money tanpa mengubah kontrak publik service.
 */
class PerhitunganTransaksiService
{
    private const SKALA_UANG = 2;

    /**
     * Menghitung total awal, diskon nego, total akhir, total modal, dan laba kotor.
     *
     * Setiap item minimal berisi kunci:
     * jumlah (int >= 1), harga_normal (string), harga_deal (string, boleh
     * dihilangkan untuk bonus), harga_modal_satuan (string), is_bonus (bool).
     * Harga normal dan modal wajib berasal dari database (BR-07), bukan klien.
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function hitung(array $items): HasilHitung
    {
        if ($items === []) {
            throw new InvalidArgumentException('Transaksi harus memuat minimal satu item.');
        }

        $baris = [];
        $totalHargaAwal = '0.00';
        $totalAkhir = '0.00';
        $totalModal = '0.00';
        $adaBonus = false;

        foreach (array_values($items) as $index => $item) {
            if (! is_array($item)) {
                throw new InvalidArgumentException(
                    'Format item baris ke-'.($index + 1).' tidak valid.'
                );
            }

            $barisKe = $index + 1;
            $jumlah = filter_var($item['jumlah'] ?? null, FILTER_VALIDATE_INT);

            if ($jumlah === false || $jumlah < 1) {
                throw new InvalidArgumentException(
                    "Jumlah item baris ke-{$barisKe} harus bilangan bulat minimal 1."
                );
            }

            $isBonus = (bool) ($item['is_bonus'] ?? false);
            $hargaNormal = $this->normalisasiUang(
                $item['harga_normal'] ?? null,
                "harga normal baris ke-{$barisKe}"
            );
            $hargaModalSatuan = $this->normalisasiUang(
                $item['harga_modal_satuan'] ?? null,
                "harga modal baris ke-{$barisKe}"
            );
            $hargaDeal = $this->tentukanHargaDeal($item, $barisKe, $isBonus);

            if (bccomp($hargaDeal, $hargaNormal, self::SKALA_UANG) === 1) {
                throw new InvalidArgumentException(
                    "Harga deal baris ke-{$barisKe} (Rp {$hargaDeal}) "
                    ."tidak boleh melebihi harga normal (Rp {$hargaNormal})."
                );
            }

            $subtotal = $this->kali($jumlah, $hargaDeal);
            $diskon = $isBonus
                ? '0.00'
                : $this->kali(
                    $jumlah,
                    bcsub($hargaNormal, $hargaDeal, self::SKALA_UANG)
                );
            $totalModalBaris = $this->kali($jumlah, $hargaModalSatuan);
            $hargaAwalBaris = $isBonus ? '0.00' : $this->kali($jumlah, $hargaNormal);

            $totalHargaAwal = $this->tambah($totalHargaAwal, $hargaAwalBaris);
            $totalAkhir = $this->tambah($totalAkhir, $subtotal);
            $totalModal = $this->tambah($totalModal, $totalModalBaris);
            $adaBonus = $adaBonus || $isBonus;

            $baris[] = new BarisHitung(
                barisKe: $barisKe,
                jumlah: $jumlah,
                hargaNormal: $hargaNormal,
                hargaDeal: $hargaDeal,
                hargaModalSatuan: $hargaModalSatuan,
                subtotal: $subtotal,
                diskon: $diskon,
                totalModal: $totalModalBaris,
                isBonus: $isBonus,
            );
        }

        $totalDiskonNego = bcsub($totalHargaAwal, $totalAkhir, self::SKALA_UANG);
        $labaKotor = bcsub($totalAkhir, $totalModal, self::SKALA_UANG);

        return new HasilHitung(
            baris: $baris,
            totalHargaAwal: $totalHargaAwal,
            totalDiskonNego: $totalDiskonNego,
            totalAkhir: $totalAkhir,
            totalModal: $totalModal,
            labaKotor: $labaKotor,
            adaBonus: $adaBonus,
        );
    }

    /**
     * Menetapkan nominal dibayar, sisa piutang, dan status pembayaran (A.4.6).
     *
     * - Lunas: nominal dipaksa sama dengan total akhir dan sisa piutang 0.
     * - DP: wajib pelanggan dan 0 < nominal < total akhir.
     * - Total akhir 0 (seluruhnya bonus): otomatis Lunas dengan nominal 0.
     */
    public function tentukanPembayaran(
        JenisPembayaran|string $jenisPembayaran,
        string|int|null $nominalDibayar,
        string|int $totalAkhir,
        ?int $idPelanggan,
    ): HasilPembayaran {
        $total = $this->normalisasiUang($totalAkhir, 'total akhir');

        $jenis = $jenisPembayaran instanceof JenisPembayaran
            ? $jenisPembayaran
            : JenisPembayaran::tryFrom(trim((string) $jenisPembayaran));

        if ($jenis === null) {
            throw PembayaranTidakValidException::jenisTidakDikenal(
                is_string($jenisPembayaran) ? $jenisPembayaran : ''
            );
        }

        if (bccomp($total, '0', self::SKALA_UANG) === 0) {
            return new HasilPembayaran(
                jenisPembayaran: JenisPembayaran::Lunas,
                nominalDibayar: '0.00',
                sisaPiutang: '0.00',
                statusPembayaran: StatusPembayaran::Lunas,
            );
        }

        if ($jenis === JenisPembayaran::Lunas) {
            return new HasilPembayaran(
                jenisPembayaran: JenisPembayaran::Lunas,
                nominalDibayar: $total,
                sisaPiutang: '0.00',
                statusPembayaran: StatusPembayaran::Lunas,
            );
        }

        if ($idPelanggan === null || $idPelanggan <= 0) {
            throw PembayaranTidakValidException::dpTanpaPelanggan();
        }

        try {
            $nominal = $this->normalisasiUang($nominalDibayar, 'nominal DP');
        } catch (InvalidArgumentException) {
            throw PembayaranTidakValidException::nominalDpTidakValid('0.00', $total);
        }

        if (
            bccomp($nominal, '0', self::SKALA_UANG) <= 0
            || bccomp($nominal, $total, self::SKALA_UANG) >= 0
        ) {
            throw PembayaranTidakValidException::nominalDpTidakValid($nominal, $total);
        }

        return new HasilPembayaran(
            jenisPembayaran: JenisPembayaran::DP,
            nominalDibayar: $nominal,
            sisaPiutang: bcsub($total, $nominal, self::SKALA_UANG),
            statusPembayaran: StatusPembayaran::BelumLunas,
        );
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function tentukanHargaDeal(array $item, int $barisKe, bool $isBonus): string
    {
        if ($isBonus) {
            return '0.00';
        }

        $hargaDeal = $item['harga_deal'] ?? null;

        if ($hargaDeal === null || $hargaDeal === '') {
            throw new InvalidArgumentException(
                "Harga deal baris ke-{$barisKe} wajib diisi."
            );
        }

        return $this->normalisasiUang($hargaDeal, "harga deal baris ke-{$barisKe}");
    }

    /**
     * Normalisasi nilai uang dari database/input menjadi string 2 desimal.
     */
    private function normalisasiUang(mixed $nilai, string $label): string
    {
        if ($nilai === null || $nilai === '') {
            throw new InvalidArgumentException("Nilai {$label} wajib diisi.");
        }

        $teks = trim((string) $nilai);

        if (! preg_match('/^-?\d+(\.\d+)?$/', $teks)) {
            throw new InvalidArgumentException("Nilai {$label} tidak valid: '{$teks}'.");
        }

        if (bccomp($teks, '0', self::SKALA_UANG + 6) < 0) {
            throw new InvalidArgumentException("Nilai {$label} tidak boleh negatif.");
        }

        return $this->bulatkan($teks);
    }

    private function kali(int $jumlah, string $harga): string
    {
        return $this->bulatkan(bcmul((string) $jumlah, $harga, self::SKALA_UANG + 6));
    }

    private function tambah(string $kiri, string $kanan): string
    {
        return $this->bulatkan(bcadd($kiri, $kanan, self::SKALA_UANG + 6));
    }

    /**
     * Pembulatan ROUND_HALF_UP (menjauhi nol) pada 2 desimal.
     */
    private function bulatkan(string $nilai): string
    {
        $setengah = '0.'.str_repeat('0', self::SKALA_UANG).'5';

        if (bccomp($nilai, '0', self::SKALA_UANG + 6) >= 0) {
            return bcadd($nilai, $setengah, self::SKALA_UANG);
        }

        return bcsub($nilai, $setengah, self::SKALA_UANG);
    }
}
