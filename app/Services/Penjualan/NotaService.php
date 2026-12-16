<?php

namespace App\Services\Penjualan;

use App\Models\TransaksiPenjualan;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;

class NotaService
{
    public function buatPdf(TransaksiPenjualan $transaksi): DomPdfInstance
    {
        $transaksi->load([
            'user:id_user,nama_lengkap',
            'pelanggan',
            'detailPenjualan.barang.kategori',
            'detailPenjualan.paket',
        ]);

        $logoMarkPath = public_path('images/logo-mark.svg');
        $logoFallbackPath = public_path('images/logo.svg');
        $logoPath = is_file($logoMarkPath) ? $logoMarkPath : $logoFallbackPath;
        $logoDataUri = is_file($logoPath)
            ? 'data:image/svg+xml;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        return Pdf::loadView('nota.faktur', [
            'transaksi' => $transaksi,
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a5', 'portrait');
    }
}
