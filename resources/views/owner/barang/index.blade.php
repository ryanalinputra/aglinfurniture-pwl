<x-layouts.app title="Daftar Barang">
    @php
        $hasFilters = $filters['q'] !== '' || $filters['kategori'] !== '' || $filters['status_stok'] !== '';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Daftar Barang
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Kelola katalog produk satuan. Barang dengan stok <span class="font-semibold text-[var(--color-danger-text)]">0 · Habis</span> otomatis tampil di urutan teratas.
                </p>
            </div>
            <a
                href="{{ route('owner.barang.create') }}"
                class="motion-press inline-flex h-9 shrink-0 items-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] transition-colors duration-150 hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
            >
                <x-lucide-plus class="ui-icon size-[15px]" stroke-width="2" />
                Tambah Barang
            </a>
        </div>

        <form method="GET" action="{{ route('owner.barang.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div class="relative flex items-center sm:col-span-2">
                <x-lucide-search class="ui-icon pointer-events-none absolute left-3 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama barang, tipe, atau atribut..."
                    class="input h-[38px] w-full pr-3 pl-9 text-sm"
                >
            </div>
            <div>
                <select name="kategori" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat->id_kategori }}" @selected((string) $filters['kategori'] === (string) $kat->id_kategori)>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <select name="status_stok" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Stok</option>
                    <option value="habis" @selected($filters['status_stok'] === 'habis')>0 · Habis</option>
                    <option value="menipis" @selected($filters['status_stok'] === 'menipis')>Menipis</option>
                    <option value="aman" @selected($filters['status_stok'] === 'aman')>Stok Aman</option>
                </select>
                <button
                    type="submit"
                    class="motion-press inline-flex h-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Filter
                </button>
                @if ($hasFilters)
                    <a
                        href="{{ route('owner.barang.index') }}"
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
            {{-- Daftar Kartu Khusus Mobile (< 768px) --}}
            <div class="divide-y divide-[var(--color-border-subtle)] md:hidden">
                @forelse ($barangList as $item)
                    @php
                        $isHabis = $item->stok === 0;
                        $isMenipis = $item->stok > 0 && $item->stok <= $item->stok_minimum;
                        $fotoUrl = is_string($item->foto_produk) && $item->foto_produk !== ''
                            ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->foto_produk)
                            : null;
                        $labels = $item->kategori?->labelAtributAktif() ?? [];
                    @endphp
                    <div class="space-y-3 p-4 {{ $isHabis ? 'bg-[var(--color-danger-row)]' : '' }}">
                        <div class="flex items-start gap-3">
                            <div class="flex h-14 w-[74px] shrink-0 items-center justify-center overflow-hidden rounded-[10px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
                                @if ($fotoUrl)
                                    <img src="{{ $fotoUrl }}" alt="{{ $item->nama_barang }}" class="h-full w-full object-cover" loading="lazy">
                                @else
                                    <x-lucide-box class="ui-icon size-5 text-[var(--color-ink-muted)]" stroke-width="1.6" />
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-1.5">
                                    <div class="text-sm font-bold text-[var(--color-ink-primary)] break-words">
                                        {{ $item->nama_barang }}
                                    </div>
                                    @if ($isHabis)
                                        <x-badge-status status="Habis">0 · Habis</x-badge-status>
                                    @elseif ($isMenipis)
                                        <x-badge-status status="Menipis">{{ $item->stok }} (Min {{ $item->stok_minimum }})</x-badge-status>
                                    @else
                                        <span class="tabular rounded-full border border-[var(--color-border-subtle)] bg-white px-2 py-0.5 text-[11px] font-semibold text-[var(--color-ink-primary)]">
                                            Stok: {{ $item->stok }}
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-0.5 text-xs text-[var(--color-ink-secondary)]">
                                    {{ $item->kategori?->nama_kategori ?? '—' }}@if ($item->tipe_barang) · {{ $item->tipe_barang }}@endif
                                </div>
                                @if (count($labels) > 0)
                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                        @foreach ($labels as $slot => $label)
                                            @php $val = $item->{"nilai_atribut_{$slot}"}; @endphp
                                            @if ($val)
                                                <span class="inline-flex items-center rounded-[6px] border border-[var(--color-border-subtle)] bg-white px-1.5 py-0.5 text-[11px] font-medium text-[var(--color-ink-secondary)]">
                                                    {{ $label }}: {{ $val }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 rounded-[12px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-2.5 text-xs">
                            <div>
                                <div class="text-[11px] text-[var(--color-ink-secondary)]">Harga Modal</div>
                                <div class="tabular font-semibold text-[var(--color-ink-secondary)]">
                                    {{ \App\Support\Money::formatRupiah((string) $item->harga_modal) }}
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] text-[var(--color-ink-secondary)]">Harga Jual</div>
                                <div class="tabular font-bold text-[var(--color-ink-primary)]">
                                    {{ \App\Support\Money::formatRupiah((string) $item->harga_jual) }}
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <a
                                href="{{ route('owner.barang.edit', $item) }}"
                                class="motion-press inline-flex h-10 items-center justify-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3 text-xs font-semibold text-[var(--color-ink-primary)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                            >
                                <x-lucide-square-pen class="ui-icon size-3.5" stroke-width="1.9" />
                                Ubah
                            </a>

                            <form method="POST" action="{{ route('owner.barang.destroy', $item) }}" class="flex">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="motion-press inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-[10px] bg-[var(--color-danger-bg)] px-3 text-xs font-semibold text-[var(--color-danger-text)] transition-colors hover:bg-[var(--color-danger-border)]/50 active:scale-[0.97]"
                                >
                                    <x-lucide-trash-2 class="ui-icon size-3.5" stroke-width="1.8" />
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">
                        Belum ada data barang yang sesuai filter.
                    </div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto md:block">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-xs font-semibold text-[var(--color-ink-secondary)]">
                            <th class="px-4 py-3 whitespace-nowrap">Produk &amp; Atribut</th>
                            <th class="px-4 py-3 whitespace-nowrap">Kategori</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Harga Modal</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Harga Jual</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Stok</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @forelse ($barangList as $item)
                            @php
                                $isHabis = $item->stok === 0;
                                $isMenipis = $item->stok > 0 && $item->stok <= $item->stok_minimum;
                                $fotoUrl = is_string($item->foto_produk) && $item->foto_produk !== ''
                                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->foto_produk)
                                    : null;
                                $labels = $item->kategori?->labelAtributAktif() ?? [];
                            @endphp
                            <tr class="transition-colors hover:bg-[#F6F8FB] {{ $isHabis ? 'row-danger bg-[var(--color-danger-row)]' : '' }}">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-12 w-16 shrink-0 items-center justify-center overflow-hidden rounded-[10px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
                                            @if ($fotoUrl)
                                                <img src="{{ $fotoUrl }}" alt="{{ $item->nama_barang }}" class="h-full w-full object-cover" loading="lazy">
                                            @else
                                                <x-lucide-box class="ui-icon size-5 text-[var(--color-ink-muted)]" stroke-width="1.6" />
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-[var(--color-ink-primary)]">
                                                {{ $item->nama_barang }}
                                                @if ($item->tipe_barang)
                                                    <span class="ml-1 font-medium text-[var(--color-ink-secondary)]">· {{ $item->tipe_barang }}</span>
                                                @endif
                                            </div>
                                            @if (count($labels) > 0)
                                                <div class="mt-1 flex flex-wrap gap-1">
                                                    @foreach ($labels as $slot => $label)
                                                        @php $val = $item->{"nilai_atribut_{$slot}"}; @endphp
                                                        @if ($val)
                                                            <span class="inline-flex items-center rounded-[6px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-1.5 py-0.5 text-[11px] font-medium text-[var(--color-ink-secondary)]">
                                                                {{ $label }}: {{ $val }}
                                                            </span>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ $item->kategori?->nama_kategori ?? '—' }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-medium text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ \App\Support\Money::formatRupiah((string) $item->harga_modal) }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-semibold text-[var(--color-ink-primary)] whitespace-nowrap">
                                    {{ \App\Support\Money::formatRupiah((string) $item->harga_jual) }}
                                </td>
                                <td class="tabular px-4 py-3 text-right whitespace-nowrap">
                                    @if ($isHabis)
                                        <x-badge-status status="Habis">0 · Habis</x-badge-status>
                                    @elseif ($isMenipis)
                                        <x-badge-status status="Menipis">{{ $item->stok }} (Min {{ $item->stok_minimum }})</x-badge-status>
                                    @else
                                        <span class="font-semibold text-[var(--color-ink-primary)]">{{ $item->stok }}</span>
                                        <span class="text-xs text-[var(--color-ink-muted)]">/ min {{ $item->stok_minimum }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('owner.barang.edit', $item) }}"
                                            class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-2 text-xs font-semibold text-[var(--color-ink-primary)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                                        >
                                            <x-lucide-square-pen class="ui-icon size-3.5" stroke-width="1.9" />
                                            Ubah
                                        </a>

                                        <form method="POST" action="{{ route('owner.barang.destroy', $item) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] bg-[var(--color-danger-bg)] px-2.5 text-xs font-semibold text-[var(--color-danger-text)] transition-colors hover:bg-[var(--color-danger-border)]/50 active:scale-[0.97]"
                                            >
                                                <x-lucide-trash-2 class="ui-icon size-3.5" stroke-width="1.8" />
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">
                                    Belum ada data barang yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($barangList->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-4 py-3">
                    {{ $barangList->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
