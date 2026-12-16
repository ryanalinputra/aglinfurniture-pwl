<x-layouts.app title="Barang Keluar Non-Jual">
    @php
        $hasFilters = $filters['q'] !== '' || $filters['alasan'] !== '' || $filters['dari'] !== '' || $filters['sampai'] !== '';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Riwayat Barang Keluar Non-Jual
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Pengurangan stok di luar transaksi penjualan (rusak, display, hilang, retur supplier) tanpa mengubah HPP modal barang.
                </p>
            </div>
            <a
                href="{{ route('owner.barang-keluar.create') }}"
                class="motion-press inline-flex h-9 shrink-0 items-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
            >
                <x-lucide-plus class="ui-icon size-[15px]" stroke-width="2" />
                Catat Barang Keluar
            </a>
        </div>

        <form method="GET" action="{{ route('owner.barang-keluar.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="relative flex items-center sm:col-span-2">
                <x-lucide-search class="ui-icon pointer-events-none absolute left-3 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari kode keluar, barang, atau keterangan..."
                    class="input h-[38px] w-full pr-3 pl-9 text-sm"
                >
            </div>
            <div>
                <select name="alasan" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Alasan</option>
                    @foreach ($alasanOptions as $alasan)
                        <option value="{{ $alasan->value }}" @selected($filters['alasan'] === $alasan->value)>
                            {{ $alasan->value }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <input
                    type="date"
                    name="dari"
                    value="{{ $filters['dari'] }}"
                    title="Dari tanggal keluar"
                    class="input tabular h-[38px] w-full px-3 text-sm"
                >
            </div>
            <div class="flex items-center gap-2">
                <input
                    type="date"
                    name="sampai"
                    value="{{ $filters['sampai'] }}"
                    title="Sampai tanggal keluar"
                    class="input tabular h-[38px] w-full px-3 text-sm"
                >
                <button
                    type="submit"
                    class="motion-press inline-flex h-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Filter
                </button>
                @if ($hasFilters)
                    <a
                        href="{{ route('owner.barang-keluar.index') }}"
                        title="Reset filter"
                        class="motion-press inline-flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white text-[var(--color-ink-secondary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                        aria-label="Reset filter"
                    >
                        <x-lucide-rotate-cw class="ui-icon size-3.5" stroke-width="1.9" />
                    </a>
                @endif
            </div>
        </form>

        <div class="surface overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-xs font-semibold text-[var(--color-ink-secondary)]">
                            <th class="px-4 py-3 whitespace-nowrap">Kode Keluar</th>
                            <th class="px-4 py-3 whitespace-nowrap">Tanggal</th>
                            <th class="px-4 py-3 whitespace-nowrap">Barang</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Jumlah</th>
                            <th class="px-4 py-3 whitespace-nowrap">Alasan</th>
                            <th class="px-4 py-3 whitespace-nowrap">Keterangan</th>
                            <th class="px-4 py-3 whitespace-nowrap">Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @forelse ($barangKeluars as $keluar)
                            <tr class="transition-colors hover:bg-[#F6F8FB]">
                                <td class="tabular px-4 py-3 font-mono text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] whitespace-nowrap">
                                    {{ $keluar->kode_keluar }}
                                </td>
                                <td class="tabular px-4 py-3 text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ $keluar->tanggal_keluar?->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3 font-medium text-[var(--color-ink-primary)]">
                                    {{ $keluar->barang?->nama_barang ?? '-' }}
                                    @if ($keluar->barang?->tipe_barang)
                                        <span class="ml-1 text-xs text-[var(--color-ink-muted)]">{{ $keluar->barang->tipe_barang }}</span>
                                    @endif
                                </td>
                                <td class="tabular px-4 py-3 text-right font-bold text-[var(--color-danger-text)]">
                                    -{{ $keluar->jumlah_keluar }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$keluar->alasan_keluar" />
                                </td>
                                <td class="px-4 py-3 text-[var(--color-ink-secondary)]">
                                    {{ $keluar->keterangan ?: '—' }}
                                </td>
                                <td class="px-4 py-3 text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ $keluar->user?->nama_lengkap ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">
                                    Belum ada catatan barang keluar non-jual.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($barangKeluars->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-4 py-3">
                    {{ $barangKeluars->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
