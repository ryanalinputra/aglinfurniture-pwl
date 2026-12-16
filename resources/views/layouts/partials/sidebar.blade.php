@php
    $user = auth()->user();
    $isOwner = $user?->isOwner() ?? false;

    $navGroups = $isOwner
        ? [
            [
                ['route' => 'owner.dashboard', 'match' => 'owner.dashboard', 'label' => 'Dashboard', 'title' => 'Dashboard Owner', 'icon' => 'house'],
                ['route' => 'katalog.index', 'match' => 'katalog.*', 'label' => 'Katalog Visual', 'title' => 'Katalog Visual', 'icon' => 'layout-grid'],
                ['route' => 'transaksi.index', 'match' => 'transaksi.*', 'label' => 'Riwayat Transaksi', 'title' => 'Riwayat Transaksi', 'icon' => 'file-text'],
            ],
            [
                ['route' => 'owner.barang-masuk.index', 'match' => 'owner.barang-masuk.*', 'label' => 'Barang Masuk', 'title' => 'Barang Masuk (Restok)', 'icon' => 'download'],
                ['route' => 'owner.barang-keluar.index', 'match' => 'owner.barang-keluar.*', 'label' => 'Barang Keluar', 'title' => 'Barang Keluar Non-Jual', 'icon' => 'upload'],
                ['route' => 'owner.hutang-supplier.index', 'match' => 'owner.hutang-supplier.*', 'label' => 'Hutang Supplier', 'title' => 'Hutang Supplier', 'icon' => 'wallet'],
                ['route' => 'owner.stok-menipis.index', 'match' => 'owner.stok-menipis.*', 'label' => 'Stok Menipis', 'title' => 'Peringatan Stok Menipis', 'icon' => 'triangle-alert'],
            ],
            [
                ['route' => 'owner.kategori.index', 'match' => 'owner.kategori.*', 'label' => 'Kategori', 'title' => 'Kategori Produk', 'icon' => 'tag'],
                ['route' => 'owner.barang.index', 'match' => 'owner.barang.*', 'label' => 'Daftar Barang', 'title' => 'Daftar Barang', 'icon' => 'box'],
                ['route' => 'owner.paket.index', 'match' => 'owner.paket.*', 'label' => 'Paket Bundling', 'title' => 'Paket Bundling', 'icon' => 'layers'],
                ['route' => 'owner.supplier.index', 'match' => 'owner.supplier.*', 'label' => 'Supplier', 'title' => 'Data Supplier', 'icon' => 'truck'],
                ['route' => 'owner.pelanggan.index', 'match' => 'owner.pelanggan.*', 'label' => 'Pelanggan', 'title' => 'Data Pelanggan', 'icon' => 'users'],
                ['route' => 'owner.users.index', 'match' => 'owner.users.*', 'label' => 'Pengguna', 'title' => 'Manajemen Pengguna', 'icon' => 'shield'],
            ],
            [
                ['route' => 'owner.laporan.index', 'match' => 'owner.laporan.*', 'label' => 'Laporan', 'title' => 'Laporan Keuangan', 'icon' => 'chart-column'],
                ['route' => 'owner.activity-logs.index', 'match' => 'owner.activity-logs.*', 'label' => 'Aktivitas', 'title' => 'Riwayat Aktivitas', 'icon' => 'clock'],
            ],
        ]
        : [
            [
                ['route' => 'pos.index', 'match' => 'pos.*', 'label' => 'Kasir POS', 'title' => 'Kasir POS', 'icon' => 'monitor'],
                ['route' => 'katalog.index', 'match' => 'katalog.*', 'label' => 'Katalog Visual', 'title' => 'Katalog Visual', 'icon' => 'layout-grid'],
                ['route' => 'transaksi.index', 'match' => 'transaksi.*', 'label' => 'Riwayat Transaksi', 'title' => 'Riwayat Transaksi', 'icon' => 'file-text'],
            ],
        ];

    $visibleGroups = collect($navGroups)
        ->map(fn (array $items) => array_values(array_filter($items, fn (array $item) => Route::has($item['route']))))
        ->filter(fn (array $items) => count($items) > 0)
        ->values();
@endphp

<aside
    class="nav-rail nav-drawer fixed inset-y-0 left-0 z-40 flex h-[100dvh] w-[264px] flex-col justify-between bg-[var(--color-shell-mist)] px-3 py-4 shadow-[var(--shadow-md)] min-[961px]:static min-[961px]:h-auto min-[961px]:w-[76px] min-[961px]:translate-x-0 min-[961px]:items-center min-[961px]:px-0 min-[961px]:py-3.5 min-[961px]:shadow-none"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full min-[961px]:translate-x-0'"
    aria-label="Navigasi utama"
