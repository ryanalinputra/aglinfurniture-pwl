@props([
    'name',
    'title' => '',
    'size' => 'md',
    'maxWidth' => null,
])

@php
    $resolvedMaxWidth = $maxWidth ?? match ($size) {
        'lg' => 'max-w-[760px]',
        default => 'max-w-[580px]',
    };
@endphp

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = true"
    x-on:close-modal.window="if (! $event.detail || $event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-transition:enter="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="modal-backdrop fixed inset-0"
        x-on:click="open = false"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition-[transform,opacity] duration-[170ms] ease-[var(--ease-ui-out)]"
        x-transition:enter-start="opacity-95 scale-[0.97] translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition-[transform,opacity] duration-150 ease-[var(--ease-ui-out)]"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-[0.97] translate-y-1"
        class="motion-panel modal-dialog relative z-10 max-h-[92dvh] w-full overflow-y-auto rounded-t-[24px] rounded-b-none border border-[var(--color-border-subtle)] bg-white sm:max-h-[90vh] sm:rounded-[24px] {{ $resolvedMaxWidth }}"
    >
        @if ($title !== '')
            <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] px-4 py-3.5 sm:px-6 sm:py-4">
                <h3 class="text-[1.0625rem] leading-[1.25] font-bold tracking-[-0.01em] text-[var(--color-ink-primary)]">
                    {{ $title }}
                </h3>
                <button
                    type="button"
                    x-on:click="open = false"
                    class="motion-press inline-flex h-9 w-9 items-center justify-center rounded-[10px] text-[var(--color-ink-muted)] transition-colors duration-150 hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-ink-primary)] active:scale-[0.97] sm:h-8 sm:w-8"
                    aria-label="Tutup dialog"
                >
                    <x-lucide-x class="ui-icon size-4" stroke-width="2" />
                </button>
            </div>
        @endif

        <div class="p-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-6">
            {{ $slot }}
        </div>
    </div>
</div>
