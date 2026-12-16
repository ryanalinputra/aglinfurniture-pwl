@use('App\Support\Money')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $transaksi->no_faktur }}</title>
    <style>
        @page {
            size: A5 portrait;
            margin: 10mm 11mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9pt;
            line-height: 1.38;
            color: #141B24;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }
        .muted { color: #475569; }
        .navy { color: #1D3557; }
        .danger { color: #B41736; }
        .success { color: #14633E; }
        .header-table td {
            vertical-align: top;
        }
        .divider {
            border-top: 1.5px solid #1D3557;
            margin: 7px 0 8px 0;
        }
        .info-table td {
            padding: 2px 0;
            vertical-align: top;
            font-size: 8.5pt;
        }
        .items-table {
            margin-top: 8px;
        }
        .items-table th {
            background-color: #1D3557;
            color: #FFFFFF;
            font-size: 8pt;
            padding: 5px 6px;
            text-align: left;
            border: 1px solid #1D3557;
        }
        .items-table th.text-right {
            text-align: right;
        }
        .items-table td {
            padding: 5px 6px;
            border: 1px solid #E1E5E8;
            font-size: 8.5pt;
            vertical-align: top;
        }
        .items-table tr:nth-child(even) td {
            background-color: #F6F8FA;
        }
        .summary-table {
            margin-top: 8px;
            width: 56%;
            margin-left: 44%;
        }
        .summary-table td {
            padding: 3px 4px;
            font-size: 8.5pt;
        }
        .summary-total td {
            border-top: 1px solid #1D3557;
            border-bottom: 1px solid #1D3557;
            padding-top: 4px;
            padding-bottom: 4px;
            font-size: 9.5pt;
            font-weight: bold;
            color: #1D3557;
        }
        .badge-batal {
            display: inline-block;
            border: 1px solid #B41736;
            color: #B41736;
            background-color: #FDECEF;
            padding: 2px 6px;
            font-size: 8pt;
            font-weight: bold;
        }
        .note-box {
            margin-top: 8px;
            padding: 5px 7px;
            border: 1px solid #E1E5E8;
            background-color: #F6F8FA;
            font-size: 8pt;
        }
        .footer-note {
            margin-top: 14px;
            border-top: 1px dashed #C5CDD2;
            padding-top: 6px;
            font-size: 8pt;
            color: #475569;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                <table style="width: auto;">
                    <tr>
                        @if ($logoDataUri)
                            <td style="padding-right: 8px; vertical-align: middle;">
                                <img src="{{ $logoDataUri }}" alt="AGLIN Furniture" style="width: 30px; height: 30px;">
                            </td>
                        @endif
                        <td style="vertical-align: middle;">
                            <div class="bold navy" style="font-size: 12pt;">AGLIN FURNITURE</div>
                            <div class="muted" style="font-size: 8pt;">Showroom Kasur &amp; Perlengkapan Tidur</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="text-right" style="width: 42%;">
                <div class="bold navy" style="font-size: 10.5pt;">NOTA PENJUALAN</div>
                <div class="bold" style="font-size: 9pt;">{{ $transaksi->no_faktur }}</div>
                @if ($transaksi->isDibatalkan())
                    <div style="margin-top: 3px;"><span class="badge-batal">DIBATALKAN</span></div>
                @endif
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table class="info-table">
        <tr>
            <td style="width: 54%;">
                <div><span class="muted">Tanggal:</span> {{ $transaksi->tanggal_transaksi?->format('d/m/Y H:i') }}</div>
                <div><span class="muted">Kasir:</span> {{ $transaksi->user?->nama_lengkap ?? '-' }}</div>
                <div><span class="muted">Status Barang:</span> {{ $transaksi->status_barang->value }}</div>
            </td>
            <td style="width: 46%;">
                <div><span class="muted">Pelanggan:</span> <span class="bold">{{ $transaksi->pelanggan?->nama_pelanggan ?? 'Umum' }}</span></div>
                @if ($transaksi->pelanggan?->no_hp)
                    <div><span class="muted">No. HP:</span> {{ $transaksi->pelanggan->no_hp }}</div>
                @endif
                @if ($transaksi->pelanggan?->alamat)
                    <div><span class="muted">Alamat:</span> {{ $transaksi->pelanggan->alamat }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 42%;">Produk</th>
                <th class="text-right" style="width: 10%;">Qty</th>
                <th class="text-right" style="width: 24%;">Harga</th>
                <th class="text-right" style="width: 24%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaksi->detailPenjualan as $detail)
                @php
                    $barang = $detail->barang;
                    $namaItem = $detail->tipe_item->value === 'Paket'
                        ? ($detail->paket?->nama_paket ?? 'Paket Bundling')
                        : ($barang?->nama_barang ?? 'Barang');
                    $atribut = $barang
                        ? collect([$barang->tipe_barang, $barang->nilai_atribut_1, $barang->nilai_atribut_2, $barang->nilai_atribut_3])
                            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                            ->implode(' · ')
                        : '';
                @endphp
                <tr>
                    <td>
                        <div class="bold">
                            {{ $namaItem }}
                            @if ($detail->is_bonus)
                                <span class="navy">(Bonus)</span>
                            @endif
                        </div>
                        @if ($atribut !== '')
                            <div class="muted" style="font-size: 7.5pt;">{{ $atribut }}</div>
                        @endif
                    </td>
                    <td class="text-right">{{ $detail->jumlah }}</td>
                    <td class="text-right">
                        @if ($detail->is_bonus)
                            Rp 0
                        @elseif (bccomp((string) $detail->harga_deal, (string) $detail->harga_normal, 2) < 0)
                            <div class="muted" style="text-decoration: line-through; font-size: 7.5pt;">
                                {{ Money::formatRupiah((string) $detail->harga_normal) }}
                            </div>
                            <div>{{ Money::formatRupiah((string) $detail->harga_deal) }}</div>
                        @else
                            {{ Money::formatRupiah((string) $detail->harga_deal) }}
                        @endif
                    </td>
                    <td class="text-right bold">{{ Money::formatRupiah((string) $detail->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-table">
        <tr>
            <td class="muted">Total Awal</td>
            <td class="text-right">{{ Money::formatRupiah((string) $transaksi->total_harga_awal) }}</td>
        </tr>
        @if (bccomp((string) $transaksi->total_diskon_nego, '0', 2) > 0)
            <tr>
                <td class="muted">Diskon Nego</td>
                <td class="text-right">-{{ Money::formatRupiah((string) $transaksi->total_diskon_nego) }}</td>
            </tr>
        @endif
        <tr class="summary-total">
            <td>Total Akhir</td>
            <td class="text-right">{{ Money::formatRupiah((string) $transaksi->total_akhir) }}</td>
        </tr>
        @php
            $labelMetodeBayar = $transaksi->jenis_pembayaran === \App\Enums\JenisPembayaran::DP
                && bccomp((string) $transaksi->nominal_dibayar, '0', 2) === 0
                ? 'Bayar Nanti'
                : $transaksi->jenis_pembayaran->value;
        @endphp
        <tr>
            <td class="muted">Dibayar ({{ $labelMetodeBayar }})</td>
            <td class="text-right bold">{{ Money::formatRupiah((string) $transaksi->nominal_dibayar) }}</td>
        </tr>
        <tr>
            <td class="muted">Sisa Piutang</td>
            <td class="text-right bold {{ bccomp((string) $transaksi->sisa_piutang, '0', 2) > 0 ? 'danger' : 'success' }}">
                {{ Money::formatRupiah((string) $transaksi->sisa_piutang) }}
            </td>
        </tr>
        <tr>
            <td class="muted">Status</td>
            <td class="text-right bold">{{ $transaksi->status_pembayaran->value }}</td>
        </tr>
    </table>

    @if ($transaksi->catatan_bonus)
        <div class="note-box">
            <span class="bold">Catatan Bonus:</span> {{ $transaksi->catatan_bonus }}
        </div>
    @endif

    <div class="footer-note">
        Terima kasih telah berbelanja di AGLIN Furniture. Simpan nota ini sebagai bukti transaksi resmi.
    </div>
</body>
</html>
