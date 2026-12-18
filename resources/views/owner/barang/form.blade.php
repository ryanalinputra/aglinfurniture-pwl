<x-layouts.app :title="$isEdit ? 'Ubah Barang' : 'Tambah Barang'">
    @php
        $initialKategoriId = old('id_kategori', $barang->id_kategori ?? ($kategoriList->first()?->id_kategori ?? ''));
        $initialAttrValues = [
            1 => (string) old('nilai_atribut_1', $barang->nilai_atribut_1 ?? ''),
            2 => (string) old('nilai_atribut_2', $barang->nilai_atribut_2 ?? ''),
            3 => (string) old('nilai_atribut_3', $barang->nilai_atribut_3 ?? ''),
        ];
        $existingFotoUrl = is_string($barang->foto_produk) && $barang->foto_produk !== ''
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($barang->foto_produk)
            : null;
    @endphp

    <div
        x-data="atributDinamis(@js($kategoriAtributMap), @js((string) $initialKategoriId), @js($initialAttrValues))"
        class="mx-auto max-w-3xl space-y-5"
    >
        <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] pb-4">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    {{ $isEdit ? 'Ubah Data Barang' : 'Tambah Barang Baru' }}
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Identitas barang ditentukan oleh kombinasi kategori, nama barang, dan tipe barang (tanpa SKU).
                </p>
            </div>
            <a
                href="{{ route('owner.barang.index') }}"
                class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
            >
                Kembali
            </a>
        </div>

        <form
            method="POST"
            action="{{ $isEdit ? route('owner.barang.update', $barang) : route('owner.barang.store') }}"
            enctype="multipart/form-data"
            class="surface space-y-5 p-5 sm:p-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="id_kategori" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Kategori <span class="text-[var(--color-danger-text)]">*</span>
                    </label>
                    <select
                        id="id_kategori"
                        name="id_kategori"
                        x-model="selectedKategori"
                        x-on:change="onKategoriChange()"
                        required
                        class="select h-[38px] w-full px-3 text-sm"
                    >
                        <option value="">Pilih Kategori</option>
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat->id_kategori }}" @selected((string) $initialKategoriId === (string) $kat->id_kategori)>
                                {{ $kat->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_kategori')
                        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tipe_barang" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Tipe / Seri Barang
                    </label>
                    <input
                        type="text"
                        id="tipe_barang"
                        name="tipe_barang"
                        value="{{ old('tipe_barang', $barang->tipe_barang) }}"
                        maxlength="100"
                        placeholder="Opsional, mis. Orthopedic / Minimalis"
                        class="input h-[38px] w-full px-3 text-sm"
                    >
                    @error('tipe_barang')
                        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="nama_barang" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Nama Barang <span class="text-[var(--color-danger-text)]">*</span>
                </label>
                <input
                    type="text"
                    id="nama_barang"
                    name="nama_barang"
                    value="{{ old('nama_barang', $barang->nama_barang) }}"
                    required
                    maxlength="150"
                    placeholder="Contoh: Springbed Serenity"
                    class="input h-[38px] w-full px-3 text-sm"
                >
                @error('nama_barang')
                    <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div
                x-show="hasAnyAttribute()"
                x-cloak
                class="rounded-[14px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-4"
            >
                <div class="mb-3 text-xs font-semibold tracking-wide text-[var(--color-ink-secondary)] uppercase">
                    Atribut Kategori Terpilih
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    @foreach ([1, 2, 3] as $slot)
                        @php $attrName = "nilai_atribut_{$slot}"; @endphp
                        <div x-show="hasLabel({{ $slot }})" x-cloak>
                            <label for="{{ $attrName }}" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                                <span x-text="labelFor({{ $slot }})">Atribut {{ $slot }}</span>
                                <span class="text-[var(--color-danger-text)]">*</span>
                            </label>
                            <input
                                type="text"
                                id="{{ $attrName }}"
                                name="{{ $attrName }}"
                                x-model="values[{{ $slot }}]"
                                :required="hasLabel({{ $slot }})"
                                :disabled="!hasLabel({{ $slot }})"
                                maxlength="100"
                                class="input h-[38px] w-full px-3 text-sm"
                            >
                            @error($attrName)
                                <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-input-rupiah
                    name="harga_modal"
                    label="Harga Modal"
                    :value="old('harga_modal', $barang->harga_modal ?? '0.00')"
                    step="0.01"
                    :required="true"
                />

                <x-input-rupiah
                    name="harga_jual"
                    label="Harga Jual"
                    :value="old('harga_jual', $barang->harga_jual ?? '0.00')"
                    step="0.01"
                    :required="true"
                />

                <div>
                    <label for="stok_minimum" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Stok Minimum <span class="text-[var(--color-danger-text)]">*</span>
                    </label>
                    <input
                        type="number"
                        id="stok_minimum"
                        name="stok_minimum"
                        value="{{ old('stok_minimum', $barang->stok_minimum ?? 0) }}"
                        min="0"
                        step="1"
                        required
                        class="input tabular h-[38px] w-full px-3 text-sm"
                    >
                    @error('stok_minimum')
                        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if (! $isEdit)
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="stok" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Stok Awal
                        </label>
                        <input
                            type="number"
                            id="stok"
                            name="stok"
                            value="{{ old('stok', 0) }}"
                            min="0"
                            step="1"
                            class="input tabular h-[38px] w-full px-3 text-sm"
                        >
                        <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                            Setelah barang dibuat, perubahan stok hanya melalui modul Barang Masuk &amp; Keluar.
                        </p>
                        @error('stok')
                            <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @else
                <div class="rounded-[12px] border border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] px-3.5 py-2.5 text-xs text-[var(--color-aglin-navy)]">
                    Stok saat ini: <strong class="tabular">{{ $barang->stok }} unit</strong>. Perubahan stok dilakukan melalui modul <strong>Barang Masuk</strong> atau <strong>Barang Keluar</strong>.
                </div>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="foto_produk" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Foto Produk
                    </label>
                    <input
                        type="file"
                        id="foto_produk"
                        name="foto_produk"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3 py-1.5 text-sm text-[var(--color-ink-secondary)] file:mr-3 file:rounded-[6px] file:border-0 file:bg-[var(--color-aglin-navy-soft)] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[var(--color-aglin-navy)]"
                    >
                    <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
                        Format JPG, PNG, atau WEBP maksimal 2 MB.
                    </p>
                    @error('foto_produk')
                        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                @if ($existingFotoUrl)
                    <div class="flex items-center gap-3">
                        <div class="h-16 w-20 overflow-hidden rounded-[12px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
                            <img src="{{ $existingFotoUrl }}" alt="{{ $barang->nama_barang }}" class="h-full w-full object-cover">
                        </div>
                        <span class="text-xs text-[var(--color-ink-secondary)]">Foto produk aktif saat ini</span>
                    </div>
                @endif
            </div>

            <div>
                <label for="deskripsi" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Deskripsi
                </label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    rows="3"
                    maxlength="2000"
                    placeholder="Keterangan singkat produk..."
                    class="textarea w-full px-3 py-2 text-sm"
                >{{ old('deskripsi', $barang->deskripsi) }}</textarea>
                @error('deskripsi')
                    <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-[var(--color-border-subtle)] pt-4">
                <a
                    href="{{ route('owner.barang.index') }}"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
