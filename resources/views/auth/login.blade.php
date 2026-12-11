<x-layouts.guest title="Masuk Sistem">
    <div
        x-data="{ submitting: false }"
        class="login-panel rounded-[26px] border border-transparent bg-white p-7 shadow-[var(--shadow-md)] sm:p-8"
    >
        <div class="mb-6 flex flex-col items-start">
            <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-[16px] border border-transparent bg-[var(--color-canvas-cloud)] shadow-[var(--shadow-border)]">
                <x-aglin-mark size="h-9 w-9" />
            </div>
            <h1 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                Masuk ke AGLIN POS
            </h1>
            <p class="mt-1.5 text-sm text-[var(--color-ink-secondary)]">
                Gunakan username dan kata sandi akun toko Anda.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-5 flex items-start gap-2.5 rounded-[12px] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-3.5 py-3 text-[0.8125rem] font-medium text-[var(--color-danger-text)]">
                <x-lucide-triangle-alert class="ui-icon mt-0.5 size-4 shrink-0" stroke-width="2" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('login.attempt') }}"
            x-on:submit="submitting = true"
            class="space-y-4"
        >
            @csrf

            <div>
                <label for="username" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Username
                </label>
                <div class="relative flex items-center">
                    <x-lucide-user class="ui-icon pointer-events-none absolute left-3.5 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.9" />
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Masukkan username"
                        class="input h-11 w-full pr-3.5 pl-10 text-sm"
                    >
                </div>
            </div>

            <div x-data="{ showPassword: false }">
                <label for="password" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Kata Sandi
                </label>
                <div class="relative flex items-center">
                    <x-lucide-lock class="ui-icon pointer-events-none absolute left-3.5 size-3.5 text-[var(--color-ink-muted)]" stroke-width="1.9" />
                    <input
                        :type="showPassword ? 'text' : 'password'"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        class="input h-11 w-full pr-11 pl-10 text-sm"
                    >
                    <button
                        type="button"
                        x-on:click="showPassword = !showPassword"
                        class="absolute right-2.5 inline-flex h-7 w-7 items-center justify-center rounded-md text-[var(--color-ink-muted)] transition-colors hover:text-[var(--color-ink-primary)]"
                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                    >
                        <x-lucide-eye x-show="!showPassword" class="ui-icon size-4" stroke-width="1.9" />
                        <x-lucide-eye-off x-show="showPassword" x-cloak class="ui-icon size-4" stroke-width="1.9" />
                    </button>
                </div>
            </div>

            <button
                type="submit"
                :disabled="submitting"
                class="login-submit motion-press mt-2 inline-flex h-11 w-full items-center justify-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] px-4 text-sm font-semibold text-white shadow-[var(--shadow-sm)] transition-colors duration-150 hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97] disabled:cursor-wait disabled:opacity-75"
            >
                <x-lucide-log-in x-show="!submitting" class="ui-icon size-[18px]" stroke-width="1.9" />
                <x-lucide-loader-circle x-show="submitting" x-cloak class="ui-icon size-[15px] animate-spin" stroke-width="2.2" />
                <span x-text="submitting ? 'Memproses...' : 'Masuk'">Masuk</span>
            </button>
        </form>
    </div>
</x-layouts.guest>
