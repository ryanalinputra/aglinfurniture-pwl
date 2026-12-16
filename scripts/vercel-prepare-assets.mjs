import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const projectRoot = path.resolve(__dirname, '..');

const publicStoragePath = path.join(projectRoot, 'public', 'storage');
const sourceAssetsRoot = path.join(projectRoot, 'database', 'seeders', 'assets');
const assetFolders = ['produk', 'paket'];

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

if (!fs.existsSync(sourceAssetsRoot)) {
    console.log('[vercel-prepare-assets] Direktori database/seeders/assets tidak ditemukan; melewati.');
    process.exit(0);
}

let copiedCount = 0;

for (const folder of assetFolders) {
    const sourceDir = path.join(sourceAssetsRoot, folder);
    if (!fs.existsSync(sourceDir)) {
        continue;
    }

    const targetDir = path.join(publicStoragePath, folder);
    fs.mkdirSync(targetDir, { recursive: true });

    for (const entry of fs.readdirSync(sourceDir, { withFileTypes: true })) {
        if (!entry.isFile() || !entry.name.toLowerCase().endsWith('.png')) {
            continue;
        }

        const baseName = path.basename(entry.name, path.extname(entry.name));
        const slugFilename = `aglin-${toLaravelSlug(baseName)}.png`;
        fs.copyFileSync(
            path.join(sourceDir, entry.name),
            path.join(targetDir, slugFilename),
        );
        copiedCount += 1;
    }
}

console.log(`[vercel-prepare-assets] Menyalin ${copiedCount} aset foto produk & paket ke public/storage/.`);

// Hapus aset sumber seeder hanya di container build Vercel agar tidak ikut masuk ke bundle fungsi PHP (>250MB).
if (process.env.VERCEL === '1') {
    fs.rmSync(sourceAssetsRoot, { recursive: true, force: true });
    console.log('[vercel-prepare-assets] Membersihkan database/seeders/assets dari bundle build Vercel.');
}
