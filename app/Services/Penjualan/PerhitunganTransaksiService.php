<?php

namespace App\Services\Penjualan;

use App\Enums\JenisPembayaran;
use App\Enums\StatusPembayaran;
use App\Exceptions\PembayaranTidakValidException;
use App\Support\Money;
use App\Support\QueryFilter;
use InvalidArgumentException;

/**
 * Perhitungan murni transaksi penjualan (PRD A.4.2–A.4.6).
 *
 * Service ini tidak menyentuh database, request, maupun session sehingga mudah
 * diuji. PenjualanService bertugas mengambil harga normal/modal dari database
 * lalu menyerahkan baris tervalidasi ke sini.
 *
 * Seluruh aritmetika uang memakai App\Support\Money (bcmath, ROUND_HALF_UP
 * 2 desimal) sehingga tidak ada float yang terlibat.
 */
class PerhitunganTransaksiService
{
    /**
     * Menghitung total awal, diskon nego, total akhir, total modal, dan laba kotor.
     *
     * Setiap item minimal berisi kunci:
     * jumlah (int >= 1), harga_normal (string), harga_deal (string, boleh
     * dihilangkan untuk bonus), harga_modal_satuan (string), is_bonus (bool).
     * Harga normal dan modal wajib berasal dari database (BR-07), bukan klien.
     *
     * Untuk baris Paket, harga_normal = paket_bundling.harga_paket dan
     * harga_modal_satuan = total modal satu paket (A.4.3).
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

            if (Money::compare($hargaDeal, $hargaNormal) > 0) {
                throw new InvalidArgumentException(
                    "Harga deal baris ke-{$barisKe} (Rp {$hargaDeal}) "
                    ."tidak boleh melebihi harga normal (Rp {$hargaNormal})."
                );
            }

            if (! $isBonus && Money::isZero($hargaDeal)) {
                throw new InvalidArgumentException(
                    "Harga deal baris ke-{$barisKe} bernilai Rp 0 sehingga harus ditandai sebagai item bonus."
                );
            }

            $subtotal = Money::mul($jumlah, $hargaDeal);
            $diskon = $isBonus
                ? '0.00'
                : Money::mul($jumlah, Money::sub($hargaNormal, $hargaDeal));
            $totalModalBaris = Money::mul($jumlah, $hargaModalSatuan);
            $hargaAwalBaris = $isBonus ? '0.00' : Money::mul($jumlah, $hargaNormal);

            $totalHargaAwal = Money::add($totalHargaAwal, $hargaAwalBaris);
            $totalAkhir = Money::add($totalAkhir, $subtotal);
            $totalModal = Money::add($totalModal, $totalModalBaris);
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

        $totalDiskonNego = Money::sub($totalHargaAwal, $totalAkhir);
        $labaKotor = Money::sub($totalAkhir, $totalModal);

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
     * - DP / Bayar Nanti: wajib pelanggan dan 0 <= nominal < total akhir.
     * - Total akhir 0 (seluruhnya bonus): otomatis Lunas dengan nominal 0.
     */
    public function tentukanPembayaran(
        JenisPembayaran|string $jenisPembayaran,
        string|int|float|null $nominalDibayar,
        string|int|float $totalAkhir,
        ?int $idPelanggan,
    ): HasilPembayaran {
        $total = $this->normalisasiUang(
            is_float($totalAkhir) ? QueryFilter::normalizeDecimalString($totalAkhir) : $totalAkhir,
            'total akhir'
        );

        $jenis = $jenisPembayaran instanceof JenisPembayaran
            ? $jenisPembayaran
            : JenisPembayaran::tryFrom(trim((string) $jenisPembayaran));

        if ($jenis === null) {
            throw PembayaranTidakValidException::jenisTidakDikenal(
                is_string($jenisPembayaran) ? $jenisPembayaran : ''
            );
        }

        if (Money::isZero($total)) {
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

        if ($nominalDibayar === null || $nominalDibayar === '') {
            $nominal = '0.00';
        } else {
            $nominalInput = is_float($nominalDibayar)
                ? QueryFilter::normalizeDecimalString($nominalDibayar)
                : trim((string) $nominalDibayar);

            try {
                $nominal = $this->normalisasiUang($nominalInput, 'nominal DP');
            } catch (InvalidArgumentException) {
                throw PembayaranTidakValidException::nominalDpTidakValid($nominalInput, $total);
            }
        }

        if (Money::compare($nominal, $total) >= 0) {
            throw PembayaranTidakValidException::nominalDpTidakValid($nominal, $total);
        }

        return new HasilPembayaran(
            jenisPembayaran: JenisPembayaran::DP,
            nominalDibayar: $nominal,
            sisaPiutang: Money::sub($total, $nominal),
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
     * Validasi format lalu normalisasi nilai uang menjadi string 2 desimal
     * ROUND_HALF_UP. Nilai negatif (di luar laba kotor) ditolak.
     */
    private function normalisasiUang(mixed $nilai, string $label): string
    {
        if ($nilai === null || $nilai === '') {
            throw new InvalidArgumentException("Nilai {$label} wajib diisi.");
        }

        $teks = trim((string) $nilai);

        if (preg_match('/^-?\d+(\.\d+)?$/', $teks) !== 1) {
            throw new InvalidArgumentException("Nilai {$label} tidak valid: '{$teks}'.");
        }

        if (Money::isNegative($teks)) {
            throw new InvalidArgumentException("Nilai {$label} tidak boleh negatif.");
        }

        return Money::normalize($teks);
    }
}
