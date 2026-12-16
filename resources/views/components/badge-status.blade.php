@props([
    'status' => null,
    'variant' => null,
])

@php
    $rawStatus = $status instanceof \BackedEnum ? $status->value : (string) $status;

    $resolvedVariant = $variant ?? match ($rawStatus) {
        'Lunas', 'Selesai', 'Aktif', 'Sudah Diambil', 'Sudah Dikirim', 'Cash', 'Transfer' => 'success',
        'Belum Lunas', 'Menipis', 'Tempo', 'Belum Diambil', 'Belum Dikirim', 'Bayar Nanti' => 'warning',
        'Dibatalkan', 'Habis', 'Nonaktif', 'Rusak', 'Hilang' => 'danger',
        'Dikirim', 'Sedang Dikirim', 'Diproses', 'Bonus', 'Kasir', 'Display', 'Retur Supplier' => 'info',
        'Owner' => 'primary',
        default => 'neutral',
    };

    $classes = match ($resolvedVariant) {
        'success' => 'bg-[var(--color-success-bg)] text-[var(--color-success-text)] border-[var(--color-success-border)]',
        'warning' => 'bg-[var(--color-warning-bg)] text-[var(--color-warning-text)] border-[var(--color-warning-border)]',
        'danger' => 'bg-[var(--color-danger-bg)] text-[var(--color-danger-text)] border-[var(--color-danger-border)]',
        'info' => 'bg-[var(--color-info-bg)] text-[var(--color-info-text)] border-[var(--color-info-border)]',
        'primary' => 'bg-[var(--color-aglin-navy-soft)] text-[var(--color-aglin-navy)] border-[var(--color-aglin-navy-border)]',
        default => 'bg-[var(--color-surface-subtle)] text-[var(--color-ink-secondary)] border-[var(--color-border-subtle)]',
    };
@endphp

<span {{ $attributes->merge([
    'class' => "inline-flex items-center whitespace-nowrap rounded-full border px-2 py-0.5 text-[11px] font-semibold leading-tight sm:px-2.5 sm:text-xs {$classes}",
]) }}>
    {{ trim((string) $slot) !== '' ? $slot : $rawStatus }}
</span>
