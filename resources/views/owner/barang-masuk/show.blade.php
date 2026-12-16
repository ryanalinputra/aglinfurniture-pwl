@use('App\Enums\StatusPembayaran')
@use('App\Support\Money')

<x-layouts.app :title="'Nota ' . $barangMasuk->no_nota_beli">
    @php
        $isBelumLunas = $barangMasuk->status_bayar === StatusPembayaran::BelumLunas;
        $isLewatTempo = $isBelumLunas
            && $barangMasuk->jatuh_tempo !== null
            && $barangMasuk->jatuh_tempo->isBefore(today());
    @endphp

    <div x-data class="space-y-5">
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="tabular font-mono text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                        {{ $barangMasuk->no_nota_beli }}
                    </h2>
                    <x-badge-status :status="$barangMasuk->status_bayar" />
                    <x-badge-status :status="$barangMasuk->metode_bayar" />
                </div>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Dicatat pada {{ $barangMasuk->tanggal_masuk?->format('d/m/Y') }} oleh {{ $barangMasuk->user?->nama_lengkap ?? '-' }} · Supplier: <strong>{{ $barangMasuk->supplier?->nama_supplier ?? '-' }}</strong>
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                @if ($isBelumLunas)
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'pelunasan-nota-modal')"
                        class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                    >
                        <x-lucide-wallet class="ui-icon size-[15px]" stroke-width="2" />
                        Lunasi Hutang
                    </button>
                @endif
                <a
                    href="{{ route('owner.barang-masuk.index') }}"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                >
                    Kembali
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="flex items-start gap-2.5 rounded-[12px] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-3.5 py-3 text-[0.8125rem] font-medium text-[var(--color-danger-text)]">
                <x-lucide-triangle-alert class="ui-icon mt-0.5 size-4 shrink-0" stroke-width="2" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div class="kpi-cell p-4">
                <div class="text-xs font-medium text-[var(--color-ink-muted)]">Total Pembelian</div>
                <div class="tabular mt-1.5 text-lg font-bold text-[var(--color-ink-primary)]">
                    {{ Money::formatRupiah($barangMasuk->total_beli) }}
                </div>
            </div>
            <div class="kpi-cell p-4">
                <div class="text-xs font-medium text-[var(--color-ink-muted)]">Sudah Dibayar</div>
                <div class="tabular mt-1.5 text-lg font-bold text-[var(--color-success-text)]">
                    {{ Money::formatRupiah($barangMasuk->nominal_dibayar) }}
                </div>
            </div>
            <div class="kpi-cell p-4 {{ $isLewatTempo ? 'border-[var(--color-danger-border)] bg-[var(--color-danger-row)]' : '' }}">
                <div class="text-xs font-medium text-[var(--color-ink-muted)]">Sisa Hutang</div>
                <div class="tabular mt-1.5 text-lg font-bold {{ $isBelumLunas ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-ink-primary)]' }}">
                    {{ Money::formatRupiah($barangMasuk->sisa_hutang) }}
                </div>
            </div>
            <div class="kpi-cell p-4">
                <div class="text-xs font-medium text-[var(--color-ink-muted)]">Jatuh Tempo</div>
                <div class="tabular mt-1.5 text-lg font-bold {{ $isLewatTempo ? 'text-[var(--color-danger-text)]' : 'text-[var(--color-ink-primary)]' }}">
                    {{ $barangMasuk->jatuh_tempo ? $barangMasuk->jatuh_tempo->format('d/m/Y') : '—' }}
                </div>
                @if ($isLewatTempo)
                    <div class="mt-0.5 text-xs font-semibold text-[var(--color-danger-text)]">
                        Lewat jatuh tempo
                    </div>
                @endif
            </div>
        </div>

        @if ($barangMasuk->keterangan)
            <div class="rounded-[12px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-4 py-3 text-sm text-[var(--color-ink-secondary)]">
                <strong class="text-[var(--color-ink-primary)]">Keterangan:</strong> {{ $barangMasuk->keterangan }}
            </div>
        @endif

        <div class="surface overflow-hidden">
            <div class="border-b border-[var(--color-border-subtle)] px-4 py-3">
                <h3 class="text-sm font-bold text-[var(--color-ink-primary)]">Rincian Item Masuk</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] text-xs font-semibold text-[var(--color-ink-secondary)]">
                            <th class="px-4 py-3 whitespace-nowrap">Barang</th>
                            <th class="px-4 py-3 whitespace-nowrap">Kategori</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Jumlah Masuk</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Harga Beli / Unit</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-border-subtle)]">
                        @foreach ($barangMasuk->detailBarangMasuk as $detail)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-[var(--color-ink-primary)]">
                                    {{ $detail->barang?->nama_barang ?? '-' }}
                                    @if ($detail->barang?->tipe_barang)
                                        <span class="ml-1 text-xs font-normal text-[var(--color-ink-muted)]">{{ $detail->barang->tipe_barang }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[var(--color-ink-secondary)]">
                                    {{ $detail->barang?->kategori?->nama_kategori ?? '-' }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-semibold text-[var(--color-ink-primary)]">
                                    {{ $detail->jumlah_masuk }}
                                </td>
                                <td class="tabular px-4 py-3 text-right text-[var(--color-ink-secondary)] whitespace-nowrap">
                                    {{ Money::formatRupiah($detail->harga_beli_satuan) }}
                                </td>
                                <td class="tabular px-4 py-3 text-right font-semibold text-[var(--color-ink-primary)] whitespace-nowrap">
                                    {{ Money::formatRupiah($detail->subtotal_beli) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($isBelumLunas)
            <x-modal name="pelunasan-nota-modal" title="Pelunasan Hutang Supplier">
                <form method="POST" action="{{ route('owner.barang-masuk.pelunasan', $barangMasuk) }}" class="space-y-4">
                    @csrf
                    <div class="rounded-[12px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-3.5 text-sm">
                        <div class="flex justify-between">
                            <span class="text-[var(--color-ink-secondary)]">Sisa Hutang Saat Ini</span>
                            <strong class="tabular text-[var(--color-danger-text)]">{{ Money::formatRupiah($barangMasuk->sisa_hutang) }}</strong>
                        </div>
                    </div>

                    @php
                        $sisaHutangInput = rtrim(rtrim(Money::normalize((string) $barangMasuk->sisa_hutang), '0'), '.');
                    @endphp
                    <x-input-rupiah
                        name="nominal"
                        label="Nominal Pembayaran"
                        :value="old('nominal', $sisaHutangInput)"
                        min="0.01"
                        step="0.01"
                        required
                        hint="Masukkan sebagian untuk cicilan atau penuh untuk melunasi."
                    />

                    <div>
                        <label for="pelunasan_keterangan" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Keterangan Pembayaran
                        </label>
                        <input
                            type="text"
                            id="pelunasan_keterangan"
                            name="keterangan"
                            maxlength="255"
                            placeholder="Contoh: Transfer BCA tahap 1"
                            class="input h-[38px] w-full px-3 text-sm"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            x-on:click="$dispatch('close-modal', 'pelunasan-nota-modal')"
                            class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                        >
                            <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                            Catat Pembayaran
                        </button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
