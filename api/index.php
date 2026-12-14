<?php

declare(strict_types=1);

$_SERVER['VERCEL'] = $_ENV['VERCEL'] = '1';

// Vercel's filesystem is read-only outside /tmp; ensure Laravel writable paths exist.
foreach ([
    '/tmp/storage/app/private',
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

require __DIR__ . '/../public/index.php';
