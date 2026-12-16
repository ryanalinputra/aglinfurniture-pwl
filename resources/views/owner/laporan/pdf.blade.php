@use('App\Support\Money')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan AGLIN Furniture</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            color: #141B24;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .navy { color: #1D3557; }
        .danger { color: #B41736; }
        .success { color: #14633E; }
        .muted { color: #475569; }
        .header-box {
            border-bottom: 2px solid #1D3557;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .summary-table {
            margin-bottom: 10px;
        }
        .summary-table td {
            border: 1px solid #E1E5E8;
            background-color: #F6F8FA;
            padding: 6px 8px;
            width: 25%;
        }
        .data-table th {
            background-color: #1D3557;
            color: #FFFFFF;
            padding: 5px 6px;
            border: 1px solid #1D3557;
            font-size: 7.5pt;
            text-align: left;
        }
        .data-table th.text-right {
            text-align: right;
        }
        .data-table td {
            padding: 5px 6px;
            border: 1px solid #E1E5E8;
            font-size: 7.8pt;
        }
        .row-rugi td {
            background-color: #FFF5F6;
        }
    </style>
</head>
<body>
    <div class="header-box">
        <div class="bold navy" style="font-size: 13pt;">LAPORAN PENJUALAN &amp; LABA KOTOR — AGLIN FURNITURE</div>
        <div class="muted" style="font-size: 8pt;">
            Periode: {{ $dari ? \Carbon\Carbon::parse($dari)->translatedFormat('d M Y') : 'Awal' }} s.d. {{ $sampai ? \Carbon\Carbon::parse($sampai)->translatedFormat('d M Y') : 'Sekarang' }} · Dicetak: {{ now()->translatedFormat('d M Y, H:i') }}
        </div>
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <div class="muted" style="font-size: 7.5pt;">Total Penjualan ({{ $rekap['jumlah_faktur'] }} Faktur)</div>
                <div class="bold" style="font-size: 9.5pt;">{{ Money::formatRupiah($rekap['total_akhir']) }}</div>
            </td>
            <td>
                <div class="muted" style="font-size: 7.5pt;">Total Modal (HPP)</div>
                <div class="bold" style="font-size: 9.5pt;">{{ Money::formatRupiah($rekap['total_modal']) }}</div>
            </td>
            <td>
                <div class="muted" style="font-size: 7.5pt;">Laba Kotor</div>
                <div class="bold {{ Money::compare($rekap['laba_kotor'], '0.00') < 0 ? 'danger' : 'success' }}" style="font-size: 9.5pt;">
                    {{ Money::formatRupiah($rekap['laba_kotor']) }}
                </div>
            </td>
            <td>
                <div class="muted" style="font-size: 7.5pt;">Sisa Piutang Berjalan</div>
                <div class="bold" style="font-size: 9.5pt;">{{ Money::formatRupiah($rekap['sisa_piutang']) }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>No. Faktur</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th class="text-right">Total Akhir</th>
                <th class="text-right">Total Modal</th>
                <th class="text-right">Laba Kotor</th>
                <th class="text-right">Sisa Piutang</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($faktur as $row)
                @php
                    $laba = Money::sub((string) $row->total_akhir, (string) $row->total_modal);
                    $rugi = Money::compare($laba, '0.00') < 0;
                @endphp
                <tr class="{{ $rugi ? 'row-rugi' : '' }}">
                    <td class="bold">{{ $row->no_faktur }}</td>
                    <td>{{ $row->tanggal_transaksi?->translatedFormat('d M Y, H:i') }}</td>
                    <td>{{ $row->pelanggan?->nama_pelanggan ?? 'Umum' }}</td>
                    <td class="text-right">{{ Money::formatRupiah((string) $row->total_akhir) }}</td>
                    <td class="text-right">{{ Money::formatRupiah((string) $row->total_modal) }}</td>
                    <td class="text-right bold {{ $rugi ? 'danger' : 'success' }}">
                        {{ Money::formatRupiah($laba) }}
                        @if ($rugi) (Rugi) @endif
                    </td>
                    <td class="text-right">{{ Money::formatRupiah((string) $row->sisa_piutang) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
