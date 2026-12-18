<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function show(string $media): Response
    {
        if (! Str::isUuid($media)) {
            abort(404);
        }

        $file = MediaFile::query()->find($media);

        if ($file === null) {
            abort(404);
        }

        return response($file->data, 200, [
            'Content-Type' => $file->mime_type,
            'Content-Length' => (string) $file->size_bytes,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
