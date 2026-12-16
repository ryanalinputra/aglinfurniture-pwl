@php
    $user = auth()->user();
    $namaLengkap = $user?->nama_lengkap ?? 'Pengguna';
    $inisial = collect(explode(' ', trim($namaLengkap)))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $inisial = $inisial !== '' ? $inisial : 'AF';
@endphp

<header class="topbar flex h-[68px] shrink-0 items-center justify-between gap-2 px-2.5 pt-3 pb-2 sm:gap-3 sm:px-3 min-[961px]:pr-5 min-[961px]:pl-1">
    <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
        <button
            type="button"
            x-on:click="sidebarOpen = true"
            class="topbar-circle-btn motion-press inline-flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-full border border-transparent bg-white text-[var(--color-ink-primary)] shadow-[var(--shadow-border)] active:scale-[0.97] min-[961px]:hidden"
            aria-label="Buka menu navigasi"
        >
            <x-lucide-menu class="ui-icon size-[18px]" stroke-width="1.8" />
        </button>

        @if (isset($topbarSearch) && trim((string) $topbarSearch) !== '')
            <div class="min-w-0 flex-1">
                {{ $topbarSearch }}
            </div>
        @else
            <div class="min-w-0">
                <h1 class="truncate text-base font-bold tracking-[-0.02em] text-[var(--color-ink-primary)] sm:text-[1.125rem]">
                    {{ $title ?? 'AGLIN Furniture' }}
                </h1>
            </div>
        @endif
    </div>

    <div class="flex shrink-0 items-center gap-2 sm:gap-2.5">
        @if ($user?->isOwner() && ($stokMenipisCount ?? 0) > 0 && Route::has('owner.stok-menipis.index'))
            <a
                href="{{ route('owner.stok-menipis.index') }}"
                class="topbar-status-pill motion-press inline-flex h-10 items-center gap-1 rounded-full border px-2.5 text-xs font-bold shadow-[var(--shadow-border)] transition-colors active:scale-[0.97] sm:hidden {{ ($stokHabisCount ?? 0) > 0 ? 'border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] text-[var(--color-danger-text)]' : 'border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] text-[var(--color-warning-text)]' }}"
                title="Lihat barang stok habis &amp; menipis"
                aria-label="{{ $stokMenipisCount }} stok kritis"
            >
                <x-lucide-triangle-alert class="ui-icon size-3.5" stroke-width="2" />
                <span class="tabular">{{ $stokMenipisCount }}</span>
            </a>

            <a
                href="{{ route('owner.stok-menipis.index') }}"
                class="topbar-status-pill motion-press hidden h-10 items-center gap-1.5 rounded-full border px-3.5 text-xs font-semibold shadow-[var(--shadow-border)] transition-colors active:scale-[0.97] sm:inline-flex {{ ($stokHabisCount ?? 0) > 0 ? 'border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] text-[var(--color-danger-text)] hover:bg-[var(--color-danger-border)]/40' : 'border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] text-[var(--color-warning-text)] hover:bg-[var(--color-warning-border)]/40' }}"
                title="Lihat barang stok habis &amp; menipis"
            >
                <x-lucide-triangle-alert class="ui-icon size-3.5" stroke-width="2" />
                <span class="tabular">{{ $stokMenipisCount }} Stok Kritis</span>
            </a>
        @endif

        @if (isset($topbarActions) && trim((string) $topbarActions) !== '')
            {{ $topbarActions }}
        @endif

        <div class="topbar-user-capsule flex h-[42px] items-center gap-2.5 rounded-full border border-transparent bg-white p-1 shadow-[var(--shadow-border)] sm:h-11 sm:pr-1.5 sm:pl-3.5">
            <x-lucide-bell class="ui-icon hidden size-4 text-[var(--color-ink-secondary)] sm:inline-block" stroke-width="1.8" />
            <div class="hidden text-right leading-tight sm:block">
                <div class="text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    {{ $namaLengkap }}
                </div>
                <div class="text-[0.6875rem] font-medium text-[var(--color-ink-muted)]">
                    {{ $user?->cekRole() ?? 'Staf' }}
                </div>
            </div>
            <div class="flex h-[34px] w-[34px] items-center justify-center rounded-full bg-[var(--color-aglin-navy)] text-xs font-bold text-white">
                {{ $inisial }}
            </div>
        </div>
    </div>
</header>
