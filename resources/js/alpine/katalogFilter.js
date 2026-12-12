export default function katalogFilter(dataUrl, initialOpsi = {}, isOwner = false) {
    return {
        dataUrl,
        isOwner,
        jenis: 'Satuan',
        kategori: '',
        tipe: '',
        atribut: {
            1: '',
            2: '',
            3: '',
        },
        q: '',
        page: 1,
        showAdvanced: false,
        loading: true,
        errorMessage: '',
        items: [],
        meta: {
            current_page: 1,
            last_page: 1,
            per_page: 24,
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
                this.tipe = '';
                this.atribut = { 1: '', 2: '', 3: '' };
            }
            this.fetchCatalog(1);
        },

        setKategori(idKategori) {
            const nextVal = idKategori === null || idKategori === undefined ? '' : String(idKategori);
            if (this.kategori === nextVal) return;
            this.kategori = nextVal;
            this.tipe = '';
            this.atribut = { 1: '', 2: '', 3: '' };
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
            return (
                this.kategori !== '' ||
                this.tipe !== '' ||
                this.q.trim() !== '' ||
                this.atribut[1] !== '' ||
                this.atribut[2] !== '' ||
                this.atribut[3] !== ''
            );
        },

        resetFilters() {
            clearTimeout(this._debounceTimer);
            this.kategori = '';
            this.tipe = '';
            this.atribut = { 1: '', 2: '', 3: '' };
            this.q = '';
            window.dispatchEvent(new CustomEvent('katalog-sync-query', { detail: '' }));
            this.fetchCatalog(1);
        },

        hasSelectedKategoriLabels() {
            if (!this.kategori || this.jenis !== 'Satuan') return false;
            return Boolean(this.opsi.labels[1] || this.opsi.labels[2] || this.opsi.labels[3]);
        },

        openDetail(item) {
            this.selectedItem = item;
        },

        closeDetail() {
            this.selectedItem = null;
        },

        goToPage(targetPage) {
            if (targetPage < 1 || targetPage > this.meta.last_page || targetPage === this.meta.current_page) {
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
            params.set('page', String(this.page));

            if (this.q.trim() !== '') {
                params.set('q', this.q.trim());
            }

            if (this.jenis === 'Satuan') {
                if (this.kategori !== '') {
                    params.set('kategori', this.kategori);
                    [1, 2, 3].forEach((slot) => {
                        if (this.atribut[slot] !== '') {
                            params.set(`atribut[${slot}]`, this.atribut[slot]);
                        }
                    });
                }
                if (this.tipe !== '') {
                    params.set('tipe', this.tipe);
                }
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
                this.items = Array.isArray(payload.data) ? payload.data : [];
                this.meta = payload.meta || this.meta;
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
