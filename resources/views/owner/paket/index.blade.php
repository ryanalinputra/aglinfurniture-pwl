<x-layouts.app title="Paket Bundling">
    @php
        $hasFilters = $filters['q'] !== '' || $filters['status'] !== '';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Paket Bundling
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Gabungkan beberapa barang satuan menjadi satu paket penjualan dengan stok efektif otomatis.
                </p>
            </div>
            <a
                href="{{ route('owner.paket.create') }}"
                class="motion-press inline-flex h-9 shrink-0 items-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] transition-colors duration-150 hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
            >
                <x-lucide-plus class="ui-icon size-[15px]" stroke-width="2" />
                Buat Paket Baru
            </a>
        </div>

        <form method="GET" action="{{ route('owner.paket.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="relative flex items-center sm:col-span-2">
                <x-lucide-search class="ui-icon pointer-events-none absolute left-3 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama paket bundling..."
                    class="input h-[38px] w-full pr-3 pl-9 text-sm"
                >
            </div>
            <div class="flex items-center gap-2">
                <select name="status" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
                </select>
                <button
                    type="submit"
                    class="motion-press inline-flex h-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Filter
                </button>
                @if ($hasFilters)
                    <a
                        href="{{ route('owner.paket.index') }}"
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
                            <th class="px-4 py-3 whitespace-nowrap">Paket &amp; Komponen</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Modal Paket</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Harga Paket</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Stok Efektif</th>
                            <th class="px-4 py-3 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @forelse ($paketList as $paket)
                            @php
                                $stokEfektif = $paket->stokEfektif();
                                $totalModal = $paket->hitungTotalModalPaket();
                                $fotoUrl = is_string($paket->foto_paket) && $paket->foto_paket !== ''
                                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($paket->foto_paket)
                                    : null;
                            @endphp
                            <tr class="transition-colors hover:bg-[#F6F8FB] {{ ! $paket->status_aktif ? 'bg-[var(--color-canvas-cloud)]/60' : '' }}">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-12 w-16 shrink-0 items-center justify-center overflow-hidden rounded-[10px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
                                            @if ($fotoUrl)
                                                <img src="{{ $fotoUrl }}" alt="{{ $paket->nama_paket }}" class="h-full w-full object-cover" loading="lazy">
                                            @else
                                                <x-lucide-layers class="ui-icon size-5 text-[var(--color-ink-muted)]" stroke-width="1.6" />
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-[var(--color-ink-primary)]">
                                                {{ $paket->nama_paket }}
                                            </div>
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @foreach ($paket->detailPaket as $detail)
                                                    <span class="inline-flex items-center rounded-[6px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-1.5 py-0.5 text-[11px] font-medium text-[var(--color-ink-secondary)]">
                                                        {{ $detail->barang?->nama_barang ?? 'Barang' }} × {{ $detail->jumlah_item }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="tabular px-4 py-3 text-right font-medium text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ \App\Support\Money::formatRupiah($totalModal) }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-semibold text-[var(--color-ink-primary)] whitespace-nowrap">
                                    {{ \App\Support\Money::formatRupiah((string) $paket->harga_paket) }}
                                </td>
                                <td class="tabular px-4 py-3 text-right whitespace-nowrap">
                                    @if ($stokEfektif === 0)
                                        <x-badge-status status="Habis">0 · Habis</x-badge-status>
                                    @else
                                        <span class="font-semibold text-[var(--color-ink-primary)]">{{ $stokEfektif }} paket</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$paket->status_aktif ? 'Aktif' : 'Nonaktif'" />
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('owner.paket.edit', $paket) }}"
                                            class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-2 text-xs font-semibold text-[var(--color-ink-primary)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                                        >
                                            <x-lucide-square-pen class="ui-icon size-3.5" stroke-width="1.9" />
                                            Ubah
                                        </a>

                                        <form method="POST" action="{{ route('owner.paket.toggle-aktif', $paket) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="motion-press inline-flex h-8 items-center rounded-[10px] px-2.5 text-xs font-semibold transition-colors active:scale-[0.97] {{ $paket->status_aktif ? 'bg-[var(--color-warning-bg)] text-[var(--color-warning-text)] hover:bg-[var(--color-warning-border)]/60' : 'bg-[var(--color-success-bg)] text-[var(--color-success-text)] hover:bg-[var(--color-success-border)]/60' }}"
                                            >
                                                {{ $paket->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('owner.paket.destroy', $paket) }}">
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
                                    Belum ada paket bundling yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($paketList->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-4 py-3">
                    {{ $paketList->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
