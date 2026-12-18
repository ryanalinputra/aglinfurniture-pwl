<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaStorageService
{
    public const PREFIX = 'media/';

    /**
     * @var array<string, string>
     */
    private const ALLOWED_MIME_BY_EXT = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /**
     * Menyimpan gambar unggahan ke tabel media_files (TiDB/MySQL) dan mengembalikan path referensi.
     */
    public function storeUploadedImage(UploadedFile $foto, string $errorField, string $errorLabel): string
    {
        $ext = strtolower((string) $foto->extension());
        if (! array_key_exists($ext, self::ALLOWED_MIME_BY_EXT)) {
            throw ValidationException::withMessages([
                $errorField => "Format {$errorLabel} harus jpg, jpeg, png, atau webp.",
            ]);
        }

        $realPath = $foto->getRealPath();
        $bytes = is_string($realPath) && $realPath !== '' ? @file_get_contents($realPath) : false;

        if ($bytes === false || $bytes === '') {
            throw ValidationException::withMessages([
                $errorField => "Gagal menyimpan berkas {$errorLabel}.",
            ]);
        }

        $detectedMime = strtolower((string) $foto->getMimeType());
        $mimeType = in_array($detectedMime, ['image/jpeg', 'image/png', 'image/webp'], true)
            ? $detectedMime
            : self::ALLOWED_MIME_BY_EXT[$ext];

        $media = MediaFile::query()->create([
            'id' => Str::uuid()->toString(),
            'mime_type' => $mimeType,
            'size_bytes' => strlen($bytes),
            'data' => $bytes,
        ]);

        return self::PREFIX.$media->id;
    }

    /**
     * Menghapus media dari database (jika prefix media/) atau disk public lokal (aset lama).
     */
    public function delete(?string $path): void
    {
        if (! is_string($path) || trim($path) === '') {
            return;
        }

        if (str_starts_with($path, self::PREFIX)) {
            $id = substr($path, strlen(self::PREFIX));
            if ($id !== '') {
                MediaFile::query()->whereKey($id)->delete();
            }

            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * Menghasilkan URL publik gambar untuk database media maupun path statis legacy.
     */
    public static function url(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, self::PREFIX)) {
            $id = substr($path, strlen(self::PREFIX));

            return $id !== '' ? route('media.show', ['media' => $id], false) : null;
        }

        return Storage::disk('public')->url($path);
    }
}
