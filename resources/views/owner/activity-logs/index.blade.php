@use('App\Support\ActivityLogPresenter')

<x-layouts.app title="Riwayat Aktivitas">
    @php
        $hasFilters = $filters['dari'] !== ''
            || $filters['sampai'] !== ''
            || $filters['modul'] !== ''
            || $filters['aksi'] !== ''
            || $filters['id_user'] !== ''
            || $filters['referensi'] !== '';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)] sm:text-[1.75rem] sm:leading-[1.15] sm:tracking-[-0.025em]">
                    Riwayat Aktivitas Sistem
                </h1>
                <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-secondary)] sm:text-sm">
                    Catatan audit seluruh aktivitas penting di toko. Bersifat permanen (read-only) dan tidak dapat diubah atau dihapus.
                </p>
            </div>
            <span class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-full border border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] px-3 text-xs font-semibold text-[var(--color-aglin-navy)]">
                <x-lucide-shield class="ui-icon size-3.5" stroke-width="2" />
                Audit Permanen · Hanya Baca
            </span>
        </div>

        <form method="GET" action="{{ route('owner.activity-logs.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            <div>
                <label for="filter_dari" class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Dari Tanggal</label>
                <input
                    id="filter_dari"
                    type="date"
                    name="dari"
                    value="{{ $filters['dari'] }}"
                    class="input tabular h-[38px] w-full px-3 text-sm"
                >
            </div>

            <div>
                <label for="filter_sampai" class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Sampai Tanggal</label>
                <input
                    id="filter_sampai"
                    type="date"
                    name="sampai"
                    value="{{ $filters['sampai'] }}"
                    class="input tabular h-[38px] w-full px-3 text-sm"
                >
            </div>

            <div>
                <label for="filter_modul" class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Bagian / Modul</label>
                <select id="filter_modul" name="modul" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Bagian</option>
                    @foreach ($modulOptions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['modul'] === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter_aksi" class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Jenis Aktivitas</label>
                <select id="filter_aksi" name="aksi" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Aktivitas</option>
                    @foreach ($aksiOptions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['aksi'] === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter_user" class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Pengguna</label>
                <select id="filter_user" name="id_user" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Pengguna</option>
                    <option value="anonim" @selected($filters['id_user'] === 'anonim')>Tamu / Gagal Masuk</option>
                    @foreach ($users as $itemUser)
                        <option value="{{ $itemUser->id_user }}" @selected($filters['id_user'] === (string) $itemUser->id_user)>
                            {{ $itemUser->nama_lengkap }} ({{ $itemUser->cekRole() }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter_referensi" class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">No. Referensi</label>
                <div class="flex items-center gap-2">
                    <div class="relative flex flex-1 items-center">
                        <x-lucide-search class="ui-icon pointer-events-none absolute left-3 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.8" />
                        <input
                            id="filter_referensi"
                            type="text"
                            name="referensi"
                            value="{{ $filters['referensi'] }}"
                            placeholder="Faktur, nota, kode..."
                            class="input h-[38px] w-full pr-3 pl-9 text-sm"
                        >
                    </div>
                    <button
                        type="submit"
                        class="motion-press inline-flex h-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                    >
                        Filter
                    </button>
                    @if ($hasFilters)
                        <a
                            href="{{ route('owner.activity-logs.index') }}"
                            title="Reset filter"
                            class="motion-press inline-flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white text-[var(--color-ink-secondary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                            aria-label="Reset filter"
                        >
                            <x-lucide-rotate-cw class="ui-icon size-3.5" stroke-width="1.9" />
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="surface overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-xs font-semibold text-[var(--color-ink-secondary)]">
                            <th class="px-4 py-3 whitespace-nowrap">Waktu</th>
                            <th class="px-4 py-3 whitespace-nowrap">Pengguna</th>
                            <th class="px-4 py-3 whitespace-nowrap">Bagian & Aktivitas</th>
                            <th class="px-4 py-3 whitespace-nowrap">Referensi</th>
                            <th class="px-4 py-3">Keterangan Aktivitas</th>
                            <th class="px-4 py-3 whitespace-nowrap">Alamat IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @forelse ($logs as $log)
                            <tr class="transition-colors hover:bg-[#F6F8FB]">
                                <td class="tabular px-4 py-3 text-xs text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($log->user)
                                        <div class="font-semibold text-[var(--color-ink-primary)]">{{ $log->user->nama_lengkap }}</div>
                                        <div class="text-xs text-[var(--color-ink-muted)]">{{ $log->user->cekRole() }}</div>
                                    @else
                                        <span class="text-xs font-medium text-[var(--color-ink-muted)]">Tamu / Tidak Terdaftar</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="mb-1 text-xs font-medium text-[var(--color-ink-muted)]">
                                        {{ ActivityLogPresenter::labelModul($log->modul) }}
                                    </div>
                                    <x-badge-status :variant="ActivityLogPresenter::badgeVariantForAksi($log->aksi)">
                                        {{ ActivityLogPresenter::labelAksi($log->aksi) }}
                                    </x-badge-status>
                                </td>
                                <td class="tabular px-4 py-3 font-mono text-xs font-semibold text-[var(--color-ink-primary)] whitespace-nowrap">
                                    {{ $log->referensi_id ?: '—' }}
                                </td>
                                <td class="px-4 py-3 text-sm leading-relaxed text-[var(--color-ink-primary)]">
                                    {{ ActivityLogPresenter::ringkasan($log) }}
                                </td>
                                <td class="tabular px-4 py-3 font-mono text-xs text-[var(--color-ink-muted)] whitespace-nowrap">
                                    {{ $log->ip_address }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">
                                    Belum ada catatan aktivitas yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-4 py-3">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
