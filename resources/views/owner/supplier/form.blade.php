<x-layouts.app :title="$isEdit ? 'Ubah Supplier' : 'Tambah Supplier'">
    <div class="mx-auto max-w-2xl space-y-5">
        <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] pb-4">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    {{ $isEdit ? 'Ubah Data Supplier' : 'Tambah Supplier Baru' }}
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Lengkapi informasi kontak dan alamat pemasok barang.
                </p>
            </div>
            <a
                href="{{ route('owner.supplier.index') }}"
                class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
            >
                Kembali
            </a>
        </div>

        <form
            method="POST"
            action="{{ $isEdit ? route('owner.supplier.update', $supplier) : route('owner.supplier.store') }}"
            class="surface space-y-4 p-5 sm:p-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label for="nama_supplier" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Nama Supplier <span class="text-[var(--color-danger-text)]">*</span>
                </label>
                <input
                    type="text"
                    id="nama_supplier"
                    name="nama_supplier"
                    value="{{ old('nama_supplier', $supplier->nama_supplier) }}"
                    required
                    maxlength="120"
                    placeholder="Contoh: PT Karya Mebel Nusantara"
                    class="input h-[38px] w-full px-3 text-sm"
                >
                @error('nama_supplier')
                    <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kontak_person" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Kontak Person
                    </label>
                    <input
                        type="text"
                        id="kontak_person"
                        name="kontak_person"
                        value="{{ old('kontak_person', $supplier->kontak_person) }}"
                        maxlength="100"
                        placeholder="Nama PIC supplier"
                        class="input h-[38px] w-full px-3 text-sm"
                    >
                    @error('kontak_person')
                        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="no_hp" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        No. HP / Telepon
                    </label>
                    <input
                        type="text"
                        id="no_hp"
                        name="no_hp"
                        value="{{ old('no_hp', $supplier->no_hp) }}"
                        maxlength="20"
                        placeholder="0812..."
                        class="input tabular h-[38px] w-full px-3 text-sm"
                    >
                    @error('no_hp')
                        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="alamat" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Alamat
                </label>
                <textarea
                    id="alamat"
                    name="alamat"
                    rows="3"
                    maxlength="1000"
                    placeholder="Alamat gudang atau kantor supplier..."
                    class="textarea w-full px-3 py-2 text-sm"
                >{{ old('alamat', $supplier->alamat) }}</textarea>
                @error('alamat')
                    <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-[var(--color-border-subtle)] pt-4">
                <a
                    href="{{ route('owner.supplier.index') }}"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Supplier' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
