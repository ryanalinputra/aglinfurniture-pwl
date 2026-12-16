@use('App\Enums\StatusPembayaran')
@use('App\Support\Money')

<x-layouts.app title="Hutang Supplier">
    @php
        $hasFilters = $filters['q'] !== '' || $filters['status'] !== 'belum_lunas' || $filters['id_supplier'] > 0;
    @endphp

    <div
        x-data="{
            lunasiAction: '',
            lunasiNota: '',
            lunasiSupplier: '',
            lunasiSisaFormatted: '',
            lunasiNominal: '',
            openPelunasan(el) {
                this.lunasiAction = el.dataset.action || '';
                this.lunasiNota = el.dataset.nota || '';
                this.lunasiSupplier = el.dataset.supplier || '';
                this.lunasiSisaFormatted = el.dataset.sisaFormatted || '';
                this.lunasiNominal = el.dataset.sisaRaw || '';
                $dispatch('open-modal', 'pelunasan-hutang-modal');
            }
        }"
        class="space-y-5"
    >
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Hutang Supplier & Jatuh Tempo
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Tagihan pembelian Tempo yang melewati jatuh tempo ditandai merah agar segera diprioritaskan.
                </p>
            </div>
            <a
                href="{{ route('owner.barang-masuk.create') }}"
                class="motion-press inline-flex h-9 shrink-0 items-center gap-2 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
            >
                <x-lucide-plus class="ui-icon size-[15px]" stroke-width="2" />
                Catat Barang Masuk
            </a>
        </div>

        @if ($errors->any())
            <div class="flex items-start gap-2.5 rounded-[12px] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-3.5 py-3 text-[0.8125rem] font-medium text-[var(--color-danger-text)]">
                <x-lucide-triangle-alert class="ui-icon mt-0.5 size-4 shrink-0" stroke-width="2" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3">
            <div class="kpi-cell col-span-2 p-3 sm:col-span-1 sm:p-4">
                <div class="text-[11px] font-medium text-[var(--color-ink-muted)] sm:text-xs">Total Sisa Hutang</div>
                <div class="tabular mt-1.5 text-base font-bold break-words text-[var(--color-ink-primary)] sm:text-xl">
                    {{ Money::formatRupiah($ringkasan['total_hutang']) }}
                </div>
            </div>
            <div class="kpi-cell p-3 sm:p-4">
                <div class="text-[11px] font-medium text-[var(--color-ink-muted)] sm:text-xs">Nota Belum Lunas</div>
                <div class="tabular mt-1.5 text-base font-bold text-[var(--color-warning-text)] sm:text-xl">
                    {{ $ringkasan['belum_lunas_count'] }} nota
                </div>
            </div>
            <div class="kpi-cell p-3 sm:p-4 {{ $ringkasan['lewat_jatuh_tempo_count'] > 0 ? 'border-[var(--color-danger-border)] bg-[var(--color-danger-row)]' : '' }}">
                <div class="text-[11px] font-medium text-[var(--color-ink-muted)] sm:text-xs">Lewat Jatuh Tempo</div>
                <div class="tabular mt-1.5 text-base font-bold sm:text-xl {{ $ringkasan['lewat_jatuh_tempo_count'] > 0 ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-ink-primary)]' }}">
                    {{ $ringkasan['lewat_jatuh_tempo_count'] }} nota
                </div>
            </div>
        </div>

        <form method="GET" action="{{ route('owner.hutang-supplier.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div class="relative flex items-center">
                <x-lucide-search class="ui-icon pointer-events-none absolute left-3 size-[15px] text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari no. nota atau supplier..."
                    class="input h-[38px] w-full pr-3 pl-9 text-sm"
                >
            </div>
            <div>
                <select name="id_supplier" class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Semua Supplier</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id_supplier }}" @selected($filters['id_supplier'] === $supplier->id_supplier)>
                            {{ $supplier->nama_supplier }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="status" class="select h-[38px] w-full px-3 text-sm">
                    <option value="belum_lunas" @selected($filters['status'] === 'belum_lunas')>Belum Lunas</option>
                    <option value="terlambat" @selected($filters['status'] === 'terlambat')>Lewat Jatuh Tempo</option>
                    <option value="lunas" @selected($filters['status'] === 'lunas')>Sudah Lunas</option>
                    <option value="semua" @selected($filters['status'] === 'semua')>Semua Nota</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="motion-press inline-flex h-[38px] flex-1 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Filter
                </button>
                @if ($hasFilters)
                    <a
                        href="{{ route('owner.hutang-supplier.index') }}"
                        title="Reset filter"
                        class="motion-press inline-flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white text-[var(--color-ink-secondary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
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
                            <th class="px-4 py-3 whitespace-nowrap">No. Nota</th>
                            <th class="px-4 py-3 whitespace-nowrap">Supplier</th>
                            <th class="px-4 py-3 whitespace-nowrap">Jatuh Tempo</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Total Beli</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Sudah Dibayar</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Sisa Hutang</th>
                            <th class="px-4 py-3 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @forelse ($hutangs as $hutang)
                            @php
                                $isBelumLunas = $hutang->status_bayar === StatusPembayaran::BelumLunas;
                                $isLewatTempo = $isBelumLunas
                                    && $hutang->jatuh_tempo !== null
                                    && $hutang->jatuh_tempo->isBefore(today());
                                $hariTerlambat = $isLewatTempo ? $hutang->jatuh_tempo->diffInDays(today()) : 0;
                            @endphp
                            <tr class="transition-colors hover:bg-[#F6F8FB] {{ $isLewatTempo ? 'bg-[var(--color-danger-row)]' : '' }}">
                                <td class="tabular px-4 py-3 font-mono text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                                    <a href="{{ route('owner.barang-masuk.show', $hutang) }}" class="hover:underline">
                                        {{ $hutang->no_nota_beli }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 font-medium text-[var(--color-ink-primary)]">
                                    {{ $hutang->supplier?->nama_supplier ?? '-' }}
                                </td>
                                <td class="tabular px-4 py-3 whitespace-nowrap">
                                    @if ($hutang->jatuh_tempo)
                                        <span class="{{ $isLewatTempo ? 'font-bold text-[var(--color-danger-text)]' : 'text-[var(--color-ink-secondary)]' }}">
                                            {{ $hutang->jatuh_tempo->format('d/m/Y') }}
                                        </span>
                                        @if ($isLewatTempo)
                                            <span class="ml-1.5 inline-flex items-center rounded-full border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-2 py-0.5 text-[0.6875rem] font-semibold text-[var(--color-danger-text)]">
                                                Terlambat {{ $hariTerlambat }} hari
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-[var(--color-ink-muted)]">—</span>
                                    @endif
                                </td>
                                <td class="tabular px-4 py-3 text-right text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ Money::formatRupiah($hutang->total_beli) }}
                                </td>
                                <td class="tabular px-4 py-3 text-right text-[var(--color-success-text)] whitespace-nowrap">
                                    {{ Money::formatRupiah($hutang->nominal_dibayar) }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-bold whitespace-nowrap {{ $isLewatTempo ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-ink-primary)]' }}">
                                    {{ Money::formatRupiah($hutang->sisa_hutang) }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-badge-status :status="$hutang->status_bayar" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('owner.barang-masuk.show', $hutang) }}"
                                            class="motion-press inline-flex h-8 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs font-semibold text-[var(--color-ink-primary)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                                        >
                                            Detail
                                        </a>
                                        @if ($isBelumLunas)
                                            <button
                                                type="button"
                                                data-action="{{ route('owner.barang-masuk.pelunasan', $hutang) }}"
                                                data-nota="{{ $hutang->no_nota_beli }}"
                                                data-supplier="{{ $hutang->supplier?->nama_supplier ?? '-' }}"
                                                data-sisa-formatted="{{ Money::formatRupiah($hutang->sisa_hutang) }}"
                                                data-sisa-raw="{{ rtrim(rtrim(Money::normalize((string) $hutang->sisa_hutang), '0'), '.') }}"
                                                x-on:click="openPelunasan($el)"
                                                class="motion-press inline-flex h-8 items-center gap-1 rounded-[10px] bg-[var(--color-aglin-navy)] px-2.5 text-xs font-semibold text-white hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                                            >
                                                <x-lucide-wallet class="ui-icon size-3.5" stroke-width="1.9" />
                                                Lunasi
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-[var(--color-ink-muted)]">
                                    Tidak ada tagihan hutang supplier yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($hutangs->hasPages())
                <div class="border-t border-[var(--color-border-subtle)] px-4 py-3">
                    {{ $hutangs->links() }}
                </div>
            @endif
        </div>

        <x-modal name="pelunasan-hutang-modal" title="Pelunasan Hutang Supplier">
            <form method="POST" :action="lunasiAction" class="space-y-4">
                @csrf
                <div class="rounded-[12px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-3.5 text-sm space-y-1">
                    <div class="flex justify-between">
                        <span class="text-[var(--color-ink-secondary)]">Nota / Supplier</span>
                        <strong class="text-[var(--color-ink-primary)]"><span x-text="lunasiNota"></span> · <span x-text="lunasiSupplier"></span></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[var(--color-ink-secondary)]">Sisa Hutang</span>
                        <strong class="tabular text-[var(--color-danger-text)]" x-text="lunasiSisaFormatted"></strong>
                    </div>
                </div>

                <div>
                    <label for="hutang_nominal" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Nominal Pembayaran <span class="text-[var(--color-danger-text)]">*</span>
                    </label>
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-[11px] text-[0.8125rem] font-semibold text-[var(--color-ink-muted)] select-none">
                            Rp
                        </span>
                        <input
                            type="number"
                            id="hutang_nominal"
                            name="nominal"
                            x-model="lunasiNominal"
                            min="0.01"
                            step="0.01"
                            required
                            class="input tabular h-[38px] w-full pl-[34px] pr-3 text-sm"
                        >
                    </div>
                    <p class="mt-1 text-xs text-[var(--color-ink-muted)]">Ubah nominal jika ingin melakukan pembayaran bertahap (cicilan).</p>
                </div>

                <div>
                    <label for="hutang_keterangan" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Keterangan
                    </label>
                    <input
                        type="text"
                        id="hutang_keterangan"
                        name="keterangan"
                        maxlength="255"
                        placeholder="Catatan bukti transfer / tunai (opsional)"
                        class="input h-[38px] w-full px-3 text-sm"
                    >
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        x-on:click="$dispatch('close-modal', 'pelunasan-hutang-modal')"
                        class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                    >
                        <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                        Simpan Pelunasan
                    </button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
