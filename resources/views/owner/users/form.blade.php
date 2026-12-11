<x-layouts.app :title="$isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna'">
    <div class="mx-auto max-w-2xl space-y-5">
        <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] pb-4">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)]">
                    {{ $isEdit ? 'Ubah Data Pengguna' : 'Tambah Pengguna Baru' }}
                </h2>
                <p class="mt-1 text-sm text-[var(--color-ink-secondary)]">
                    {{ $isEdit ? 'Perbarui profil, peran, atau status aktif akun staf.' : 'Buat akun baru untuk Owner atau Kasir toko.' }}
                </p>
            </div>
            <a
                href="{{ route('owner.users.index') }}"
                class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] hover:bg-[var(--color-surface-subtle)] active:scale-[0.97]"
            >
                Kembali
            </a>
        </div>

        <form
            method="POST"
            action="{{ $isEdit ? route('owner.users.update', $user) : route('owner.users.store') }}"
            class="surface space-y-4 p-5 sm:p-6"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label for="nama_lengkap" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                    Nama Lengkap
                </label>
                <input
                    type="text"
                    id="nama_lengkap"
                    name="nama_lengkap"
                    value="{{ old('nama_lengkap', $user->nama_lengkap) }}"
                    required
                    maxlength="100"
                    class="input h-[38px] w-full px-3 text-sm"
                >
                @error('nama_lengkap')
                    <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="username" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Username
                    </label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username', $user->username) }}"
                        required
                        maxlength="50"
                        class="input h-[38px] w-full px-3 font-mono text-sm"
                    >
                    @error('username')
                        <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="no_hp" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        No. HP
                    </label>
                    <input
                        type="text"
                        id="no_hp"
                        name="no_hp"
                        value="{{ old('no_hp', $user->no_hp) }}"
                        maxlength="20"
                        class="input tabular h-[38px] w-full px-3 text-sm"
                    >
                    @error('no_hp')
                        <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="role" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Peran
                    </label>
                    @php
                        $selectedRole = old('role', $user->role instanceof \App\Enums\Role ? $user->role->value : $user->role);
                    @endphp
                    <select id="role" name="role" required class="select h-[38px] w-full px-3 text-sm">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected($selectedRole === $role->value)>
                                {{ $role->value }}
                            </option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status_aktif" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                        Status Akun
                    </label>
                    @php
                        $selectedAktif = (string) old('status_aktif', $user->status_aktif ? '1' : '0');
                    @endphp
                    <select id="status_aktif" name="status_aktif" class="select h-[38px] w-full px-3 text-sm">
                        <option value="1" @selected($selectedAktif === '1')>Aktif</option>
                        <option value="0" @selected($selectedAktif === '0')>Nonaktif</option>
                    </select>
                    @error('status_aktif')
                        <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if (! $isEdit)
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Kata Sandi
                        </label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            minlength="8"
                            class="input h-[38px] w-full px-3 text-sm"
                        >
                        @error('password')
                            <p class="mt-1 text-xs font-medium text-[var(--color-danger-text)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-[0.8125rem] font-semibold text-[var(--color-ink-primary)]">
                            Konfirmasi Kata Sandi
                        </label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            required
                            minlength="8"
                            class="input h-[38px] w-full px-3 text-sm"
                        >
                    </div>
                </div>
            @else
                <div class="rounded-[12px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-3.5 py-2.5 text-xs text-[var(--color-ink-secondary)]">
                    Untuk mengubah kata sandi pengguna ini, gunakan tombol <strong>Reset Sandi</strong> pada halaman daftar pengguna.
                </div>
            @endif

            @if ($isEdit && $user->id_user === auth()->user()->id_user)
                <div class="rounded-[12px] border border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] px-3.5 py-2.5 text-xs text-[var(--color-aglin-navy)]">
                    Anda sedang menyunting akun Anda sendiri. Peran Owner dan status aktif tidak dapat diturunkan atau dinonaktifkan dari akun ini.
                </div>
            @endif

            <div class="flex items-center justify-end gap-2 border-t border-[var(--color-border-subtle)] pt-4">
                <a
                    href="{{ route('owner.users.index') }}"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-[0.8125rem] font-semibold text-[var(--color-ink-primary)] active:scale-[0.97]"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="motion-press inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-[0.8125rem] font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
                >
                    <x-lucide-check class="ui-icon size-[15px]" stroke-width="2.1" />
                    {{ $isEdit ? 'Simpan Perubahan' : 'Buat Pengguna' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
