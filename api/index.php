<?php

declare(strict_types=1);

// Siapkan direktori storage sementara di /tmp agar Laravel berjalan normal pada filesystem read-only Vercel.
$tmpStorageDirs = [
    '/tmp/storage/app/private',
    '/tmp/storage/app/public',
    '/tmp/storage/fonts',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/cache/locks',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
];

foreach ($tmpStorageDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

require __DIR__.'/../public/index.php';
