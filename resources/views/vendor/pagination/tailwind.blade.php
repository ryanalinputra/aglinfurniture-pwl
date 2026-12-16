@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-3">
        {{-- Tampilan Mobile --}}
        <div class="flex flex-1 items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-9 cursor-not-allowed items-center gap-1 rounded-[10px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-3.5 text-xs font-semibold text-[var(--color-ink-muted)]">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                    Sebelumnya
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    class="motion-press inline-flex h-9 items-center gap-1 rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-xs font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                    Sebelumnya
                </a>
            @endif

            <span class="tabular text-xs font-medium text-[var(--color-ink-secondary)]">
                Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    class="motion-press inline-flex h-9 items-center gap-1 rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-xs font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Berikutnya
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                </a>
            @else
                <span class="inline-flex h-9 cursor-not-allowed items-center gap-1 rounded-[10px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-3.5 text-xs font-semibold text-[var(--color-ink-muted)]">
                    Berikutnya
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                </span>
            @endif
        </div>

        {{-- Tampilan Desktop --}}
        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-4">
            <p class="tabular text-xs text-[var(--color-ink-secondary)]">
                Menampilkan
                @if ($paginator->firstItem())
                    <span class="font-semibold text-[var(--color-ink-primary)]">{{ $paginator->firstItem() }}</span>
                    –
                    <span class="font-semibold text-[var(--color-ink-primary)]">{{ $paginator->lastItem() }}</span>
                @else
                    <span class="font-semibold text-[var(--color-ink-primary)]">{{ $paginator->count() }}</span>
                @endif
                dari
                <span class="font-semibold text-[var(--color-ink-primary)]">{{ $paginator->total() }}</span>
                data
            </p>

            <div class="inline-flex items-center overflow-hidden rounded-[10px] border border-[var(--color-border-strong)] bg-white shadow-[var(--shadow-xs)]">
                {{-- Tombol Sebelumnya --}}
                @if ($paginator->onFirstPage())
                    <span
                        aria-disabled="true"
                        aria-label="{{ __('pagination.previous') }}"
                        class="inline-flex h-9 w-9 cursor-not-allowed items-center justify-center border-r border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-[var(--color-ink-muted)]"
                    >
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        aria-label="{{ __('pagination.previous') }}"
                        class="inline-flex h-9 w-9 items-center justify-center border-r border-[var(--color-border-subtle)] bg-white text-[var(--color-ink-secondary)] transition-colors hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-ink-primary)]"
                    >
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @endif

                {{-- Nomor Halaman --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span
                            aria-disabled="true"
                            class="inline-flex h-9 min-w-9 cursor-default items-center justify-center border-r border-[var(--color-border-subtle)] bg-white px-2.5 text-xs font-medium text-[var(--color-ink-muted)]"
                        >
                            {{ $element }}
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span
                                    aria-current="page"
                                    class="tabular inline-flex h-9 min-w-9 cursor-default items-center justify-center border-r border-[var(--color-border-subtle)] bg-[var(--color-aglin-navy)] px-3 text-xs font-bold text-white"
                                >
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    aria-label="{{ __('Go to page :page', ['page' => $page]) }}"
                                    class="tabular inline-flex h-9 min-w-9 items-center justify-center border-r border-[var(--color-border-subtle)] bg-white px-3 text-xs font-medium text-[var(--color-ink-secondary)] transition-colors hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-ink-primary)]"
                                >
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Tombol Berikutnya --}}
                @if ($paginator->hasMorePages())
                    <a
                        href="{{ $paginator->nextPageUrl() }}"
                        rel="next"
                        aria-label="{{ __('pagination.next') }}"
                        class="inline-flex h-9 w-9 items-center justify-center bg-white text-[var(--color-ink-secondary)] transition-colors hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-ink-primary)]"
                    >
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @else
                    <span
                        aria-disabled="true"
                        aria-label="{{ __('pagination.next') }}"
                        class="inline-flex h-9 w-9 cursor-not-allowed items-center justify-center bg-[var(--color-canvas-cloud)] text-[var(--color-ink-muted)]"
                    >
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
