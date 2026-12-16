@props([
    'title' => 'Dashboard',
    'fullBleed' => false,
    'topbarSearch' => null,
    'topbarActions' => null,
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name', 'AGLIN Furniture POS') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{ sidebarOpen: false }"
    x-on:keydown.escape.window="sidebarOpen = false"
    :class="sidebarOpen ? 'overflow-hidden' : ''"
    class="min-h-screen bg-[var(--color-shell-mist)] text-[var(--color-ink-primary)] antialiased min-[961px]:h-screen min-[961px]:overflow-hidden"
>
    @include('layouts.partials.flash')

    <div
        x-show="sidebarOpen"
        x-cloak
        x-transition:enter="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-on:click="sidebarOpen = false"
        class="drawer-overlay fixed inset-0 z-30 min-[961px]:hidden"
        aria-hidden="true"
    ></div>

    <div class="app-shell min-h-screen min-[961px]:grid min-[961px]:h-screen min-[961px]:grid-cols-[76px_minmax(0,1fr)] min-[961px]:overflow-hidden">
        @include('layouts.partials.sidebar')

        <div class="flex min-w-0 flex-col min-[961px]:h-screen min-[961px]:overflow-hidden">
            @include('layouts.partials.navbar', [
                'title' => $title,
                'topbarSearch' => $topbarSearch,
                'topbarActions' => $topbarActions,
            ])

            <main class="content-area flex-1 px-2.5 pb-4 sm:px-3 min-[961px]:min-h-0 min-[961px]:overflow-hidden min-[961px]:pt-1 min-[961px]:pr-5 min-[961px]:pb-[18px] min-[961px]:pl-1">
                @if ($fullBleed)
                    {{ $slot }}
                @else
                    <div class="workspace-card flex h-full flex-col overflow-hidden">
                        <div class="workspace-scroll-body flex-1 overflow-y-auto px-4 py-4 sm:px-6 sm:py-5">
                            {{ $slot }}
                        </div>
                    </div>
                @endif
            </main>
        </div>
    </div>
</body>
</html>
