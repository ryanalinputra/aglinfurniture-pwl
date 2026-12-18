<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaFile extends Model
{
    protected $table = 'media_files';

    protected $primaryKey = 'id_media';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'path',
        'mime_type',
        'size_bytes',
        'data_base64',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }
}
