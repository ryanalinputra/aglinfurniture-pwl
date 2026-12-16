/**
 * posCart — state Keranjang Kasir untuk layar POS (PRD A.3.3, B.3.3 & DESIGN.md).
 *
 * Modul ini murni state + payload builder. Seluruh nominal dihitung dalam
 * satuan sen (integer) agar tidak menyentuh aritmetika float; server tetap
 * otoritas akhir lewat PerhitunganTransaksiService (bcmath).
 *
 * Kontrak produk dari `GET /katalog/data` (milik Ryan) yang diharapkan:
 * {
 *   id_barang: number,
 *   nama_barang: string,
 *   foto_url: string|null,
 *   harga_jual: number|string,       // rupiah
 *   stok: number,
 *   nilai_atribut_1: string|null,    // mis. Warna/Motif
 *   nilai_atribut_2: string|null,    // mis. Ukuran
 *   nilai_atribut_3: string|null,    // mis. Ketebalan
 *   varian: [{                       // opsional bila tiap kombinasi baris sendiri
 *     id_barang: number,
 *     nilai_atribut_1: string|null,
 *     nilai_atribut_2: string|null,
 *     nilai_atribut_3: string|null,
 *     harga_jual: number|string,
 *     stok: number,
 *   }]
 * }
 * Bila `varian` tidak ada, produk tunggal diperlakukan sebagai satu kombinasi.
 */

const DEFAULT_URLS = {
    preview: '/kasir/pos/preview',
    store: '/kasir/pos',
    pelanggan: '/kasir/pelanggan',
    transaksi: '/transaksi',
    katalogData: '/katalog/data',
};

/** Pembulatan half-up untuk pembagian bilangan bulat (tanpa float). */
export function bulatBagi(numerator, denominator) {
    if (denominator === 0) {
        return 0;
    }

    const tanda = (numerator < 0) !== (denominator < 0) ? -1 : 1;
    const n = Math.abs(numerator);
    const d = Math.abs(denominator);

    return tanda * Math.floor((n + Math.floor(d / 2)) / d);
}

/** Rupiah dari server (number/numeric string) menjadi sen integer. */
export function keSen(nilai) {
    if (nilai === null || nilai === undefined || nilai === '') {
        return 0;
    }

    if (typeof nilai === 'number') {
        return Math.round(nilai * 100);
    }

    const teks = String(nilai).trim();
    const desimal = teks.includes(',') && !teks.includes('.')
        ? teks.replace(',', '.')
        : teks;

    return Math.round(Number(desimal) * 100);
}

/** Input rupiah pengguna ("1.234.567" / "1234567") menjadi sen integer. */
export function parseRupiahInput(teks) {
    const digit = String(teks ?? '').replace(/[^\d]/g, '');

    return digit === '' ? 0 : Number(digit) * 100;
}

/** Sen menjadi angka rupiah 2 desimal untuk payload JSON. */
export function senKeRupiah(sen) {
    return Number((sen / 100).toFixed(2));
}

/** Format tampilan "Rp 1.234.567" / "Rp 1.234.567,89". */
export function formatRupiah(sen, denganDesimal = false) {
    const negatif = sen < 0;
    const absolut = Math.abs(sen);
    const rupiah = Math.floor(absolut / 100);
    const sisaSen = absolut % 100;
    const ribuan = String(rupiah).replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    let hasil = denganDesimal && sisaSen > 0
        ? `${ribuan},${String(sisaSen).padStart(2, '0')}`
        : ribuan;

    return `${negatif ? '-' : ''}Rp ${hasil}`;
}

