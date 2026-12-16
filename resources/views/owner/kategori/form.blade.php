<x-layouts.app :title="$isEdit ? 'Ubah Kategori' : 'Tambah Kategori'">
    <div class="mx-auto max-w-2xl space-y-5">
        <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] pb-4">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    {{ $isEdit ? 'Ubah Kategori Produk' : 'Tambah Kategori Baru' }}
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Kosongkan slot label atribut jika tidak diperlukan untuk kategori ini.
                </p>
            </div>
            <a
                href="{{ route('owner.kategori.index') }}"
                class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
            >
                Kembali
            </a>
        </div>

        <form
            method="POST"
            action="{{ $isEdit ? route('owner.kategori.update', $kategori) : route('owner.kategori.store') }}"
            class="surface space-y-4 p-5 sm:p-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label for="nama_kategori" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Nama Kategori <span class="text-[var(--color-danger-text)]">*</span>
                </label>
                <input
                    type="text"
                    id="nama_kategori"
                    name="nama_kategori"
                    value="{{ old('nama_kategori', $kategori->nama_kategori) }}"
                    required
                    maxlength="100"
                    placeholder="Contoh: Kasur & Springbed"
                    class="input h-[38px] w-full px-3 text-sm"
                >
                @error('nama_kategori')
                    <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach ([1, 2, 3] as $slot)
                    @php $field = "label_atribut_{$slot}"; @endphp
                    <div>
                        <label for="{{ $field }}" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Label Atribut {{ $slot }}
                        </label>
                        <input
                            type="text"
                            id="{{ $field }}"
                            name="{{ $field }}"
                            value="{{ old($field, $kategori->{$field}) }}"
                            maxlength="50"
                            placeholder="{{ match ($slot) { 1 => 'Mis. Warna / Motif', 2 => 'Mis. Ukuran', default => 'Opsional' } }}"
                            class="input h-[38px] w-full px-3 text-sm"
                        >
                        @error($field)
                            <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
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
                    placeholder="Catatan singkat kategori..."
                    class="textarea w-full px-3 py-2 text-sm"
                >{{ old('keterangan', $kategori->keterangan) }}</textarea>
                @error('keterangan')
                    <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-[var(--color-border-subtle)] pt-4">
                <a
                    href="{{ route('owner.kategori.index') }}"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                    {{ $isEdit ? 'Simpan Perubahan' : 'Buat Kategori' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
