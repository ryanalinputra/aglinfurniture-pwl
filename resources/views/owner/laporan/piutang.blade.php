@use('App\Support\Money')

<x-layouts.app title="Laporan Piutang Pelanggan">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)] sm:text-[1.75rem] sm:leading-[1.15] sm:tracking-[-0.025em]">
                    Piutang per Pelanggan
                </h1>
                <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-secondary)] sm:text-sm">
                    Daftar piutang berjalan dari faktur Selesai yang belum lunas, diurutkan dari sisa terbesar.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="segmented inline-flex rounded-[9px] border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] p-[3px]">
                    <a
                        href="{{ route('owner.laporan.index') }}"
                        class="rounded-[5px] px-3.5 py-1.5 text-xs font-semibold text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]"
                    >
                        Rincian per Faktur
                    </a>
                    <a
                        href="{{ route('owner.laporan.piutang') }}"
                        class="rounded-[5px] bg-white px-3.5 py-1.5 text-xs font-semibold text-[var(--color-aglin-navy)] shadow-[var(--shadow-xs)]"
                    >
                        Piutang per Pelanggan
                    </a>
                </div>

                <a
                    href="{{ route('owner.laporan.ekspor', ['format' => 'xlsx', 'jenis' => 'piutang']) }}"
                    class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-xs font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-download class="ui-icon size-3.5" stroke-width="1.9" />
                    Ekspor Excel (.xlsx)
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3">
            <div class="kpi-cell col-span-2 p-3 sm:col-span-1 sm:p-4">
                <div class="text-[11px] font-semibold text-[var(--color-ink-secondary)] sm:text-xs">Total Piutang Berjalan</div>
                <div class="tabular mt-1.5 text-base font-bold text-[var(--color-warning-text)] sm:text-lg">{{ Money::formatRupiah($ringkasan['total_piutang']) }}</div>
            </div>
            <div class="kpi-cell p-3 sm:p-4">
                <div class="text-[11px] font-semibold text-[var(--color-ink-secondary)] sm:text-xs">Jumlah Pelanggan</div>
                <div class="tabular mt-1.5 text-base font-bold text-[var(--color-ink-primary)] sm:text-lg">{{ $ringkasan['jumlah_pelanggan'] }}</div>
            </div>
            <div class="kpi-cell p-3 sm:p-4">
                <div class="text-xs font-semibold text-[var(--color-ink-secondary)]">Faktur Belum Lunas</div>
                <div class="tabular mt-1.5 text-lg font-bold text-[var(--color-ink-primary)]">{{ $ringkasan['jumlah_faktur'] }}</div>
            </div>
        </div>

        <div class="surface overflow-hidden">
            <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-[11px] font-bold tracking-wide text-[var(--color-ink-secondary)] uppercase">
                        <th class="px-4 py-3">Nama Pelanggan</th>
                        <th class="px-4 py-3">No. HP</th>
                        <th class="px-4 py-3 text-right">Jumlah Faktur</th>
                        <th class="px-4 py-3 text-right">Total Tagihan</th>
                        <th class="px-4 py-3 text-right">Total Dibayar</th>
                        <th class="px-4 py-3 text-right">Sisa Piutang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-border-subtle)]">
                    @forelse ($piutang as $row)
                        <tr class="hover:bg-[var(--color-canvas-cloud)]/60">
                            <td class="px-4 py-3 font-bold text-[var(--color-ink-primary)]">{{ $row->nama_pelanggan }}</td>
                            <td class="tabular px-4 py-3 text-[var(--color-ink-secondary)]">{{ $row->no_hp }}</td>
                            <td class="tabular px-4 py-3 text-right">{{ $row->jumlah_faktur }}</td>
                            <td class="tabular px-4 py-3 text-right">{{ Money::formatRupiah((string) $row->total_tagihan) }}</td>
                            <td class="tabular px-4 py-3 text-right">{{ Money::formatRupiah((string) $row->total_dibayar) }}</td>
                            <td class="tabular px-4 py-3 text-right font-bold text-[var(--color-warning-text)]">
                                {{ Money::formatRupiah((string) $row->total_sisa_piutang) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-[var(--color-ink-secondary)]">
                                Tidak ada piutang pelanggan yang belum lunas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
</x-layouts.app>
