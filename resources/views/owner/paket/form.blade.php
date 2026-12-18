<x-layouts.app :title="$isEdit ? 'Ubah Paket Bundling' : 'Buat Paket Bundling'">
    @php
        $initialItems = old('items');
        if (! is_array($initialItems) || count($initialItems) === 0) {
            $initialItems = $paket->detailPaket->map(fn ($detail) => [
                'id_barang' => (string) $detail->id_barang,
                'jumlah_item' => (int) $detail->jumlah_item,
            ])->values()->all();
        }
        if (count($initialItems) === 0) {
            $initialItems = [['id_barang' => '', 'jumlah_item' => 1]];
        }

        $barangMap = [];
        foreach ($barangList as $item) {
            $barangMap[$item->id_barang] = [
                'nama' => $item->nama_barang.($item->tipe_barang ? ' · '.$item->tipe_barang : ''),
                'harga_modal' => (string) $item->harga_modal,
                'stok' => (int) $item->stok,
            ];
        }

        $existingFotoUrl = is_string($paket->foto_paket) && $paket->foto_paket !== ''
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($paket->foto_paket)
            : null;
    @endphp

    <div
        x-data="{
            items: @js(array_values($initialItems)),
            barangMap: @js($barangMap),
            immutable: @js($sudahTerjual),
            addRow() {
                if (this.immutable) return;
                this.items.push({ id_barang: '', jumlah_item: 1 });
            },
            removeRow(index) {
                if (this.immutable || this.items.length <= 1) return;
                this.items.splice(index, 1);
            },
            estimasiModal() {
                return this.items.reduce((sum, row) => {
                    const b = this.barangMap[row.id_barang];
                    const qty = parseInt(row.jumlah_item || 0, 10);
                    return b && qty > 0 ? sum + (Number(b.harga_modal) * qty) : sum;
                }, 0);
            },
            estimasiStok() {
                let min = null;
                for (const row of this.items) {
                    const b = this.barangMap[row.id_barang];
                    const qty = parseInt(row.jumlah_item || 0, 10);
                    if (!b || qty <= 0) return 0;
                    const cap = Math.floor(Math.max(0, b.stok) / qty);
                    min = min === null ? cap : Math.min(min, cap);
                }
                return min === null ? 0 : min;
            },
            formatRp(val) {
                return 'Rp ' + Math.round(val).toLocaleString('id-ID');
            }
        }"
        class="mx-auto max-w-3xl space-y-5"
    >
        <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] pb-4">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    {{ $isEdit ? 'Ubah Paket Bundling' : 'Buat Paket Bundling Baru' }}
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Tentukan komponen barang satuan, harga jual paket, dan status tayang katalog.
                </p>
            </div>
            <a
                href="{{ route('owner.paket.index') }}"
                class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
            >
                Kembali
            </a>
        </div>

        @if ($sudahTerjual)
            <div class="flex items-start gap-2.5 rounded-[14px] border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-4 py-3 text-sm text-[var(--color-warning-text)]">
                <x-lucide-triangle-alert class="ui-icon mt-0.5 size-4 shrink-0" stroke-width="2" />
                <div>
                    <div class="font-semibold">Komposisi paket terkunci (sudah pernah terjual)</div>
                    <p class="mt-0.5 text-xs">
                        Demi menjaga akurasi retur dan histori penjualan, komposisi komponen tidak dapat diubah. Nonaktifkan paket ini dan buat paket baru bila ingin mengubah komposisi.
                    </p>
                </div>
            </div>
        @endif

        <form
            method="POST"
            action="{{ $isEdit ? route('owner.paket.update', $paket) : route('owner.paket.store') }}"
            enctype="multipart/form-data"
            class="surface space-y-5 p-5 sm:p-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="nama_paket" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Nama Paket <span class="text-[var(--color-danger-text)]">*</span>
                    </label>
                    <input
                        type="text"
                        id="nama_paket"
                        name="nama_paket"
                        value="{{ old('nama_paket', $paket->nama_paket) }}"
                        required
                        maxlength="150"
                        placeholder="Contoh: Paket Kamar Tidur Hemat"
                        class="input h-[38px] w-full px-3 text-sm"
                    >
                    @error('nama_paket')
                        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-input-rupiah
                        name="harga_paket"
                        label="Harga Paket"
                        :value="old('harga_paket', $paket->harga_paket ?? '0.00')"
                        step="0.01"
                        :required="true"
                    />

                    <div>
                        <label for="status_aktif" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Status Tayang
                        </label>
                        @php
                            $selectedAktif = (string) old('status_aktif', $paket->status_aktif ? '1' : '0');
                        @endphp
                        <select id="status_aktif" name="status_aktif" class="select h-[38px] w-full px-3 text-sm">
                            <option value="1" @selected($selectedAktif === '1')>Aktif</option>
                            <option value="0" @selected($selectedAktif === '0')>Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded-[14px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-bold text-[var(--color-ink-primary)]">Komposisi Komponen Barang</div>
                        <p class="text-xs text-[var(--color-ink-secondary)]">
                            Estimasi modal paket: <strong class="tabular text-[var(--color-ink-primary)]" x-text="formatRp(estimasiModal())"></strong>
                            · Stok efektif: <strong class="tabular text-[var(--color-ink-primary)]" x-text="estimasiStok() + ' paket'"></strong>
                        </p>
                    </div>

                    @if (! $sudahTerjual)
                        <button
                            type="button"
                            x-on:click="addRow()"
                            class="motion-press inline-flex h-8 items-center gap-1.5 rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-2 text-xs font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
                        >
                            <x-lucide-plus class="ui-icon size-3.5" stroke-width="2" />
                            Tambah Komponen
                        </button>
                    @endif
                </div>

                @error('items')
                    <p class="field-error text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror

                <div class="space-y-2.5">
                    <template x-for="(row, index) in items" :key="index">
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-[minmax(0,1fr)_120px_auto] sm:items-center">
                            <div>
                                <select
                                    :name="`items[${index}][id_barang]`"
                                    x-model="row.id_barang"
                                    :disabled="immutable"
                                    required
                                    class="select h-[38px] w-full px-3 text-sm disabled:bg-[var(--color-surface-subtle)]"
                                >
                                    <option value="">Pilih barang komponen...</option>
                                    @foreach ($barangList as $barangItem)
                                        <option value="{{ $barangItem->id_barang }}">
                                            {{ $barangItem->nama_barang }}{{ $barangItem->tipe_barang ? ' · '.$barangItem->tipe_barang : '' }} (Stok: {{ $barangItem->stok }})
                                        </option>
                                    @endforeach
                                </select>
                                <template x-if="immutable">
                                    <input type="hidden" :name="`items[${index}][id_barang]`" :value="row.id_barang">
                                </template>
                            </div>

                            <div>
                                <input
                                    type="number"
                                    :name="`items[${index}][jumlah_item]`"
                                    x-model.number="row.jumlah_item"
                                    :readonly="immutable"
                                    min="1"
                                    step="1"
                                    required
                                    placeholder="Qty"
                                    class="input tabular h-[38px] w-full px-3 text-sm read-only:bg-[var(--color-surface-subtle)]"
                                >
                            </div>

                            @if (! $sudahTerjual)
                                <button
                                    type="button"
                                    x-on:click="removeRow(index)"
                                    :disabled="items.length <= 1"
                                    class="motion-press inline-flex h-[38px] w-[38px] items-center justify-center rounded-[10px] bg-[var(--color-danger-bg)] text-[var(--color-danger-text)] transition-colors hover:bg-[var(--color-danger-border)]/50 active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-40"
                                    aria-label="Hapus komponen"
                                >
                                    <x-lucide-trash-2 class="ui-icon size-3.5" stroke-width="1.8" />
                                </button>
                            @endif
                        </div>
                    </template>
                </div>

                @if ($errors->has('items.*'))
                    <p class="field-error text-xs font-medium text-[var(--color-danger-text)]">
                        {{ $errors->first('items.*') }}
                    </p>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="foto_paket" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Foto Paket
                    </label>
                    <input
                        type="file"
                        id="foto_paket"
                        name="foto_paket"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3 py-1.5 text-sm text-[var(--color-ink-secondary)] file:mr-3 file:rounded-[6px] file:border-0 file:bg-[var(--color-aglin-navy-soft)] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[var(--color-aglin-navy)]"
                    >
                    <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                        Format JPG, PNG, atau WEBP maksimal 2 MB.
                    </p>
                    @error('foto_paket')
                        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                @if ($existingFotoUrl)
                    <div class="flex items-center gap-3">
                        <div class="h-16 w-20 overflow-hidden rounded-[12px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
                            <img src="{{ $existingFotoUrl }}" alt="{{ $paket->nama_paket }}" class="h-full w-full object-cover">
                        </div>
                        <span class="text-xs text-[var(--color-ink-secondary)]">Foto paket aktif saat ini</span>
                    </div>
                @endif
            </div>

            <div>
                <label for="deskripsi" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Deskripsi Paket
                </label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    rows="3"
                    maxlength="2000"
                    placeholder="Keterangan isi paket atau catatan promo..."
                    class="textarea w-full px-3 py-2 text-sm"
                >{{ old('deskripsi', $paket->deskripsi) }}</textarea>
                @error('deskripsi')
                    <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-[var(--color-border-subtle)] pt-4">
                <a
                    href="{{ route('owner.paket.index') }}"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Paket' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
