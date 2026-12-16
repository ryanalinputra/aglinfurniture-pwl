<x-layouts.app title="Catat Barang Masuk">
    @php
        $initialItems = old('items');
        if (! is_array($initialItems) || count($initialItems) === 0) {
            $initialItems = [[
                'id_barang' => $preselectedBarangId > 0 ? (string) $preselectedBarangId : '',
                'jumlah_masuk' => '1',
                'harga_beli_satuan' => '0',
            ]];
        }
    @endphp

    <div
        x-data="{
            metodeBayar: @js(old('metode_bayar', \App\Enums\MetodeBayar::Cash->value)),
            items: @js(array_values($initialItems)),
            addItem() {
                this.items.push({ id_barang: '', jumlah_masuk: '1', harga_beli_satuan: '0' });
            },
            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },
            subtotalItem(item) {
                const qty = parseInt(item.jumlah_masuk || 0, 10);
                const harga = Math.round(parseFloat(item.harga_beli_satuan || 0));
                if (Number.isNaN(qty) || Number.isNaN(harga) || qty < 0 || harga < 0) return 0;
                return qty * harga;
            },
            totalEstimasi() {
                return this.items.reduce((sum, item) => sum + this.subtotalItem(item), 0);
            },
            formatRp(angka) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);
            }
        }"
        class="mx-auto max-w-4xl space-y-5"
    >
        <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] pb-4">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    Catat Barang Masuk
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Stok barang bertambah dan HPP dihitung ulang otomatis menggunakan metode rata-rata tertimbang (WAC).
                </p>
            </div>
            <a
                href="{{ route('owner.barang-masuk.index') }}"
                class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
            >
                Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="flex items-start gap-2.5 rounded-[12px] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-3.5 py-3 text-[0.8125rem] font-medium text-[var(--color-danger-text)]">
                <x-lucide-triangle-alert class="ui-icon mt-0.5 size-4 shrink-0" stroke-width="2" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('owner.barang-masuk.store') }}" class="space-y-5">
            @csrf

            <div class="surface space-y-4 p-5 sm:p-6">
                <h3 class="text-sm font-bold text-[var(--color-ink-primary)]">Informasi Nota & Pembayaran</h3>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="id_supplier" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Supplier <span class="text-[var(--color-danger-text)]">*</span>
                        </label>
                        <select id="id_supplier" name="id_supplier" required class="select h-[38px] w-full px-3 text-sm">
                            <option value="">Pilih supplier...</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id_supplier }}" @selected((int) old('id_supplier') === $supplier->id_supplier)>
                                    {{ $supplier->nama_supplier }}
                                </option>
                            @endforeach
                        </select>
                        @error('id_supplier')
                            <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="no_nota_beli" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            No. Nota Beli <span class="text-[var(--color-danger-text)]">*</span>
                        </label>
                        <input
                            type="text"
                            id="no_nota_beli"
                            name="no_nota_beli"
                            value="{{ old('no_nota_beli') }}"
                            required
                            maxlength="50"
                            placeholder="Contoh: NB-202612-001"
                            class="input tabular h-[38px] w-full px-3 font-mono text-sm"
                        >
                        @error('no_nota_beli')
                            <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tanggal_masuk" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Tanggal Masuk <span class="text-[var(--color-danger-text)]">*</span>
                        </label>
                        <input
                            type="date"
                            id="tanggal_masuk"
                            name="tanggal_masuk"
                            value="{{ old('tanggal_masuk', now()->toDateString()) }}"
                            required
                            class="input tabular h-[38px] w-full px-3 text-sm"
                        >
                        @error('tanggal_masuk')
                            <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="metode_bayar" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Metode Bayar <span class="text-[var(--color-danger-text)]">*</span>
                        </label>
                        <select
                            id="metode_bayar"
                            name="metode_bayar"
                            x-model="metodeBayar"
                            required
                            class="select h-[38px] w-full px-3 text-sm"
                        >
                            @foreach ($metodeOptions as $metode)
                                <option value="{{ $metode->value }}">{{ $metode->value }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="metodeBayar === 'Tempo'" x-cloak>
                        <label for="jatuh_tempo" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Jatuh Tempo <span class="text-[var(--color-danger-text)]">*</span>
                        </label>
                        <input
                            type="date"
                            id="jatuh_tempo"
                            name="jatuh_tempo"
                            value="{{ old('jatuh_tempo') }}"
                            :disabled="metodeBayar !== 'Tempo'"
                            :required="metodeBayar === 'Tempo'"
                            class="input tabular h-[38px] w-full px-3 text-sm"
                        >
                        @error('jatuh_tempo')
                            <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-show="metodeBayar === 'Tempo'" x-cloak>
                        <x-input-rupiah
                            name="nominal_dibayar"
                            label="Uang Muka / Dibayar Awal"
                            :value="old('nominal_dibayar', '0')"
                            min="0"
                            step="0.01"
                            x-bind:disabled="metodeBayar !== 'Tempo'"
                            hint="Kosongkan atau isi 0 jika belum dibayar."
                        />
                    </div>

                    <div x-show="metodeBayar !== 'Tempo'" class="sm:col-span-2 flex items-end">
                        <div class="w-full rounded-[10px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-3.5 py-2 text-xs text-[var(--color-ink-secondary)]">
                            Pembayaran <strong>Cash / Transfer</strong> otomatis tercatat <strong>Lunas</strong> sebesar total pembelian.
                        </div>
                    </div>
                </div>

                <div>
                    <label for="keterangan" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Keterangan Tambahan
                    </label>
                    <input
                        type="text"
                        id="keterangan"
                        name="keterangan"
                        value="{{ old('keterangan') }}"
                        maxlength="255"
                        placeholder="Catatan pengiriman atau nomor surat jalan (opsional)"
                        class="input h-[38px] w-full px-3 text-sm"
                    >
                </div>
            </div>

            <div class="surface space-y-4 p-5 sm:p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-[var(--color-ink-primary)]">Daftar Item Barang</h3>
                        <p class="text-xs text-[var(--color-ink-muted)]">Data barang masuk bersifat permanen setelah disimpan.</p>
                    </div>
                    <button
                        type="button"
                        x-on:click="addItem()"
                        class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-3 pl-2.5 text-xs font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                    >
                        <x-lucide-plus class="ui-icon size-3.5" stroke-width="2" />
                        Tambah Baris
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(item, index) in items" :key="index">
                        <div class="grid grid-cols-1 gap-3 rounded-[12px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-3.5 sm:grid-cols-12 sm:items-end">
                            <div class="sm:col-span-5">
                                <label :for="'item_barang_' + index" class="mb-1 block text-xs font-semibold text-[var(--color-ink-primary)]">
                                    Barang
                                </label>
                                <select
                                    :id="'item_barang_' + index"
                                    :name="`items[${index}][id_barang]`"
                                    x-model="item.id_barang"
                                    required
                                    class="select h-[38px] w-full px-3 text-sm"
                                >
                                    <option value="">Pilih barang...</option>
                                    @foreach ($barangs as $barang)
                                        <option value="{{ $barang->id_barang }}">
                                            {{ $barang->nama_barang }}{{ $barang->tipe_barang ? ' — '.$barang->tipe_barang : '' }} (Stok: {{ $barang->stok }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm:col-span-2">
                                <label :for="'item_qty_' + index" class="mb-1 block text-xs font-semibold text-[var(--color-ink-primary)]">
                                    Jumlah
                                </label>
                                <input
                                    type="number"
                                    :id="'item_qty_' + index"
                                    :name="`items[${index}][jumlah_masuk]`"
                                    x-model="item.jumlah_masuk"
                                    min="1"
                                    required
                                    class="input tabular h-[38px] w-full px-3 text-sm"
                                >
                            </div>

                            <div class="sm:col-span-3">
                                <label :for="'item_harga_' + index" class="mb-1 block text-xs font-semibold text-[var(--color-ink-primary)]">
                                    Harga Beli / Unit (Rp)
                                </label>
                                <input
                                    type="number"
                                    :id="'item_harga_' + index"
                                    :name="`items[${index}][harga_beli_satuan]`"
                                    x-model="item.harga_beli_satuan"
                                    min="0"
                                    step="0.01"
                                    required
                                    class="input tabular h-[38px] w-full px-3 text-sm"
                                >
                            </div>

                            <div class="flex items-center justify-between gap-2 sm:col-span-2 sm:justify-end">
                                <div class="text-right">
                                    <div class="text-[0.6875rem] text-[var(--color-ink-muted)]">Subtotal</div>
                                    <div class="tabular text-xs font-bold text-[var(--color-ink-primary)]" x-text="formatRp(subtotalItem(item))"></div>
                                </div>
                                <button
                                    type="button"
                                    x-on:click="removeItem(index)"
                                    :disabled="items.length === 1"
                                    title="Hapus baris"
                                    class="motion-press inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white text-[var(--color-danger-text)] hover:bg-[var(--color-danger-bg)] active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-40"
                                    aria-label="Hapus baris item"
                                >
                                    <x-lucide-trash-2 class="ui-icon size-3.5" stroke-width="1.8" />
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex flex-col gap-3 border-t border-[var(--color-border-subtle)] pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="text-sm text-[var(--color-ink-secondary)]">
                        Estimasi Total Pembelian:
                        <span class="tabular ml-1.5 text-base font-bold text-[var(--color-aglin-navy)]" x-text="formatRp(totalEstimasi())"></span>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <a
                            href="{{ route('owner.barang-masuk.index') }}"
                            class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                        >
                            Batal
                        </a>
                        <button
                            type="submit"
                            class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                        >
                            <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                            Simpan Barang Masuk
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
