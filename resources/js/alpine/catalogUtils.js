/**
 * Helper bersama untuk mengurai nama paket bundling & mengurutkan ukuran varian.
 */
export function uraiNamaPaket(namaPaket) {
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

export function urutanUkuran(ukuran) {
    const match = String(ukuran ?? '').match(/\d+/);

    return match ? Number(match[0]) : Number.MAX_SAFE_INTEGER;
}
