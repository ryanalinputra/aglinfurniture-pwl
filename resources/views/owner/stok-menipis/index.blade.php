@use('App\Support\Money')

<x-layouts.app title="Peringatan Stok Menipis">
    @php
        $hasFilters = $filters['q'] !== '' || $filters['kondisi'] !== 'semua';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Peringatan Stok Menipis & Habis
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Menampilkan barang dengan stok kurang dari atau sama dengan batas minimum. Barang berstok <strong>0 · Habis</strong> selalu ditempatkan di urutan paling atas.
                </p>
            </div>
            <a
                href="{{ route('owner.barang-masuk.create') }}"
                class="motion-press inline-flex h-9 shrink-0 items-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
            >
                <x-lucide-download class="ui-icon size-[15px]" stroke-width="2" />
                Restok Barang Masuk
            </a>
        </div>

        <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
            <div class="kpi-cell p-3 sm:p-4 {{ $ringkasan['habis_count'] > 0 ? 'border-[var(--color-danger-border)] bg-[var(--color-danger-row)]' : '' }}">
                <div class="text-[11px] font-medium text-[var(--color-ink-muted)] sm:text-xs">Stok 0 · Habis</div>
                <div class="tabular mt-1.5 text-base font-bold sm:text-xl {{ $ringkasan['habis_count'] > 0 ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-ink-primary)]' }}">
                    {{ $ringkasan['habis_count'] }} barang
                </div>
            </div>
            <div class="kpi-cell p-3 sm:p-4">
                <div class="text-[11px] font-medium text-[var(--color-ink-muted)] sm:text-xs">Total Perlu Restok (Stok ≤ Minimum)</div>
                <div class="tabular mt-1.5 text-base font-bold text-[var(--color-warning-text)] sm:text-xl">
                    {{ $ringkasan['total'] }} barang
                </div>
            </div>
        </div>

        <form method="GET" action="{{ route('owner.stok-menipis.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="relative flex items-center">
                <x-lucide-search class="ui-icon pointer-events-none absolute left-3 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama barang, tipe, atau kategori..."
                    class="input h-[38px] w-full pr-3 pl-9 text-sm"
                >
            </div>
            <div>
                <select name="kondisi" class="select h-[38px] w-full px-3 text-sm">
                    <option value="semua" @selected($filters['kondisi'] === 'semua')>Semua Perlu Restok</option>
                    <option value="habis" @selected($filters['kondisi'] === 'habis')>Hanya 0 · Habis</option>
                    <option value="menipis" @selected($filters['kondisi'] === 'menipis')>Hanya Menipis (&gt; 0)</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="motion-press inline-flex h-[38px] flex-1 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Filter
                </button>
                @if ($hasFilters)
                    <a
                        href="{{ route('owner.stok-menipis.index') }}"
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
                            <th class="px-4 py-3 whitespace-nowrap">Barang</th>
                            <th class="px-4 py-3 whitespace-nowrap">Kategori</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Stok Saat Ini</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Stok Minimum</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Selisih</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">HPP Modal</th>
                            <th class="px-4 py-3 whitespace-nowrap">Kondisi</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @forelse ($barangs as $barang)
                            @php
                                $isHabis = $barang->stok === 0;
                                $selisih = max(0, $barang->stok_minimum - $barang->stok);
                            @endphp
                            <tr class="transition-colors hover:bg-[#F6F8FB] {{ $isHabis ? 'bg-[var(--color-danger-row)]' : '' }}">
                                <td class="px-4 py-3 font-semibold text-[var(--color-ink-primary)]">
                                    {{ $barang->nama_barang }}
                                    @if ($barang->tipe_barang)
                                        <span class="ml-1 text-xs font-normal text-[var(--color-ink-muted)]">{{ $barang->tipe_barang }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[var(--color-ink-secondary)]">
                                    {{ $barang->kategori?->nama_kategori ?? '-' }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-bold {{ $isHabis ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-warning-text)]' }}">
                                    {{ $barang->stok }}
                                </td>
                                <td class="tabular px-4 py-3 text-right text-[var(--color-ink-secondary)]">
                                    {{ $barang->stok_minimum }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-semibold text-[var(--color-ink-primary)]">
                                    -{{ $selisih }}
                                </td>
                                <td class="tabular px-4 py-3 text-right text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ Money::formatRupiah($barang->harga_modal) }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($isHabis)
                                        <x-badge-status status="Habis">0 · Habis</x-badge-status>
                                    @else
                                        <x-badge-status status="Menipis" />
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a
                                        href="{{ route('owner.barang-masuk.create', ['id_barang' => $barang->id_barang]) }}"
                                        class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] px-2.5 text-xs font-semibold text-white hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                                    >
                                        <x-lucide-plus class="ui-icon size-3.5" stroke-width="2" />
                                        Restok
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">
                                    Seluruh barang berada di atas batas stok minimum.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($barangs->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-4 py-3">
                    {{ $barangs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
