<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$storagePath = '/tmp/storage';
$bootstrapCachePath = '/tmp/bootstrap/cache';

// Buat folder storage dan bootstrap/cache di /tmp karena filesystem Vercel read-only
foreach ([
    $storagePath . '/framework/views',
    $storagePath . '/framework/cache/data',
    $storagePath . '/framework/sessions',
    $storagePath . '/logs',
    $bootstrapCachePath,
] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

$envOverrides = [
    'APP_STORAGE' => $storagePath,
    'VIEW_COMPILED_PATH' => $storagePath . '/framework/views',
    'APP_SERVICES_CACHE' => $bootstrapCachePath . '/services.php',
    'APP_PACKAGES_CACHE' => $bootstrapCachePath . '/packages.php',
    'APP_CONFIG_CACHE' => $bootstrapCachePath . '/config.php',
    'APP_ROUTES_CACHE' => $bootstrapCachePath . '/routes.php',
    'APP_EVENTS_CACHE' => $bootstrapCachePath . '/events.php',
    'LOG_CHANNEL' => 'stderr',
];

foreach ($envOverrides as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->useStoragePath($storagePath);

$app->handleRequest(Request::capture());