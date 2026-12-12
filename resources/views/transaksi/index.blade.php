@use('App\Support\Money')

<x-layouts.app title="Riwayat Transaksi">
    <div class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[1.75rem] leading-[1.15] font-bold tracking-[-0.025em] text-[var(--color-ink-primary)]">
                    Riwayat Transaksi
                </h1>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Daftar faktur penjualan, status pembayaran DP, dan status pengambilan/pengiriman barang.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('transaksi.index') }}" class="grid grid-cols-1 gap-3 rounded-[16px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-4 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Cari Faktur / Pelanggan</label>
                <input
                    type="search"
                    name="q"
                    value="{{ $filter['q'] }}"
                    placeholder="No. faktur, nama, atau no. HP..."
                    class="h-9 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3 text-xs text-[var(--color-ink-primary)]"
                >
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Pembayaran</label>
                <select name="status_pembayaran" class="h-9 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs text-[var(--color-ink-primary)]">
                    <option value="">Semua</option>
                    @foreach ($statusPembayaranList as $status)
                        <option value="{{ $status->value }}" @selected($filter['status_pembayaran'] === $status->value)>
                            {{ $status->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Status Barang</label>
                <select name="status_barang" class="h-9 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs text-[var(--color-ink-primary)]">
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
                <input type="date" name="dari" value="{{ $filter['dari'] }}" class="h-9 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs text-[var(--color-ink-primary)]">
            </div>

            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Sampai</label>
                    <input type="date" name="sampai" value="{{ $filter['sampai'] }}" class="h-9 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs text-[var(--color-ink-primary)]">
                </div>
                <button type="submit" class="motion-press inline-flex h-9 items-center rounded-[10px] bg-[var(--color-aglin-navy)] px-3.5 text-xs font-semibold text-white hover:bg-[var(--color-aglin-navy-hover)]">
                    Filter
                </button>
            </div>
        </form>

        <div class="overflow-x-auto rounded-[16px] border border-[var(--color-border-subtle)] bg-white">
            <table class="w-full min-w-[820px] border-collapse text-left text-xs">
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
                        <th class="w-[132px] px-4 py-3">Status Barang</th>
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
                        <tr class="hover:bg-[var(--color-canvas-cloud)]/60">
                            <td class="tabular px-4 py-3 font-bold text-[var(--color-aglin-navy)]">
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
                            <td class="px-4 py-3">
                                <x-badge-status :status="$item->status_pembayaran" />
                            </td>
                            <td class="w-[132px] px-4 py-3">
                                <x-badge-status :status="$item->status_barang" />
                            </td>
                            <td class="px-4 py-3">
                                <x-badge-status :status="$item->status_transaksi" />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('transaksi.show', $item) }}"
                                        class="inline-flex h-7 items-center rounded-[8px] border border-[var(--color-border-strong)] bg-white px-2.5 text-[11px] font-semibold text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)]"
                                    >
                                        Detail
                                    </a>
                                    <a
                                        href="{{ route('nota.download', $item) }}"
                                        class="inline-flex h-7 items-center rounded-[8px] border border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] px-2.5 text-[11px] font-semibold text-[var(--color-aglin-navy)] hover:bg-[var(--color-aglin-navy)] hover:text-white"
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

        @if ($transaksi->hasPages())
            <div class="pt-2">
                {{ $transaksi->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
