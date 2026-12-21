<?php

/*
|--------------------------------------------------------------------------
| Vercel Serverless Entrypoint — Lunia Cam Backend
|--------------------------------------------------------------------------
|
| Redirects writable Laravel cache/view paths to /tmp and applies safe
| serverless defaults only when not already provided via Vercel Dashboard
| Environment Variables.
|
*/

$serverlessDefaults = [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'VIEW_COMPILED_PATH' => '/tmp',
    'CACHE_STORE' => 'database',
    'SESSION_DRIVER' => 'cookie',
    'QUEUE_CONNECTION' => 'sync',
    'LOG_CHANNEL' => 'stderr',
    'PHOTO_STORAGE_DISK' => 'r2',
    'TRUSTED_PROXIES' => '*',
];

foreach ($serverlessDefaults as $key => $value) {
    if (! array_key_exists($key, $_ENV) && ! array_key_exists($key, $_SERVER) && getenv($key) === false) {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

require __DIR__.'/../public/index.php';
