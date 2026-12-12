<x-layouts.app :title="$isEdit ? 'Ubah Pelanggan' : 'Tambah Pelanggan'">
    <div class="mx-auto max-w-2xl space-y-5">
        <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] pb-4">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    {{ $isEdit ? 'Ubah Data Pelanggan' : 'Tambah Pelanggan Baru' }}
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    Isi profil pelanggan untuk kebutuhan pengiriman dan pembayaran DP.
                </p>
            </div>
            <a
                href="{{ route('owner.pelanggan.index') }}"
                class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
            >
                Kembali
            </a>
        </div>

        <form
            method="POST"
            action="{{ $isEdit ? route('owner.pelanggan.update', $pelanggan) : route('owner.pelanggan.store') }}"
            class="surface space-y-4 p-5 sm:p-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="nama_pelanggan" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Nama Pelanggan <span class="text-[var(--color-danger-text)]">*</span>
                    </label>
                    <input
                        type="text"
                        id="nama_pelanggan"
                        name="nama_pelanggan"
                        value="{{ old('nama_pelanggan', $pelanggan->nama_pelanggan) }}"
                        required
                        maxlength="120"
                        placeholder="Nama lengkap pelanggan"
                        class="input h-[38px] w-full px-3 text-sm"
                    >
                    @error('nama_pelanggan')
                        <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="no_hp" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        No. HP / WhatsApp
                    </label>
                    <input
                        type="text"
                        id="no_hp"
                        name="no_hp"
                        value="{{ old('no_hp', $pelanggan->no_hp) }}"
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
                    Alamat Pengiriman
                </label>
                <textarea
                    id="alamat"
                    name="alamat"
                    rows="3"
                    maxlength="1000"
                    placeholder="Alamat lengkap pengiriman furnitur..."
                    class="textarea w-full px-3 py-2 text-sm"
                >{{ old('alamat', $pelanggan->alamat) }}</textarea>
                @error('alamat')
                    <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="catatan" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Catatan
                </label>
                <input
                    type="text"
                    id="catatan"
                    name="catatan"
                    value="{{ old('catatan', $pelanggan->catatan) }}"
                    maxlength="255"
                    placeholder="Catatan preferensi atau patokan alamat (opsional)"
                    class="input h-[38px] w-full px-3 text-sm"
                >
                @error('catatan')
                    <p class="field-error mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-[var(--color-border-subtle)] pt-4">
                <a
                    href="{{ route('owner.pelanggan.index') }}"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pelanggan' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
