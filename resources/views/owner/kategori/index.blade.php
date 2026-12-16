<x-layouts.app title="Kategori Produk">
    <div class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Kategori &amp; Label Atribut
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Atur maksimal 3 label atribut dinamis per kategori untuk mempercepat pengisian dan filter katalog produk.
                </p>
            </div>
            <a
                href="{{ route('owner.kategori.create') }}"
                class="motion-press inline-flex h-9 shrink-0 items-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] transition-colors duration-150 hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
            >
                <x-lucide-plus class="ui-icon size-[15px]" stroke-width="2" />
                Tambah Kategori
            </a>
        </div>

        <form method="GET" action="{{ route('owner.kategori.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <div class="relative flex flex-1 items-center sm:max-w-md">
                <x-lucide-search class="ui-icon pointer-events-none absolute left-3 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="text"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Cari nama kategori atau label atribut..."
                    class="input h-[38px] w-full pr-3 pl-9 text-sm"
                >
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="motion-press inline-flex h-[38px] items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Cari
                </button>
                @if ($q !== '')
                    <a
                        href="{{ route('owner.kategori.index') }}"
                        title="Reset pencarian"
                        class="motion-press inline-flex h-[38px] w-[38px] items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white text-[var(--color-ink-secondary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-ink-primary)] active:scale-[0.97]"
                        aria-label="Reset pencarian"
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
                            <th class="px-4 py-3 whitespace-nowrap">Nama Kategori</th>
                            <th class="px-4 py-3 whitespace-nowrap">Label Atribut (Maks. 3)</th>
                            <th class="px-4 py-3 whitespace-nowrap">Keterangan</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Jumlah Barang</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @forelse ($kategoriList as $item)
                            @php
                                $labels = $item->labelAtributAktif();
                            @endphp
                            <tr class="transition-colors hover:bg-[#F6F8FB]">
                                <td class="px-4 py-3 font-semibold text-[var(--color-ink-primary)]">
                                    {{ $item->nama_kategori }}
                                </td>
                                <td class="px-4 py-3">
                                    @if (count($labels) > 0)
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($labels as $slot => $label)
                                                <span class="inline-flex items-center gap-1 rounded-[6px] border border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] px-2 py-0.5 text-xs font-semibold text-[var(--color-aglin-navy)]">
                                                    <span class="text-[10px] opacity-70">#{{ $slot }}</span>
                                                    {{ $label }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-[var(--color-ink-muted)]">Tanpa atribut khusus</span>
                                    @endif
                                </td>
                                <td class="max-w-xs truncate px-4 py-3 text-[var(--color-ink-secondary)]">
                                    {{ $item->keterangan ?: '—' }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-semibold text-[var(--color-ink-primary)]">
                                    {{ $item->barang_count }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('owner.kategori.edit', $item) }}"
                                            class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-2 text-xs font-semibold text-[var(--color-ink-primary)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                                        >
                                            <x-lucide-square-pen class="ui-icon size-3.5" stroke-width="1.9" />
                                            Ubah
                                        </a>

                                        <form method="POST" action="{{ route('owner.kategori.destroy', $item) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                @disabled($item->barang_count > 0)
                                                title="{{ $item->barang_count > 0 ? 'Kategori sedang digunakan oleh barang' : 'Hapus kategori' }}"
                                                class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] bg-[var(--color-danger-bg)] px-2.5 text-xs font-semibold text-[var(--color-danger-text)] transition-colors hover:bg-[var(--color-danger-border)]/50 active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-45"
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
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">
                                    Belum ada kategori produk.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($kategoriList->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-4 py-3">
                    {{ $kategoriList->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
