@use('App\Support\Money')

<x-layouts.app title="Riwayat Transaksi">
    <div class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)] sm:text-[1.75rem] sm:leading-[1.15] sm:tracking-[-0.025em]">
                    Riwayat Transaksi
                </h1>
                <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-secondary)] sm:text-sm">
                    Daftar faktur penjualan, status pembayaran DP, dan status pengambilan/pengiriman barang.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('transaksi.index') }}" class="grid grid-cols-1 gap-3 rounded-[16px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-4 sm:grid-cols-2 lg:grid-cols-7">
            <div class="lg:col-span-2">
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Cari Faktur / Pelanggan</label>
                <input
                    type="search"
                    name="q"
                    value="{{ $filter['q'] }}"
                    placeholder="No. faktur, nama, atau no. HP..."
                    class="input h-10 w-full px-3 text-sm sm:h-9 sm:text-xs"
                >
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Pembayaran</label>
                <select name="status_pembayaran" class="select h-10 w-full px-2.5 text-sm sm:h-9 sm:text-xs">
                    <option value="">Semua</option>
                    @foreach ($statusPembayaranList as $status)
                        <option value="{{ $status->value }}" @selected($filter['status_pembayaran'] === $status->value)>
                            {{ $status->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Status Faktur</label>
                <select name="status_transaksi" class="select h-10 w-full px-2.5 text-sm sm:h-9 sm:text-xs">
                    <option value="">Semua</option>
                    @foreach ($statusTransaksiList as $status)
                        <option value="{{ $status->value }}" @selected($filter['status_transaksi'] === $status->value)>
                            {{ $status->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Status Pesanan</label>
                <select name="status_barang" class="select h-10 w-full px-2.5 text-sm sm:h-9 sm:text-xs">
                    <option value="">Semua</option>
                    @foreach ($statusBarangList as $status)
                        <option value="{{ $status->value }}" @selected($filter['status_barang'] === $status->value)>
                            {{ $status->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ $filter['dari'] }}" class="input tabular h-10 w-full px-2.5 text-sm sm:h-9 sm:text-xs">
            </div>

            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Sampai</label>
                    <input type="date" name="sampai" value="{{ $filter['sampai'] }}" class="input tabular h-10 w-full px-2.5 text-sm sm:h-9 sm:text-xs">
                </div>
                <button type="submit" class="motion-press inline-flex h-10 items-center rounded-[10px] bg-[var(--color-aglin-navy)] px-3.5 text-xs font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97] sm:h-9">
                    Filter
                </button>
            </div>
        </form>

        <div class="surface overflow-hidden">
            {{-- Daftar Kartu Khusus Mobile (< 768px) --}}
            <div class="divide-y divide-[var(--color-border-subtle)] md:hidden">
                @forelse ($transaksi as $item)
                    @php
                        $labaKotor = $isOwner ? Money::sub((string) $item->total_akhir, (string) $item->total_modal) : null;
                        $rugi = $isOwner && Money::compare($labaKotor, '0.00') < 0;
                        $adaPiutang = bccomp((string) $item->sisa_piutang, '0', 2) > 0;
                    @endphp
                    <div class="space-y-3 p-4 {{ $item->isDibatalkan() ? 'bg-[var(--color-danger-row)]' : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('transaksi.show', $item) }}" class="tabular font-mono text-sm font-bold text-[var(--color-aglin-navy)] hover:underline">
                                    {{ $item->no_faktur }}
                                </a>
                                <div class="tabular mt-0.5 text-[11px] text-[var(--color-ink-secondary)]">
                                    {{ $item->tanggal_transaksi?->format('d/m/Y H:i') }} · {{ $item->pelanggan?->nama_pelanggan ?? 'Umum' }}
                                </div>
                            </div>
                            <x-badge-status :status="$item->statusTampilan()" />
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-badge-status :status="$item->status_pembayaran" />
                            <x-badge-status :status="$item->status_barang" />
                        </div>

                        <div class="grid grid-cols-2 gap-2 rounded-[12px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-2.5 text-xs">
                            <div>
                                <div class="text-[11px] text-[var(--color-ink-secondary)]">Total Akhir</div>
                                <div class="tabular font-bold text-[var(--color-ink-primary)]">
                                    {{ Money::formatRupiah((string) $item->total_akhir) }}
                                </div>
                            </div>
                            @if ($adaPiutang)
                                <div class="text-right">
                                    <div class="text-[11px] text-[var(--color-ink-secondary)]">Sisa Pembayaran</div>
                                    <div class="tabular font-bold text-[var(--color-warning-text)]">
                                        {{ Money::formatRupiah((string) $item->sisa_piutang) }}
                                    </div>
                                </div>
                            @else
                                <div class="text-right">
                                    <div class="text-[11px] text-[var(--color-ink-secondary)]">Kasir</div>
                                    <div class="truncate font-semibold text-[var(--color-ink-primary)]">
                                        {{ $item->user?->nama_lengkap ?? '-' }}
                                    </div>
                                </div>
                            @endif

                            @if ($isOwner)
                                <div>
                                    <div class="text-[11px] text-[var(--color-ink-secondary)]">Total Modal</div>
                                    <div class="tabular font-semibold text-[var(--color-ink-secondary)]">
                                        {{ Money::formatRupiah((string) $item->total_modal) }}
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-[11px] text-[var(--color-ink-secondary)]">Laba Kotor</div>
                                    <div class="tabular font-bold {{ $rugi ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-success-text)]' }}">
                                        {{ Money::formatRupiah($labaKotor) }}
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <a
                                href="{{ route('transaksi.show', $item) }}"
                                class="motion-press inline-flex h-10 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3 text-xs font-semibold text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)] active:scale-[0.97]"
                            >
                                Detail
                            </a>
                            <a
                                href="{{ route('nota.download', $item) }}"
                                class="motion-press inline-flex h-10 items-center justify-center rounded-[10px] border border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] px-3 text-xs font-semibold text-[var(--color-aglin-navy)] hover:bg-[var(--color-aglin-navy)] hover:text-white active:scale-[0.97]"
                            >
                                Nota
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-[var(--color-ink-secondary)]">
                        Belum ada transaksi yang sesuai filter.
                    </div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto md:block">
                <table class="trx-table w-full min-w-[820px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-[11px] font-bold tracking-wide text-[var(--color-ink-secondary)] uppercase">
                        <th class="px-4 py-3">No. Faktur</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Kasir</th>
                        <th class="px-4 py-3 text-right">Total Akhir</th>
                        @if ($isOwner)
                            <th class="px-4 py-3 text-right">Total Modal</th>
                            <th class="px-4 py-3 text-right">Laba Kotor</th>
                        @endif
                        <th class="px-4 py-3 text-right">Sisa Piutang</th>
                        <th class="px-4 py-3">Pembayaran</th>
                        <th class="w-[148px] px-4 py-3">Status Pesanan</th>
                        <th class="px-4 py-3">Transaksi</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-border-subtle)]">
                    @forelse ($transaksi as $item)
                        @php
                            $labaKotor = $isOwner ? Money::sub((string) $item->total_akhir, (string) $item->total_modal) : null;
                            $rugi = $isOwner && Money::compare($labaKotor, '0.00') < 0;
                        @endphp
                        <tr class="transition-colors {{ $item->isDibatalkan() ? 'bg-[var(--color-danger-row)]' : 'hover:bg-[#F6F8FB]' }}">
                            <td class="tabular px-4 py-3 font-mono font-bold text-[var(--color-aglin-navy)] whitespace-nowrap">
                                <a href="{{ route('transaksi.show', $item) }}" class="hover:underline">
                                    {{ $item->no_faktur }}
                                </a>
                            </td>
                            <td class="tabular px-4 py-3 text-[var(--color-ink-secondary)]">
                                {{ $item->tanggal_transaksi?->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3 text-[var(--color-ink-primary)]">
                                {{ $item->pelanggan?->nama_pelanggan ?? 'Umum' }}
                            </td>
                            <td class="px-4 py-3 text-[var(--color-ink-secondary)]">
                                {{ $item->user?->nama_lengkap ?? '-' }}
                            </td>
                            <td class="tabular px-4 py-3 text-right font-semibold text-[var(--color-ink-primary)]">
                                {{ Money::formatRupiah((string) $item->total_akhir) }}
                            </td>
                            @if ($isOwner)
                                <td class="tabular px-4 py-3 text-right text-[var(--color-ink-secondary)]">
                                    {{ Money::formatRupiah((string) $item->total_modal) }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-semibold {{ $rugi ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-success-text)]' }}">
                                    {{ Money::formatRupiah($labaKotor) }}
                                </td>
                            @endif
                            <td class="tabular px-4 py-3 text-right font-semibold {{ bccomp((string) $item->sisa_piutang, '0', 2) > 0 ? 'text-[var(--color-warning-text)]' : 'text-[var(--color-ink-secondary)]' }}">
                                {{ Money::formatRupiah((string) $item->sisa_piutang) }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-badge-status :status="$item->status_pembayaran" />
                            </td>
                            <td class="w-[148px] px-4 py-3 whitespace-nowrap">
                                <x-badge-status :status="$item->status_barang" />
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-badge-status :status="$item->statusTampilan()" />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="trx-actions inline-flex items-center justify-end gap-1.5 whitespace-nowrap">
                                    <a
                                        href="{{ route('transaksi.show', $item) }}"
                                        class="motion-press inline-flex h-7 items-center rounded-[8px] border border-[var(--color-border-strong)] bg-white px-2.5 text-[11px] font-semibold text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)] active:scale-[0.97]"
                                    >
                                        Detail
                                    </a>
                                    <a
                                        href="{{ route('nota.download', $item) }}"
                                        class="motion-press inline-flex h-7 items-center rounded-[8px] border border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] px-2.5 text-[11px] font-semibold text-[var(--color-aglin-navy)] hover:bg-[var(--color-aglin-navy)] hover:text-white active:scale-[0.97]"
                                    >
                                        Nota
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isOwner ? 12 : 10 }}" class="px-4 py-10 text-center text-sm text-[var(--color-ink-secondary)]">
                                Belum ada transaksi yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>

        @if ($transaksi->hasPages())
            <div class="pt-2">
                {{ $transaksi->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