export function buatIdempotencyKey() {
    if (globalThis.crypto?.randomUUID) {
        return globalThis.crypto.randomUUID();
    }

    return `pos-${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function uraiNamaPaket(namaPaket) {
    const teks = String(namaPaket ?? '').trim();
    const denganMotif = teks.match(/^(.+?)\s*[—–-]\s*(.+?)\s*\(([^()]+)\)\s*$/);
    if (denganMotif) {
        return {
            baseName: denganMotif[1].trim(),
            motif: denganMotif[2].trim(),
            ukuran: denganMotif[3].trim(),
        };
    }

    const denganUkuran = teks.match(/^(.+?)\s*\(([^()]+)\)\s*$/);
    if (denganUkuran) {
        return {
            baseName: denganUkuran[1].trim(),
            motif: null,
            ukuran: denganUkuran[2].trim(),
        };
    }

    return {
        baseName: teks,
        motif: null,
        ukuran: null,
    };
}

function urutanUkuran(ukuran) {
    const match = String(ukuran ?? '').match(/\d+/);

    return match ? Number(match[0]) : Number.MAX_SAFE_INTEGER;
}

async function kirimJson(url, body) {
    const respons = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });

    const data = await respons.json().catch(() => ({}));

    if (!respons.ok) {
        const error = new Error(data?.message ?? 'Permintaan gagal diproses.');
        error.status = respons.status;
        error.errors = data?.errors ?? {};

        throw error;
    }

    return data;
}

/**
 * Factory Alpine: x-data="posCart()" atau x-data="posCart({ urls: { ... } })".
 */
export function posCart(config = {}) {
    const urls = { ...DEFAULT_URLS, ...(config.urls ?? {}) };
    let urutan = 0;

    return {
        urls,
        opsi: config.opsi ?? { kategori: [] },
        jenis: 'Satuan',
        kategori: '',
        q: '',
        produkList: [],
        memuatKatalog: false,
        items: [],
        pelanggan: { id: null, nama: '', noHp: '', alamat: '' },
        metodePengambilan: 'Diambil',
        keranjangTerbuka: false,
        nominalBayarSen: 0,
        nominalBayarInput: '',
        diskonInput: '',
        diskon: { mode: 'rupiah', nilai: 0 },
        catatanBonus: '',
        idempotencyKey: buatIdempotencyKey(),
        preview: null,
        memproses: false,
        errorValidasi: {},
        pesanError: '',
        sukses: null,

        varian: {
            terbuka: false,
            produk: null,
            baris: [],
            warna: null,
            ukuran: null,
            atribut3: null,
            jumlah: 1,
        },

        get adaBonus() {
            return this.items.some((item) => item.isBonus);
        },

        get jumlahItem() {
            return this.items.reduce((total, item) => total + item.jumlah, 0);
        },

        get totalHargaAwalSen() {
            return this.items.reduce(
                (total, item) => total + (item.isBonus ? 0 : item.hargaNormalSen * item.jumlah),
                0,
            );
        },

        get totalAkhirSen() {
            return this.items.reduce(
                (total, item) => total + (item.isBonus ? 0 : item.hargaDealSen * item.jumlah),
                0,
            );
        },

        get totalDiskonSen() {
            return this.totalHargaAwalSen - this.totalAkhirSen;
        },

        get jenisPembayaran() {
            if (this.items.length === 0) {
                return 'Belum';
            }

            if (this.totalAkhirSen === 0 || this.nominalBayarSen >= this.totalAkhirSen) {
                return 'Lunas';
            }

            if (this.nominalBayarSen > 0) {
                return 'DP';
            }

            return 'Bayar Nanti';
        },

        get statusBarangAwal() {
            return this.metodePengambilan === 'Dikirim' ? 'Belum Dikirim' : 'Belum Diambil';
        },

        get nominalDibayarEfektifSen() {
            return this.jenisPembayaran === 'Lunas'
                ? this.totalAkhirSen
                : this.nominalBayarSen;
        },

        get sisaPiutangSen() {
            return this.jenisPembayaran === 'DP' || this.jenisPembayaran === 'Bayar Nanti'
                ? Math.max(0, this.totalAkhirSen - this.nominalBayarSen)
                : 0;
        },

        get kembalianSen() {
            return this.totalAkhirSen > 0 && this.nominalBayarSen > this.totalAkhirSen
                ? this.nominalBayarSen - this.totalAkhirSen
                : 0;
        },

        get kembalian() {
            return formatRupiah(this.kembalianSen);
        },

        get perluCatatanBonus() {
            return this.adaBonus && this.catatanBonus.trim() === '';
        },

        get namaPelangganTerisi() {
            return this.pelanggan.nama.trim() !== '';
        },

        get butuhPelanggan() {
            return true;
        },

        get butuhNoHpPelanggan() {
            return false;
        },

        get pelangganLengkap() {
            return this.namaPelangganTerisi;
        },

        get bisaSimpan() {
            return this.items.length > 0
                && !this.memproses
                && !this.perluCatatanBonus
                && this.pelangganLengkap;
        },

        get totalHargaAwal() {
            return formatRupiah(this.totalHargaAwalSen);
        },

        get totalAkhir() {
            return formatRupiah(this.totalAkhirSen);
        },

        get totalDiskon() {
            return formatRupiah(this.totalDiskonSen);
        },

        get sisaPiutang() {
            return formatRupiah(this.sisaPiutangSen);
        },

        // ---------------------------------------------------------------
        // Modal Pilih Varian (warna/motif, ukuran, atribut ketiga / Paket)
        // ---------------------------------------------------------------
        bukaVarian(produk) {
            const baris = this.normalisasiVarian(produk);
            const pertama = baris.find((b) => b.stok > 0) ?? baris[0] ?? null;

            this.varian = {
                terbuka: true,
                produk,
                baris,
                warna: pertama?.warna ?? null,
                ukuran: pertama?.ukuran ?? null,
                atribut3: pertama?.atribut3 ?? null,
                jumlah: 1,
            };
        },

        tutupVarian() {
            this.varian.terbuka = false;
            this.varian.produk = null;
            this.varian.baris = [];
        },

        normalisasiVarian(produk) {
            const sumber = Array.isArray(produk?.varian) && produk.varian.length > 0
                ? produk.varian
                : [produk];
            const isPaket = (produk?.jenis === 'Paket') || (this.jenis === 'Paket' && produk?.id_paket != null);

            if (isPaket) {
                return sumber.map((varian) => ({
                    tipeItem: 'Paket',
                    idBarang: null,
                    idPaket: varian.id_paket ?? produk.id_paket,
                    namaPaket: varian.nama_paket_asli ?? varian.nama_paket ?? produk.nama_paket,
                    warna: varian.motif ?? varian.nilai_atribut_1 ?? null,
                    ukuran: varian.ukuran ?? varian.nilai_atribut_2 ?? null,
                    atribut3: null,
                    hargaJualSen: keSen(varian.harga_paket ?? produk.harga_paket),
                    stok: Number(varian.stok_efektif ?? produk.stok_efektif ?? 0),
                    fotoUrl: varian.foto_url ?? produk.foto_url ?? null,
                    komponen: Array.isArray(varian.komponen)
                        ? varian.komponen
                        : (Array.isArray(produk.komponen) ? produk.komponen : []),
                    deskripsi: varian.deskripsi ?? produk.deskripsi ?? null,
                }));
            }

            return sumber.map((varian) => ({
                tipeItem: 'Satuan',
                idBarang: varian.id_barang ?? produk.id_barang,
                idPaket: null,
                warna: varian.nilai_atribut_1 ?? produk.nilai_atribut_1 ?? null,
                ukuran: varian.nilai_atribut_2 ?? produk.nilai_atribut_2 ?? null,
                atribut3: varian.nilai_atribut_3 ?? produk.nilai_atribut_3 ?? null,
                hargaJualSen: keSen(varian.harga_jual ?? produk.harga_jual),
                stok: Number(varian.stok ?? produk.stok ?? 0),
                fotoUrl: varian.foto_url ?? produk.foto_url ?? null,
                komponen: [],
                deskripsi: varian.deskripsi ?? produk.deskripsi ?? null,
            }));
        },

        get pilihanWarna() {
            const list = Array.isArray(this.varian.baris) ? this.varian.baris : [];

            return [...new Set(list.map((baris) => baris.warna).filter(Boolean))];
        },

        get pilihanUkuran() {
            const list = Array.isArray(this.varian.baris) ? this.varian.baris : [];

            return [...new Set(list.map((baris) => baris.ukuran).filter(Boolean))]
                .sort((a, b) => urutanUkuran(a) - urutanUkuran(b));
        },

        get barisVarianTerpilih() {
            const list = Array.isArray(this.varian.baris) ? this.varian.baris : [];

            return list.find((baris) => (
                (baris.warna ?? null) === (this.varian.warna ?? null)
                && (baris.ukuran ?? null) === (this.varian.ukuran ?? null)
                && (baris.atribut3 ?? null) === (this.varian.atribut3 ?? null)
            )) ?? null;
        },

        get stokVarianTerpilih() {
            return this.barisVarianTerpilih?.stok ?? 0;
        },

        get hargaVarianTerpilih() {
            return formatRupiah(this.barisVarianTerpilih?.hargaJualSen ?? 0);
        },

        get sisaStokVarianTerpilih() {
            const baris = this.barisVarianTerpilih;
            if (!baris) {
                return 0;
            }

            return this.sisaStokTambahan({
                tipeItem: baris.tipeItem,
                idBarang: baris.idBarang,
                idPaket: baris.idPaket,
                stokTersedia: baris.stok,
                komponen: baris.komponen,
            });
        },

        get jumlahVarianDiKeranjang() {
            return Math.max(0, this.stokVarianTerpilih - this.sisaStokVarianTerpilih);
        },

        pilihVarian(atribut, nilai) {
            if (!['warna', 'ukuran', 'atribut3'].includes(atribut)) {
                return;
            }

            this.varian[atribut] = nilai;

            if (!this.barisVarianTerpilih && Array.isArray(this.varian.baris)) {
                const kandidat = this.varian.baris.find((baris) => (
                    (baris[atribut] ?? null) === (nilai ?? null)
                    && (atribut === 'warna' || (baris.warna ?? null) === (this.varian.warna ?? null))
                    && (atribut === 'ukuran' || (baris.ukuran ?? null) === (this.varian.ukuran ?? null))
                )) ?? this.varian.baris.find((baris) => (baris[atribut] ?? null) === (nilai ?? null));

                if (kandidat) {
                    this.varian.warna = kandidat.warna ?? null;
                    this.varian.ukuran = kandidat.ukuran ?? null;
                    this.varian.atribut3 = kandidat.atribut3 ?? null;
                }
            }

            const sisa = this.sisaStokVarianTerpilih;
            if (sisa > 0 && this.varian.jumlah > sisa) {
                this.varian.jumlah = sisa;
            } else if (sisa <= 0) {
                this.varian.jumlah = 1;
            }
        },

        tambahDariModal() {
            const baris = this.barisVarianTerpilih;
            const produk = this.varian.produk;
            const sisa = this.sisaStokVarianTerpilih;

            if (!baris || !produk || sisa <= 0) {
                return;
            }

            const jumlah = Math.min(
                Math.max(1, Number(this.varian.jumlah) || 1),
                sisa,
            );

            if (baris.tipeItem === 'Paket' || produk.jenis === 'Paket') {
                this.tambahItem({
                    tipeItem: 'Paket',
                    idBarang: null,
                    idPaket: baris.idPaket,
                    nama: produk.nama_paket ?? baris.namaPaket,
                    fotoUrl: baris.fotoUrl ?? produk.foto_url ?? null,
                    hargaNormalSen: baris.hargaJualSen,
                    jumlah,
                    varian: (baris.warna || baris.ukuran)
                        ? {
                            warna: baris.warna,
                            ukuran: baris.ukuran,
                            atribut3: null,
                        }
                        : null,
                    stokTersedia: baris.stok,
                    komponen: Array.isArray(baris.komponen) ? baris.komponen : [],
                });

                this.tutupVarian();

                return;
            }

            this.tambahItem({
                tipeItem: 'Satuan',
                idBarang: baris.idBarang,
                idPaket: null,
                nama: produk.nama_barang,
                fotoUrl: baris.fotoUrl ?? produk.foto_url ?? null,
                hargaNormalSen: baris.hargaJualSen,
                jumlah,
                varian: {
                    warna: baris.warna,
                    ukuran: baris.ukuran,
                    atribut3: baris.atribut3,
                },
                stokTersedia: baris.stok,
            });

            this.tutupVarian();
        },

        tambahPaket(paket) {
            if (!paket || Number(paket.stok_efektif ?? 0) <= 0) {
                return;
            }

            this.tambahItem({
                tipeItem: 'Paket',
                idBarang: null,
                idPaket: paket.id_paket,
                nama: paket.nama_paket,
                fotoUrl: paket.foto_url ?? null,
                hargaNormalSen: keSen(paket.harga_paket),
                jumlah: 1,
                varian: null,
                stokTersedia: Number(paket.stok_efektif ?? 0),
                komponen: Array.isArray(paket.komponen) ? paket.komponen : [],
            });
        },

        // ---------------------------------------------------------------
        // Keranjang & Pengaman Batas Stok
        // ---------------------------------------------------------------
        terpakaiBarangDiKeranjang(idBarang, kecualiKunci = null) {
            if (idBarang === null || idBarang === undefined) {
                return 0;
            }

            return this.items.reduce((total, row) => {
                if (kecualiKunci !== null && row.kunci === kecualiKunci) {
                    return total;
                }

                if (row.tipeItem === 'Satuan' && String(row.idBarang) === String(idBarang)) {
                    return total + Number(row.jumlah || 0);
                }

                if (row.tipeItem === 'Paket' && Array.isArray(row.komponen)) {
                    const qtyDalamPaket = row.komponen.reduce((sub, komp) => {
                        if (String(komp.id_barang) !== String(idBarang)) {
                            return sub;
                        }

                        return sub + Math.max(1, Number(komp.jumlah_item ?? 1));
                    }, 0);

                    return total + (Number(row.jumlah || 0) * qtyDalamPaket);
                }

                return total;
            }, 0);
        },

        terpakaiPaketDiKeranjang(idPaket, kecualiKunci = null) {
            if (idPaket === null || idPaket === undefined) {
                return 0;
            }

            return this.items.reduce((total, row) => {
                if (kecualiKunci !== null && row.kunci === kecualiKunci) {
                    return total;
                }

                if (row.tipeItem === 'Paket' && String(row.idPaket) === String(idPaket)) {
                    return total + Number(row.jumlah || 0);
                }

                return total;
            }, 0);
        },

        sisaStokTambahan(item, kecualiKunci = null) {
            const stok = Math.max(0, Number(item?.stokTersedia ?? item?.stok ?? 0));
            if (stok <= 0) {
                return 0;
            }

            if (item?.tipeItem === 'Paket') {
                let batas = Math.max(0, stok - this.terpakaiPaketDiKeranjang(item.idPaket, kecualiKunci));

                if (Array.isArray(item.komponen) && item.komponen.length > 0) {
                    for (const komp of item.komponen) {
                        const qtyPerPaket = Math.max(1, Number(komp.jumlah_item ?? 1));
                        const sisaKomp = Math.max(
                            0,
                            Number(komp.stok_barang ?? 0) - this.terpakaiBarangDiKeranjang(komp.id_barang, kecualiKunci),
                        );
                        batas = Math.min(batas, Math.floor(sisaKomp / qtyPerPaket));
                    }
                }

                return Math.max(0, batas);
            }

            return Math.max(0, stok - this.terpakaiBarangDiKeranjang(item?.idBarang, kecualiKunci));
        },

        maksJumlahItem(item) {
            return this.sisaStokTambahan(item, item?.kunci ?? null);
        },

        bisaTambahJumlah(item) {
            return Number(item?.jumlah || 0) < this.maksJumlahItem(item);
        },

        tambahItem(item) {
            const sisa = this.sisaStokTambahan(item);
            if (sisa <= 0) {
                return;
            }

            const tambahQty = Math.min(Math.max(1, Number(item.jumlah) || 1), sisa);

            const kunci = [
                item.tipeItem,
                item.idBarang ?? item.idPaket,
                item.varian?.warna ?? '',
                item.varian?.ukuran ?? '',
                item.varian?.atribut3 ?? '',
                item.isBonus ? 'bonus' : 'jual',
            ].join('|');

            const ada = this.items.find((baris) => baris.kunci === kunci);

            if (ada) {
                ada.jumlah += tambahQty;
                ada.stokTersedia = Number(item.stokTersedia ?? ada.stokTersedia ?? 0);
                this.pesanError = '';
                this.terapkanDiskon();

                return;
            }

            urutan += 1;

            this.items.push({
                kunci,
                urutan,
                tipeItem: item.tipeItem,
                idBarang: item.idBarang ?? null,
                idPaket: item.idPaket ?? null,
                nama: item.nama ?? '',
                fotoUrl: item.fotoUrl ?? null,
                varian: item.varian ?? null,
                hargaNormalSen: Math.max(0, Math.round(Number(item.hargaNormalSen) || 0)),
                hargaDealSen: Math.max(0, Math.round(Number(item.hargaNormalSen) || 0)),
                jumlah: tambahQty,
                isBonus: Boolean(item.isBonus),
                stokTersedia: Number(item.stokTersedia ?? 0),
                komponen: Array.isArray(item.komponen) ? item.komponen : [],
            });

            this.pesanError = '';
            this.terapkanDiskon();
        },

        ubahJumlah(item, selisih) {
            const maks = Math.max(1, this.maksJumlahItem(item));

            if (selisih > 0) {
                item.jumlah = Math.min(maks, item.jumlah + selisih);
            } else {
                item.jumlah = Math.max(1, item.jumlah + selisih);
            }

            this.pesanError = '';
            this.terapkanDiskon();
        },

        setJumlah(item, nilai) {
            const maks = Math.max(1, this.maksJumlahItem(item));
            item.jumlah = Math.min(maks, Math.max(1, Number(nilai) || 1));
            this.pesanError = '';
            this.terapkanDiskon();
        },

        hapusItem(kunci) {
            this.items = this.items.filter((item) => item.kunci !== kunci);
            this.pesanError = '';
            this.terapkanDiskon();
        },

        kosongkan() {
            this.items = [];
            this.pelanggan = { id: null, nama: '', noHp: '', alamat: '' };
            this.metodePengambilan = 'Diambil';
            this.keranjangTerbuka = false;
            this.nominalBayarSen = 0;
            this.nominalBayarInput = '';
            this.diskonInput = '';
            this.diskon = { mode: 'rupiah', nilai: 0 };
            this.catatanBonus = '';
            this.preview = null;
            this.errorValidasi = {};
            this.pesanError = '';
            this.idempotencyKey = buatIdempotencyKey();
        },

        toggleBonus(item) {
            item.isBonus = !item.isBonus;
            item.hargaDealSen = item.isBonus ? 0 : item.hargaNormalSen;
            this.terapkanDiskon();
        },

        setDiskonNilai(nilai) {
            this.diskonInput = String(nilai ?? '');
            this.diskon.mode = 'rupiah';
            this.diskon.nilai = Math.floor(parseRupiahInput(nilai) / 100);
            this.terapkanDiskon();
        },

        /**
         * Diskon/nego nominal (Rp) didistribusikan ke harga_deal per baris
         * (DECISIONS.md D-02). Baris bonus selalu 0 dan harga_deal
         * dibatasi 0..harga_normal. Server tetap menghitung ulang saat simpan.
         */
        terapkanDiskon() {
            const barisJual = this.items.filter((item) => !item.isBonus);

            if (barisJual.length === 0) {
                this.items.forEach((item) => {
                    item.hargaDealSen = item.isBonus ? 0 : item.hargaNormalSen;
                });

                return;
            }

            const totalNormal = barisJual.reduce(
                (total, item) => total + item.hargaNormalSen * item.jumlah,
                0,
            );
            const targetDiskon = Math.min(
                parseRupiahInput(this.diskon.nilai),
                totalNormal,
            );
            const normalPerBaris = barisJual.map(
                (item) => item.hargaNormalSen * item.jumlah,
            );
            const alokasi = normalPerBaris.map(() => 0);

            // Bagian proporsional (floor) lebih dulu agar tidak ada baris melebihi
            // harga normal, lalu sisa sen dibagikan berurutan sampai target pas.
            barisJual.forEach((_item, indeks) => {
                alokasi[indeks] = Math.min(
                    normalPerBaris[indeks],
                    bulatBagi(targetDiskon * normalPerBaris[indeks], totalNormal),
                );
            });

            let sisaAlokasi = targetDiskon - alokasi.reduce((total, n) => total + n, 0);

            for (let indeks = 0; indeks < alokasi.length && sisaAlokasi > 0; indeks += 1) {
                const kapasitas = normalPerBaris[indeks] - alokasi[indeks];
                const tambahan = Math.min(kapasitas, sisaAlokasi);

                alokasi[indeks] += tambahan;
                sisaAlokasi -= tambahan;
            }

            barisJual.forEach((item, indeks) => {
                const diskonUnit = Math.min(
                    item.hargaNormalSen,
                    bulatBagi(alokasi[indeks], item.jumlah),
                );

                item.hargaDealSen = item.hargaNormalSen - diskonUnit;
            });
        },

        setNominalBayarInput(teks) {
            this.nominalBayarInput = String(teks ?? '');
            this.nominalBayarSen = parseRupiahInput(teks);
        },

        setMetodePengambilan(nilai) {
            this.metodePengambilan = nilai === 'Dikirim' ? 'Dikirim' : 'Diambil';
        },

        bukaKeranjang() {
            this.keranjangTerbuka = true;
        },

        tutupKeranjang() {
            this.keranjangTerbuka = false;
        },

        isiBayarPas() {
            this.nominalBayarSen = this.totalAkhirSen;
            this.nominalBayarInput = this.totalAkhirSen > 0
                ? String(Math.round(this.totalAkhirSen / 100))
                : '';
        },

        setPelanggan(field, nilai) {
            if (!['id', 'nama', 'noHp', 'alamat'].includes(field)) {
                return;
            }

            this.pelanggan[field] = nilai;
        },

        // ---------------------------------------------------------------
        // Payload & AJAX
        // ---------------------------------------------------------------
        payload() {
            const jenis = this.jenisPembayaran === 'Lunas' ? 'Lunas' : 'DP';

            return {
                idempotency_key: this.idempotencyKey,
                id_pelanggan: this.pelanggan.id ?? null,
                jenis_pembayaran: jenis,
                nominal_dibayar: senKeRupiah(this.nominalDibayarEfektifSen),
                status_barang: this.statusBarangAwal,
                catatan_bonus: this.adaBonus ? this.catatanBonus.trim() : null,
                items: this.items.map((item) => ({
                    tipe_item: item.tipeItem,
                    ...(item.tipeItem === 'Paket'
                        ? { id_paket: item.idPaket }
                        : { id_barang: item.idBarang }),
                    jumlah: item.jumlah,
                    harga_deal: item.isBonus ? 0 : senKeRupiah(item.hargaDealSen),
                    is_bonus: item.isBonus,
                })),
            };
        },

        validasiKlien() {
            const error = {};

            if (this.items.length === 0) {
                error.items = 'Keranjang masih kosong.';
            }

            if (this.perluCatatanBonus) {
                error.catatan_bonus = 'Catatan bonus wajib diisi bila ada item bonus.';
            }

            if (!this.namaPelangganTerisi) {
                error.id_pelanggan = 'Nama pelanggan wajib diisi.';
            }

            this.errorValidasi = error;

            return Object.keys(error).length === 0;
        },

        async mintaPreview() {
            if (!this.validasiKlien()) {
                return null;
            }

            this.memproses = true;
            this.pesanError = '';

            try {
                this.preview = await kirimJson(this.urls.preview, this.payload());

                return this.preview;
            } catch (error) {
                this.tanganiError(error);

                return null;
            } finally {
                this.memproses = false;
            }
        },

        async simpan() {
            if (!this.validasiKlien()) {
                return null;
            }

            this.memproses = true;
            this.pesanError = '';
            this.errorValidasi = {};

            try {
                if (this.pelanggan.id === null && this.namaPelangganTerisi && this.urls.pelanggan) {
                    const pelangganResp = await kirimJson(this.urls.pelanggan, {
                        nama_pelanggan: this.pelanggan.nama.trim(),
                        no_hp: this.pelanggan.noHp.trim() || null,
                        alamat: this.pelanggan.alamat.trim() || null,
                    });

                    this.pelanggan.id = pelangganResp?.id_pelanggan ?? null;
                }

                const hasil = await kirimJson(this.urls.store, this.payload());
                this.sukses = hasil?.no_faktur ?? null;

                if (hasil?.id_transaksi && this.urls.transaksi) {
                    window.location.assign(`${this.urls.transaksi}/${hasil.id_transaksi}`);
                } else {
                    const noFaktur = this.sukses;
                    this.kosongkan();
                    this.sukses = noFaktur;
                }

                return hasil;
            } catch (error) {
                this.tanganiError(error);
                this.idempotencyKey = buatIdempotencyKey();

                return null;
            } finally {
                this.memproses = false;
            }
        },

        tanganiError(error) {
            this.pesanError = error?.message ?? 'Terjadi kesalahan. Coba lagi.';
            this.errorValidasi = error?.errors ?? {};
        },

        // ---------------------------------------------------------------
        // Katalog Produk POS
        // ---------------------------------------------------------------
        async init() {
            if (this.urls.katalogData && typeof fetch === 'function') {
                await this.muatKatalog();
            }
        },

        async muatKatalog() {
            this.memuatKatalog = true;
            try {
                const params = new URLSearchParams({
                    jenis: this.jenis,
                    per_page: '500',
                });
                if (this.kategori !== '') params.set('kategori', this.kategori);
                if (this.q.trim() !== '') params.set('q', this.q.trim());

                const res = await fetch(`${this.urls.katalogData}?${params.toString()}`, {
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const json = await res.json();
                const raw = Array.isArray(json.data) ? json.data : [];

                if (this.jenis === 'Paket') {
                    const grouped = new Map();
                    for (const item of raw) {
                        const parsed = uraiNamaPaket(item.nama_paket);
                        const varianItem = {
                            ...item,
                            nama_paket_asli: item.nama_paket,
                            motif: parsed.motif,
                            ukuran: parsed.ukuran,
                        };
                        const key = parsed.baseName || `paket-${item.id_paket}`;
                        if (!grouped.has(key)) {
                            grouped.set(key, {
                                ...item,
                                jenis: 'Paket',
                                nama_paket: parsed.baseName,
                                habis: Number(item.stok_efektif ?? 0) <= 0,
                                varian: [varianItem],
                            });
                        } else {
                            const entry = grouped.get(key);
                            entry.varian.push(varianItem);
                        }
                    }

                    for (const entry of grouped.values()) {
                        entry.varian.sort((a, b) => {
                            const cmpMotif = String(a.motif ?? '').localeCompare(String(b.motif ?? ''), 'id');
                            if (cmpMotif !== 0) return cmpMotif;

                            return urutanUkuran(a.ukuran) - urutanUkuran(b.ukuran);
                        });
                        entry.habis = entry.varian.every((v) => Number(v.stok_efektif ?? 0) <= 0);
                    }

                    this.produkList = Array.from(grouped.values());
                } else {
                    const grouped = new Map();
                    for (const item of raw) {
                        const key = `${item.id_kategori ?? 0}|${item.nama_barang}`;
                        if (!grouped.has(key)) {
                            grouped.set(key, {
                                ...item,
                                jenis: 'Satuan',
                                habis: Number(item.stok ?? 0) <= 0,
                                varian: [item],
                            });
                        } else {
                            const entry = grouped.get(key);
                            entry.varian.push(item);
                            entry.habis = entry.varian.every((v) => Number(v.stok ?? 0) <= 0);
                        }
                    }
                    this.produkList = Array.from(grouped.values());
                }
            } finally {
                this.memuatKatalog = false;
            }
        },

        setJenisKatalog(nilai) {
            if (this.jenis === nilai) return;
            this.jenis = nilai;
            this.muatKatalog();
        },

        setKategoriKatalog(id) {
            this.kategori = id;
            this.muatKatalog();
        },

        pilihKartu(produk) {
            this.bukaVarian(produk);
        },

        rentangHarga(produk) {
            if (!produk) return '';
            const daftar = Array.isArray(produk.varian) && produk.varian.length > 0 ? produk.varian : [produk];
            const harga = daftar.map((v) => Number(v.harga_paket ?? v.harga_jual ?? 0));
            const min = Math.min(...harga);
            const max = Math.max(...harga);
            const fmt = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
            return min === max ? fmt(min) : `${fmt(min)} – ${fmt(max)}`;
        },

        formatSen(sen) {
            return formatRupiah(Number(sen || 0));
        },
    };
}

export default posCart;
