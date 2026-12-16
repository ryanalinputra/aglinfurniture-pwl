@use('App\Support\Money')

@props([
    'ringkasanHutang' => null,
    'jatuhTempoItems' => null,
])

@php
    $summary = $ringkasanHutang ?? app(\App\Services\Inventori\InventoriService::class)->ringkasanHutangSupplier();
    $items = $jatuhTempoItems ?? \App\Models\BarangMasuk::query()
        ->with('supplier')
        ->belumLunas()
        ->orderByRaw('CASE WHEN jatuh_tempo IS NOT NULL AND jatuh_tempo < ? THEN 0 ELSE 1 END ASC', [today()->toDateString()])
        ->orderBy('jatuh_tempo')
        ->limit(5)
        ->get();
@endphp

<div class="surface overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--color-border-subtle)] px-3.5 py-3 sm:px-4">
        <div class="flex items-center gap-2">
            <x-lucide-wallet class="ui-icon size-4 text-[var(--color-aglin-navy)]" stroke-width="2" />
            <h3 class="text-[13px] font-bold text-[var(--color-ink-primary)] sm:text-sm">Hutang Supplier Jatuh Tempo</h3>
            @if ($summary['lewat_jatuh_tempo_count'] > 0)
                <span class="tabular rounded-full bg-[var(--color-danger-bg)] px-2 py-0.5 text-xs font-bold text-[var(--color-danger-text)]">
                    {{ $summary['lewat_jatuh_tempo_count'] }} terlambat
                </span>
            @endif
        </div>
        <a
            href="{{ route('owner.hutang-supplier.index') }}"
            class="text-xs font-semibold text-[var(--color-aglin-navy)] hover:underline"
        >
            Kelola Hutang
        </a>
    </div>

    <div class="divide-y divide-[var(--color-border-subtle)]">
        @forelse ($items as $item)
            @php
                $isLewatTempo = $item->jatuh_tempo !== null && $item->jatuh_tempo->isBefore(today());
            @endphp
            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 sm:px-4 sm:py-3 {{ $isLewatTempo ? 'bg-[var(--color-danger-row)]' : '' }}">
                <div class="min-w-0">
                    <div class="truncate text-[13px] font-semibold text-[var(--color-ink-primary)] sm:text-sm">
                        <a href="{{ route('owner.barang-masuk.show', $item) }}" class="hover:underline">
                            {{ $item->no_nota_beli }}
                        </a>
                        <span class="font-normal text-[var(--color-ink-secondary)]">· {{ $item->supplier?->nama_supplier ?? '-' }}</span>
                    </div>
                    <div class="tabular mt-0.5 text-xs {{ $isLewatTempo ? 'font-semibold text-[var(--color-danger-text)]' : 'text-[var(--color-ink-muted)]' }}">
                        Jatuh tempo: {{ $item->jatuh_tempo?->format('d/m/Y') ?? '—' }}
                    </div>
                </div>
                <div class="tabular shrink-0 text-right text-[13px] font-bold sm:text-sm {{ $isLewatTempo ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-ink-primary)]' }}">
                    {{ Money::formatRupiah($item->sisa_hutang) }}
                </div>
            </div>
        @empty
            <div class="px-4 py-6 text-center text-sm text-[var(--color-ink-muted)]">
                Tidak ada tagihan hutang supplier yang belum lunas.
            </div>
        @endforelse
    </div>
</div>
