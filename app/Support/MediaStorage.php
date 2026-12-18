<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class MediaStorage
{
    private function __construct() {}

    /**
     * Simpan salinan file ke disk public (lokal/testing) dan ke tabel media_files (persisten di TiDB/Vercel).
     */
    public static function storeUploadedFile(string $path, UploadedFile $file): void
    {
        $rawContent = $file->get();
        $mimeType = $file->getMimeType() ?: match (strtolower((string) $file->extension())) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        MediaFile::query()->updateOrCreate(
            ['path' => $path],
            [
                'mime_type' => $mimeType,
                'size_bytes' => strlen($rawContent),
                'data_base64' => base64_encode($rawContent),
            ],
        );
    }

    public static function delete(?string $path): void
    {
        if (! is_string($path) || trim($path) === '') {
            return;
        }

        $normalized = ltrim(trim($path), '/');
        Storage::disk('public')->delete($normalized);
        MediaFile::query()->where('path', $normalized)->delete();
    }

    /**
     * Aset seeder statis (`produk/aglin-*` dan `paket/aglin-*`) dilayani via CDN `/storage/...`,
     * sedangkan file hasil upload runtime dilayani dari database via `/media/...`.
     */
    public static function url(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $normalized = ltrim(trim($path), '/');

        if (str_starts_with($normalized, 'produk/aglin-') || str_starts_with($normalized, 'paket/aglin-')) {
            return Storage::disk('public')->url($normalized);
        }

        return '/media/'.$normalized;
    }
}
