<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function show(string $path): Response
    {
        $normalized = ltrim(trim($path), '/');

        if ($normalized === '' || str_contains($normalized, '..')) {
            abort(404);
        }

        $media = MediaFile::query()->where('path', $normalized)->first();

        if ($media !== null) {
            $binary = base64_decode($media->data_base64, true);

            if ($binary === false) {
                abort(404);
            }

            return response($binary, 200, [
                'Content-Type' => $media->mime_type,
                'Content-Length' => (string) strlen($binary),
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        }

        $disk = Storage::disk('public');
        if ($disk->exists($normalized)) {
            $binary = (string) $disk->get($normalized);
            $mimeType = $disk->mimeType($normalized) ?: 'application/octet-stream';

            return response($binary, 200, [
                'Content-Type' => $mimeType,
                'Content-Length' => (string) strlen($binary),
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        abort(404);
    }
}
