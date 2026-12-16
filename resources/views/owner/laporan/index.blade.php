@use('App\Support\Money')

<x-layouts.app title="Laporan Keuangan">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)] sm:text-[1.75rem] sm:leading-[1.15] sm:tracking-[-0.025em]">
                    Laporan Keuangan
                </h1>
                <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-secondary)] sm:text-sm">
                    Rekap penjualan, HPP (WAC), laba kotor, dan piutang dari seluruh faktur berstatus Selesai.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="segmented inline-flex rounded-[9px] border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] p-[3px]">
                    <a
                        href="{{ route('owner.laporan.index', ['dari' => $dari, 'sampai' => $sampai]) }}"
                        class="rounded-[5px] bg-white px-3.5 py-1.5 text-xs font-semibold text-[var(--color-aglin-navy)] shadow-[var(--shadow-xs)]"
                    >
                        Rincian per Faktur
                    </a>
                    <a
                        href="{{ route('owner.laporan.piutang') }}"
                        class="rounded-[5px] px-3.5 py-1.5 text-xs font-semibold text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]"
                    >
                        Piutang per Pelanggan
                    </a>
                </div>
            </div>
        </div>

        @error('ekspor')
            <div class="rounded-[12px] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-4 py-3 text-xs font-semibold text-[var(--color-danger-text)]">
                {{ $message }}
            </div>
        @enderror

        <form method="GET" action="{{ route('owner.laporan.index') }}" class="grid grid-cols-2 gap-2.5 rounded-[16px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-3.5 sm:flex sm:flex-wrap sm:items-end sm:gap-3 sm:p-4">
            <div>
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ $dari }}" class="input tabular h-10 w-full px-3 text-sm sm:h-9 sm:w-auto sm:text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-[var(--color-ink-secondary)]">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ $sampai }}" class="input tabular h-10 w-full px-3 text-sm sm:h-9 sm:w-auto sm:text-xs">
            </div>
            <button type="submit" class="motion-press col-span-2 inline-flex h-10 items-center justify-center rounded-[10px] bg-[var(--color-aglin-navy)] px-4 text-xs font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97] sm:col-span-1 sm:h-9">
                Terapkan Periode
            </button>

            <div class="col-span-2 grid grid-cols-1 gap-2 min-[380px]:grid-cols-2 sm:ml-auto sm:flex sm:w-auto sm:flex-wrap sm:items-center">
                <a
                    href="{{ route('owner.laporan.ekspor', ['format' => 'pdf', 'dari' => $dari, 'sampai' => $sampai]) }}"
                    class="motion-press inline-flex h-10 items-center justify-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-3.5 pl-3 text-xs font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97] sm:h-9"
                >
                    <x-lucide-file-text class="ui-icon size-3.5" stroke-width="1.9" />
                    Ekspor PDF (Maks. {{ number_format($maxPdfRows, 0, ',', '.') }})
                </a>
                <a
                    href="{{ route('owner.laporan.ekspor', ['format' => 'xlsx', 'jenis' => 'rekap', 'dari' => $dari, 'sampai' => $sampai]) }}"
                    class="motion-press inline-flex h-10 items-center justify-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-xs font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97] sm:h-9"
                >
                    <x-lucide-download class="ui-icon size-3.5" stroke-width="1.9" />
                    Ekspor Excel (.xlsx)
                </a>
            </div>
        </form>

        {{-- KPI Ringkasan Rekap --}}
        <div class="grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-4">
            <div class="kpi-cell p-3 sm:p-4">
                <div class="text-[11px] font-semibold text-[var(--color-ink-secondary)] sm:text-xs">Total Penjualan ({{ $rekap['jumlah_faktur'] }} Faktur)</div>
                <div class="tabular mt-1.5 text-base font-bold break-words text-[var(--color-ink-primary)] sm:text-lg">{{ Money::formatRupiah($rekap['total_akhir']) }}</div>
                <div class="tabular mt-0.5 text-[11px] text-[var(--color-ink-muted)]">Awal {{ Money::formatRupiah($rekap['total_harga_awal']) }} · Nego -{{ Money::formatRupiah($rekap['total_diskon_nego']) }}</div>
            </div>
            <div class="kpi-cell p-3 sm:p-4">
                <div class="text-[11px] font-semibold text-[var(--color-ink-secondary)] sm:text-xs">Total Modal (HPP)</div>
                <div class="tabular mt-1.5 text-base font-bold break-words text-[var(--color-ink-primary)] sm:text-lg">{{ Money::formatRupiah($rekap['total_modal']) }}</div>
            </div>
            @php
                $labaNegatif = Money::compare($rekap['laba_kotor'], '0.00') < 0;
            @endphp
            <div class="kpi-cell {{ $labaNegatif ? 'border-[var(--color-danger-border)] bg-[var(--color-danger-row)]' : '' }} p-3 sm:p-4">
                <div class="text-[11px] font-semibold text-[var(--color-ink-secondary)] sm:text-xs">Laba Kotor</div>
                <div class="tabular mt-1.5 text-base font-bold break-words sm:text-lg {{ $labaNegatif ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-success-text)]' }}">{{ Money::formatRupiah($rekap['laba_kotor']) }}</div>
                @if ($rekap['jumlah_faktur_rugi'] > 0)
                    <div class="tabular mt-0.5 text-[11px] font-semibold text-[var(--color-danger-text)]">{{ $rekap['jumlah_faktur_rugi'] }} faktur di bawah modal</div>
                @endif
            </div>
            <div class="kpi-cell p-3 sm:p-4">
                <div class="text-[11px] font-semibold text-[var(--color-ink-secondary)] sm:text-xs">Kas Diterima / Piutang</div>
                <div class="tabular mt-1.5 text-base font-bold break-words text-[var(--color-ink-primary)] sm:text-lg">{{ Money::formatRupiah($rekap['nominal_dibayar']) }}</div>
                <div class="tabular mt-0.5 text-[11px] font-semibold text-[var(--color-warning-text)]">Sisa piutang: {{ Money::formatRupiah($rekap['sisa_piutang']) }}</div>
            </div>
        </div>

        {{-- Tabel Rincian per Faktur (Penanda Baris Laba Negatif FR-RPT-05) --}}
        <div class="surface overflow-hidden">
            <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-[11px] font-bold tracking-wide text-[var(--color-ink-secondary)] uppercase">
                        <th class="px-4 py-3">No. Faktur</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3 text-right">Total Akhir</th>
                        <th class="px-4 py-3 text-right">Total Modal</th>
                        <th class="px-4 py-3 text-right">Laba Kotor</th>
                        <th class="px-4 py-3 text-right">Dibayar</th>
                        <th class="px-4 py-3 text-right">Sisa Piutang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-border-subtle)]">
                    @forelse ($faktur as $row)
                        @php
                            $laba = Money::sub((string) $row->total_akhir, (string) $row->total_modal);
                            $rugi = Money::compare($laba, '0.00') < 0;
                        @endphp
                        <tr class="transition-colors {{ $rugi ? 'bg-[var(--color-danger-row)]' : 'hover:bg-[#F6F8FB]' }}">
                            <td class="tabular px-4 py-3 font-mono font-bold text-[var(--color-aglin-navy)] whitespace-nowrap">
                                <a href="{{ route('transaksi.show', $row) }}" class="hover:underline">{{ $row->no_faktur }}</a>
                            </td>
                            <td class="tabular px-4 py-3 text-[var(--color-ink-secondary)]">{{ $row->tanggal_transaksi?->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-4 py-3">{{ $row->pelanggan?->nama_pelanggan ?? 'Umum' }}</td>
                            <td class="tabular px-4 py-3 text-right font-semibold">{{ Money::formatRupiah((string) $row->total_akhir) }}</td>
                            <td class="tabular px-4 py-3 text-right text-[var(--color-ink-secondary)]">{{ Money::formatRupiah((string) $row->total_modal) }}</td>
                            <td class="tabular px-4 py-3 text-right font-bold {{ $rugi ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-success-text)]' }}">
                                {{ Money::formatRupiah($laba) }}
                                @if ($rugi)
                                    <span class="ml-1 inline-flex rounded-full border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-2 py-0.5 text-[10px] font-bold text-[var(--color-danger-text)]">
                                        Di Bawah Modal
                                    </span>
                                @endif
                            </td>
                            <td class="tabular px-4 py-3 text-right">{{ Money::formatRupiah((string) $row->nominal_dibayar) }}</td>
                            <td class="tabular px-4 py-3 text-right font-semibold {{ bccomp((string) $row->sisa_piutang, '0', 2) > 0 ? 'text-[var(--color-warning-text)]' : 'text-[var(--color-ink-secondary)]' }}">
                                {{ Money::formatRupiah((string) $row->sisa_piutang) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-[var(--color-ink-secondary)]">
                                Tidak ada faktur selesai pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>

        @if ($faktur->hasPages())
            <div class="pt-2">{{ $faktur->links() }}</div>
        @endif
    </div>
</x-layouts.app>
