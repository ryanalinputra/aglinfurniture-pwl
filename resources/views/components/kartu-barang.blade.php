@props([
    'nama',
    'gambarUrl' => null,
    'habis' => false,
])

<button
    type="button"
    {{ $attributes->merge([
        'class' => 'motion-lift motion-press product-card flex h-full w-full flex-col rounded-[20px] border border-transparent bg-white p-2 text-left shadow-[var(--shadow-border)] transition duration-200 ease-[var(--ease-ui-out)] hover:-translate-y-0.5 hover:shadow-[var(--shadow-border-hover)] active:scale-[0.975] '.($habis ? 'opacity-60' : ''),
    ]) }}
>
    <div class="aspect-[4/3] w-full overflow-hidden rounded-[12px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
        @if ($gambarUrl)
            <img src="{{ $gambarUrl }}" alt="{{ $nama }}" class="h-full w-full object-cover" loading="lazy">
        @else
            {{ $slot }}
        @endif
    </div>
    <div class="px-1.5 pt-2.5 pb-1.5 text-[0.875rem] leading-[1.35] font-semibold break-words text-[var(--color-ink-primary)]">
        {{ $nama }}
    </div>
</button>
