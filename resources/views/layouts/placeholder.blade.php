<x-layouts.app :title="$title">
    <div class="mx-auto flex max-w-2xl flex-col items-start justify-center py-8">
        <span class="inline-flex items-center rounded-full border border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] px-3 py-1 text-xs font-semibold text-[var(--color-aglin-navy)]">
            Fase 1 Aktif · {{ auth()->user()->cekRole() }}
        </span>
        <h2 class="mt-4 text-[1.75rem] leading-[1.15] font-bold tracking-[-0.025em] text-[var(--color-ink-primary)]">
            {{ $title }}
        </h2>
        <p class="mt-2 text-[0.9375rem] text-[var(--color-ink-secondary)]">
            {{ $subtitle }}
        </p>
        @if (auth()->user()->isOwner())
            <div class="mt-6">
                <a
                    href="{{ route('owner.users.index') }}"
                    class="motion-press inline-flex h-9 items-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] transition-colors duration-150 hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-shield class="ui-icon size-4" stroke-width="1.9" />
                    Kelola Pengguna
                </a>
            </div>
        @endif
    </div>
</x-layouts.app>
