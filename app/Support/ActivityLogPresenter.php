<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ActivityLog;

/**
 * Mengubah payload JSON activity_logs menjadi teks bahasa Indonesia yang ramah pengguna non-IT (DECISIONS.md D-03).
 */
final class ActivityLogPresenter
{
    /**
     * @var array<string, string>
     */
    private const MODUL_LABELS = [
        'auth' => 'Autentikasi',
        'penjualan' => 'Penjualan & Kasir',
        'inventori' => 'Inventori & Hutang',
        'master' => 'Master Data',
        'user' => 'Manajemen Pengguna',
        'pelanggan' => 'Pelanggan',
        'laporan' => 'Laporan & Ekspor',
    ];

    /**
     * @var array<string, string>
     */
    private const AKSI_LABELS = [
        'LOGIN' => 'Masuk Sistem',
        'LOGIN_GAGAL' => 'Gagal Masuk',
        'LOGOUT' => 'Keluar Sistem',
        'TRANSAKSI_BUAT' => 'Transaksi Penjualan Baru',
        'PELUNASAN_DP' => 'Pelunasan DP Pelanggan',
        'STATUS_BARANG_UBAH' => 'Ubah Status Barang',
        'TRANSAKSI_BATAL' => 'Pembatalan Transaksi',
        'BARANG_MASUK' => 'Barang Masuk (Restok)',
        'BARANG_KELUAR' => 'Barang Keluar Non-Jual',
        'PELUNASAN_HUTANG' => 'Pelunasan Hutang Supplier',
        'BARANG_BUAT' => 'Tambah Barang',
        'BARANG_UBAH' => 'Ubah Data Barang',
        'BARANG_HARGA_UBAH' => 'Ubah Harga Barang',
        'PAKET_UBAH' => 'Perubahan Paket Bundling',
        'KATEGORI_UBAH' => 'Perubahan Kategori',
        'SUPPLIER_UBAH' => 'Perubahan Data Supplier',
        'PELANGGAN_UBAH' => 'Perubahan Data Pelanggan',
        'USER_BUAT' => 'Tambah Pengguna',
        'USER_UBAH' => 'Ubah Data Pengguna',
        'USER_AKTIF' => 'Aktifkan Pengguna',
        'USER_NONAKTIF' => 'Nonaktifkan Pengguna',
        'USER_PASSWORD_RESET' => 'Reset Kata Sandi',
        'PELANGGAN_QUICK_ADD' => 'Tambah Pelanggan Cepat',
        'LAPORAN_EKSPOR' => 'Ekspor Laporan',
    ];

    private function __construct() {}

    /**
     * @return array<string, string>
     */
    public static function modulOptions(): array
    {
        return self::MODUL_LABELS;
    }

    /**
     * @return array<string, string>
     */
    public static function aksiOptions(): array
    {
        return self::AKSI_LABELS;
    }

    public static function labelModul(string $modul): string
    {
        return self::MODUL_LABELS[$modul] ?? ucfirst(str_replace('_', ' ', $modul));
    }

    public static function labelAksi(string $aksi): string
    {
        return self::AKSI_LABELS[$aksi] ?? ucwords(strtolower(str_replace('_', ' ', $aksi)));
    }

    public static function badgeVariantForAksi(string $aksi): string
    {
        return match ($aksi) {
            'LOGIN', 'TRANSAKSI_BUAT', 'PELUNASAN_DP', 'BARANG_MASUK', 'PELUNASAN_HUTANG', 'USER_AKTIF', 'BARANG_BUAT', 'USER_BUAT', 'PELANGGAN_QUICK_ADD' => 'success',
            'LOGIN_GAGAL', 'TRANSAKSI_BATAL', 'BARANG_KELUAR', 'USER_NONAKTIF' => 'danger',
            'BARANG_HARGA_UBAH', 'USER_PASSWORD_RESET' => 'warning',
            'STATUS_BARANG_UBAH', 'LAPORAN_EKSPOR' => 'info',
            default => 'neutral',
        };
    }

