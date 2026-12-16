@props([
    'nama',
    'gambarUrl' => null,
    'habis' => false,
])

<button
    type="button"
    {{ $attributes->merge([
        'class' => 'motion-lift motion-press product-card flex h-full w-full flex-col rounded-[16px] border border-transparent bg-white p-1.5 text-left shadow-[var(--shadow-border)] transition duration-200 ease-[var(--ease-ui-out)] hover:-translate-y-0.5 hover:shadow-[var(--shadow-border-hover)] active:scale-[0.975] sm:rounded-[20px] sm:p-2 '.($habis ? 'opacity-60' : ''),
    ]) }}
>
    <div class="aspect-[4/3] w-full overflow-hidden rounded-[10px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10 sm:rounded-[12px]">
        @if ($gambarUrl)
            <img src="{{ $gambarUrl }}" alt="{{ $nama }}" class="h-full w-full object-cover" loading="lazy">
        @else
            {{ $slot }}
        @endif
    </div>
    <div class="px-1 pt-2 pb-1 text-[0.8125rem] leading-[1.35] font-semibold break-words text-[var(--color-ink-primary)] sm:px-1.5 sm:pt-2.5 sm:pb-1.5 sm:text-[0.875rem]">
        {{ $nama }}
    </div>
</button>
