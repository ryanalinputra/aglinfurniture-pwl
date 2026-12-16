<x-layouts.app title="Katalog Visual">
    <x-slot:topbarSearch>
        <div
            x-data="{ searchQuery: '' }"
            x-on:katalog-sync-query.window="searchQuery = $event.detail"
            class="flex items-center gap-2"
        >
            <div class="topbar-search-pill relative flex h-11 w-full max-w-[460px] items-center rounded-full bg-[var(--color-search-pill)] px-4">
                <x-lucide-search class="ui-icon size-[15px] shrink-0 text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="search"
                    x-model="searchQuery"
                    x-on:input="$dispatch('katalog-search', searchQuery)"
                    placeholder="Cari nama barang, tipe, atribut, atau nama paket..."
                    class="w-full bg-transparent pl-2.5 text-sm text-[var(--color-ink-primary)] placeholder:text-[var(--color-ink-muted)] focus:outline-none"
                    aria-label="Cari produk di katalog"
                >
                <button
                    type="button"
                    x-show="searchQuery !== ''"
                    x-cloak
                    x-on:click="searchQuery = ''; $dispatch('katalog-search', '')"
                    class="ml-1 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[var(--color-ink-muted)] hover:bg-white/70 hover:text-[var(--color-ink-primary)]"
                    aria-label="Hapus kata kunci"
                >
                    <x-lucide-x class="ui-icon size-3.5" stroke-width="2" />
                </button>
            </div>
        </div>
    </x-slot:topbarSearch>

    <div
        x-data="katalogFilter(@js(route('katalog.data')), @js($initialOpsi), @js($isOwner))"
        x-on:katalog-search.window="setQuery($event.detail)"
        x-on:keydown.escape.window="closeDetail()"
        class="space-y-4"
    >
        <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] pb-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)] sm:text-[1.75rem] sm:leading-[1.15] sm:tracking-[-0.025em]">
                    Katalog Visual
                </h2>
                <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-secondary)] sm:text-sm">
                    <template x-if="jenis === 'Satuan'">
                        <span>
                            Menampilkan <span class="tabular font-semibold text-[var(--color-ink-primary)]" x-text="totalProduk">0</span>
                            produk (<span class="tabular font-semibold text-[var(--color-ink-primary)]" x-text="totalVarian">0</span> varian).
                            Klik kartu untuk pilih motif, ukuran, dan cek stok.
                        </span>
                    </template>
                    <template x-if="jenis === 'Paket'">
                        <span>
                            Menampilkan <span class="tabular font-semibold text-[var(--color-ink-primary)]" x-text="totalProduk">0</span>
                            paket bundling (<span class="tabular font-semibold text-[var(--color-ink-primary)]" x-text="totalVarian">0</span> varian).
                            Klik kartu untuk pilih motif, ukuran, dan cek komponen.
                        </span>
                    </template>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="segmented inline-flex rounded-[9px] border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] p-[3px]">
                    <button
                        type="button"
                        x-on:click="setJenis('Satuan')"
                        :class="jenis === 'Satuan' ? 'bg-white text-[var(--color-aglin-navy)] shadow-[var(--shadow-xs)]' : 'text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                        class="rounded-[5px] px-3.5 py-1.5 text-xs font-semibold transition-colors duration-150"
                    >
                        Satuan
                    </button>
                    <button
                        type="button"
                        x-on:click="setJenis('Paket')"
                        :class="jenis === 'Paket' ? 'bg-white text-[var(--color-aglin-navy)] shadow-[var(--shadow-xs)]' : 'text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                        class="rounded-[5px] px-3.5 py-1.5 text-xs font-semibold transition-colors duration-150"
                    >
                        Paket Bundling
                    </button>
                </div>
            </div>
        </div>

        <div x-show="jenis === 'Satuan'" class="flex flex-nowrap items-center gap-2 overflow-x-auto no-scrollbar pb-0.5 sm:flex-wrap sm:overflow-visible sm:pb-0">
            <button
                type="button"
                x-on:click="setKategori('')"
                :class="kategori === '' ? 'border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] text-[var(--color-aglin-navy)]' : 'border-[var(--color-border-subtle)] bg-white text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                class="cat-pill motion-press inline-flex h-9 shrink-0 items-center rounded-full border px-3.5 text-[0.8125rem] font-semibold transition-colors duration-150 active:scale-[0.97]"
            >
                Semua Kategori
            </button>

            <template x-for="kat in opsi.kategori" :key="kat.id_kategori">
                <button
                    type="button"
                    x-on:click="setKategori(kat.id_kategori)"
                    :class="String(kategori) === String(kat.id_kategori) ? 'border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] text-[var(--color-aglin-navy)]' : 'border-[var(--color-border-subtle)] bg-white text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                    class="cat-pill motion-press inline-flex h-9 shrink-0 items-center rounded-full border px-3.5 text-[0.8125rem] font-semibold transition-colors duration-150 active:scale-[0.97]"
                    x-text="kat.nama_kategori"
                ></button>
            </template>
        </div>

        <div
            x-show="errorMessage !== ''"
            x-cloak
            class="flex items-center gap-2 rounded-[14px] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-4 py-3 text-sm font-medium text-[var(--color-danger-text)]"
        >
            <x-lucide-triangle-alert class="ui-icon size-4 shrink-0" stroke-width="2" />
            <span x-text="errorMessage"></span>
        </div>

        <div
            x-show="loading"
            class="grid grid-cols-2 gap-2.5 sm:grid-cols-[repeat(auto-fill,minmax(182px,1fr))] sm:gap-[14px]"
            aria-hidden="true"
        >
            @for ($i = 0; $i < 8; $i++)
                <div class="rounded-[16px] border border-transparent bg-white p-1.5 shadow-[var(--shadow-border)] sm:rounded-[20px] sm:p-2">
                    <div class="skeleton-shimmer aspect-[4/3] w-full rounded-[10px] bg-[var(--color-surface-subtle)] sm:rounded-[12px]"></div>
                    <div class="mx-1.5 mt-2.5 mb-1.5 h-4 w-3/4 rounded-[6px] bg-[var(--color-surface-subtle)]"></div>
                </div>
            @endfor
        </div>

        <div
            x-show="!loading && items.length === 0"
            x-cloak
            class="flex flex-col items-center justify-center rounded-[16px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-6 py-12 text-center"
        >
            <div class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-[var(--color-ink-muted)] shadow-[var(--shadow-border)]">
                <x-lucide-search class="ui-icon size-5" stroke-width="1.8" />
            </div>
            <h3 class="mt-3 text-base font-bold text-[var(--color-ink-primary)]">
                Tidak ada produk yang cocok
            </h3>
            <p class="mt-1 max-w-md text-sm text-[var(--color-ink-secondary)]">
                Coba ubah kata kunci pencarian atau pilih kategori lain.
            </p>
            <button
                type="button"
                x-show="hasActiveFilters()"
                x-on:click="resetFilters()"
                class="motion-press mt-4 inline-flex h-9 items-center gap-1.5 rounded-[10px] bg-[var(--color-aglin-navy)] pr-3.5 pl-3 text-xs font-semibold text-white shadow-[var(--shadow-xs)] hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.97]"
            >
                <x-lucide-rotate-cw class="ui-icon size-3.5" stroke-width="1.9" />
                Tampilkan Semua
            </button>
        </div>

        <div
            x-show="!loading && items.length > 0"
            x-cloak
            class="catalog-grid grid grid-cols-2 gap-2.5 sm:grid-cols-[repeat(auto-fill,minmax(182px,1fr))] sm:gap-[14px]"
        >
            <template x-for="item in items" :key="`${item.jenis}-${item.id_barang || item.id_paket}`">
                <button
                    type="button"
                    x-on:click="openDetail(item)"
                    :class="item.habis ? 'opacity-60' : ''"
                    class="motion-lift motion-press product-card flex h-full w-full flex-col rounded-[16px] border border-transparent bg-white p-1.5 text-left shadow-[var(--shadow-border)] transition duration-200 ease-[var(--ease-ui-out)] hover:-translate-y-0.5 hover:shadow-[var(--shadow-border-hover)] active:scale-[0.975] sm:rounded-[20px] sm:p-2"
                >
                    <div class="aspect-[4/3] w-full overflow-hidden rounded-[10px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10 sm:rounded-[12px]">
                        <template x-if="item.foto_url">
                            <img :src="item.foto_url" :alt="item.nama_barang || item.nama_paket" class="h-full w-full object-cover" loading="lazy">
                        </template>
                        <template x-if="!item.foto_url">
                            <div class="flex h-full w-full items-center justify-center text-[var(--color-ink-muted)]">
                                <x-lucide-box x-show="item.jenis === 'Satuan'" class="ui-icon size-8" stroke-width="1.5" />
                                <x-lucide-layers x-show="item.jenis === 'Paket'" class="ui-icon size-8" stroke-width="1.5" />
                            </div>
                        </template>
                    </div>
                    <div
                        class="px-1 pt-2 pb-1 text-[0.8125rem] leading-[1.35] font-semibold break-words text-[var(--color-ink-primary)] sm:px-1.5 sm:pt-2.5 sm:pb-1.5 sm:text-[0.875rem]"
                        x-text="item.nama_barang || item.nama_paket"
                    ></div>
                </button>
            </template>
        </div>

        <div
            x-show="!loading && meta.last_page > 1"
            x-cloak
            class="flex items-center justify-between border-t border-[var(--color-border-subtle)] pt-4 text-sm"
        >
            <div class="tabular text-[var(--color-ink-secondary)]">
                Halaman <strong class="text-[var(--color-ink-primary)]" x-text="meta.current_page"></strong> dari <strong class="text-[var(--color-ink-primary)]" x-text="meta.last_page"></strong>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    x-on:click="goToPage(meta.current_page - 1)"
                    :disabled="meta.current_page <= 1"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-xs font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-45"
                >
                    Sebelumnya
                </button>
                <button
                    type="button"
                    x-on:click="goToPage(meta.current_page + 1)"
                    :disabled="meta.current_page >= meta.last_page"
                    class="motion-press inline-flex h-9 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3.5 text-xs font-semibold text-[var(--color-ink-primary)] shadow-[var(--shadow-xs)] active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-45"
                >
                    Berikutnya
                </button>
            </div>
        </div>

        <div
            x-show="selectedItem !== null"
            x-cloak
            class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
            role="dialog"
            aria-modal="true"
        >
            <div
                x-show="selectedItem !== null"
                x-transition:enter="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                x-on:click="closeDetail()"
                class="modal-backdrop fixed inset-0"
            ></div>

            <div
                x-show="selectedItem !== null"
                x-transition:enter="transition-[transform,opacity] duration-[170ms] ease-[var(--ease-ui-out)]"
                x-transition:enter-start="opacity-95 scale-[0.97] translate-y-1"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition-[transform,opacity] duration-150 ease-[var(--ease-ui-out)]"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-[0.97] translate-y-1"
                class="motion-panel modal-dialog relative z-10 max-h-[92dvh] w-full max-w-[580px] overflow-y-auto rounded-t-[24px] rounded-b-none border border-[var(--color-border-subtle)] bg-white sm:max-h-[90vh] sm:rounded-[24px]"
            >
                <div class="flex items-center justify-between border-b border-[var(--color-border-subtle)] px-4 py-3.5 sm:px-6 sm:py-4">
                    <h3 class="text-[1.0625rem] leading-[1.25] font-bold tracking-[-0.01em] text-[var(--color-ink-primary)]">
                        Detail Produk
                    </h3>
                    <button
                        type="button"
                        x-on:click="closeDetail()"
                        class="motion-press inline-flex h-9 w-9 items-center justify-center rounded-[10px] text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-ink-primary)] active:scale-[0.97] sm:h-8 sm:w-8"
                        aria-label="Tutup detail produk"
                    >
                        <x-lucide-x class="ui-icon size-4" stroke-width="2" />
                    </button>
                </div>

                <template x-if="selectedItem">
                    <div class="space-y-4 p-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:p-6">
                    <div class="flex items-start gap-4">
                        <div class="flex h-[72px] w-[96px] shrink-0 items-center justify-center overflow-hidden rounded-[12px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
                            <template x-if="activeVariant()?.foto_url || selectedItem.foto_url">
                                <img
                                    :src="activeVariant()?.foto_url || selectedItem.foto_url"
                                    :alt="selectedItem.nama_barang || selectedItem.nama_paket"
                                    class="h-full w-full object-cover"
                                >
                            </template>
                            <template x-if="!(activeVariant()?.foto_url || selectedItem.foto_url)">
                                <x-lucide-box class="ui-icon size-7 text-[var(--color-ink-muted)]" stroke-width="1.6" />
                            </template>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="text-base font-bold text-[var(--color-ink-primary)]" x-text="selectedItem.nama_barang || selectedItem.nama_paket"></div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-[var(--color-ink-secondary)]">
                                <span x-show="selectedItem.kategori_nama" x-text="selectedItem.kategori_nama"></span>
                                <span x-show="selectedItem.jenis === 'Paket'">Paket Bundling</span>
                                <span class="tabular font-semibold text-[var(--color-aglin-navy)]" x-text="`· ${priceRangeText(selectedItem)}`"></span>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <template x-if="selectedItem.jenis === 'Satuan'">
                                    <span
                                        class="tabular inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                        :class="activeVariant()?.habis ? 'border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] text-[var(--color-danger-text)]' : 'border-[var(--color-success-border)] bg-[var(--color-success-bg)] text-[var(--color-success-text)]'"
                                        x-text="activeVariant()?.habis ? '0 · Habis' : `Stok varian: ${activeVariant()?.stok ?? 0} unit`"
                                    ></span>
                                </template>
                                <template x-if="selectedItem.jenis === 'Satuan' && selectedItem.jumlah_varian > 1">
                                    <span class="tabular inline-flex items-center rounded-full border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-ink-secondary)]" x-text="`${selectedItem.jumlah_varian} varian · Total ${selectedItem.total_stok} unit`"></span>
                                </template>
                                <template x-if="selectedItem.jenis === 'Paket'">
                                    <span
                                        class="tabular inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                        :class="activeVariant()?.habis ? 'border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] text-[var(--color-danger-text)]' : 'border-[var(--color-success-border)] bg-[var(--color-success-bg)] text-[var(--color-success-text)]'"
                                        x-text="activeVariant()?.habis ? '0 · Habis' : `Stok efektif: ${activeVariant()?.stok_efektif ?? activeVariant()?.stok ?? 0} paket`"
                                    ></span>
                                </template>
                                <template x-if="selectedItem.jenis === 'Paket' && selectedItem.jumlah_varian > 1">
                                    <span class="tabular inline-flex items-center rounded-full border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-2.5 py-0.5 text-xs font-medium text-[var(--color-ink-secondary)]" x-text="`${selectedItem.jumlah_varian} varian`"></span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <template x-if="motifOptions().length > 0">
                        <div class="space-y-2">
                            <div class="text-xs font-bold text-[var(--color-ink-secondary)]" x-text="selectedItem.label_atribut_1 || 'Warna / Motif'"></div>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="motif in motifOptions()" :key="motif">
                                    <button
                                        type="button"
                                        x-on:click="selectVariantAttr(1, motif)"
                                        :class="selectedAttr1 === motif
                                            ? 'border-[var(--color-aglin-navy)] bg-[var(--color-aglin-navy)] text-white'
                                            : (isAttrOptionOutOfStock(1, motif)
                                                ? 'border-dashed border-[var(--color-border-strong)] bg-white text-[var(--color-ink-muted)] opacity-60 hover:opacity-90'
                                                : 'border-[var(--color-border-strong)] bg-white text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)]')"
                                        class="picker-chip motion-press inline-flex h-9 items-center gap-1.5 rounded-full border px-3.5 text-[13px] font-semibold transition-colors duration-150 active:scale-[0.97] sm:h-8 sm:px-3 sm:text-xs"
                                        x-text="motif"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="ukuranOptions().length > 0">
                        <div class="space-y-2">
                            <div class="text-xs font-bold text-[var(--color-ink-secondary)]" x-text="selectedItem.label_atribut_2 || 'Ukuran'"></div>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="ukuran in ukuranOptions()" :key="ukuran">
                                    <button
                                        type="button"
                                        x-on:click="selectVariantAttr(2, ukuran)"
                                        :class="selectedAttr2 === ukuran
                                            ? 'border-[var(--color-aglin-navy)] bg-[var(--color-aglin-navy)] text-white'
                                            : (isAttrOptionOutOfStock(2, ukuran)
                                                ? 'border-dashed border-[var(--color-border-strong)] bg-white text-[var(--color-ink-muted)] opacity-60 hover:opacity-90'
                                                : 'border-[var(--color-border-strong)] bg-white text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)]')"
                                        class="picker-chip motion-press inline-flex h-9 items-center rounded-full border px-3.5 text-[13px] font-semibold transition-colors duration-150 active:scale-[0.97] sm:h-8 sm:px-3 sm:text-xs"
                                        x-text="ukuran"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 gap-3 rounded-[16px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-4 sm:grid-cols-2">
                        <div>
                            <div class="text-xs font-medium text-[var(--color-ink-muted)]" x-text="selectedItem.jenis === 'Paket' ? 'Harga Paket' : 'Harga Jual'"></div>
                            <div class="tabular mt-0.5 text-lg font-bold text-[var(--color-ink-primary)]" x-text="selectedItem.jenis === 'Satuan' ? (activeVariant()?.harga_jual_formatted || '') : (activeVariant()?.harga_paket_formatted || selectedItem.harga_paket_formatted || '')"></div>
                        </div>

                        @if ($isOwner)
                            <div>
                                <div class="text-xs font-medium text-[var(--color-ink-muted)]" x-text="selectedItem.jenis === 'Paket' ? 'Total Modal Paket' : 'Harga Modal'"></div>
                                <div class="tabular mt-0.5 text-lg font-bold text-[var(--color-ink-secondary)]" x-text="selectedItem.jenis === 'Satuan' ? (activeVariant()?.harga_modal_formatted || '') : (activeVariant()?.total_modal_formatted || selectedItem.total_modal_formatted || '')"></div>
                            </div>
                        @endif
                    </div>

                    <template x-if="selectedItem.jenis === 'Satuan' && activeVariant()?.atribut && activeVariant().atribut.length > 0">
                        <div class="space-y-1.5">
                            <div class="text-xs font-semibold text-[var(--color-ink-secondary)]">Spesifikasi Varian Terpilih</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="attr in activeVariant().atribut" :key="attr.slot">
                                    <span class="inline-flex items-center rounded-[6px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] px-2.5 py-1 text-xs font-medium text-[var(--color-ink-primary)]">
                                        <span class="mr-1 text-[var(--color-ink-muted)]" x-text="`${attr.label}:`"></span>
                                        <span x-text="attr.nilai"></span>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="selectedItem.jenis === 'Paket' && activeVariant()?.komponen && activeVariant().komponen.length > 0">
                        <div class="space-y-1.5">
                            <div class="text-xs font-semibold text-[var(--color-ink-secondary)]">Isi Komponen Paket</div>
                            <ul class="divide-y divide-[var(--color-border-subtle)] rounded-[12px] border border-[var(--color-border-subtle)] bg-white">
                                <template x-for="komp in activeVariant().komponen" :key="komp.id_barang">
                                    <li class="flex items-center justify-between px-3.5 py-2 text-xs">
                                        <span class="font-semibold text-[var(--color-ink-primary)]">
                                            <span x-text="komp.nama_barang"></span>
                                            <span x-show="komp.tipe_barang" class="font-normal text-[var(--color-ink-secondary)]" x-text="` · ${komp.tipe_barang}`"></span>
                                        </span>
                                        <span class="tabular text-[var(--color-ink-secondary)]">
                                            <strong x-text="`× ${komp.jumlah_item}`"></strong> (stok: <span x-text="komp.stok_barang"></span>)
                                        </span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>

                    <template x-if="activeVariant()?.deskripsi || selectedItem.deskripsi">
                        <p class="text-sm leading-relaxed text-[var(--color-ink-secondary)]" x-text="activeVariant()?.deskripsi || selectedItem.deskripsi"></p>
                    </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-layouts.app>