>
    <div class="flex min-h-0 flex-1 flex-col gap-4 min-[961px]:items-center">
        <div class="flex shrink-0 items-center justify-between px-1 min-[961px]:justify-center min-[961px]:px-0">
            <a
                href="{{ route('home') }}"
                class="nav-rail-brand flex h-10 w-10 items-center justify-center rounded-[13px] border border-transparent bg-white shadow-[var(--shadow-border)]"
                title="AGLIN Furniture"
            >
                <x-aglin-mark size="h-6 w-6" />
            </a>
            <button
                type="button"
                x-on:click="sidebarOpen = false"
                class="motion-press inline-flex h-10 w-10 items-center justify-center rounded-[10px] text-[var(--color-ink-secondary)] hover:bg-white active:scale-[0.97] min-[961px]:hidden"
                aria-label="Tutup menu"
            >
                <x-lucide-x class="ui-icon size-[18px]" stroke-width="2" />
            </button>
        </div>

        <nav class="flex min-h-0 flex-1 flex-col gap-1.5 overflow-y-auto overscroll-contain pr-0.5 min-[961px]:items-center min-[961px]:overflow-visible min-[961px]:pr-0">
            @foreach ($visibleGroups as $groupIndex => $items)
                @if ($groupIndex > 0)
                    <div class="my-1 h-px w-full bg-[var(--color-border-strong)]/60 min-[961px]:w-5"></div>
                @endif

                @foreach ($items as $item)
                    @php
                        $active = request()->routeIs($item['match']);
                        $stroke = $active ? '2.1' : '1.75';
                    @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        title="{{ $item['title'] }}"
                        class="nav-rail-btn motion-press group relative flex h-11 shrink-0 items-center gap-3 rounded-[11px] px-3 text-sm font-semibold transition-colors duration-150 active:scale-[0.97] min-[961px]:h-9 min-[961px]:w-9 min-[961px]:justify-center min-[961px]:px-0 {{ $active ? 'border border-transparent bg-white text-[var(--color-aglin-navy)] shadow-[var(--shadow-border)]' : 'text-[var(--color-ink-secondary)] hover:bg-white/70 hover:text-[var(--color-ink-primary)]' }}"
                    >
                        @if ($active)
                            <span class="hidden min-[961px]:block absolute -left-[18px] h-[14px] w-1 rounded-full bg-[var(--color-aglin-navy)]"></span>
                        @endif
                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="ui-icon size-[18px]" :stroke-width="$stroke" />
                        @if ($item['route'] === 'owner.stok-menipis.index' && ($stokMenipisCount ?? 0) > 0)
                            <span class="nav-rail-dot tabular absolute -top-1 -right-1 hidden min-w-[16px] items-center justify-center rounded-full px-1 text-[10px] leading-4 font-bold text-white min-[961px]:inline-flex {{ ($stokHabisCount ?? 0) > 0 ? 'bg-[var(--color-danger-text)]' : 'is-warning' }}">
                                {{ $stokMenipisCount > 99 ? '99+' : $stokMenipisCount }}
                            </span>
                        @endif
                        <span class="min-[961px]:hidden">{{ $item['label'] }}</span>
                        @if ($item['route'] === 'owner.stok-menipis.index' && ($stokMenipisCount ?? 0) > 0)
                            <span class="tabular ml-auto inline-flex min-w-[20px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold text-white min-[961px]:hidden {{ ($stokHabisCount ?? 0) > 0 ? 'bg-[var(--color-danger-text)]' : 'bg-[var(--color-warning-badge)]' }}">
                                {{ $stokMenipisCount }}
                            </span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>
    </div>

    <div class="shrink-0 pt-3 pb-[max(0.25rem,env(safe-area-inset-bottom))] min-[961px]:pt-0 min-[961px]:pb-0">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                title="Keluar Sesi"
                class="rail-logout-btn motion-press flex h-11 w-full items-center gap-3 rounded-[11px] px-3 text-sm font-semibold text-[var(--color-ink-secondary)] transition-colors duration-150 hover:bg-[var(--color-danger-bg)] hover:text-[var(--color-danger-text)] active:scale-[0.97] min-[961px]:h-9 min-[961px]:w-9 min-[961px]:justify-center min-[961px]:px-0"
            >
                <x-lucide-log-out class="ui-icon size-[16px]" stroke-width="1.9" />
                <span class="min-[961px]:hidden">Keluar</span>
            </button>
        </form>
    </div>
</aside>
