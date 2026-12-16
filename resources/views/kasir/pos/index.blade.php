<x-layouts.app title="Kasir POS" :fullBleed="true">
    <x-slot:topbarSearch>
        <div
            x-data="{ searchQuery: '' }"
            class="flex items-center gap-2"
        >
            <div class="topbar-search-pill relative flex h-11 w-full max-w-[460px] items-center rounded-full bg-[var(--color-search-pill)] px-4">
                <x-lucide-search class="ui-icon size-[15px] shrink-0 text-[var(--color-ink-muted)]" stroke-width="1.8" />
                <input
                    type="search"
                    x-model="searchQuery"
                    x-on:input.debounce.300ms="$dispatch('pos-search', searchQuery)"
                    placeholder="Cari nama barang, tipe, atribut, atau paket..."
                    class="w-full bg-transparent pl-2.5 text-sm text-[var(--color-ink-primary)] placeholder:text-[var(--color-ink-muted)] focus:outline-none"
                    aria-label="Cari produk di Kasir POS"
                >
                <button
                    type="button"
                    x-show="searchQuery !== ''"
                    x-cloak
                    x-on:click="searchQuery = ''; $dispatch('pos-search', '')"
                    class="ml-1 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[var(--color-ink-muted)] hover:bg-white/70 hover:text-[var(--color-ink-primary)]"
                    aria-label="Hapus kata kunci"
                >
                    <x-lucide-x class="ui-icon size-3.5" stroke-width="2" />
                </button>
            </div>
        </div>
    </x-slot:topbarSearch>

    <div
        x-data="posCart({
            urls: {
                preview: @js($urls['preview']),
                store: @js($urls['store']),
                pelanggan: @js($urls['pelanggan']),
                transaksi: @js(url('/transaksi')),
                katalogData: @js($urls['katalogData']),
            },
            opsi: @js($initialOpsi),
        })"
        x-on:pos-search.window="q = $event.detail; muatKatalog()"
        x-on:keydown.escape.window="if (varian.terbuka) { tutupVarian(); } else { tutupKeranjang(); }"
        class="pos-shell grid h-full grid-cols-1 gap-4 min-[961px]:grid-cols-[minmax(0,1fr)_346px] min-[1201px]:grid-cols-[minmax(0,1fr)_392px]"
    >
        {{-- Kolom Kiri: Katalog Produk Minimalis --}}
        <section class="workspace-card flex min-h-0 flex-col overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] px-4 py-3.5 sm:px-5 sm:py-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-[1.375rem] leading-[1.2] font-bold tracking-[-0.02em] text-[var(--color-ink-primary)] sm:text-[1.75rem] sm:leading-[1.15] sm:tracking-[-0.025em]">
                            Kasir POS
                        </h1>
                        <p class="mt-0.5 text-[0.8125rem] text-[var(--color-ink-secondary)] sm:text-xs">
                            Pilih produk untuk menentukan warna/motif, ukuran, dan jumlah.
                        </p>
                    </div>

                    <div class="segmented inline-flex rounded-[9px] border border-[var(--color-border-subtle)] bg-[var(--color-surface-subtle)] p-[3px]">
                        <button
                            type="button"
                            x-on:click="setJenisKatalog('Satuan')"
                            :class="jenis === 'Satuan' ? 'bg-white text-[var(--color-aglin-navy)] shadow-[var(--shadow-xs)]' : 'text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                            class="rounded-[5px] px-3.5 py-1.5 text-xs font-semibold transition-colors duration-150"
                        >
                            Satuan
                        </button>
                        <button
                            type="button"
                            x-on:click="setJenisKatalog('Paket')"
                            :class="jenis === 'Paket' ? 'bg-white text-[var(--color-aglin-navy)] shadow-[var(--shadow-xs)]' : 'text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                            class="rounded-[5px] px-3.5 py-1.5 text-xs font-semibold transition-colors duration-150"
                        >
                            Paket Bundling
                        </button>
                    </div>
                </div>

                <div x-show="jenis === 'Satuan'" class="flex flex-nowrap items-center gap-2 overflow-x-auto no-scrollbar pb-0.5 sm:flex-wrap sm:overflow-visible sm:pb-0">
                    <button
                        type="button"
                        x-on:click="setKategoriKatalog('')"
                        :class="kategori === '' ? 'border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] text-[var(--color-aglin-navy)]' : 'border-[var(--color-border-subtle)] bg-white text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                        class="cat-pill motion-press inline-flex h-9 shrink-0 items-center rounded-full border px-3 text-xs font-semibold transition-colors duration-150 active:scale-[0.97] sm:h-8"
                    >
                        Semua Kategori
                    </button>

                    <template x-for="kat in opsi.kategori" :key="kat.id_kategori">
                        <button
                            type="button"
                            x-on:click="setKategoriKatalog(kat.id_kategori)"
                            :class="String(kategori) === String(kat.id_kategori) ? 'border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] text-[var(--color-aglin-navy)]' : 'border-[var(--color-border-subtle)] bg-white text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                            class="cat-pill motion-press inline-flex h-9 shrink-0 items-center rounded-full border px-3 text-xs font-semibold transition-colors duration-150 active:scale-[0.97] sm:h-8"
                            x-text="kat.nama_kategori"
                        ></button>
                    </template>
                </div>
            </div>

            <div class="workspace-scroll-body flex-1 overflow-y-auto p-3.5 pb-24 sm:p-5 min-[961px]:pb-5">
                <div x-show="memuatKatalog" class="catalog-grid grid grid-cols-2 gap-2.5 sm:grid-cols-[repeat(auto-fill,minmax(182px,1fr))] sm:gap-[14px]" aria-hidden="true">
                    <template x-for="n in 8" :key="n">
                        <div class="rounded-[16px] border border-transparent bg-white p-1.5 shadow-[var(--shadow-border)] sm:rounded-[20px] sm:p-2">
                            <div class="skeleton-shimmer aspect-[4/3] w-full rounded-[10px] bg-[var(--color-surface-subtle)] sm:rounded-[12px]"></div>
                            <div class="mx-1.5 mt-2.5 mb-1.5 h-4 w-3/4 rounded-[6px] bg-[var(--color-surface-subtle)]"></div>
                        </div>
                    </template>
                </div>

                <div
                    x-show="!memuatKatalog && produkList.length === 0"
                    x-cloak
                    class="flex h-64 flex-col items-center justify-center rounded-[16px] border border-dashed border-[var(--color-border-strong)] bg-[var(--color-canvas-cloud)] p-6 text-center"
                >
                    <x-lucide-package class="ui-icon size-8 text-[var(--color-ink-muted)]" stroke-width="1.6" />
                    <p class="mt-2 text-sm font-semibold text-[var(--color-ink-primary)]">Produk tidak ditemukan</p>
                    <p class="mt-1 text-xs text-[var(--color-ink-secondary)]">Coba ubah kata kunci pencarian atau kategori.</p>
                </div>

                {{-- Kartu Produk Minimalis: hanya foto/ilustrasi 4:3 dan nama produk (DESIGN.md) --}}
                <div
                    x-show="!memuatKatalog && produkList.length > 0"
                    x-cloak
                    class="catalog-grid grid grid-cols-2 gap-2.5 sm:grid-cols-[repeat(auto-fill,minmax(182px,1fr))] sm:gap-[14px]"
                >
                    <template x-for="produk in produkList" :key="jenis === 'Paket' ? `paket-${produk.id_paket}` : `barang-${produk.id_barang}`">
                        <button
                            type="button"
                            x-on:click="pilihKartu(produk)"
                            :class="produk.habis ? 'opacity-60' : ''"
                            class="motion-lift motion-press product-card flex h-full w-full flex-col rounded-[16px] border border-transparent bg-white p-1.5 text-left shadow-[var(--shadow-border)] transition duration-200 ease-[var(--ease-ui-out)] hover:-translate-y-0.5 hover:shadow-[var(--shadow-border-hover)] active:scale-[0.975] sm:rounded-[20px] sm:p-2"
                        >
                            <div class="aspect-[4/3] w-full overflow-hidden rounded-[10px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10 sm:rounded-[12px]">
                                <template x-if="produk.foto_url">
                                    <img
                                        :src="produk.foto_url"
                                        :alt="jenis === 'Paket' ? produk.nama_paket : produk.nama_barang"
                                        class="h-full w-full object-cover"
                                        loading="lazy"
                                    >
                                </template>
                                <template x-if="!produk.foto_url">
                                    <div class="flex h-full w-full items-center justify-center text-[var(--color-ink-muted)]">
                                        <x-lucide-bed-double class="ui-icon size-10" stroke-width="1.5" />
                                    </div>
                                </template>
                            </div>
                            <div
                                class="px-1 pt-2 pb-1 text-[0.8125rem] leading-[1.35] font-semibold break-words text-[var(--color-ink-primary)] sm:px-1.5 sm:pt-2.5 sm:pb-1.5 sm:text-[0.875rem]"
                                x-text="jenis === 'Paket' ? produk.nama_paket : produk.nama_barang"
                            ></div>
                        </button>
                    </template>
                </div>
            </div>
        </section>

        {{-- Floating Cart Bar Khusus Mobile (< 961px) --}}
        <div class="pointer-events-none fixed inset-x-3 bottom-3 z-30 mb-[env(safe-area-inset-bottom)] min-[961px]:hidden">
            <button
                type="button"
                x-on:click="bukaKeranjang()"
                class="motion-press pointer-events-auto flex h-14 w-full items-center justify-between gap-3 rounded-full bg-[var(--color-aglin-navy)] px-4 text-white shadow-[var(--shadow-md)] active:scale-[0.985]"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="tabular inline-flex h-7 min-w-7 items-center justify-center rounded-full bg-white/15 px-2 text-xs font-bold" x-text="jumlahItem">0</span>
                    <div class="text-left leading-tight">
                        <div class="text-xs font-bold">Lihat Keranjang</div>
                        <div class="tabular text-[11px] text-white/80" x-text="items.length > 0 ? totalAkhir : 'Belum ada item'"></div>
                    </div>
                </div>
                <x-lucide-chevron-up class="ui-icon size-4 shrink-0" stroke-width="2" />
            </button>
        </div>

        {{-- Backdrop Mobile Keranjang --}}
        <div
            x-show="keranjangTerbuka"
            x-cloak
            x-transition:enter="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            x-on:click="tutupKeranjang()"
            class="drawer-overlay fixed inset-0 z-40 min-[961px]:hidden"
            aria-hidden="true"
        ></div>

        {{-- Kolom Kanan Desktop / Bottom Sheet Mobile: Keranjang Kasir --}}
        <aside
            class="pos-phone-cart pos-mobile-sheet fixed inset-x-0 bottom-0 z-50 flex h-[88dvh] max-h-[88dvh] min-h-0 flex-col overflow-hidden rounded-t-[24px] rounded-b-none bg-white min-[961px]:static min-[961px]:inset-auto min-[961px]:z-auto min-[961px]:h-auto min-[961px]:max-h-none min-[961px]:rounded-[26px]"
            :class="keranjangTerbuka ? 'translate-y-0' : 'translate-y-full pointer-events-none min-[961px]:pointer-events-auto min-[961px]:translate-y-0'"
        >
            <div class="mx-auto mt-2.5 h-1 w-10 shrink-0 rounded-full bg-[var(--color-border-strong)] min-[961px]:hidden"></div>

            {{-- Header Sheet Ringkas --}}
            <div class="shrink-0 border-b border-[var(--color-cart-border)] px-4 pt-3 pb-3 min-[961px]:border-b-0 min-[961px]:pt-4 min-[961px]:pb-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2">
                        <h2 class="text-base font-bold tracking-[-0.01em] text-[var(--color-ink-primary)] sm:text-[1.0625rem]">
                            Keranjang Kasir
                        </h2>
                        <span
                            x-show="jumlahItem > 0"
                            x-cloak
                            class="tabular inline-flex items-center rounded-full bg-[var(--color-aglin-navy-soft)] px-2 py-0.5 text-[11px] font-bold text-[var(--color-aglin-navy)] min-[961px]:hidden"
                            x-text="`${jumlahItem} item`"
                        ></span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            x-show="items.length > 0"
                            x-cloak
                            x-on:click="kosongkan()"
                            class="motion-press inline-flex h-8 items-center rounded-full bg-[var(--color-danger-bg)] px-3 text-xs font-semibold text-[var(--color-danger-text)] transition-colors hover:bg-[var(--color-danger-border)]/50 active:scale-[0.97] min-[961px]:h-7"
                        >
                            Kosongkan
                        </button>
                        <button
                            type="button"
                            x-on:click="tutupKeranjang()"
                            class="motion-press inline-flex h-8 w-8 items-center justify-center rounded-full text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-ink-primary)] active:scale-[0.97] min-[961px]:hidden"
                            aria-label="Tutup keranjang"
                        >
                            <x-lucide-x class="ui-icon size-4" stroke-width="2" />
                        </button>
                    </div>
                </div>
            </div>

            {{-- Kontainer Scroll Tunggal Mobile / Terpisah di Desktop --}}
            <div class="phone-cart-scroll flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-contain min-[961px]:contents">
                {{-- Blok A: Daftar Item Keranjang (Teratas di Mobile, Tengah Scrollable di Desktop) --}}
                <div class="order-1 px-4 py-3 min-[961px]:order-2 min-[961px]:min-h-0 min-[961px]:flex-1 min-[961px]:overflow-y-auto min-[961px]:overscroll-contain">
                    <div class="mb-2 flex items-center justify-between min-[961px]:hidden">
                        <span class="text-[11px] font-bold tracking-wide text-[var(--color-ink-secondary)] uppercase">
                            Daftar Pesanan
                        </span>
                        <span
                            x-show="totalDiskonSen > 0"
                            x-cloak
                            class="tabular text-[11px] font-semibold text-[var(--color-aglin-navy)]"
                        >
                            Nego: -<span x-text="totalDiskon"></span>
                        </span>
                    </div>

                    <div
                        x-show="items.length === 0"
                        class="flex min-h-[120px] flex-col items-center justify-center rounded-[14px] border border-dashed border-[var(--color-border-strong)] bg-[var(--color-cart-surface)] px-4 py-6 text-center min-[961px]:h-44 min-[961px]:py-4"
                    >
                        <x-lucide-monitor class="ui-icon size-7 text-[var(--color-ink-muted)]" stroke-width="1.6" />
                        <p class="mt-2 text-xs font-semibold text-[var(--color-ink-primary)]">Keranjang masih kosong</p>
                        <p class="mt-0.5 text-[11px] text-[var(--color-ink-secondary)]">Pilih produk untuk menambahkan ke pesanan.</p>
                    </div>

                    <div x-show="items.length > 0" x-cloak class="space-y-2.5">
                        <template x-for="item in items" :key="item.kunci">
                            <div class="phone-cart-item rounded-[14px] border border-[var(--color-cart-border)] bg-[var(--color-cart-surface)] p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13px] leading-snug font-bold break-words text-[var(--color-ink-primary)] sm:text-xs" x-text="item.nama"></div>
                                        <div
                                            x-show="item.varian && (item.varian.warna || item.varian.ukuran || item.varian.atribut3)"
                                            class="mt-0.5 text-xs text-[var(--color-ink-secondary)] sm:text-[11px]"
                                            x-text="[item.varian?.warna, item.varian?.ukuran, item.varian?.atribut3].filter(Boolean).join(' · ')"
                                        ></div>
                                    </div>
                                    <button
                                        type="button"
                                        x-on:click="hapusItem(item.kunci)"
                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[var(--color-ink-muted)] hover:bg-[var(--color-danger-bg)] hover:text-[var(--color-danger-text)] sm:h-6 sm:w-6"
                                        aria-label="Hapus item"
                                    >
                                        <x-lucide-trash-2 class="ui-icon size-3.5" stroke-width="1.9" />
                                    </button>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between gap-2">
                                    <div class="qty-stepper inline-flex items-center rounded-full border border-[var(--color-border-strong)] bg-white p-0.5">
                                        <button
                                            type="button"
                                            x-on:click="ubahJumlah(item, -1)"
                                            :disabled="item.jumlah <= 1"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[var(--color-ink-primary)] hover:bg-[var(--color-surface-subtle)] disabled:cursor-not-allowed disabled:opacity-35 sm:h-6 sm:w-6"
                                            aria-label="Kurangi jumlah"
                                        >
                                            <x-lucide-minus class="ui-icon size-3.5 sm:size-3" stroke-width="2" />
                                        </button>
                                        <span class="tabular w-7 text-center text-[13px] font-bold text-[var(--color-ink-primary)] sm:text-xs" x-text="item.jumlah"></span>
                                        <button
                                            type="button"
                                            x-on:click="ubahJumlah(item, 1)"
                                            :disabled="!bisaTambahJumlah(item)"
                                            :title="bisaTambahJumlah(item) ? 'Tambah jumlah' : 'Batas stok tercapai'"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[var(--color-ink-primary)] hover:bg-[var(--color-surface-subtle)] disabled:cursor-not-allowed disabled:opacity-35 sm:h-6 sm:w-6"
                                            aria-label="Tambah jumlah"
                                        >
                                            <x-lucide-plus class="ui-icon size-3.5 sm:size-3" stroke-width="2" />
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        x-on:click="toggleBonus(item)"
                                        :class="item.isBonus ? 'border-[var(--color-info-border)] bg-[var(--color-info-bg)] text-[var(--color-info-text)]' : 'border-[var(--color-border-strong)] bg-white text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                                        class="phone-bonus-btn motion-press inline-flex h-8 items-center gap-1 rounded-full border px-2.5 text-[11px] font-semibold transition-colors active:scale-[0.97] sm:h-7"
                                    >
                                        <x-lucide-gift class="ui-icon size-3.5" stroke-width="1.9" />
                                        <span>Bonus</span>
                                    </button>

                                    <div class="text-right">
                                        <div
                                            class="tabular text-[13px] font-bold sm:text-xs"
                                            :class="item.isBonus ? 'text-[var(--color-info-text)]' : 'text-[var(--color-ink-primary)]'"
                                            x-text="item.isBonus ? 'Rp 0 (Bonus)' : formatSen(item.hargaDealSen * item.jumlah)"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="adaBonus" x-cloak class="pt-1">
                            <label class="mb-1 block text-xs font-bold text-[var(--color-ink-secondary)] sm:text-[11px]">
                                Catatan Bonus <span class="text-[var(--color-danger-text)]">*</span>
                            </label>
                            <input
                                type="text"
                                x-model="catatanBonus"
                                placeholder="Contoh: Bonus bantal/guling promo..."
                                class="phone-input h-10 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-sm text-[var(--color-ink-primary)] sm:h-8 sm:text-xs"
                            >
                        </div>
                    </div>
                </div>

                {{-- Blok B: Data Pelanggan & Pill Ringkasan (Di Bawah Daftar Item pada Mobile, Teratas pada Desktop) --}}
                <div class="phone-top order-2 border-t border-[var(--color-cart-border)] px-4 py-3 min-[961px]:order-1 min-[961px]:shrink-0 min-[961px]:border-t-0 min-[961px]:border-b">
                    <div class="phone-customer-form space-y-2 rounded-[14px] border border-[var(--color-cart-border)] bg-[var(--color-cart-surface)] p-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold tracking-wide text-[var(--color-ink-secondary)] uppercase">
                                Data Pelanggan
                            </span>
                            <span class="text-[11px] font-semibold text-[var(--color-danger-text)]">
                                *Nama Wajib
                            </span>
                        </div>
                        <input
                            type="text"
                            x-model="pelanggan.nama"
                            x-on:input="pelanggan.id = null"
                            required
                            placeholder="Nama Pelanggan *"
                            class="phone-input h-10 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-sm text-[var(--color-ink-primary)] placeholder:text-[var(--color-ink-muted)] sm:h-8 sm:text-xs"
                        >
                        <div class="grid grid-cols-1 gap-1.5 min-[360px]:grid-cols-2">
                            <input
                                type="text"
                                x-model="pelanggan.noHp"
                                x-on:input="pelanggan.id = null"
                                :placeholder="jenisPembayaran === 'Lunas' ? 'No. HP (opsional)' : 'No. HP (disarankan)'"
                                class="phone-input h-10 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-sm text-[var(--color-ink-primary)] placeholder:text-[var(--color-ink-muted)] sm:h-8 sm:text-xs"
                            >
                            <input
                                type="text"
                                x-model="pelanggan.alamat"
                                x-on:input="pelanggan.id = null"
                                :placeholder="metodePengambilan === 'Dikirim' ? 'Alamat pengiriman' : 'Alamat (opsional)'"
                                class="phone-input h-10 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-sm text-[var(--color-ink-primary)] placeholder:text-[var(--color-ink-muted)] sm:h-8 sm:text-xs"
                            >
                        </div>
                    </div>

                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center rounded-full bg-[var(--color-cart-pill)] px-2.5 py-1 text-[11px] font-semibold text-[var(--color-ink-secondary)]">
                            <span class="tabular mr-1 font-bold text-[var(--color-ink-primary)]" x-text="jumlahItem">0</span> Item
                        </span>
                        <span class="inline-flex items-center rounded-full bg-[var(--color-cart-pill)] px-2.5 py-1 text-[11px] font-semibold text-[var(--color-ink-secondary)]">
                            Awal: <span class="tabular ml-1 font-bold text-[var(--color-ink-primary)]" x-text="totalHargaAwal"></span>
                        </span>
                        <span
                            x-show="totalDiskonSen > 0"
                            x-cloak
                            class="inline-flex items-center rounded-full bg-[var(--color-aglin-navy-soft)] px-2.5 py-1 text-[11px] font-semibold text-[var(--color-aglin-navy)]"
                        >
                            Nego: -<span class="tabular ml-0.5" x-text="totalDiskon"></span>
                        </span>
                    </div>
                </div>

                {{-- Blok C: Diskon, Pesanan & Pembayaran --}}
                <div class="order-3 space-y-2.5 border-t border-[var(--color-cart-border)] bg-[var(--color-cart-surface)] px-4 py-3.5 min-[961px]:shrink-0 min-[961px]:pb-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <label for="pos_diskon_nego" class="text-[13px] font-semibold text-[var(--color-ink-secondary)] sm:text-xs">Diskon / Nego</label>
                        <div class="relative flex w-36 items-center">
                            <span class="pointer-events-none absolute left-2.5 text-xs font-semibold text-[var(--color-ink-muted)] sm:text-[11px]">Rp</span>
                            <input
                                id="pos_diskon_nego"
                                type="text"
                                inputmode="numeric"
                                :value="diskonInput"
                                x-on:input="setDiskonNilai($event.target.value)"
                                placeholder="0"
                                class="tabular phone-input h-10 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-8 text-right text-sm font-semibold text-[var(--color-ink-primary)] sm:h-8 sm:text-xs"
                                aria-label="Diskon atau potongan nego dalam rupiah"
                            >
                        </div>
                    </div>

                    <div class="hidden items-baseline justify-between pt-0.5 min-[961px]:flex">
                        <span class="text-xs font-bold text-[var(--color-ink-secondary)]">Total Akhir</span>
                        <span class="tabular text-lg font-bold text-[var(--color-ink-primary)]" x-text="totalAkhir"></span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[13px] font-semibold text-[var(--color-ink-secondary)] sm:text-xs">Pesanan</span>
                        <div class="inline-flex h-10 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white p-0.5 sm:h-8">
                            <button
                                type="button"
                                x-on:click="setMetodePengambilan('Diambil')"
                                :class="metodePengambilan === 'Diambil'
                                    ? 'bg-[var(--color-aglin-navy)] text-white shadow-[var(--shadow-xs)]'
                                    : 'text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                                class="motion-press inline-flex h-8 items-center rounded-[8px] px-3 text-xs font-semibold transition-colors sm:h-7 sm:text-[11px]"
                            >
                                Diambil
                            </button>
                            <button
                                type="button"
                                x-on:click="setMetodePengambilan('Dikirim')"
                                :class="metodePengambilan === 'Dikirim'
                                    ? 'bg-[var(--color-aglin-navy)] text-white shadow-[var(--shadow-xs)]'
                                    : 'text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                                class="motion-press inline-flex h-8 items-center rounded-[8px] px-3 text-xs font-semibold transition-colors sm:h-7 sm:text-[11px]"
                            >
                                Dikirim
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <label for="pos_bayar_pelanggan" class="text-[13px] font-semibold text-[var(--color-ink-secondary)] sm:text-xs">Bayar Pelanggan</label>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                x-show="totalAkhirSen > 0"
                                x-on:click="isiBayarPas()"
                                class="motion-press inline-flex h-10 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-3 text-xs font-semibold text-[var(--color-aglin-navy)] hover:bg-[var(--color-aglin-navy-soft)] active:scale-[0.97] sm:h-8 sm:px-2.5 sm:text-[11px]"
                                title="Isi nominal pas sesuai Total Akhir"
                            >
                                Pas
                            </button>
                            <div class="relative flex w-36 items-center">
                                <span class="pointer-events-none absolute left-2.5 text-xs font-semibold text-[var(--color-ink-muted)] sm:text-[11px]">Rp</span>
                                <input
                                    id="pos_bayar_pelanggan"
                                    type="text"
                                    inputmode="numeric"
                                    :value="nominalBayarInput"
                                    x-on:input="setNominalBayarInput($event.target.value)"
                                    placeholder="0"
                                    class="tabular phone-input h-10 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-8 text-right text-sm font-semibold text-[var(--color-ink-primary)] sm:h-8 sm:text-xs"
                                    aria-label="Nominal pembayaran pelanggan dalam rupiah"
                                >
                            </div>
                        </div>
                    </div>

                    <div x-show="items.length > 0" x-cloak class="flex items-center justify-between gap-2 pt-0.5 text-[13px] sm:text-xs">
                        <span class="font-semibold text-[var(--color-ink-secondary)]">Status Pembayaran</span>

                        <div class="flex items-center gap-2">
                            <template x-if="jenisPembayaran === 'Lunas'">
                                <span class="inline-flex items-center rounded-full border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--color-success-text)]">
                                    Lunas
                                </span>
                            </template>
                            <template x-if="jenisPembayaran === 'DP'">
                                <span class="inline-flex items-center rounded-full border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--color-warning-text)]">
                                    DP
                                </span>
                            </template>
                            <template x-if="jenisPembayaran === 'Bayar Nanti'">
                                <span class="inline-flex items-center rounded-full border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--color-warning-text)]">
                                    Bayar Nanti
                                </span>
                            </template>
                        </div>
                    </div>

                    <div x-show="jenisPembayaran === 'DP' || jenisPembayaran === 'Bayar Nanti'" x-cloak class="flex items-baseline justify-between text-[13px] sm:text-xs">
                        <span class="font-semibold text-[var(--color-ink-secondary)]">Sisa Pembayaran</span>
                        <span class="tabular font-bold text-[var(--color-warning-text)]" x-text="sisaPiutang"></span>
                    </div>

                    <div x-show="kembalianSen > 0" x-cloak class="flex items-baseline justify-between text-[13px] sm:text-xs">
                        <span class="font-semibold text-[var(--color-ink-secondary)]">Kembalian</span>
                        <span class="tabular font-bold text-[var(--color-success-text)]" x-text="kembalian"></span>
                    </div>
                </div>
            </div>

            {{-- Bar Checkout Sticky Bawah --}}
            <div class="shrink-0 space-y-2 border-t border-[var(--color-cart-border)] bg-white px-4 pt-2.5 pb-[max(0.875rem,env(safe-area-inset-bottom))] min-[961px]:order-4 min-[961px]:border-t-0 min-[961px]:bg-[var(--color-cart-surface)] min-[961px]:pt-0 min-[961px]:pb-3.5">
                <div class="flex items-center justify-between gap-2 min-[961px]:hidden">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-[var(--color-ink-secondary)]">Total</span>
                        <template x-if="items.length > 0 && jenisPembayaran === 'Lunas'">
                            <span class="inline-flex items-center rounded-full border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-2 py-0.5 text-[10px] font-bold text-[var(--color-success-text)]">
                                Lunas
                            </span>
                        </template>
                        <template x-if="items.length > 0 && jenisPembayaran === 'DP'">
                            <span class="inline-flex items-center rounded-full border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-2 py-0.5 text-[10px] font-bold text-[var(--color-warning-text)]">
                                DP
                            </span>
                        </template>
                        <template x-if="items.length > 0 && jenisPembayaran === 'Bayar Nanti'">
                            <span class="inline-flex items-center rounded-full border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-2 py-0.5 text-[10px] font-bold text-[var(--color-warning-text)]">
                                Bayar Nanti
                            </span>
                        </template>
                    </div>
                    <span class="tabular text-base font-bold text-[var(--color-ink-primary)]" x-text="totalAkhir"></span>
                </div>

                <div x-show="items.length > 0 && !namaPelangganTerisi" x-cloak class="text-[11px] font-medium text-[var(--color-warning-text)]">
                    Nama pelanggan wajib diisi sebelum menyimpan transaksi.
                </div>

                <div x-show="perluCatatanBonus" x-cloak class="text-[11px] font-medium text-[var(--color-warning-text)]">
                    Catatan bonus wajib diisi sebelum menyimpan transaksi.
                </div>

                <div
                    x-show="pesanError !== '' || detailErrorValidasi.length > 0"
                    x-cloak
                    class="space-y-1 rounded-[10px] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-3 py-2 text-xs font-semibold text-[var(--color-danger-text)]"
                >
                    <div x-show="pesanError !== ''" x-text="pesanError"></div>
                    <template x-for="(errMsg, idx) in detailErrorValidasi" :key="idx">
                        <div class="font-medium" x-text="errMsg"></div>
                    </template>
                </div>

                <div
                    x-show="sukses !== null"
                    x-cloak
                    class="rounded-[10px] border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-3 py-2 text-xs font-semibold text-[var(--color-success-text)]"
                >
                    Transaksi <span class="tabular font-bold" x-text="sukses"></span> berhasil disimpan.
                </div>

                <button
                    type="button"
                    x-on:click="simpan()"
                    :disabled="!bisaSimpan"
                    class="motion-press flex h-11 w-full items-center justify-center gap-2 rounded-full bg-[var(--color-aglin-navy)] px-4 text-sm font-bold text-white transition-colors hover:bg-[var(--color-aglin-navy-hover)] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <x-lucide-check class="ui-icon size-4" stroke-width="2" />
                    <span x-text="memproses ? 'Menyimpan...' : 'Simpan Transaksi'"></span>
                </button>
            </div>
        </aside>

        {{-- Modal Pilih Varian (Warna/Motif & Ukuran Terpisah) --}}
        <div
            x-show="varian.terbuka"
            x-cloak
            class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Pilih Varian Produk"
        >
            <div
                x-show="varian.terbuka"
                x-transition:enter="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity duration-150 ease-[var(--ease-ui-out)]"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                x-on:click="tutupVarian()"
                class="modal-backdrop fixed inset-0"
            ></div>

            <div
                x-show="varian.terbuka"
                x-transition:enter="transition-[transform,opacity] duration-[170ms] ease-[var(--ease-ui-out)]"
                x-transition:enter-start="opacity-95 scale-[0.97] translate-y-1"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition-[transform,opacity] duration-150 ease-[var(--ease-ui-out)]"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-[0.97] translate-y-1"
                class="motion-panel modal-dialog relative z-10 max-h-[92dvh] w-full max-w-[580px] overflow-y-auto rounded-t-[24px] rounded-b-none border border-[var(--color-border-subtle)] bg-white p-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:max-h-[90vh] sm:rounded-[24px] sm:p-5"
            >
                <div class="picker-hero flex items-start gap-3.5 border-b border-[var(--color-border-subtle)] pb-4">
                    <div class="h-[72px] w-[96px] shrink-0 overflow-hidden rounded-[12px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
                        <template x-if="barisVarianTerpilih?.fotoUrl || varian.produk?.foto_url">
                            <img :src="barisVarianTerpilih?.fotoUrl || varian.produk.foto_url" :alt="varian.produk?.nama_barang || varian.produk?.nama_paket" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!(barisVarianTerpilih?.fotoUrl || varian.produk?.foto_url)">
                            <div class="flex h-full w-full items-center justify-center text-[var(--color-ink-muted)]">
                                <x-lucide-bed-double class="ui-icon size-8" stroke-width="1.5" />
                            </div>
                        </template>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-bold text-[var(--color-ink-primary)] sm:text-[1.0625rem]" x-text="varian.produk?.nama_barang || varian.produk?.nama_paket"></h3>
                        <p class="tabular mt-1 text-sm font-semibold text-[var(--color-aglin-navy)]" x-text="rentangHarga(varian.produk)"></p>
                    </div>
                    <button
                        type="button"
                        x-on:click="tutupVarian()"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-full text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-subtle)]"
                        aria-label="Tutup modal varian"
                    >
                        <x-lucide-x class="ui-icon size-4" stroke-width="2" />
                    </button>
                </div>

                <div class="mt-4 space-y-3.5">
                    <div x-show="varian.baris && pilihanWarna.length > 0" class="picker-chip-group">
                        <div class="mb-1.5 text-xs font-bold text-[var(--color-ink-secondary)]" x-text="varian.produk?.label_atribut_1 || 'Warna / Motif'"></div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="warna in pilihanWarna" :key="warna">
                                <button
                                    type="button"
                                    x-on:click="pilihVarian('warna', warna)"
                                    :class="varian.warna === warna ? 'border-[var(--color-aglin-navy)] bg-[var(--color-aglin-navy)] text-white' : 'border-[var(--color-border-strong)] bg-white text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)]'"
                                    class="picker-chip inline-flex h-9 items-center gap-1.5 rounded-full border px-3.5 text-[13px] font-semibold transition-colors sm:h-8 sm:px-3 sm:text-xs"
                                >
                                    <span class="swatch-dot h-3 w-3 rounded-full border border-black/15 bg-current opacity-40"></span>
                                    <span x-text="warna"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div x-show="varian.baris && pilihanUkuran.length > 0" class="picker-chip-group">
                        <div class="mb-1.5 text-xs font-bold text-[var(--color-ink-secondary)]" x-text="varian.produk?.label_atribut_2 || 'Ukuran'"></div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="ukuran in pilihanUkuran" :key="ukuran">
                                <button
                                    type="button"
                                    x-on:click="pilihVarian('ukuran', ukuran)"
                                    :class="varian.ukuran === ukuran ? 'border-[var(--color-aglin-navy)] bg-[var(--color-aglin-navy)] text-white' : 'border-[var(--color-border-strong)] bg-white text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)]'"
                                    class="picker-chip inline-flex h-9 items-center gap-1.5 rounded-full border px-3.5 text-[13px] font-semibold transition-colors sm:h-8 sm:px-3 sm:text-xs"
                                    x-text="ukuran"
                                ></button>
                            </template>
                        </div>
                    </div>

                    <div
                        x-show="varian.produk?.jenis === 'Paket' && barisVarianTerpilih?.komponen?.length > 0"
                        class="space-y-1.5"
                    >
                        <div class="text-xs font-bold text-[var(--color-ink-secondary)]">Isi Komponen Paket</div>
                        <ul class="divide-y divide-[var(--color-border-subtle)] rounded-[12px] border border-[var(--color-border-subtle)] bg-white">
                            <template x-for="komp in (barisVarianTerpilih?.komponen || [])" :key="komp.id_barang">
                                <li class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                                    <span class="min-w-0 font-semibold text-[var(--color-ink-primary)]">
                                        <span x-text="komp.nama_barang"></span>
                                        <span x-show="komp.tipe_barang" class="font-normal text-[var(--color-ink-secondary)]" x-text="` · ${komp.tipe_barang}`"></span>
                                    </span>
                                    <span class="tabular shrink-0 text-[var(--color-ink-secondary)]">
                                        <strong x-text="`× ${komp.jumlah_item}`"></strong> (stok: <span x-text="komp.stok_barang"></span>)
                                    </span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div class="picker-summary-card flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-3.5">
                        <div>
                            <div class="text-xs text-[var(--color-ink-secondary)]">
                                <span x-show="barisVarianTerpilih?.atribut3" x-text="`Detail: ${barisVarianTerpilih.atribut3} · `"></span>
                                <span x-text="varian.produk?.jenis === 'Paket' ? 'Stok paket: ' : 'Stok: '"></span>
                                <span class="tabular font-bold" :class="stokVarianTerpilih > 0 ? 'text-[var(--color-success-text)]' : 'text-[var(--color-danger-text)]'" x-text="stokVarianTerpilih"></span>
                                <span x-show="jumlahVarianDiKeranjang > 0" class="text-[var(--color-ink-muted)]">
                                    (<span class="tabular" x-text="jumlahVarianDiKeranjang"></span> di keranjang)
                                </span>
                            </div>
                            <div class="tabular mt-0.5 text-base font-bold text-[var(--color-ink-primary)] sm:text-lg" x-text="hargaVarianTerpilih"></div>
                        </div>

                        <div class="qty-stepper inline-flex items-center rounded-full border border-[var(--color-border-strong)] bg-white p-1">
                            <button
                                type="button"
                                x-on:click="varian.jumlah = Math.max(1, varian.jumlah - 1)"
                                :disabled="varian.jumlah <= 1"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-full hover:bg-[var(--color-surface-subtle)] disabled:cursor-not-allowed disabled:opacity-35 sm:h-7 sm:w-7"
                                aria-label="Kurangi qty"
                            >
                                <x-lucide-minus class="ui-icon size-3.5" stroke-width="2" />
                            </button>
                            <span class="tabular w-8 text-center text-xs font-bold" x-text="varian.jumlah"></span>
                            <button
                                type="button"
                                x-on:click="varian.jumlah = Math.min(Math.max(1, sisaStokVarianTerpilih), varian.jumlah + 1)"
                                :disabled="varian.jumlah >= sisaStokVarianTerpilih || sisaStokVarianTerpilih <= 0"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-full hover:bg-[var(--color-surface-subtle)] disabled:cursor-not-allowed disabled:opacity-35 sm:h-7 sm:w-7"
                                aria-label="Tambah qty"
                            >
                                <x-lucide-plus class="ui-icon size-3.5" stroke-width="2" />
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        x-on:click="tutupVarian()"
                        class="inline-flex h-11 items-center justify-center rounded-full border border-[var(--color-border-strong)] bg-white px-4 text-xs font-semibold text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)] sm:h-10"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        x-on:click="tambahDariModal()"
                        :disabled="!barisVarianTerpilih || sisaStokVarianTerpilih <= 0"
                        class="motion-press inline-flex h-11 items-center justify-center gap-1.5 rounded-full bg-[var(--color-aglin-navy)] px-5 text-xs font-bold text-white hover:bg-[var(--color-aglin-navy-hover)] disabled:cursor-not-allowed disabled:opacity-50 sm:h-10"
                    >
                        <x-lucide-plus class="ui-icon size-3.5" stroke-width="2" />
                        <span x-text="stokVarianTerpilih > 0 && sisaStokVarianTerpilih <= 0 ? 'Batas Stok di Keranjang' : 'Tambah ke Keranjang'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
