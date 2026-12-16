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
        x-on:keydown.escape.window="tutupVarian()"
        class="pos-shell grid h-full grid-cols-1 gap-4 min-[961px]:grid-cols-[minmax(0,1fr)_346px] min-[1201px]:grid-cols-[minmax(0,1fr)_392px]"
    >
        {{-- Kolom Kiri: Katalog Produk Minimalis --}}
        <section class="workspace-card flex min-h-0 flex-col overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-[var(--color-border-subtle)] px-5 py-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-[1.75rem] leading-[1.15] font-bold tracking-[-0.025em] text-[var(--color-ink-primary)]">
                            Kasir POS
                        </h1>
                        <p class="mt-0.5 text-xs text-[var(--color-ink-secondary)]">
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

                <div x-show="jenis === 'Satuan'" class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        x-on:click="setKategoriKatalog('')"
                        :class="kategori === '' ? 'border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] text-[var(--color-aglin-navy)]' : 'border-[var(--color-border-subtle)] bg-white text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                        class="cat-pill motion-press inline-flex h-8 items-center rounded-full border px-3 text-xs font-semibold transition-colors duration-150 active:scale-[0.97]"
                    >
                        Semua Kategori
                    </button>

                    <template x-for="kat in opsi.kategori" :key="kat.id_kategori">
                        <button
                            type="button"
                            x-on:click="setKategoriKatalog(kat.id_kategori)"
                            :class="String(kategori) === String(kat.id_kategori) ? 'border-[var(--color-aglin-navy-border)] bg-[var(--color-aglin-navy-soft)] text-[var(--color-aglin-navy)]' : 'border-[var(--color-border-subtle)] bg-white text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                            class="cat-pill motion-press inline-flex h-8 items-center rounded-full border px-3 text-xs font-semibold transition-colors duration-150 active:scale-[0.97]"
                            x-text="kat.nama_kategori"
                        ></button>
                    </template>
                </div>
            </div>

            <div class="workspace-scroll-body flex-1 overflow-y-auto p-5">
                <div x-show="memuatKatalog" class="catalog-grid grid grid-cols-[repeat(auto-fill,minmax(182px,1fr))] gap-[14px]" aria-hidden="true">
                    <template x-for="n in 8" :key="n">
                        <div class="rounded-[20px] border border-transparent bg-white p-2 shadow-[var(--shadow-border)]">
                            <div class="skeleton-shimmer aspect-[4/3] w-full rounded-[12px] bg-[var(--color-surface-subtle)]"></div>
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
                    class="catalog-grid grid grid-cols-[repeat(auto-fill,minmax(182px,1fr))] gap-[14px]"
                >
                    <template x-for="produk in produkList" :key="jenis === 'Paket' ? `paket-${produk.id_paket}` : `barang-${produk.id_barang}`">
                        <button
                            type="button"
                            x-on:click="pilihKartu(produk)"
                            :class="produk.habis ? 'opacity-60' : ''"
                            class="motion-lift motion-press product-card flex h-full w-full flex-col rounded-[20px] border border-transparent bg-white p-2 text-left shadow-[var(--shadow-border)] transition duration-200 ease-[var(--ease-ui-out)] hover:-translate-y-0.5 hover:shadow-[var(--shadow-border-hover)] active:scale-[0.975]"
                        >
                            <div class="aspect-[4/3] w-full overflow-hidden rounded-[12px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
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
                                class="px-1.5 pt-2.5 pb-1.5 text-[0.875rem] leading-[1.35] font-semibold break-words text-[var(--color-ink-primary)]"
                                x-text="jenis === 'Paket' ? produk.nama_paket : produk.nama_barang"
                            ></div>
                        </button>
                    </template>
                </div>
            </div>
        </section>

        {{-- Kolom Kanan: Keranjang Kasir (Tema Terang DESIGN.md) --}}
        <aside class="pos-phone-cart flex min-h-0 flex-col overflow-hidden bg-white">
            <div class="phone-top border-b border-[var(--color-cart-border)] px-4 pt-4 pb-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[1.0625rem] font-bold tracking-[-0.01em] text-[var(--color-ink-primary)]">
                        Keranjang Kasir
                    </h2>
                    <button
                        type="button"
                        x-show="items.length > 0"
                        x-cloak
                        x-on:click="kosongkan()"
                        class="motion-press inline-flex h-7 items-center rounded-full bg-[var(--color-danger-bg)] px-3 text-xs font-semibold text-[var(--color-danger-text)] transition-colors hover:bg-[var(--color-danger-border)]/50 active:scale-[0.97]"
                    >
                        Kosongkan
                    </button>
                </div>

                {{-- Form Input Manual Pelanggan (Tanpa Dropdown Pelanggan Lama) --}}
                <div class="phone-customer-form mt-3 space-y-2 rounded-[14px] border border-[var(--color-cart-border)] bg-[var(--color-cart-surface)] p-2.5">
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
                        class="phone-input h-8 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs text-[var(--color-ink-primary)] placeholder:text-[var(--color-ink-muted)]"
                    >
                    <div class="grid grid-cols-2 gap-1.5">
                        <input
                            type="text"
                            x-model="pelanggan.noHp"
                            x-on:input="pelanggan.id = null"
                            :placeholder="jenisPembayaran === 'Lunas' ? 'No. HP (opsional)' : 'No. HP (disarankan)'"
                            class="phone-input h-8 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs text-[var(--color-ink-primary)] placeholder:text-[var(--color-ink-muted)]"
                        >
                        <input
                            type="text"
                            x-model="pelanggan.alamat"
                            x-on:input="pelanggan.id = null"
                            :placeholder="metodePengambilan === 'Dikirim' ? 'Alamat pengiriman' : 'Alamat (opsional)'"
                            class="phone-input h-8 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs text-[var(--color-ink-primary)] placeholder:text-[var(--color-ink-muted)]"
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

            {{-- Daftar Item Keranjang --}}
            <div class="phone-cart-scroll flex-1 overflow-y-auto px-4 py-3">
                <div
                    x-show="items.length === 0"
                    class="flex h-44 flex-col items-center justify-center rounded-[14px] border border-dashed border-[var(--color-border-strong)] bg-[var(--color-cart-surface)] p-4 text-center"
                >
                    <x-lucide-monitor class="ui-icon size-7 text-[var(--color-ink-muted)]" stroke-width="1.6" />
                    <p class="mt-2 text-xs font-semibold text-[var(--color-ink-primary)]">Keranjang masih kosong</p>
                    <p class="mt-0.5 text-[11px] text-[var(--color-ink-secondary)]">Klik kartu produk di kiri untuk menambahkan.</p>
                </div>

                <div x-show="items.length > 0" x-cloak class="space-y-2.5">
                    <template x-for="item in items" :key="item.kunci">
                        <div class="phone-cart-item rounded-[14px] border border-[var(--color-cart-border)] bg-[var(--color-cart-surface)] p-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-bold text-[var(--color-ink-primary)]" x-text="item.nama"></div>
                                    <div
                                        x-show="item.varian && (item.varian.warna || item.varian.ukuran)"
                                        class="mt-0.5 text-[11px] text-[var(--color-ink-secondary)]"
                                        x-text="[item.varian?.warna, item.varian?.ukuran, item.varian?.atribut3].filter(Boolean).join(' · ')"
                                    ></div>
                                </div>
                                <button
                                    type="button"
                                    x-on:click="hapusItem(item.kunci)"
                                    class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[var(--color-ink-muted)] hover:bg-[var(--color-danger-bg)] hover:text-[var(--color-danger-text)]"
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
                                        class="inline-flex h-6 w-6 items-center justify-center rounded-full text-[var(--color-ink-primary)] hover:bg-[var(--color-surface-subtle)]"
                                        aria-label="Kurangi jumlah"
                                    >
                                        <x-lucide-minus class="ui-icon size-3" stroke-width="2" />
                                    </button>
                                    <span class="tabular w-7 text-center text-xs font-bold text-[var(--color-ink-primary)]" x-text="item.jumlah"></span>
                                    <button
                                        type="button"
                                        x-on:click="ubahJumlah(item, 1)"
                                        class="inline-flex h-6 w-6 items-center justify-center rounded-full text-[var(--color-ink-primary)] hover:bg-[var(--color-surface-subtle)]"
                                        aria-label="Tambah jumlah"
                                    >
                                        <x-lucide-plus class="ui-icon size-3" stroke-width="2" />
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    x-on:click="toggleBonus(item)"
                                    :class="item.isBonus ? 'border-[var(--color-info-border)] bg-[var(--color-info-bg)] text-[var(--color-info-text)]' : 'border-[var(--color-border-strong)] bg-white text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                                    class="phone-bonus-btn motion-press inline-flex h-7 items-center gap-1 rounded-full border px-2.5 text-[11px] font-semibold transition-colors active:scale-[0.97]"
                                >
                                    <x-lucide-gift class="ui-icon size-3.5" stroke-width="1.9" />
                                    <span>Bonus</span>
                                </button>

                                <div class="text-right">
                                    <div
                                        class="tabular text-xs font-bold"
                                        :class="item.isBonus ? 'text-[var(--color-info-text)]' : 'text-[var(--color-ink-primary)]'"
                                        x-text="item.isBonus ? 'Rp 0 (Bonus)' : formatSen(item.hargaDealSen * item.jumlah)"
                                    ></div>
                                </div>
                            </div>
                        </div>
                    </template>

                    <div x-show="adaBonus" x-cloak class="pt-1">
                        <label class="mb-1 block text-[11px] font-bold text-[var(--color-ink-secondary)]">
                            Catatan Bonus <span class="text-[var(--color-danger-text)]">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="catatanBonus"
                            placeholder="Contoh: Bonus bantal/guling promo..."
                            class="phone-input h-8 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-xs text-[var(--color-ink-primary)]"
                        >
                    </div>
                </div>
            </div>

            {{-- Footer Pembayaran & Diskon --}}
            <div class="space-y-2.5 border-t border-[var(--color-cart-border)] bg-[var(--color-cart-surface)] px-4 py-3.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="pos_diskon_nego" class="text-xs font-semibold text-[var(--color-ink-secondary)]">Diskon / Nego</label>
                    <div class="relative flex w-36 items-center">
                        <span class="pointer-events-none absolute left-2.5 text-[11px] font-semibold text-[var(--color-ink-muted)]">Rp</span>
                        <input
                            id="pos_diskon_nego"
                            type="text"
                            inputmode="numeric"
                            :value="diskonInput"
                            x-on:input="setDiskonNilai($event.target.value)"
                            placeholder="0"
                            class="tabular phone-input h-8 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-8 text-right text-xs font-semibold text-[var(--color-ink-primary)]"
                            aria-label="Diskon atau potongan nego dalam rupiah"
                        >
                    </div>
                </div>

                <div class="flex items-baseline justify-between pt-0.5">
                    <span class="text-xs font-bold text-[var(--color-ink-secondary)]">Total Akhir</span>
                    <span class="tabular text-lg font-bold text-[var(--color-ink-primary)]" x-text="totalAkhir"></span>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-[var(--color-ink-secondary)]">Pesanan</span>
                    <div class="inline-flex h-8 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white p-0.5">
                        <button
                            type="button"
                            x-on:click="setMetodePengambilan('Diambil')"
                            :class="metodePengambilan === 'Diambil'
                                ? 'bg-[var(--color-aglin-navy)] text-white shadow-[var(--shadow-xs)]'
                                : 'text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                            class="motion-press inline-flex h-7 items-center rounded-[8px] px-3 text-[11px] font-semibold transition-colors"
                        >
                            Diambil
                        </button>
                        <button
                            type="button"
                            x-on:click="setMetodePengambilan('Dikirim')"
                            :class="metodePengambilan === 'Dikirim'
                                ? 'bg-[var(--color-aglin-navy)] text-white shadow-[var(--shadow-xs)]'
                                : 'text-[var(--color-ink-secondary)] hover:text-[var(--color-ink-primary)]'"
                            class="motion-press inline-flex h-7 items-center rounded-[8px] px-3 text-[11px] font-semibold transition-colors"
                        >
                            Dikirim
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <label for="pos_bayar_pelanggan" class="text-xs font-semibold text-[var(--color-ink-secondary)]">Bayar Pelanggan</label>
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            x-show="totalAkhirSen > 0"
                            x-on:click="isiBayarPas()"
                            class="motion-press inline-flex h-8 items-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-2.5 text-[11px] font-semibold text-[var(--color-aglin-navy)] hover:bg-[var(--color-aglin-navy-soft)] active:scale-[0.97]"
                            title="Isi nominal pas sesuai Total Akhir"
                        >
                            Pas
                        </button>
                        <div class="relative flex w-36 items-center">
                            <span class="pointer-events-none absolute left-2.5 text-[11px] font-semibold text-[var(--color-ink-muted)]">Rp</span>
                            <input
                                id="pos_bayar_pelanggan"
                                type="text"
                                inputmode="numeric"
                                :value="nominalBayarInput"
                                x-on:input="setNominalBayarInput($event.target.value)"
                                placeholder="0"
                                class="tabular phone-input h-8 w-full rounded-[10px] border border-[var(--color-border-strong)] bg-white pr-2.5 pl-8 text-right text-xs font-semibold text-[var(--color-ink-primary)]"
                                aria-label="Nominal pembayaran pelanggan dalam rupiah"
                            >
                        </div>
                    </div>
                </div>

                <div x-show="items.length > 0" x-cloak class="flex items-center justify-between gap-2 pt-0.5 text-xs">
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

                <div x-show="jenisPembayaran === 'DP' || jenisPembayaran === 'Bayar Nanti'" x-cloak class="flex items-baseline justify-between text-xs">
                    <span class="font-semibold text-[var(--color-ink-secondary)]">Sisa Pembayaran</span>
                    <span class="tabular font-bold text-[var(--color-warning-text)]" x-text="sisaPiutang"></span>
                </div>

                <div x-show="items.length > 0 && !namaPelangganTerisi" x-cloak class="text-[11px] font-medium text-[var(--color-warning-text)]">
                    Nama pelanggan wajib diisi sebelum menyimpan transaksi.
                </div>

                <div x-show="kembalianSen > 0" x-cloak class="flex items-baseline justify-between text-xs">
                    <span class="font-semibold text-[var(--color-ink-secondary)]">Kembalian</span>
                    <span class="tabular font-bold text-[var(--color-success-text)]" x-text="kembalian"></span>
                </div>

                <div
                    x-show="pesanError !== ''"
                    x-cloak
                    class="rounded-[10px] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-3 py-2 text-xs font-semibold text-[var(--color-danger-text)]"
                    x-text="pesanError"
                ></div>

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
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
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
                class="motion-panel modal-dialog relative z-10 max-h-[90vh] w-full max-w-[580px] overflow-y-auto rounded-[24px] border border-[var(--color-border-subtle)] bg-white p-5"
            >
                <div class="picker-hero flex items-start gap-3.5 border-b border-[var(--color-border-subtle)] pb-4">
                    <div class="h-[72px] w-[96px] shrink-0 overflow-hidden rounded-[12px] bg-[var(--color-canvas-cloud)] outline outline-1 -outline-offset-1 outline-black/10">
                        <template x-if="barisVarianTerpilih?.fotoUrl || varian.produk?.foto_url">
                            <img :src="barisVarianTerpilih?.fotoUrl || varian.produk.foto_url" :alt="varian.produk?.nama_barang" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!(barisVarianTerpilih?.fotoUrl || varian.produk?.foto_url)">
                            <div class="flex h-full w-full items-center justify-center text-[var(--color-ink-muted)]">
                                <x-lucide-bed-double class="ui-icon size-8" stroke-width="1.5" />
                            </div>
                        </template>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-[1.0625rem] font-bold text-[var(--color-ink-primary)]" x-text="varian.produk?.nama_barang"></h3>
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
                        <div class="mb-1.5 text-xs font-bold text-[var(--color-ink-secondary)]">Warna / Motif</div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="warna in pilihanWarna" :key="warna">
                                <button
                                    type="button"
                                    x-on:click="pilihVarian('warna', warna)"
                                    :class="varian.warna === warna ? 'border-[var(--color-aglin-navy)] bg-[var(--color-aglin-navy)] text-white' : 'border-[var(--color-border-strong)] bg-white text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)]'"
                                    class="picker-chip inline-flex h-8 items-center gap-1.5 rounded-full border px-3 text-xs font-semibold transition-colors"
                                >
                                    <span class="swatch-dot h-3 w-3 rounded-full border border-black/15 bg-current opacity-40"></span>
                                    <span x-text="warna"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div x-show="varian.baris && pilihanUkuran.length > 0" class="picker-chip-group">
                        <div class="mb-1.5 text-xs font-bold text-[var(--color-ink-secondary)]">Ukuran</div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="ukuran in pilihanUkuran" :key="ukuran">
                                <button
                                    type="button"
                                    x-on:click="pilihVarian('ukuran', ukuran)"
                                    :class="varian.ukuran === ukuran ? 'border-[var(--color-aglin-navy)] bg-[var(--color-aglin-navy)] text-white' : 'border-[var(--color-border-strong)] bg-white text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)]'"
                                    class="picker-chip inline-flex h-8 items-center rounded-full border px-3 text-xs font-semibold transition-colors"
                                    x-text="ukuran"
                                ></button>
                            </template>
                        </div>
                    </div>

                    <div class="picker-summary-card flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-[var(--color-border-subtle)] bg-[var(--color-canvas-cloud)] p-3.5">
                        <div>
                            <div class="text-xs text-[var(--color-ink-secondary)]">
                                <span x-show="barisVarianTerpilih?.atribut3" x-text="`Detail: ${barisVarianTerpilih.atribut3} · `"></span>
                                Stok: <span class="tabular font-bold" :class="stokVarianTerpilih > 0 ? 'text-[var(--color-success-text)]' : 'text-[var(--color-danger-text)]'" x-text="stokVarianTerpilih"></span>
                            </div>
                            <div class="tabular mt-0.5 text-base font-bold text-[var(--color-ink-primary)]" x-text="hargaVarianTerpilih"></div>
                        </div>

                        <div class="qty-stepper inline-flex items-center rounded-full border border-[var(--color-border-strong)] bg-white p-1">
                            <button
                                type="button"
                                x-on:click="varian.jumlah = Math.max(1, varian.jumlah - 1)"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-full hover:bg-[var(--color-surface-subtle)]"
                                aria-label="Kurangi qty"
                            >
                                <x-lucide-minus class="ui-icon size-3.5" stroke-width="2" />
                            </button>
                            <span class="tabular w-8 text-center text-xs font-bold" x-text="varian.jumlah"></span>
                            <button
                                type="button"
                                x-on:click="varian.jumlah = Math.min(Math.max(1, stokVarianTerpilih), varian.jumlah + 1)"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-full hover:bg-[var(--color-surface-subtle)]"
                                aria-label="Tambah qty"
                            >
                                <x-lucide-plus class="ui-icon size-3.5" stroke-width="2" />
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex justify-end gap-2">
                    <button
                        type="button"
                        x-on:click="tutupVarian()"
                        class="inline-flex h-10 items-center rounded-full border border-[var(--color-border-strong)] bg-white px-4 text-xs font-semibold text-[var(--color-ink-primary)] hover:bg-[var(--color-canvas-cloud)]"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        x-on:click="tambahDariModal()"
                        :disabled="!barisVarianTerpilih || stokVarianTerpilih <= 0"
                        class="motion-press inline-flex h-10 items-center gap-1.5 rounded-full bg-[var(--color-aglin-navy)] px-5 text-xs font-bold text-white hover:bg-[var(--color-aglin-navy-hover)] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <x-lucide-plus class="ui-icon size-3.5" stroke-width="2" />
                        Tambah ke Keranjang
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
