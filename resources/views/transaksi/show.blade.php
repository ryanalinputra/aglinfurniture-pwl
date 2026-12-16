@use('App\Support\Money')

@php
    $labaKotor = $isOwner ? Money::sub((string) $transaksi->total_akhir, (string) $transaksi->total_modal) : null;
    $rugi = $isOwner && Money::compare($labaKotor, '0.00') < 0;
@endphp

<x-layouts.app :title="'Faktur '.$transaksi->no_faktur">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('transaksi.index') }}" class="text-xs font-semibold text-[var(--color-ink-secondary)] hover:text-[var(--color-aglin-navy)]">
                        &larr; Riwayat Transaksi
                    </a>
                </div>
                <div class="mt-1.5 flex flex-wrap items-center gap-2.5">
                    <h1 class="tabular font-mono text-[1.25rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)] sm:text-[1.75rem] sm:leading-[1.15] sm:tracking-[-0.025em]">
                        {{ $transaksi->no_faktur }}
                    </h1>
                    <x-badge-status :status="$transaksi->statusTampilan()" />
                    <x-badge-status :status="$transaksi->status_pembayaran" />
                    <x-badge-status :status="$transaksi->status_barang" />
                </div>
                <p class="tabular mt-1 text-xs text-[var(--color-ink-secondary)]">
                    Dicatat pada {{ $transaksi->tanggal_transaksi?->format('d/m/Y H:i') }} oleh {{ $transaksi->user?->nama_lengkap ?? '-' }}
                </p>
            </div>

            <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center">
                <a
                    href="{{ route('nota.show', $transaksi) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="motion-press inline-flex h-10 items-center justify-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-3.5 pl-3 text-xs font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-canvas-cloud)] active:scale-[0.97] sm:h-9"
                >
                    <x-lucide-printer class="ui-icon size-3.5" stroke-width="1.9" />
                    Lihat Nota PDF
                </a>
                <a
                    href="{{ route('nota.download', $transaksi) }}"
                    class="motion-press inline-flex h-10 items-center justify-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-xs font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97] sm:h-9"
                >
                    <x-lucide-download class="ui-icon size-3.5" stroke-width="1.9" />
                    Unduh Nota A5
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="rounded-[16px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-4">
                <h2 class="text-xs font-bold tracking-wide text-[var(--color-ink-secondary)] uppercase">Pelanggan</h2>
                <p class="mt-1.5 text-sm font-bold text-[var(--color-ink-primary)]">
                    {{ $transaksi->pelanggan?->nama_pelanggan ?? 'Pelanggan Umum' }}
                </p>
                @if ($transaksi->pelanggan?->no_hp)
                    <p class="tabular mt-0.5 text-xs text-[var(--color-ink-secondary)]">{{ $transaksi->pelanggan->no_hp }}</p>
                @endif
                @if ($transaksi->pelanggan?->alamat)
                    <p class="mt-0.5 text-xs text-[var(--color-ink-secondary)]">{{ $transaksi->pelanggan->alamat }}</p>
                @endif
            </div>

            <div class="rounded-[16px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-4">
                <h2 class="text-xs font-bold tracking-wide text-[var(--color-ink-secondary)] uppercase">Pembayaran</h2>
                @php
                    $isBayarNanti = $transaksi->jenis_pembayaran === \App\Enums\JenisPembayaran::DP
                        && bccomp((string) $transaksi->nominal_dibayar, '0', 2) === 0;
                @endphp
                <p class="mt-1.5 text-sm font-bold text-[var(--color-ink-primary)]">
                    Metode: {{ $isBayarNanti ? 'Bayar Nanti' : $transaksi->jenis_pembayaran->value }}
                </p>
                <p class="mt-0.5 text-xs text-[var(--color-ink-secondary)]">
                    Pesanan: <strong class="text-[var(--color-ink-primary)]">{{ $transaksi->status_barang->isPengiriman() ? 'Dikirim ke Alamat' : 'Diambil di Toko' }}</strong>
                </p>
                <p class="tabular mt-0.5 text-xs text-[var(--color-ink-secondary)]">
                    Sudah Dibayar: <strong class="text-[var(--color-ink-primary)]">{{ Money::formatRupiah((string) $transaksi->nominal_dibayar) }}</strong>
                </p>
                <p class="tabular mt-0.5 text-xs text-[var(--color-ink-secondary)]">
                    Sisa Piutang: <strong class="{{ bccomp((string) $transaksi->sisa_piutang, '0', 2) > 0 ? 'text-[var(--color-warning-text)]' : 'text-[var(--color-success-text)]' }}">{{ Money::formatRupiah((string) $transaksi->sisa_piutang) }}</strong>
                </p>
            </div>

            <div class="rounded-[16px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-4">
                <h2 class="text-xs font-bold tracking-wide text-[var(--color-ink-secondary)] uppercase">Ringkasan Nominal</h2>
                <div class="mt-1.5 space-y-1 text-xs">
                    <div class="flex justify-between">
                        <span class="text-[var(--color-ink-secondary)]">Total Awal</span>
                        <span class="tabular font-semibold">{{ Money::formatRupiah((string) $transaksi->total_harga_awal) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[var(--color-ink-secondary)]">Diskon Nego</span>
                        <span class="tabular font-semibold">-{{ Money::formatRupiah((string) $transaksi->total_diskon_nego) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-[var(--color-border-subtle)] pt-1 text-sm font-bold">
                        <span>Total Akhir</span>
                        <span class="tabular text-[var(--color-aglin-navy)]">{{ Money::formatRupiah((string) $transaksi->total_akhir) }}</span>
                    </div>
                    @if ($isOwner)
                        <div class="flex justify-between pt-1 text-xs">
                            <span class="text-[var(--color-ink-secondary)]">Total Modal</span>
                            <span class="tabular font-semibold">{{ Money::formatRupiah((string) $transaksi->total_modal) }}</span>
                        </div>
                        <div class="flex justify-between text-xs font-bold">
                            <span class="text-[var(--color-ink-secondary)]">Laba Kotor</span>
                            <span class="tabular {{ $rugi ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-success-text)]' }}">
                                {{ Money::formatRupiah($labaKotor) }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($transaksi->catatan_bonus)
            <div class="rounded-[14px] border border-[var(--color-info-border)] bg-[var(--color-info-bg)] px-4 py-3 text-xs text-[var(--color-info-text)]">
                <strong>Catatan Bonus:</strong> {{ $transaksi->catatan_bonus }}
            </div>
        @endif

        <div class="surface overflow-hidden">
            <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-[11px] font-bold tracking-wide text-[var(--color-ink-secondary)] uppercase">
                        <th class="px-4 py-3">Item</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3 text-right">Qty</th>
                        <th class="px-4 py-3 text-right">Harga Normal</th>
                        <th class="px-4 py-3 text-right">Harga Deal</th>
                        @if ($isOwner)
                            <th class="px-4 py-3 text-right">Modal Satuan</th>
                        @endif
                        <th class="px-4 py-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-border-subtle)]">
                    @foreach ($transaksi->detailPenjualan as $detail)
                        @php
                            $barang = $detail->barang;
                            $atribut = $barang
                                ? collect([$barang->tipe_barang, $barang->nilai_atribut_1, $barang->nilai_atribut_2, $barang->nilai_atribut_3])
                                    ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                                    ->implode(' · ')
                                : '';
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[var(--color-ink-primary)]">
                                    {{ $detail->tipe_item->value === 'Paket' ? ($detail->paket?->nama_paket ?? 'Paket') : ($barang?->nama_barang ?? 'Barang') }}
                                    @if ($detail->is_bonus)
                                        <x-badge-status status="Bonus" class="ml-1.5" />
                                    @endif
                                </div>
                                @if ($atribut !== '')
                                    <div class="mt-0.5 text-[11px] text-[var(--color-ink-secondary)]">{{ $atribut }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[var(--color-ink-secondary)]">{{ $detail->tipe_item->value }}</td>
                            <td class="tabular px-4 py-3 text-right font-semibold">{{ $detail->jumlah }}</td>
                            <td class="tabular px-4 py-3 text-right text-[var(--color-ink-secondary)]">
                                {{ Money::formatRupiah((string) $detail->harga_normal) }}
                            </td>
                            <td class="tabular px-4 py-3 text-right font-semibold">
                                {{ $detail->is_bonus ? 'Rp 0 (Bonus)' : Money::formatRupiah((string) $detail->harga_deal) }}
                            </td>
                            @if ($isOwner)
                                <td class="tabular px-4 py-3 text-right text-[var(--color-ink-secondary)]">
                                    {{ Money::formatRupiah((string) $detail->harga_modal_satuan) }}
                                </td>
                            @endif
                            <td class="tabular px-4 py-3 text-right font-bold text-[var(--color-ink-primary)]">
                                {{ Money::formatRupiah((string) $detail->subtotal) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>

        @if (! $isOwner && $transaksi->isSelesai())
            @php
                $isBayarNanti = $transaksi->jenis_pembayaran === \App\Enums\JenisPembayaran::DP
                    && bccomp((string) $transaksi->nominal_dibayar, '0', 2) === 0;
                $opsiAlurPesanan = $transaksi->status_barang->isPengiriman()
                    ? \App\Enums\StatusBarang::untukPengiriman()
                    : \App\Enums\StatusBarang::untukPengambilan();
                $sisaPiutangNormalized = Money::normalize((string) $transaksi->sisa_piutang);
                $sisaPiutangInput = rtrim(rtrim($sisaPiutangNormalized, '0'), '.');
            @endphp
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="surface p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-[var(--color-ink-primary)]">Perbarui Status Pesanan</h3>
                        <span class="rounded-full bg-[var(--color-surface-subtle)] px-2.5 py-0.5 text-[11px] font-semibold text-[var(--color-ink-secondary)]">
                            {{ $transaksi->status_barang->metodeLabel() }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('transaksi.status-barang', $transaksi) }}" class="flex flex-wrap gap-2">
                        @csrf
                        @method('PATCH')
                        @foreach ($opsiAlurPesanan as $opsi)
                            @php
                                $aktif = $transaksi->status_barang === $opsi;
                            @endphp
                            <button
                                type="submit"
                                name="status_barang"
                                value="{{ $opsi->value }}"
                                class="motion-press inline-flex h-10 items-center rounded-[10px] border px-3.5 text-xs font-semibold transition-colors active:scale-[0.97] sm:h-9 {{ $aktif ? 'border-[var(--color-aglin-navy)] bg-[var(--color-aglin-navy)] text-white shadow-[var(--shadow-xs)]' : 'border-[var(--color-border-strong)] bg-white text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)]' }}"
                            >
                                {{ $opsi->value }}
                            </button>
                        @endforeach
                    </form>

                    <details class="pt-1">
                        <summary class="cursor-pointer text-[11px] font-semibold text-[var(--color-ink-secondary)] hover:text-[var(--color-aglin-navy)]">
                            Ganti metode ambil/kirim
                        </summary>
                        <form method="POST" action="{{ route('transaksi.status-barang', $transaksi) }}" class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center">
                            @csrf
                            @method('PATCH')
                            <select name="status_barang" class="select h-10 flex-1 px-3 text-xs font-semibold sm:h-9">
                                @foreach ($statusBarangList as $status)
                                    <option value="{{ $status->value }}" @selected($transaksi->status_barang === $status)>
                                        {{ $status->value }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="motion-press inline-flex h-10 items-center justify-center rounded-[10px] bg-[var(--color-aglin-navy)] px-4 text-xs font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97] sm:h-9">
                                Simpan Status
                            </button>
                        </form>
                    </details>
                    @error('status_barang')
                        <p class="text-xs font-semibold text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                @if ($transaksi->bisaDilunasi())
                    <form method="POST" action="{{ route('transaksi.pelunasan', $transaksi) }}" class="surface p-4 space-y-3">
                        @csrf
                        <h3 class="text-sm font-bold text-[var(--color-ink-primary)]">
                            {{ $isBayarNanti ? 'Catat Pembayaran (Bayar Nanti)' : 'Pelunasan DP' }}
                        </h3>
                        <p class="tabular text-xs text-[var(--color-ink-secondary)]">
                            Sisa pembayaran saat ini: <strong class="text-[var(--color-warning-text)]">{{ Money::formatRupiah((string) $transaksi->sisa_piutang) }}</strong>
                        </p>
                        @if ($transaksi->status_barang->isPengiriman() && $transaksi->status_barang !== \App\Enums\StatusBarang::SudahDikirim)
                            <p class="text-[11px] text-[var(--color-ink-secondary)]">
                                Setelah pesanan selesai dikirim, ubah status ke <strong>Sudah Dikirim</strong> lalu catat pembayaran di sini.
                            </p>
                        @endif
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <input
                                type="number"
                                name="nominal_bayar"
                                step="0.01"
                                min="0.01"
                                max="{{ $sisaPiutangNormalized }}"
                                value="{{ old('nominal_bayar', $sisaPiutangInput) }}"
                                required
                                class="input tabular h-10 flex-1 px-3 text-xs font-semibold sm:h-9"
                            >
                            <button type="submit" class="motion-press inline-flex h-10 items-center justify-center rounded-[10px] bg-[var(--color-aglin-navy)] px-4 text-xs font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97] sm:h-9">
                                {{ $isBayarNanti ? 'Catat Pembayaran' : 'Catat Pelunasan' }}
                            </button>
                        </div>
                        @error('nominal_bayar')
                            <p class="text-xs font-semibold text-[var(--color-danger-text)]">{{ $message }}</p>
                        @enderror
                    </form>
                @endif
            </div>
        @endif

        @if ($riwayatPelunasan->isNotEmpty())
            <div class="surface p-4">
                <h3 class="mb-3 text-sm font-bold text-[var(--color-ink-primary)]">Riwayat Pelunasan DP</h3>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-[var(--color-border-subtle)] text-[11px] font-bold text-[var(--color-ink-secondary)] uppercase">
                                <th class="py-2 pr-4">Tanggal</th>
                                <th class="py-2 pr-4">Kasir</th>
                                <th class="py-2 pr-4 text-right">Nominal Bayar</th>
                                <th class="py-2 text-right">Sisa Sesudah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--color-border-subtle)]">
                            @foreach ($riwayatPelunasan as $log)
                                @php
                                    $dataLog = is_array($log->deskripsi) ? $log->deskripsi : [];
                                @endphp
                                <tr>
                                    <td class="tabular py-2 pr-4 text-[var(--color-ink-secondary)]">
                                        {{ $log->created_at?->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-2 pr-4">{{ $log->user?->nama_lengkap ?? '-' }}</td>
                                    <td class="tabular py-2 pr-4 text-right font-semibold text-[var(--color-success-text)]">
                                        {{ Money::formatRupiah((string) ($dataLog['nominal_bayar'] ?? '0')) }}
                                    </td>
                                    <td class="tabular py-2 text-right font-semibold">
                                        {{ Money::formatRupiah((string) ($dataLog['sisa_piutang_sesudah'] ?? '0')) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($isOwner && $transaksi->bisaDibatalkan())
            @php
                $confirmBatalMsg = "Yakin membatalkan faktur {$transaksi->no_faktur}? Tindakan ini tidak dapat dibatalkan.";
            @endphp
            <form method="POST" action="{{ route('owner.transaksi.batalkan', $transaksi) }}" data-confirm="{{ $confirmBatalMsg }}" x-data x-on:submit.prevent="if (confirm($el.dataset.confirm)) $el.submit()" class="rounded-[16px] border border-[var(--color-danger-border)] bg-[var(--color-danger-row)] p-4 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-[var(--color-danger-text)]">Pembatalan / Retur Faktur Penuh (Owner)</h3>
                <p class="text-xs text-[var(--color-ink-secondary)]">
                    Pembatalan bersifat final: stok seluruh item (termasuk paket dan bonus) akan dikembalikan dan sisa piutang dinolkan.
                </p>
                <div>
                    <textarea
                        name="alasan"
                        rows="2"
                        required
                        placeholder="Tuliskan alasan pembatalan faktur..."
                        class="textarea w-full p-2.5 text-xs"
                    >{{ old('alasan') }}</textarea>
                    @error('alasan')
                        <p class="mt-1 text-xs font-semibold text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>
                <button
                    type="submit"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] bg-[var(--color-danger-text)] px-4 text-xs font-semibold text-white shadow-[var(--shadow-xs)] hover:opacity-90 active:scale-[0.97]"
                >
                    Batalkan Faktur & Kembalikan Stok
                </button>
            </form>
        @endif
    </div>
</x-layouts.app>
