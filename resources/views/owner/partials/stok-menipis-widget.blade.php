@props([
    'stokMenipis' => null,
])

@php
    $data = $stokMenipis ?? app(\App\Services\Inventori\InventoriService::class)->ringkasanStokMenipis(5);
@endphp

<div class="surface overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--color-border-subtle)] px-3.5 py-3 sm:px-4">
        <div class="flex items-center gap-2">
            <x-lucide-triangle-alert class="ui-icon size-4 text-[var(--color-warning-text)]" stroke-width="2" />
            <h3 class="text-[13px] font-bold text-[var(--color-ink-primary)] sm:text-sm">Peringatan Stok Menipis</h3>
            @if ($data['total'] > 0)
                <span class="tabular rounded-full bg-[var(--color-danger-bg)] px-2 py-0.5 text-xs font-bold text-[var(--color-danger-text)]">
                    {{ $data['total'] }}
                </span>
            @endif
        </div>
        <a
            href="{{ route('owner.stok-menipis.index') }}"
            class="text-xs font-semibold text-[var(--color-aglin-navy)] hover:underline"
        >
            Lihat Semua
        </a>
    </div>

    <div class="divide-y divide-[var(--color-border-subtle)]">
        @forelse ($data['items'] as $item)
            @php
                $isHabis = $item->stok === 0;
            @endphp
            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 sm:px-4 sm:py-3 {{ $isHabis ? 'bg-[var(--color-danger-row)]' : '' }}">
                <div class="min-w-0">
                    <div class="truncate text-[13px] font-semibold text-[var(--color-ink-primary)] sm:text-sm">
                        {{ $item->nama_barang }}
                        @if ($item->tipe_barang)
                            <span class="font-normal text-[var(--color-ink-muted)]">· {{ $item->tipe_barang }}</span>
                        @endif
                    </div>
                    <div class="tabular mt-0.5 text-xs text-[var(--color-ink-secondary)]">
                        {{ $item->kategori?->nama_kategori ?? '-' }} · Min {{ $item->stok_minimum }}
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    @if ($isHabis)
                        <x-badge-status status="Habis">0 · Habis</x-badge-status>
                    @else
                        <x-badge-status status="Menipis">{{ $item->stok }} unit</x-badge-status>
                    @endif
                    <a
                        href="{{ route('owner.barang-masuk.create', ['id_barang' => $item->id_barang]) }}"
                        class="motion-press inline-flex h-8 items-center rounded-[8px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs font-semibold text-[var(--color-ink-primary)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97] sm:h-7 sm:px-2"
                    >
                        Restok
                    </a>
                </div>
            </div>
        @empty
            <div class="px-4 py-6 text-center text-sm text-[var(--color-ink-muted)]">
                Semua stok barang aman di atas batas minimum.
            </div>
        @endforelse
    </div>
</div>
