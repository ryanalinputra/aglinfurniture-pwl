<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — {{ config('app.name', 'AGLIN Furniture POS') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[var(--color-shell-mist)] text-[var(--color-ink-primary)] antialiased">
    @include('layouts.partials.flash')

    <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-6 sm:px-6 sm:py-12">
        <div class="mb-6 flex items-center gap-3 self-start sm:absolute sm:top-7 sm:left-8 sm:mb-0">
            <div class="flex h-10 w-10 items-center justify-center rounded-[13px] border border-transparent bg-white shadow-[var(--shadow-border)]">
                <x-aglin-mark size="h-6 w-6" />
            </div>
            <div class="leading-none">
                <div class="text-sm font-extrabold tracking-[0.14em] text-[var(--color-aglin-navy)]">AGLIN</div>
                <div class="mt-0.5 text-[10px] font-bold tracking-[0.22em] text-[var(--color-aglin-orange)]">FURNITURE</div>
            </div>
        </div>

        <main class="w-full max-w-[430px]">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
