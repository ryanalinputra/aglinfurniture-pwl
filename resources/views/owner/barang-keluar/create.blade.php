<x-layouts.app title="Catat Barang Keluar Non-Jual">
    <div class="mx-auto max-w-2xl space-y-5">
        <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] pb-4">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Catat Barang Keluar Non-Jual
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Kode keluar <span class="font-mono">OUT-YYYYMMDD-NNNN</span> dibuat otomatis. Stok dikurangi dengan penguncian baris tanpa mengubah HPP modal.
                </p>
            </div>
            <a
                href="{{ route('owner.barang-keluar.index') }}"
                class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
            >
                Kembali
            </a>
        </div>

        <form method="POST" action="{{ route('owner.barang-keluar.store') }}" class="surface space-y-4 p-5 sm:p-6">
            @csrf

            <div>
                <label for="id_barang" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Barang <span class="text-[var(--color-danger-text)]">*</span>
                </label>
                @php
                    $selectedBarangId = (int) old('id_barang', $preselectedBarangId);
                @endphp
                <select id="id_barang" name="id_barang" required class="select h-[38px] w-full px-3 text-sm">
                    <option value="">Pilih barang...</option>
                    @foreach ($barangs as $barang)
                        <option
                            value="{{ $barang->id_barang }}"
                            @selected($selectedBarangId === $barang->id_barang)
                            @disabled($barang->stok <= 0)
                        >
                            {{ $barang->nama_barang }}{{ $barang->tipe_barang ? ' — '.$barang->tipe_barang : '' }} (Stok tersedia: {{ $barang->stok }})
                        </option>
                    @endforeach
                </select>
                @error('id_barang')
                    <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="tanggal_keluar" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Tanggal Keluar <span class="text-[var(--color-danger-text)]">*</span>
                    </label>
                    <input
                        type="date"
                        id="tanggal_keluar"
                        name="tanggal_keluar"
                        value="{{ old('tanggal_keluar', now()->toDateString()) }}"
                        required
                        class="input tabular h-[38px] w-full px-3 text-sm"
                    >
                    @error('tanggal_keluar')
                        <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="jumlah_keluar" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Jumlah Keluar <span class="text-[var(--color-danger-text)]">*</span>
                    </label>
                    <input
                        type="number"
                        id="jumlah_keluar"
                        name="jumlah_keluar"
                        value="{{ old('jumlah_keluar', 1) }}"
                        min="1"
                        required
                        class="input tabular h-[38px] w-full px-3 text-sm"
                    >
                    @error('jumlah_keluar')
                        <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="alasan_keluar" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Alasan Keluar <span class="text-[var(--color-danger-text)]">*</span>
                    </label>
                    <select id="alasan_keluar" name="alasan_keluar" required class="select h-[38px] w-full px-3 text-sm">
                        @foreach ($alasanOptions as $alasan)
                            <option value="{{ $alasan->value }}" @selected(old('alasan_keluar') === $alasan->value)>
                                {{ $alasan->value }}
                            </option>
                        @endforeach
                    </select>
                    @error('alasan_keluar')
                        <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="keterangan" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Keterangan
                </label>
                <textarea
                    id="keterangan"
                    name="keterangan"
                    rows="3"
                    maxlength="255"
                    placeholder="Jelaskan detail kondisi atau tujuan barang keluar..."
                    class="textarea w-full px-3 py-2 text-sm"
                >{{ old('keterangan') }}</textarea>
                @error('keterangan')
                    <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-[var(--color-border-subtle)] pt-4">
                <a
                    href="{{ route('owner.barang-keluar.index') }}"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                    Simpan Barang Keluar
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