    /**
     * Mengubah deskripsi JSON terstruktur menjadi kalimat bahasa Indonesia yang bersih tanpa raw JSON.
     */
    public static function ringkasan(ActivityLog $log): string
    {
        $data = is_array($log->deskripsi) ? $log->deskripsi : [];

        return match ($log->aksi) {
            'LOGIN' => self::formatLogin($data),
            'LOGIN_GAGAL' => self::formatLoginGagal($data, $log->referensi_id),
            'LOGOUT' => self::formatLogout($data),
            'TRANSAKSI_BUAT' => self::formatTransaksiBuat($data),
            'PELUNASAN_DP' => self::formatPelunasanDp($data),
            'STATUS_BARANG_UBAH' => self::formatStatusBarangUbah($data),
            'TRANSAKSI_BATAL' => self::formatTransaksiBatal($data),
            'BARANG_MASUK' => self::formatBarangMasuk($data),
            'PELUNASAN_HUTANG' => self::formatPelunasanHutang($data),
            'BARANG_KELUAR' => self::formatBarangKeluar($data),
            'BARANG_BUAT' => self::formatBarangBuat($data),
            'BARANG_UBAH' => self::formatBarangUbah($data),
            'BARANG_HARGA_UBAH' => self::formatBarangHargaUbah($data),
            'PAKET_UBAH' => self::formatPaketUbah($data),
            'KATEGORI_UBAH' => self::formatKategoriUbah($data),
            'SUPPLIER_UBAH' => self::formatSupplierUbah($data),
            'PELANGGAN_UBAH' => self::formatPelangganUbah($data),
            'USER_BUAT' => self::formatUserBuat($data),
            'USER_UBAH' => self::formatUserUbah($data),
            'USER_AKTIF' => self::formatUserStatus($data, true),
            'USER_NONAKTIF' => self::formatUserStatus($data, false),
            'USER_PASSWORD_RESET' => self::formatUserResetPassword($data),
            'PELANGGAN_QUICK_ADD' => self::formatPelangganQuickAdd($data),
            'LAPORAN_EKSPOR' => self::formatLaporanEkspor($data),
            default => self::formatFallback($data),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatLogin(array $data): string
    {
        $nama = self::str($data, 'nama_lengkap');
        $username = self::str($data, 'username', 'pengguna');
        $role = self::str($data, 'role');

        $identitas = $nama !== '' ? "{$nama} ({$username})" : $username;

        return $role !== ''
            ? "Masuk ke sistem sebagai {$role}: {$identitas}."
            : "Masuk ke sistem: {$identitas}.";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatLoginGagal(array $data, ?string $referensiId): string
    {
        $username = self::str($data, 'username', $referensiId ?? 'tidak diisi');
        $alasan = match (self::str($data, 'alasan')) {
            'akun_tidak_ditemukan' => 'username tidak terdaftar',
            'akun_nonaktif' => 'akun sedang dinonaktifkan',
            'password_salah' => 'kata sandi tidak sesuai',
            default => 'kredensial tidak valid',
        };

        return "Percobaan masuk gagal untuk username \"{$username}\" karena {$alasan}.";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatLogout(array $data): string
    {
        $username = self::str($data, 'username', 'pengguna');
        $role = self::str($data, 'role');

        return $role !== ''
            ? "Keluar dari sesi aplikasi ({$username} · {$role})."
            : "Keluar dari sesi aplikasi ({$username}).";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatTransaksiBuat(array $data): string
    {
        $jenis = self::str($data, 'jenis_pembayaran', 'Lunas');
        $nominalDibayarRaw = $data['nominal_dibayar'] ?? null;

        if (
            $jenis === 'DP'
            && $nominalDibayarRaw !== null
            && self::isPlainNumeric($nominalDibayarRaw)
            && Money::isZero(QueryFilter::normalizeDecimalString($nominalDibayarRaw))
        ) {
            $jenis = 'Bayar Nanti';
        }

        $status = self::str($data, 'status_pembayaran', 'Lunas');
        $totalAkhir = self::rupiah($data['total_akhir'] ?? '0');
        $sisaPiutangRaw = $data['sisa_piutang'] ?? '0';
        $jumlahBaris = (int) ($data['jumlah_baris'] ?? 0);
        $adaBonus = (bool) ($data['ada_bonus'] ?? false);

        $kalimat = "Mencatat transaksi {$jenis} ({$status}) senilai {$totalAkhir}";

        if ($jumlahBaris > 0) {
            $kalimat .= " untuk {$jumlahBaris} baris item";
        }

        if ($adaBonus) {
            $kalimat .= ' termasuk item bonus';
        }

        if (self::isPlainNumeric($sisaPiutangRaw) && Money::isPositive(QueryFilter::normalizeDecimalString($sisaPiutangRaw))) {
            $kalimat .= ', sisa piutang '.self::rupiah($sisaPiutangRaw);
        }

        return $kalimat.'.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatPelunasanDp(array $data): string
    {
        $bayar = self::rupiah($data['nominal_bayar'] ?? '0');
        $sebelum = self::rupiah($data['sisa_piutang_sebelum'] ?? '0');
        $sesudah = self::rupiah($data['sisa_piutang_sesudah'] ?? '0');
        $status = self::str($data, 'status_pembayaran', 'Belum Lunas');

        return "Menerima pelunasan DP sebesar {$bayar}; sisa piutang berubah dari {$sebelum} menjadi {$sesudah} ({$status}).";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatStatusBarangUbah(array $data): string
    {
        $lama = self::str($data, 'status_lama', '-');
        $baru = self::str($data, 'status_baru', '-');

        return "Mengubah status barang transaksi dari \"{$lama}\" menjadi \"{$baru}\".";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatTransaksiBatal(array $data): string
    {
        $total = self::rupiah($data['total_akhir'] ?? '0');
        $alasan = self::str($data, 'alasan', '-');
        $sisaDinolkan = $data['sisa_piutang_dinolkan'] ?? '0';

        $kalimat = "Membatalkan faktur senilai {$total} dengan alasan: \"{$alasan}\"";

        if (self::isPlainNumeric($sisaDinolkan) && Money::isPositive(QueryFilter::normalizeDecimalString($sisaDinolkan))) {
            $kalimat .= ' (sisa piutang '.self::rupiah($sisaDinolkan).' dinolkan)';
        }

        return $kalimat.'.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatBarangMasuk(array $data): string
    {
        $metode = self::str($data, 'metode_bayar', 'Cash');
        $status = self::str($data, 'status_bayar', 'Lunas');
        $total = self::rupiah($data['total_beli'] ?? '0');
        $sisaHutang = $data['sisa_hutang'] ?? '0';
        $jumlahItem = (int) ($data['jumlah_item'] ?? 0);

        $kalimat = "Mencatat barang masuk ({$metode} · {$status})";
        if ($jumlahItem > 0) {
            $kalimat .= " sebanyak {$jumlahItem} jenis barang";
        }
        $kalimat .= " dengan total pembelian {$total}";

        if (self::isPlainNumeric($sisaHutang) && Money::isPositive(QueryFilter::normalizeDecimalString($sisaHutang))) {
            $kalimat .= ' dan sisa hutang '.self::rupiah($sisaHutang);
        }

        return $kalimat.'.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatPelunasanHutang(array $data): string
    {
        $bayar = self::rupiah($data['nominal_bayar'] ?? '0');
        $lama = self::rupiah($data['sisa_hutang_lama'] ?? '0');
        $baru = self::rupiah($data['sisa_hutang_baru'] ?? '0');
        $status = self::str($data, 'status_bayar', 'Belum Lunas');
        $keterangan = self::str($data, 'keterangan');

        $kalimat = "Membayar hutang supplier sebesar {$bayar}; sisa hutang turun dari {$lama} menjadi {$baru} ({$status})";
        if ($keterangan !== '') {
            $kalimat .= " ({$keterangan})";
        }

        return $kalimat.'.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatBarangKeluar(array $data): string
    {
        $nama = self::str($data, 'nama_barang', 'barang');
        $jumlah = (int) ($data['jumlah_keluar'] ?? 0);
        $alasan = self::str($data, 'alasan_keluar', 'Lainnya');
        $stokLama = (int) ($data['stok_lama'] ?? 0);
        $stokBaru = (int) ($data['stok_baru'] ?? 0);
        $keterangan = self::str($data, 'keterangan');

        $kalimat = "Mengeluarkan {$jumlah} unit \"{$nama}\" dengan alasan {$alasan} (stok {$stokLama} menjadi {$stokBaru})";
        if ($keterangan !== '') {
            $kalimat .= ": {$keterangan}";
        }

        return $kalimat.'.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatBarangBuat(array $data): string
    {
        $nama = self::str($data, 'nama_barang', 'Barang');
        $tipe = self::str($data, 'tipe_barang');
        $hargaJual = self::rupiah($data['harga_jual'] ?? '0');
        $stokAwal = (int) ($data['stok_awal'] ?? 0);

        $label = $tipe !== '' ? "{$nama} ({$tipe})" : $nama;

        return "Menambahkan barang baru \"{$label}\" dengan harga jual {$hargaJual} dan stok awal {$stokAwal} unit.";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatBarangUbah(array $data): string
    {
        $nama = self::str($data, 'nama_barang', 'Barang');
        $tipe = self::str($data, 'tipe_barang');
        $operasi = self::str($data, 'operasi');

        if ($operasi === 'hapus') {
            return "Menghapus data barang \"{$nama}\".";
        }

        $label = $tipe !== '' ? "{$nama} ({$tipe})" : $nama;

        return "Memperbarui data barang \"{$label}\".";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatBarangHargaUbah(array $data): string
    {
        $nama = self::str($data, 'nama_barang', 'Barang');
        $modalLama = self::rupiah($data['harga_modal_lama'] ?? '0');
        $modalBaru = self::rupiah($data['harga_modal_baru'] ?? '0');
        $jualLama = self::rupiah($data['harga_jual_lama'] ?? '0');
        $jualBaru = self::rupiah($data['harga_jual_baru'] ?? '0');

        return "Mengubah harga \"{$nama}\": modal dari {$modalLama} menjadi {$modalBaru}, harga jual dari {$jualLama} menjadi {$jualBaru}.";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatPaketUbah(array $data): string
    {
        $nama = self::str($data, 'nama_paket', 'Paket');
        $operasi = self::str($data, 'operasi', 'ubah');

        return match ($operasi) {
            'buat' => "Membuat paket bundling baru \"{$nama}\" seharga ".self::rupiah($data['harga_paket'] ?? '0').'.',
            'aktifkan' => "Mengaktifkan kembali paket bundling \"{$nama}\".",
            'nonaktifkan' => "Menonaktifkan paket bundling \"{$nama}\".",
            'hapus' => "Menghapus paket bundling \"{$nama}\".",
            default => "Memperbarui paket bundling \"{$nama}\".",
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatKategoriUbah(array $data): string
    {
        $nama = self::str($data, 'nama_kategori', 'Kategori');
        $operasi = self::str($data, 'operasi', 'ubah');

        return match ($operasi) {
            'buat' => "Menambahkan kategori baru \"{$nama}\".",
            'hapus' => "Menghapus kategori \"{$nama}\".",
            default => "Memperbarui kategori \"{$nama}\".",
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatUserBuat(array $data): string
    {
        $nama = self::str($data, 'nama_lengkap');
        $username = self::str($data, 'username', 'pengguna');
        $role = self::str($data, 'role', 'Staf');

        $identitas = $nama !== '' ? "{$nama} ({$username})" : $username;

        return "Membuat akun pengguna baru {$identitas} dengan peran {$role}.";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatSupplierUbah(array $data): string
    {
        $nama = self::str($data, 'nama_supplier', 'Supplier');
        $operasi = self::str($data, 'operasi', 'ubah');

        return match ($operasi) {
            'buat' => "Menambahkan supplier baru \"{$nama}\".",
            'hapus' => "Menghapus data supplier \"{$nama}\".",
            default => "Memperbarui data supplier \"{$nama}\".",
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatPelangganUbah(array $data): string
    {
        $nama = self::str($data, 'nama_pelanggan', 'Pelanggan');
        $operasi = self::str($data, 'operasi', 'ubah');

        return match ($operasi) {
            'buat' => "Menambahkan pelanggan baru \"{$nama}\".",
            'hapus' => "Menghapus data pelanggan \"{$nama}\".",
            default => "Memperbarui data pelanggan \"{$nama}\".",
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatUserUbah(array $data): string
    {
        $username = self::str($data, 'username', 'pengguna');
        $sebelum = is_array($data['sebelum'] ?? null) ? $data['sebelum'] : [];
        $sesudah = is_array($data['sesudah'] ?? null) ? $data['sesudah'] : [];

        $detail = [];
        if (isset($sebelum['role'], $sesudah['role']) && $sebelum['role'] !== $sesudah['role']) {
            $detail[] = "peran {$sebelum['role']} → {$sesudah['role']}";
        }

        if (isset($sebelum['status_aktif'], $sesudah['status_aktif']) && (bool) $sebelum['status_aktif'] !== (bool) $sesudah['status_aktif']) {
            $detail[] = (bool) $sesudah['status_aktif'] ? 'diaktifkan' : 'dinonaktifkan';
        }

        if ($detail !== []) {
            return "Memperbarui pengguna ({$username}): ".implode(', ', $detail).'.';
        }

        return "Memperbarui profil atau hak akses pengguna ({$username}).";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatUserStatus(array $data, bool $aktif): string
    {
        $nama = self::str($data, 'nama_lengkap');
        $username = self::str($data, 'username', 'pengguna');
        $identitas = $nama !== '' ? "{$nama} ({$username})" : $username;

        return $aktif
            ? "Mengaktifkan akun pengguna {$identitas}."
            : "Menonaktifkan akun pengguna {$identitas}.";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatUserResetPassword(array $data): string
    {
        $nama = self::str($data, 'nama_lengkap');
        $username = self::str($data, 'username', 'pengguna');
        $identitas = $nama !== '' ? "{$nama} ({$username})" : $username;

        return "Mengatur ulang kata sandi untuk akun {$identitas}.";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatPelangganQuickAdd(array $data): string
    {
        $nama = self::str($data, 'nama_pelanggan', 'Pelanggan');
        $noHp = self::str($data, 'no_hp');

        return $noHp !== ''
            ? "Menambahkan pelanggan baru dari kasir: {$nama} ({$noHp})."
            : "Menambahkan pelanggan baru dari kasir: {$nama}.";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatLaporanEkspor(array $data): string
    {
        $jenis = self::str($data, 'jenis', 'penjualan');
        $format = strtoupper(self::str($data, 'format', 'PDF'));
        $dari = self::str($data, 'dari');
        $sampai = self::str($data, 'sampai');

        $kalimat = "Mengekspor laporan {$jenis} dalam format {$format}";
        if ($dari !== '' && $sampai !== '') {
            $kalimat .= " untuk periode {$dari} s.d. {$sampai}";
        }

        return $kalimat.'.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatFallback(array $data): string
    {
        if ($data === []) {
            return 'Aktivitas tercatat pada sistem.';
        }

        $bagian = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                continue;
            }

            $label = ucfirst(str_replace('_', ' ', (string) $key));
            $nilai = is_bool($value) ? ($value ? 'Ya' : 'Tidak') : (string) $value;
            $bagian[] = "{$label}: {$nilai}";
        }

        return $bagian !== [] ? implode('; ', $bagian).'.' : 'Aktivitas tercatat pada sistem.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function str(array $data, string $key, string $default = ''): string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value) && ! is_numeric($value)) {
            return $default;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : $default;
    }

    private static function isPlainNumeric(mixed $value): bool
    {
        if (! is_int($value) && ! is_float($value) && ! is_string($value)) {
            return false;
        }

        $normalized = QueryFilter::normalizeDecimalString($value);

        return $normalized !== '' && preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/', $normalized) === 1;
    }

    private static function rupiah(mixed $amount): string
    {
        if (! self::isPlainNumeric($amount)) {
            return 'Rp 0';
        }

        return Money::formatRupiah(QueryFilter::normalizeDecimalString($amount));
    }
}
