<aside
    class="nav-rail nav-drawer fixed inset-y-0 left-0 z-40 flex w-[256px] flex-col justify-between bg-[var(--color-shell-mist)] px-3 py-4 shadow-[var(--shadow-md)] min-[961px]:static min-[961px]:w-[76px] min-[961px]:translate-x-0 min-[961px]:items-center min-[961px]:px-0 min-[961px]:py-3.5 min-[961px]:shadow-none"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full min-[961px]:translate-x-0'"
    aria-label="Navigasi utama"
>
    <div class="flex flex-col gap-4 min-[961px]:items-center">
        <div class="flex items-center justify-between px-1 min-[961px]:justify-center min-[961px]:px-0">
            <a
                href="{{ route('home') }}"
                class="nav-rail-brand flex h-10 w-10 items-center justify-center rounded-[13px] border border-transparent bg-white shadow-[var(--shadow-border)]"
                title="AGLIN Furniture"
            >
                <x-aglin-mark class="h-6 w-6" />
            </a>
            <button
                type="button"
                x-on:click="sidebarOpen = false"
                class="motion-press inline-flex h-9 w-9 items-center justify-center rounded-[10px] text-[var(--color-ink-secondary)] hover:bg-white active:scale-[0.97] min-[961px]:hidden"
                aria-label="Tutup menu"
            >
                <x-lucide-x class="ui-icon size-[18px]" stroke-width="2" />
            </button>
        </div>

        <nav class="flex flex-col gap-1.5 min-[961px]:items-center">
            @php
                $user = auth()->user();
                $isOwner = $user?->isOwner() ?? false;
            @endphp

            @if ($isOwner)
                @if (Route::has('owner.dashboard'))
                    @php $active = request()->routeIs('owner.dashboard'); @endphp
                    <a
                        href="{{ route('owner.dashboard') }}"
                        title="Dashboard Owner"
                        class="nav-rail-btn motion-press group relative flex h-10 items-center gap-3 rounded-[11px] px-3 text-sm font-semibold transition-colors duration-150 active:scale-[0.97] min-[961px]:h-9 min-[961px]:w-9 min-[961px]:justify-center min-[961px]:px-0 {{ $active ? 'border border-transparent bg-white text-[var(--color-aglin-navy)] shadow-[var(--shadow-border)]' : 'text-[var(--color-ink-secondary)] hover:bg-white/70 hover:text-[var(--color-ink-primary)]' }}"
                    >
                        @if ($active)
                            <span class="hidden min-[961px]:block absolute -left-[18px] h-[14px] w-1 rounded-full bg-[var(--color-aglin-navy)]"></span>
                        @endif
                        <x-lucide-house class="ui-icon size-[18px]" stroke-width="{{ $active ? '2.1' : '1.75' }}" />
                        <span class="min-[961px]:hidden">Dashboard</span>
                    </a>
                @endif

                <div class="my-1 h-px w-full bg-[var(--color-border-strong)]/60 min-[961px]:w-5"></div>

                @if (Route::has('owner.users.index'))
                    @php $active = request()->routeIs('owner.users.*'); @endphp
                    <a
                        href="{{ route('owner.users.index') }}"
                        title="Manajemen Pengguna"
                        class="nav-rail-btn motion-press group relative flex h-10 items-center gap-3 rounded-[11px] px-3 text-sm font-semibold transition-colors duration-150 active:scale-[0.97] min-[961px]:h-9 min-[961px]:w-9 min-[961px]:justify-center min-[961px]:px-0 {{ $active ? 'border border-transparent bg-white text-[var(--color-aglin-navy)] shadow-[var(--shadow-border)]' : 'text-[var(--color-ink-secondary)] hover:bg-white/70 hover:text-[var(--color-ink-primary)]' }}"
                    >
                        @if ($active)
                            <span class="hidden min-[961px]:block absolute -left-[18px] h-[14px] w-1 rounded-full bg-[var(--color-aglin-navy)]"></span>
                        @endif
                        <x-lucide-shield class="ui-icon size-[18px]" stroke-width="{{ $active ? '2.1' : '1.75' }}" />
                        <span class="min-[961px]:hidden">Pengguna</span>
                    </a>
                @endif
            @else
                @if (Route::has('pos.index'))
                    @php $active = request()->routeIs('pos.*'); @endphp
                    <a
                        href="{{ route('pos.index') }}"
                        title="Kasir POS"
                        class="nav-rail-btn motion-press group relative flex h-10 items-center gap-3 rounded-[11px] px-3 text-sm font-semibold transition-colors duration-150 active:scale-[0.97] min-[961px]:h-9 min-[961px]:w-9 min-[961px]:justify-center min-[961px]:px-0 {{ $active ? 'border border-transparent bg-white text-[var(--color-aglin-navy)] shadow-[var(--shadow-border)]' : 'text-[var(--color-ink-secondary)] hover:bg-white/70 hover:text-[var(--color-ink-primary)]' }}"
                    >
                        @if ($active)
                            <span class="hidden min-[961px]:block absolute -left-[18px] h-[14px] w-1 rounded-full bg-[var(--color-aglin-navy)]"></span>
                        @endif
                        <x-lucide-monitor class="ui-icon size-[18px]" stroke-width="{{ $active ? '2.1' : '1.75' }}" />
                        <span class="min-[961px]:hidden">Kasir POS</span>
                    </a>
                @endif
            @endif
        </nav>
    </div>

    <div class="pt-4 min-[961px]:pt-0">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                title="Keluar Sesi"
                class="rail-logout-btn motion-press flex h-10 w-full items-center gap-3 rounded-[11px] px-3 text-sm font-semibold text-[var(--color-ink-secondary)] transition-colors duration-150 hover:bg-[var(--color-danger-bg)] hover:text-[var(--color-danger-text)] active:scale-[0.97] min-[961px]:h-9 min-[961px]:w-9 min-[961px]:justify-center min-[961px]:px-0"
            >
                <x-lucide-log-out class="ui-icon size-[16px]" stroke-width="1.9" />
                <span class="min-[961px]:hidden">Keluar</span>
            </button>
        </form>
    </div>
</aside>
