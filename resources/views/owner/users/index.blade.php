<x-layouts.app title="Manajemen Pengguna">
    @php
        $hasFilters = $filters['q'] !== '' || $filters['role'] !== '' || $filters['status'] !== '';
    @endphp

    <div
        x-data="{
            resetAction: '',
            resetNama: '',
            openResetFromButton(el) {
                this.resetAction = el.dataset.action || '';
                this.resetNama = el.dataset.nama || '';
                $dispatch('open-modal', 'reset-password-modal');
            }
        }"
        class="space-y-5"
    >
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Daftar Pengguna
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Kelola akun Owner dan Kasir. Akun tidak dihapus demi menjaga keutuhan riwayat transaksi.
                </p>
            </div>
            <a
                href="{{ route('owner.users.create') }}"
                class="motion-press inline-flex h-9 shrink-0 items-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] transition-colors duration-150 hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
            >
                <x-lucide-plus class="ui-icon size-[15px]" stroke-width="2" />
                Tambah Pengguna
            </a>
        </div>

        @if ($errors->any())
            <div class="flex items-start gap-2.5 rounded-[12px] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-3.5 py-3 text-[0.8125rem] font-medium text-[var(--color-danger-text)]">
                <x-lucide-triangle-alert class="ui-icon mt-0.5 size-4 shrink-0" stroke-width="2" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="GET" action="{{ route('owner.users.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div class="relative flex items-center sm:col-span-2">
                <x-lucide-search class="ui-icon pointer-events-none absolute left-3 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama, username, atau no. HP..."
                    class="input h-[38px] w-full pr-3 pl-9 text-sm"
                >
            </div>
            <div>
                <select name="role" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Peran</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected($filters['role'] === $role->value)>
                            {{ $role->value }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <select name="status" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
                </select>
                <button
                    type="submit"
                    class="motion-press inline-flex h-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Filter
                </button>
                @if ($hasFilters)
                    <a
                        href="{{ route('owner.users.index') }}"
                        title="Reset filter"
                        class="motion-press inline-flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white text-[var(--color-ink-secondary)] shadow-[var(--shadow-xs)] transition-colors hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-ink-primary)] active:scale-[0.97]"
                        aria-label="Reset filter"
                    >
                        <x-lucide-rotate-cw class="ui-icon size-3.5" stroke-width="1.9" />
                    </a>
                @endif
            </div>
        </form>

        <div class="surface overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-xs font-semibold text-[var(--color-ink-secondary)]">
                            <th class="px-4 py-3 whitespace-nowrap">Nama Lengkap</th>
                            <th class="px-4 py-3 whitespace-nowrap">Username</th>
                            <th class="px-4 py-3 whitespace-nowrap">No. HP</th>
                            <th class="px-4 py-3 whitespace-nowrap">Peran</th>
                            <th class="px-4 py-3 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @forelse ($users as $item)
                            @php
                                $isSelf = $item->id_user === auth()->user()->id_user;
                                $isLastActiveOwner = $item->isOwner() && $item->status_aktif && $activeOwnerCount <= 1;
                                $disableDeactivate = $item->status_aktif && ($isSelf || $isLastActiveOwner);
                            @endphp
                            <tr class="transition-colors hover:bg-[#F6F8FB] {{ ! $item->status_aktif ? 'bg-[var(--color-danger-row)]/50' : '' }}">
                                <td class="px-4 py-3 font-semibold text-[var(--color-ink-primary)]">
                                    {{ $item->nama_lengkap }}
                                    @if ($isSelf)
                                        <span class="ml-1.5 text-xs font-medium text-[var(--color-ink-muted)]">(Anda)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono text-[0.8125rem] text-[var(--color-ink-secondary)]">
                                    {{ $item->username }}
                                </td>
                                <td class="tabular px-4 py-3 text-[var(--color-ink-secondary)]">
                                    {{ $item->no_hp ?: '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$item->role" />
                                </td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$item->status_aktif ? 'Aktif' : 'Nonaktif'" />
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('owner.users.edit', $item) }}"
                                            class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-2 text-xs font-semibold text-[var(--color-ink-primary)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                                        >
                                            <x-lucide-square-pen class="ui-icon size-3.5" stroke-width="1.9" />
                                            Ubah
                                        </a>

                                        <button
                                            type="button"
                                            data-action="{{ route('owner.users.reset-password', $item) }}"
                                            data-nama="{{ $item->nama_lengkap }}"
                                            x-on:click="openResetFromButton($el)"
                                            class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-2 text-xs font-semibold text-[var(--color-ink-primary)] transition-colors hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                                        >
                                            <x-lucide-lock class="ui-icon size-3.5" stroke-width="1.9" />
                                            Reset Sandi
                                        </button>

                                        <form method="POST" action="{{ route('owner.users.toggle-aktif', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                @disabled($disableDeactivate)
                                                title="{{ $isSelf ? 'Tidak dapat menonaktifkan akun sendiri' : ($isLastActiveOwner ? 'Owner aktif terakhir tidak dapat dinonaktifkan' : '') }}"
                                                class="motion-press inline-flex h-8 items-center rounded-[10px] px-2.5 text-xs font-semibold transition-colors active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-45 {{ $item->status_aktif ? 'bg-[var(--color-danger-bg)] text-[var(--color-danger-text)] hover:bg-[var(--color-danger-border)]/50' : 'bg-[var(--color-success-bg)] text-[var(--color-success-text)] hover:bg-[var(--color-success-border)]/60' }}"
                                            >
                                                {{ $item->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">
                                    Belum ada data pengguna yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-4 py-3">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        <x-modal name="reset-password-modal" title="Reset Kata Sandi Pengguna">
            <form method="POST" :action="resetAction" class="space-y-4">
                @csrf
                <p class="text-sm text-[var(--color-ink-secondary)]">
                    Atur kata sandi baru untuk akun <strong class="text-[var(--color-ink-primary)]" x-text="resetNama"></strong>. Minimal 8 karakter.
                </p>

                <div>
                    <label for="reset_password" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Kata Sandi Baru
                    </label>
                    <input
                        type="password"
                        id="reset_password"
                        name="password"
                        required
                        minlength="8"
                        class="input h-[38px] w-full px-3 text-sm"
                    >
                </div>

                <div>
                    <label for="reset_password_confirmation" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Konfirmasi Kata Sandi Baru
                    </label>
                    <input
                        type="password"
                        id="reset_password_confirmation"
                        name="password_confirmation"
                        required
                        minlength="8"
                        class="input h-[38px] w-full px-3 text-sm"
                    >
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        x-on:click="$dispatch('close-modal', 'reset-password-modal')"
                        class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                    >
                        <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                        Simpan Kata Sandi
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
