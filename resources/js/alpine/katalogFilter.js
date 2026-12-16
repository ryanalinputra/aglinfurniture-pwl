export default function katalogFilter(dataUrl, initialOpsi = {}, isOwner = false) {
    return {
        dataUrl,
        isOwner,
        jenis: 'Satuan',
        kategori: '',
        q: '',
        page: 1,
        loading: true,
        errorMessage: '',
        items: [],
        allGroups: [],
        totalProduk: 0,
        totalVarian: 0,
        groupsPerPage: 48,
        selectedAttr1: null,
        selectedAttr2: null,
        meta: {
            current_page: 1,
            last_page: 1,
            per_page: 48,
            total: 0,
        },
        opsi: {
            kategori: initialOpsi.kategori || [],
            tipe: initialOpsi.tipe || [],
            labels: initialOpsi.labels || { 1: null, 2: null, 3: null },
            atribut: initialOpsi.atribut || { 1: [], 2: [], 3: [] },
        },
        selectedItem: null,
        _debounceTimer: null,
        _abortController: null,

        init() {
            this.fetchCatalog(1);
        },

        setJenis(nextJenis) {
            if (this.jenis === nextJenis) return;
            this.jenis = nextJenis;
            if (nextJenis === 'Paket') {
                this.kategori = '';
            }
            this.fetchCatalog(1);
        },

        setKategori(idKategori) {
            const nextVal = idKategori === null || idKategori === undefined ? '' : String(idKategori);
            if (this.kategori === nextVal) return;
            this.kategori = nextVal;
            this.fetchCatalog(1);
        },

        setQuery(value) {
            this.q = value;
            clearTimeout(this._debounceTimer);
            this._debounceTimer = setTimeout(() => {
                this.fetchCatalog(1);
            }, 300);
        },

        hasActiveFilters() {
            return this.kategori !== '' || this.q.trim() !== '';
        },

        resetFilters() {
            clearTimeout(this._debounceTimer);
            this.kategori = '';
            this.q = '';
            window.dispatchEvent(new CustomEvent('katalog-sync-query', { detail: '' }));
            this.fetchCatalog(1);
        },

        openDetail(item) {
            this.selectedItem = item;

            if (item?.jenis === 'Satuan' && Array.isArray(item.varian) && item.varian.length > 0) {
                const first = item.varian.find((v) => Number(v.stok ?? 0) > 0) ?? item.varian[0];
                this.selectedAttr1 = first.nilai_atribut_1 ?? null;
                this.selectedAttr2 = first.nilai_atribut_2 ?? null;
                return;
            }

            this.selectedAttr1 = null;
            this.selectedAttr2 = null;
        },

        closeDetail() {
            this.selectedItem = null;
            this.selectedAttr1 = null;
            this.selectedAttr2 = null;
        },

        motifOptions() {
            if (!this.selectedItem || !Array.isArray(this.selectedItem.varian)) return [];

            return [...new Set(this.selectedItem.varian.map((v) => v.nilai_atribut_1).filter(Boolean))];
        },

        ukuranOptions() {
            if (!this.selectedItem || !Array.isArray(this.selectedItem.varian)) return [];

            return [...new Set(this.selectedItem.varian.map((v) => v.nilai_atribut_2).filter(Boolean))];
        },

        activeVariant() {
            if (!this.selectedItem) return null;
            const list = Array.isArray(this.selectedItem.varian) ? this.selectedItem.varian : [];
            if (list.length === 0) return this.selectedItem;

            return (
                list.find(
                    (v) =>
                        (v.nilai_atribut_1 ?? null) === (this.selectedAttr1 ?? null) &&
                        (v.nilai_atribut_2 ?? null) === (this.selectedAttr2 ?? null),
                ) ??
                list.find((v) => (v.nilai_atribut_1 ?? null) === (this.selectedAttr1 ?? null)) ??
                list[0]
            );
        },

        selectVariantAttr(slot, value) {
            if (!this.selectedItem || !Array.isArray(this.selectedItem.varian)) return;
            const list = this.selectedItem.varian;

            if (slot === 1) {
                this.selectedAttr1 = value;
            } else {
                this.selectedAttr2 = value;
            }

            const exact = list.find(
                (v) =>
                    (v.nilai_atribut_1 ?? null) === (this.selectedAttr1 ?? null) &&
                    (v.nilai_atribut_2 ?? null) === (this.selectedAttr2 ?? null),
            );

            if (!exact) {
                const candidates = list.filter((v) =>
                    slot === 1
                        ? (v.nilai_atribut_1 ?? null) === (value ?? null)
                        : (v.nilai_atribut_2 ?? null) === (value ?? null),
                );
                const pick = candidates.find((v) => Number(v.stok ?? 0) > 0) ?? candidates[0];
                if (pick) {
                    this.selectedAttr1 = pick.nilai_atribut_1 ?? null;
                    this.selectedAttr2 = pick.nilai_atribut_2 ?? null;
                }
            }
        },

        isAttrOptionOutOfStock(slot, value) {
            if (!this.selectedItem || !Array.isArray(this.selectedItem.varian)) return false;
            const list = this.selectedItem.varian;

            const matchingBoth = list.filter((v) =>
                slot === 1
                    ? (v.nilai_atribut_1 ?? null) === value &&
                      (!this.selectedAttr2 || (v.nilai_atribut_2 ?? null) === this.selectedAttr2)
                    : (v.nilai_atribut_2 ?? null) === value &&
                      (!this.selectedAttr1 || (v.nilai_atribut_1 ?? null) === this.selectedAttr1),
            );

            const targetSet =
                matchingBoth.length > 0
                    ? matchingBoth
                    : list.filter((v) =>
                          slot === 1
                              ? (v.nilai_atribut_1 ?? null) === value
                              : (v.nilai_atribut_2 ?? null) === value,
                      );

            return targetSet.length === 0 || targetSet.every((v) => Number(v.stok ?? 0) <= 0);
        },

        priceRangeText(item) {
            if (!item) return '';
            const list = Array.isArray(item.varian) && item.varian.length > 0 ? item.varian : [item];
            const prices = list.map((v) => Number(v.harga_jual ?? 0));
            const min = Math.min(...prices);
            const max = Math.max(...prices);
            const fmt = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

            return min === max ? fmt(min) : `${fmt(min)} – ${fmt(max)}`;
        },

        sliceGroupedPage(targetPage) {
            const total = this.allGroups.length;
            const lastPage = Math.max(1, Math.ceil(total / this.groupsPerPage));
            const page = Math.min(Math.max(1, targetPage), lastPage);
            const offset = (page - 1) * this.groupsPerPage;

            this.page = page;
            this.items = this.allGroups.slice(offset, offset + this.groupsPerPage);
            this.meta = {
                current_page: page,
                last_page: lastPage,
                per_page: this.groupsPerPage,
                total,
            };
        },

        goToPage(targetPage) {
            if (targetPage < 1 || targetPage > this.meta.last_page || targetPage === this.meta.current_page) {
                return;
            }
            if (this.jenis === 'Satuan') {
                this.sliceGroupedPage(targetPage);
                return;
            }
            this.fetchCatalog(targetPage);
        },

        async fetchCatalog(targetPage = 1) {
            if (this._abortController) {
                this._abortController.abort();
            }
            this._abortController = new AbortController();

            this.page = targetPage;
            this.loading = true;
            this.errorMessage = '';

            const params = new URLSearchParams();
            params.set('jenis', this.jenis);
            params.set('page', this.jenis === 'Satuan' ? '1' : String(this.page));
            if (this.jenis === 'Satuan') {
                params.set('per_page', '500');
            }

            if (this.q.trim() !== '') {
                params.set('q', this.q.trim());
            }

            if (this.jenis === 'Satuan' && this.kategori !== '') {
                params.set('kategori', this.kategori);
            }

            try {
                const response = await fetch(`${this.dataUrl}?${params.toString()}`, {
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: this._abortController.signal,
                });

                if (!response.ok) {
                    throw new Error(`Gagal memuat katalog (${response.status})`);
                }

                const payload = await response.json();
                const raw = Array.isArray(payload.data) ? payload.data : [];

                if (this.jenis === 'Paket') {
                    this.allGroups = [];
                    this.items = raw;
                    this.meta = payload.meta || this.meta;
                    this.totalProduk = this.meta.total ?? raw.length;
                    this.totalVarian = this.totalProduk;
                } else {
                    const grouped = new Map();
                    for (const item of raw) {
                        const key = `${item.id_kategori ?? 0}|${item.nama_barang}`;
                        const attrLabels = { 1: 'Warna / Motif', 2: 'Ukuran', 3: 'Spesifikasi' };
                        if (Array.isArray(item.atribut)) {
                            for (const attr of item.atribut) {
                                if (attr?.slot && attr?.label) {
                                    attrLabels[attr.slot] = attr.label;
                                }
                            }
                        }

                        if (!grouped.has(key)) {
                            grouped.set(key, {
                                ...item,
                                label_atribut_1: attrLabels[1],
                                label_atribut_2: attrLabels[2],
                                label_atribut_3: attrLabels[3],
                                varian: [item],
                                jumlah_varian: 1,
                                total_stok: Number(item.stok ?? 0),
                                habis: Number(item.stok ?? 0) <= 0,
                            });
                        } else {
                            const entry = grouped.get(key);
                            entry.varian.push(item);
                            entry.jumlah_varian = entry.varian.length;
                            entry.total_stok = entry.varian.reduce((sum, v) => sum + Number(v.stok ?? 0), 0);
                            entry.habis = entry.varian.every((v) => Number(v.stok ?? 0) <= 0);
                        }
                    }

                    this.allGroups = Array.from(grouped.values());
                    this.totalProduk = this.allGroups.length;
                    this.totalVarian = payload.meta?.total ?? raw.length;
                    this.sliceGroupedPage(targetPage);
                }

                if (payload.filter_opsi) {
                    this.opsi = payload.filter_opsi;
                }
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                this.errorMessage = 'Tidak dapat memuat data katalog. Silakan muat ulang.';
            } finally {
                this.loading = false;
            }
        },
    };
}
