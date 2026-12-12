@use('App\Support\Money')

<x-layouts.app title="Dashboard Owner">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[1.75rem] leading-[1.15] font-bold tracking-[-0.025em] text-[var(--color-ink-primary)]">
                    Dashboard Owner
                </h1>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Ringkasan performa bulan {{ now()->translatedFormat('F Y') }}, piutang pelanggan, stok kritis, dan hutang supplier.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('owner.laporan.index') }}"
                    class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] px-3.5 text-xs font-semibold text-white hover:bg-[var(--color-aglin-navy-hover)]"
                >
                    <x-lucide-chart-column class="ui-icon size-3.5" stroke-width="1.9" />
                    Laporan Keuangan
                </a>
            </div>
        </div>

        {{-- 4 Kartu KPI --}}
        <div class="kpi-strip grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="kpi-cell kpi-primary rounded-[16px] border border-[var(--color-aglin-navy-border)] bg-white p-4">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xs font-semibold text-[var(--color-ink-secondary)]">Penjualan Selesai (Bulan Ini)</span>
                    <span class="kpi-icon flex h-7 w-7 items-center justify-center rounded-[7px] bg-[var(--color-aglin-navy-soft)] text-[var(--color-aglin-navy)]">
                        <x-lucide-shopping-bag class="ui-icon size-4" stroke-width="1.9" />
                    </span>
                </div>
                <div class="tabular mt-2 text-xl font-bold text-[var(--color-ink-primary)]">
                    {{ Money::formatRupiah($kpi['total_penjualan']) }}
                </div>
                <div class="tabular mt-1 text-xs text-[var(--color-ink-muted)]">
                    {{ $kpi['jumlah_faktur'] }} faktur selesai
                </div>
            </div>

            @php
                $labaNegatif = Money::compare($kpi['keuntungan_kotor'], '0.00') < 0;
            @endphp
            <div class="kpi-cell {{ $labaNegatif ? 'kpi-alert border-[var(--color-danger-border)]' : 'border-[var(--color-border-subtle)]' }} rounded-[16px] border bg-white p-4">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xs font-semibold text-[var(--color-ink-secondary)]">Keuntungan Kotor</span>
                    <span class="kpi-icon flex h-7 w-7 items-center justify-center rounded-[7px] {{ $labaNegatif ? 'bg-[var(--color-danger-bg)] text-[var(--color-danger-text)]' : 'bg-[var(--color-success-bg)] text-[var(--color-success-text)]' }}">
                        <x-lucide-trending-up class="ui-icon size-4" stroke-width="1.9" />
                    </span>
                </div>
                <div class="tabular mt-2 text-xl font-bold {{ $labaNegatif ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-success-text)]' }}">
                    {{ Money::formatRupiah($kpi['keuntungan_kotor']) }}
                </div>
                <div class="mt-1 text-xs text-[var(--color-ink-muted)]">
                    Penjualan dikurangi HPP (WAC)
                </div>
            </div>

            <div class="kpi-cell rounded-[16px] border border-[var(--color-border-subtle)] bg-white p-4">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xs font-semibold text-[var(--color-ink-secondary)]">Tagihan DP Pelanggan</span>
                    <span class="kpi-icon flex h-7 w-7 items-center justify-center rounded-[7px] bg-[var(--color-warning-bg)] text-[var(--color-warning-text)]">
                        <x-lucide-receipt class="ui-icon size-4" stroke-width="1.9" />
                    </span>
                </div>
                <div class="tabular mt-2 text-xl font-bold text-[var(--color-ink-primary)]">
                    {{ Money::formatRupiah($kpi['total_piutang']) }}
                </div>
                <div class="tabular mt-1 text-xs text-[var(--color-ink-muted)]">
                    {{ $kpi['jumlah_dp'] }} faktur belum lunas
                </div>
            </div>

            <div class="kpi-cell {{ $kpi['hutang_terlambat'] > 0 ? 'kpi-alert border-[var(--color-danger-border)]' : 'border-[var(--color-border-subtle)]' }} rounded-[16px] border bg-white p-4">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xs font-semibold text-[var(--color-ink-secondary)]">Hutang Supplier</span>
                    <span class="kpi-icon flex h-7 w-7 items-center justify-center rounded-[7px] {{ $kpi['hutang_terlambat'] > 0 ? 'bg-[var(--color-danger-bg)] text-[var(--color-danger-text)]' : 'bg-[var(--color-info-bg)] text-[var(--color-info-text)]' }}">
                        <x-lucide-wallet class="ui-icon size-4" stroke-width="1.9" />
                    </span>
                </div>
                <div class="tabular mt-2 text-xl font-bold {{ $kpi['hutang_terlambat'] > 0 ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-ink-primary)]' }}">
                    {{ Money::formatRupiah($kpi['hutang_supplier']) }}
                </div>
                <div class="tabular mt-1 text-xs {{ $kpi['hutang_terlambat'] > 0 ? 'font-semibold text-[var(--color-danger-text)]' : 'text-[var(--color-ink-muted)]' }}">
                    {{ $kpi['hutang_terlambat'] > 0 ? $kpi['hutang_terlambat'].' nota lewat jatuh tempo' : 'Semua tempo terkendali' }}
                </div>
            </div>
        </div>

        {{-- Widget Stok Menipis & Hutang Supplier (dari Alvis) --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @include('owner.partials.stok-menipis-widget', ['stokMenipis' => $stokMenipis])
            @include('owner.partials.hutang-jatuh-tempo-widget', [
                'ringkasanHutang' => $ringkasanHutang,
                'jatuhTempoItems' => $jatuhTempoItems,
            ])
        </div>

        {{-- Aktivitas Terbaru (Bahasa Indonesia Ramah Non-IT, D-03) --}}
        <div class="surface overflow-hidden">
            <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] px-4 py-3">
                <div class="flex items-center gap-2">
                    <x-lucide-clock class="ui-icon size-4 text-[var(--color-aglin-navy)]" stroke-width="2" />
                    <h3 class="text-sm font-bold text-[var(--color-ink-primary)]">Aktivitas Terbaru</h3>
                </div>
                @if (Route::has('owner.activity-logs.index'))
                    <a href="{{ route('owner.activity-logs.index') }}" class="text-xs font-semibold text-[var(--color-aglin-navy)] hover:underline">
                        Lihat Semua
                    </a>
                @endif
            </div>

            <div class="divide-y divide-[var(--color-border-subtle)]">
                @forelse ($aktivitasTerbaru as $log)
                    @php
                        $meta = is_array($log->deskripsi) ? $log->deskripsi : [];
                        $pelaku = $log->user?->nama_lengkap ?? 'Sistem';
                        $ref = $log->referensi_id ? "({$log->referensi_id})" : '';
                        $kalimat = match ($log->aksi) {
                            'TRANSAKSI_BUAT' => "{$pelaku} mencatat penjualan {$ref} senilai ".Money::formatRupiah((string) ($meta['total_akhir'] ?? '0')).'.',
                            'PELUNASAN_DP' => "{$pelaku} menerima pelunasan DP {$ref} sebesar ".Money::formatRupiah((string) ($meta['nominal_bayar'] ?? '0')).'.',
                            'STATUS_BARANG_UBAH' => "{$pelaku} mengubah status barang {$ref} menjadi ".($meta['status_baru'] ?? '-').'.',
                            'TRANSAKSI_BATAL' => "{$pelaku} membatalkan faktur {$ref}".(isset($meta['alasan']) ? " dengan alasan: {$meta['alasan']}" : '').'.',
                            'BARANG_MASUK_BUAT' => "{$pelaku} mencatat barang masuk {$ref}.",
                            'HUTANG_SUPPLIER_LUNAS' => "{$pelaku} mencatat pelunasan hutang supplier {$ref}.",
                            'BARANG_KELUAR_BUAT' => "{$pelaku} mencatat barang keluar non-jual {$ref}.",
                            'PELANGGAN_QUICK_ADD' => "{$pelaku} menambahkan pelanggan baru ".($meta['nama_pelanggan'] ?? '').'.',
                            'LAPORAN_EKSPOR' => "{$pelaku} mengekspor laporan {$ref}.",
                            default => "{$pelaku} melakukan aksi ".strtolower(str_replace('_', ' ', $log->aksi))." {$ref}.",
                        };
                    @endphp
                    <div class="flex items-center justify-between gap-4 px-4 py-3 text-xs">
                        <div class="min-w-0 text-[var(--color-ink-primary)]">
                            {{ $kalimat }}
                        </div>
                        <div class="tabular shrink-0 text-[11px] text-[var(--color-ink-muted)]">
                            {{ $log->created_at?->format('d/m/Y H:i') }}
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-6 text-center text-sm text-[var(--color-ink-muted)]">
                        Belum ada aktivitas tercatat.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>
