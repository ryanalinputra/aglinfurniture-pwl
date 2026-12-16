import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '..');

const publicStoragePath = path.join(projectRoot, 'public', 'storage');
const sourceProdukDir = path.join(projectRoot, 'database', 'seeders', 'assets', 'produk');
const targetProdukDir = path.join(publicStoragePath, 'produk');

function toLaravelSlug(value) {
    return value
        .toLowerCase()
        .replace(/\./g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

// Jangan timpa symlink lokal hasil `php artisan storage:link` di lingkungan development Windows/Linux.
try {
    const stat = fs.lstatSync(publicStoragePath);
    if (stat.isSymbolicLink()) {
        console.log('[vercel-prepare-assets] public/storage adalah symlink lokal; melewati penyalinan statis.');
        process.exit(0);
    }
} catch {
    // Belum ada public/storage — lanjutkan pembuatan direktori statis untuk output Vercel.
}

if (!fs.existsSync(sourceProdukDir)) {
    console.log('[vercel-prepare-assets] Direktori database/seeders/assets/produk tidak ditemukan; melewati.');
    process.exit(0);
}

fs.mkdirSync(targetProdukDir, { recursive: true });

let copiedCount = 0;
for (const entry of fs.readdirSync(sourceProdukDir, { withFileTypes: true })) {
    if (!entry.isFile() || !entry.name.toLowerCase().endsWith('.png')) {
        continue;
    }

    const baseName = path.basename(entry.name, path.extname(entry.name));
    const slugFilename = `aglin-${toLaravelSlug(baseName)}.png`;
    fs.copyFileSync(
        path.join(sourceProdukDir, entry.name),
        path.join(targetProdukDir, slugFilename),
    );
    copiedCount += 1;
}

console.log(`[vercel-prepare-assets] Menyalin ${copiedCount} aset foto produk ke public/storage/produk.`);

// Hapus aset sumber seeder hanya di container build Vercel agar tidak ikut masuk ke bundle fungsi PHP (>250MB).
if (process.env.VERCEL === '1') {
    fs.rmSync(path.join(projectRoot, 'database', 'seeders', 'assets'), { recursive: true, force: true });
    console.log('[vercel-prepare-assets] Membersihkan database/seeders/assets dari bundle build Vercel.');
}
