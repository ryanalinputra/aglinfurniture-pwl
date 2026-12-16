@use('App\Enums\JenisPembayaran')
@use('App\Enums\StatusPembayaran')
@use('App\Support\Money')
@php
    $isDibatalkan = $transaksi->isDibatalkan();
    $isLunas = $transaksi->status_pembayaran === StatusPembayaran::Lunas;
    $isBayarNanti = ! $isLunas
        && $transaksi->jenis_pembayaran === JenisPembayaran::DP
        && bccomp((string) $transaksi->nominal_dibayar, '0', 2) === 0;

    if ($isDibatalkan) {
        $stampLabel = 'DIBATALKAN';
        $stampClass = 'stamp-danger';
    } elseif ($isLunas) {
        $stampLabel = 'LUNAS';
        $stampClass = 'stamp-success';
    } elseif ($isBayarNanti) {
        $stampLabel = 'BAYAR NANTI';
        $stampClass = 'stamp-warning';
    } else {
        $stampLabel = 'DP · BELUM LUNAS';
        $stampClass = 'stamp-warning';
    }

    $labelBayar = $isLunas
        ? 'Total Dibayar'
        : ($isBayarNanti ? 'Dibayar (Bayar Nanti)' : 'Dibayar (DP)');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $transaksi->no_faktur }}</title>
    <style>
        @page {
            size: A5 portrait;
            margin: 8mm 10mm 10mm 10mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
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
        .subtle { color: #64748B; }
        .navy { color: #1D3557; }
        .orange { color: #E67824; }
        .danger { color: #B41736; }
        .success { color: #14633E; }
        .warning { color: #9A4A06; }

        .accent-bar {
            margin-bottom: 9px;
        }
        .accent-bar td {
            height: 4px;
            padding: 0;
            font-size: 1px;
            line-height: 1px;
        }

        .header-table {
            margin-bottom: 8px;
        }
        .header-table td {
            vertical-align: top;
        }
        .brand-mark-box {
            width: 44px;
            height: 44px;
            border: 1px solid #D8E0E8;
            background-color: #F5F7FA;
            border-radius: 8px;
            text-align: center;
            vertical-align: middle;
            padding: 4px;
        }
        .wordmark-main {
            font-size: 14pt;
            font-weight: bold;
            color: #1D3557;
            letter-spacing: 1.8px;
            line-height: 1.05;
        }
        .wordmark-sub {
            font-size: 7.5pt;
            font-weight: bold;
            color: #E67824;
            letter-spacing: 2.2px;
            line-height: 1.2;
        }
        .tagline {
            font-size: 7.5pt;
            color: #475569;
            margin-top: 2px;
        }
        .doc-title {
            font-size: 7.5pt;
            font-weight: bold;
            color: #64748B;
            letter-spacing: 1.2px;
        }
        .invoice-no {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 9.5pt;
            font-weight: bold;
            color: #1D3557;
            margin-top: 2px;
        }
        .stamp {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 8px;
            border-radius: 99px;
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: 0.6px;
        }
        .stamp-success {
            background-color: #E7F6EE;
            color: #14633E;
            border: 1px solid #B7E4CC;
        }
        .stamp-warning {
            background-color: #FEF4E6;
            color: #9A4A06;
            border: 1px solid #F8D39E;
        }
        .stamp-danger {
            background-color: #FDECEF;
            color: #B41736;
            border: 1px solid #F5BBC7;
        }

        .info-box {
            border: 1px solid #E1E5E8;
            background-color: #F8FAFC;
            border-radius: 6px;
            margin-bottom: 9px;
        }
        .info-box td {
            padding: 7px 9px;
            vertical-align: top;
            font-size: 8pt;
        }
        .info-col-left {
            width: 52%;
            border-right: 1px solid #E1E5E8;
        }
        .info-col-right {
            width: 48%;
        }
        .section-kicker {
            font-size: 6.8pt;
            font-weight: bold;
            color: #1D3557;
            letter-spacing: 0.9px;
            margin-bottom: 3px;
        }
        .info-line {
            margin-bottom: 1.5px;
        }

        .items-table {
            margin-bottom: 10px;
        }
        .items-table th {
            background-color: #1D3557;
            color: #FFFFFF;
            font-size: 7.5pt;
            font-weight: bold;
            padding: 5.5px 6px;
            text-align: left;
            border-bottom: 2px solid #E67824;
        }
        .items-table th.text-right {
            text-align: right;
        }
        .items-table th.text-center {
            text-align: center;
        }
        .items-table td {
            padding: 5.5px 6px;
            border-bottom: 1px solid #E1E5E8;
            border-left: 1px solid #EEF1F4;
            border-right: 1px solid #EEF1F4;
            font-size: 8pt;
            vertical-align: top;
        }
        .items-table tr:nth-child(even) td {
            background-color: #F8FAFC;
        }
        .bonus-tag {
            display: inline-block;
            background-color: #FEF4E6;
            color: #9A4A06;
            border: 1px solid #F8D39E;
            font-size: 6.5pt;
            font-weight: bold;
            padding: 0 4px;
            border-radius: 3px;
            margin-left: 3px;
        }

        .bottom-layout td {
            vertical-align: top;
        }
        .note-box {
            padding: 6px 8px;
            border: 1px solid #F8D39E;
            background-color: #FEF4E6;
            border-radius: 5px;
            font-size: 7.5pt;
            color: #9A4A06;
            margin-bottom: 10px;
        }
        .sign-table {
            margin-top: 6px;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            font-size: 7.5pt;
            color: #475569;
            padding: 2px 4px;
        }
        .sign-space {
            height: 28px;
        }
        .sign-line {
            border-top: 1px solid #C5CDD2;
            padding-top: 3px;
            font-weight: bold;
            color: #141B24;
            font-size: 7.5pt;
        }

        .summary-card {
            border: 1px solid #D8E0E8;
            border-radius: 6px;
            background-color: #FFFFFF;
        }
        .summary-table td {
            padding: 4px 8px;
            font-size: 8pt;
            border-bottom: 1px solid #EEF1F4;
        }
        .summary-table tr:last-child td {
            border-bottom: none;
        }
        .summary-total td {
            background-color: #1D3557;
            color: #FFFFFF;
            font-size: 9pt;
            font-weight: bold;
            padding: 5.5px 8px;
            border-bottom: none;
        }

        .footer-note {
            margin-top: 14px;
            border-top: 1px dashed #C5CDD2;
            padding-top: 6px;
            font-size: 7.5pt;
            color: #475569;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="accent-bar">
        <tr>
            <td style="width: 76%; background-color: #1D3557;">&nbsp;</td>
            <td style="width: 24%; background-color: #E67824;">&nbsp;</td>
        </tr>
    </table>

    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                <table style="width: auto;">
                    <tr>
                        @if ($logoDataUri)
                            <td class="brand-mark-box">
                                <img src="{{ $logoDataUri }}" alt="AGLIN Furniture" width="34" height="34" style="width: 34px; height: 34px;">
                            </td>
                            <td style="width: 9px;"></td>
                        @endif
                        <td style="vertical-align: middle;">
                            <div class="wordmark-main">AGLIN</div>
                            <div class="wordmark-sub">FURNITURE</div>
                            <div class="tagline">Showroom Kasur, Springbed &amp; Perlengkapan Tidur</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="text-right" style="width: 42%;">
                <div class="doc-title">NOTA PENJUALAN</div>
                <div class="invoice-no">{{ $transaksi->no_faktur }}</div>
                <div>
                    <span class="stamp {{ $stampClass }}">{{ $stampLabel }}</span>
                </div>
            </td>
        </tr>
    </table>

    <table class="info-box">
        <tr>
            <td class="info-col-left">
                <div class="section-kicker">INFO TRANSAKSI</div>
                <div class="info-line"><span class="muted">Tanggal:</span> <span class="bold">{{ $transaksi->tanggal_transaksi?->format('d/m/Y H:i') }}</span></div>
                <div class="info-line"><span class="muted">Kasir:</span> {{ $transaksi->user?->nama_lengkap ?? '-' }}</div>
                <div class="info-line"><span class="muted">Pesanan:</span> <span class="bold navy">{{ $transaksi->status_barang->metodeLabel() }}</span> ({{ $transaksi->status_barang->value }})</div>
            </td>
            <td class="info-col-right">
                <div class="section-kicker">KEPADA PELANGGAN</div>
                <div class="info-line"><span class="bold">{{ $transaksi->pelanggan?->nama_pelanggan ?? 'Umum' }}</span></div>
                @if ($transaksi->pelanggan?->no_hp)
                    <div class="info-line"><span class="muted">No. HP:</span> {{ $transaksi->pelanggan->no_hp }}</div>
                @endif
                @if ($transaksi->pelanggan?->alamat)
                    <div class="info-line"><span class="muted">Alamat:</span> {{ $transaksi->pelanggan->alamat }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 6%;">No</th>
                <th style="width: 44%;">Produk &amp; Spesifikasi</th>
                <th class="text-center" style="width: 8%;">Qty</th>
                <th class="text-right" style="width: 21%;">Harga</th>
                <th class="text-right" style="width: 21%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaksi->detailPenjualan as $index => $detail)
                @php
                    $barang = $detail->barang;
                    $namaItem = $detail->tipe_item->value === 'Paket'
                        ? ($detail->paket?->nama_paket ?? 'Paket Bundling')
                        : ($barang?->nama_barang ?? 'Barang');
                    $atributList = $barang
                        ? collect([$barang->nilai_atribut_1, $barang->nilai_atribut_2, $barang->nilai_atribut_3])
                            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                        : collect();
                    $atribut = $atributList->isNotEmpty()
                        ? $atributList->implode(' · ')
                        : (is_string($barang?->tipe_barang) ? trim($barang->tipe_barang) : '');
                @endphp
                <tr>
                    <td class="text-center muted">{{ $index + 1 }}</td>
                    <td>
                        <div class="bold">
                            {{ $namaItem }}
                            @if ($detail->is_bonus)
                                <span class="bonus-tag">BONUS</span>
                            @endif
                        </div>
                        @if ($atribut !== '')
                            <div class="muted" style="font-size: 7.2pt; margin-top: 1px;">{{ $atribut }}</div>
                        @endif
                    </td>
                    <td class="text-center bold">{{ $detail->jumlah }}</td>
                    <td class="text-right">
                        @if ($detail->is_bonus)
                            Rp 0
                        @elseif (bccomp((string) $detail->harga_deal, (string) $detail->harga_normal, 2) < 0)
                            <div class="subtle" style="text-decoration: line-through; font-size: 7pt;">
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

    <table class="bottom-layout">
        <tr>
            <td style="width: 44%; padding-right: 12px;">
                @if ($transaksi->catatan_bonus)
                    <div class="note-box">
                        <span class="bold">Catatan Bonus:</span><br>{{ $transaksi->catatan_bonus }}
                    </div>
                @endif

                <table class="sign-table">
                    <tr>
                        <td>
                            <div>Hormat Kami,</div>
                            <div class="sign-space"></div>
                            <div class="sign-line">AGLIN Furniture</div>
                        </td>
                        <td>
                            <div>Penerima,</div>
                            <div class="sign-space"></div>
                            <div class="sign-line">{{ $transaksi->pelanggan?->nama_pelanggan ?? 'Pelanggan' }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 56%;">
                <div class="summary-card">
                    <table class="summary-table">
                        <tr>
                            <td class="muted">Total Awal</td>
                            <td class="text-right">{{ Money::formatRupiah((string) $transaksi->total_harga_awal) }}</td>
                        </tr>
                        @if (bccomp((string) $transaksi->total_diskon_nego, '0', 2) > 0)
                            <tr>
                                <td class="muted">Diskon Nego</td>
                                <td class="text-right navy bold">-{{ Money::formatRupiah((string) $transaksi->total_diskon_nego) }}</td>
                            </tr>
                        @endif
                        <tr class="summary-total">
                            <td>TOTAL AKHIR</td>
                            <td class="text-right">{{ Money::formatRupiah((string) $transaksi->total_akhir) }}</td>
                        </tr>
                        <tr>
                            <td class="muted">{{ $labelBayar }}</td>
                            <td class="text-right bold">{{ Money::formatRupiah((string) $transaksi->nominal_dibayar) }}</td>
                        </tr>
                        <tr>
                            <td class="muted">Sisa Pembayaran</td>
                            <td class="text-right bold {{ bccomp((string) $transaksi->sisa_piutang, '0', 2) > 0 ? 'warning' : 'success' }}">
                                {{ Money::formatRupiah((string) $transaksi->sisa_piutang) }}
                            </td>
                        </tr>
                        <tr>
                            <td class="muted">Status</td>
                            <td class="text-right bold {{ $isLunas ? 'success' : 'warning' }}">{{ $transaksi->status_pembayaran->value }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Terima kasih telah berbelanja di <span class="bold navy">AGLIN Furniture</span>. Simpan nota ini sebagai bukti transaksi resmi.
    </div>
</body>
</html>
