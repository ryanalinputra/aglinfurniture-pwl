@use('App\Support\Money')

<x-layouts.app title="Barang Masuk">
    @php
        $hasFilters = $filters['q'] !== '' || $filters['metode'] !== '' || $filters['status'] !== '' || $filters['dari'] !== '' || $filters['sampai'] !== '';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Riwayat Barang Masuk
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Pencatatan pembelian stok dari supplier dan pembaruan otomatis HPP rata-rata tertimbang (WAC).
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <a
                    href="{{ route('owner.hutang-supplier.index') }}"
                    class="motion-press inline-flex h-9 items-center gap-2 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-3.5 pl-3 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    <x-lucide-wallet class="ui-icon size-[15px]" stroke-width="1.9" />
                    Hutang Supplier
                </a>
                <a
                    href="{{ route('owner.barang-masuk.create') }}"
                    class="motion-press inline-flex h-9 items-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-plus class="ui-icon size-[15px]" stroke-width="2" />
                    Catat Barang Masuk
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('owner.barang-masuk.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            <div class="relative flex items-center sm:col-span-2">
                <x-lucide-search class="ui-icon pointer-events-none absolute left-3 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari no. nota atau supplier..."
                    class="input h-[38px] w-full pr-3 pl-9 text-sm"
                >
            </div>
            <div>
                <select name="metode" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Metode</option>
                    @foreach ($metodeOptions as $metode)
                        <option value="{{ $metode->value }}" @selected($filters['metode'] === $metode->value)>
                            {{ $metode->value }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="status" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statusOptions as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                            {{ $status->value }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <input
                    type="date"
                    name="dari"
                    value="{{ $filters['dari'] }}"
                    title="Dari tanggal masuk"
                    class="input tabular h-[38px] w-full px-3 text-sm"
                >
            </div>
            <div class="flex items-center gap-2">
                <input
                    type="date"
                    name="sampai"
                    value="{{ $filters['sampai'] }}"
                    title="Sampai tanggal masuk"
                    class="input tabular h-[38px] w-full px-3 text-sm"
                >
                <button
                    type="submit"
                    class="motion-press inline-flex h-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Filter
                </button>
                @if ($hasFilters)
                    <a
                        href="{{ route('owner.barang-masuk.index') }}"
                        title="Reset filter"
                        class="motion-press inline-flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white text-[var(--color-ink-secondary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-ink-primary)] active:scale-[0.97]"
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
                            <th class="px-4 py-3 whitespace-nowrap">No. Nota Beli</th>
                            <th class="px-4 py-3 whitespace-nowrap">Tanggal</th>
                            <th class="px-4 py-3 whitespace-nowrap">Supplier</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Item</th>
                            <th class="px-4 py-3 whitespace-nowrap">Metode</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Total Beli</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Sisa Hutang</th>
                            <th class="px-4 py-3 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @forelse ($barangMasuks as $masuk)
                            @php
                                $isLewatTempo = $masuk->status_bayar === \App\Enums\StatusPembayaran::BelumLunas
                                    && $masuk->jatuh_tempo !== null
                                    && $masuk->jatuh_tempo->isBefore(today());
                            @endphp
                            <tr class="transition-colors hover:bg-[#F6F8FB] {{ $isLewatTempo ? 'bg-[var(--color-danger-row)]' : '' }}">
                                <td class="tabular px-4 py-3 font-mono text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                                    {{ $masuk->no_nota_beli }}
                                </td>
                                <td class="tabular px-4 py-3 text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ $masuk->tanggal_masuk?->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3 font-medium text-[var(--color-ink-primary)]">
                                    {{ $masuk->supplier?->nama_supplier ?? '-' }}
                                </td>
                                <td class="tabular px-4 py-3 text-center text-[var(--color-ink-secondary)]">
                                    {{ $masuk->detail_barang_masuk_count }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$masuk->metode_bayar" />
                                </td>
                                <td class="tabular px-4 py-3 text-right font-semibold text-[var(--color-ink-primary)] whitespace-nowrap">
                                    {{ Money::formatRupiah($masuk->total_beli) }}
                                </td>
                                <td class="tabular px-4 py-3 text-right whitespace-nowrap {{ $isLewatTempo ? 'font-bold text-[var(--color-danger-text)]' : 'text-[var(--color-ink-secondary)]' }}">
                                    {{ Money::formatRupiah($masuk->sisa_hutang) }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$masuk->status_bayar" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a
                                        href="{{ route('owner.barang-masuk.show', $masuk) }}"
                                        class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs font-semibold text-[var(--color-ink-primary)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">
                                    Belum ada catatan barang masuk yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($barangMasuks->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-4 py-3">
                    {{ $barangMasuks->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
