@if (session()->has('success') || session()->has('error'))
    @php
        $isError = session()->has('error');
        $message = (string) ($isError ? session('error') : session('success'));
    @endphp

    <div
        x-data="{
            state: 'entering',
            init() {
                requestAnimationFrame(() => { this.state = 'show'; });
                setTimeout(() => this.close(), 4500);
            },
            close() {
                if (this.state === 'leaving' || this.state === 'closed') return;
                this.state = 'leaving';
                setTimeout(() => { this.state = 'closed'; }, 240);
            }
        }"
        x-show="state !== 'closed'"
        class="toast-stack pointer-events-none w-[calc(100vw-2rem)] sm:w-auto"
        role="status"
        aria-live="polite"
    >
        <div
            :class="{
                'show': state === 'show',
                'leaving': state === 'leaving',
            }"
            class="toast pointer-events-auto flex items-start gap-3 rounded-[16px] px-4 py-3 text-sm font-medium text-white {{ $isError ? 'bg-[var(--color-toast-danger)]' : 'bg-[var(--color-toast-success)]' }}"
        >
            @if ($isError)
                <x-lucide-triangle-alert class="ui-icon mt-0.5 size-4 shrink-0" stroke-width="2" />
            @else
                <x-lucide-check class="ui-icon mt-0.5 size-4 shrink-0" stroke-width="2.1" />
            @endif
            <p class="flex-1 leading-snug">{{ $message }}</p>
            <button
                type="button"
                x-on:click="close()"
                class="rounded-md p-0.5 text-white/80 transition-colors hover:text-white"
                aria-label="Tutup notifikasi"
            >
                <x-lucide-x class="ui-icon size-4" stroke-width="2" />
            </button>
        </div>
    </div>
@endif
