<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Buat struktur folder sementara di /tmp agar bisa ditulis oleh Vercel
$storagePath = '/tmp/storage';
foreach ([
    $storagePath . '/framework/views',
    $storagePath . '/framework/cache/data',
    $storagePath . '/framework/sessions',
    $storagePath . '/logs',
] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

putenv('VIEW_COMPILED_PATH=' . $storagePath . '/framework/views');
putenv('LOG_CHANNEL=stderr');
$_ENV['VIEW_COMPILED_PATH'] = $storagePath . '/framework/views';
$_ENV['LOG_CHANNEL'] = 'stderr';

// Muat autoloader dan instance aplikasi Laravel
require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';

// Arahkan storage Laravel ke /tmp/storage sebelum request dijalankan
$app->useStoragePath($storagePath);

// Tangani request masuk
$app->handleRequest(Request::capture());