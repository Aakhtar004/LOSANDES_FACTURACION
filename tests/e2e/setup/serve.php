<?php

declare(strict_types=1);

/**
 * Starts an isolated PHP built-in server for Playwright E2E tests.
 * Never reads or modifies .env or bootstrap/cache/config.php.
 */

$root = dirname(__DIR__, 3);
$host = getenv('E2E_HOST') ?: '127.0.0.1';
$port = getenv('E2E_PORT') ?: '8015';
$dbHost = getenv('E2E_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('E2E_DB_PORT') ?: '3306';
$dbName = getenv('E2E_DB_DATABASE') ?: 'losandes_e2e_test';
$dbUser = getenv('E2E_DB_USERNAME') ?: 'root';
$dbPass = getenv('E2E_DB_PASSWORD');
if ($dbPass === false) {
    $dbPass = '';
    $envPath = $root.'/.env';
    if (is_file($envPath)) {
        foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (str_starts_with(trim($line), '#')) {
                continue;
            }
            if (preg_match('/^DB_PASSWORD=(.*)$/', $line, $m)) {
                $dbPass = trim($m[1], " \t\"'");
            }
        }
    }
}

if (!preg_match('/^losandes_e2e_[a-z0-9_]+$/i', $dbName)) {
    fwrite(STDERR, "ABORT: Refusing to start E2E server with DB_DATABASE='{$dbName}'.\n");
    exit(1);
}

$envPairs = [
    'APP_ENV' => 'testing',
    'APP_DEBUG' => 'true',
    'APP_URL' => "http://{$host}:{$port}",
    'APP_CONFIG_CACHE' => $root.'/storage/framework/e2e-no-config.php',
    'APP_ROUTES_CACHE' => $root.'/storage/framework/e2e-no-routes.php',
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => $dbHost,
    'DB_PORT' => $dbPort,
    'DB_DATABASE' => $dbName,
    'DB_USERNAME' => $dbUser,
    'DB_PASSWORD' => $dbPass,
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'file',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'log',
];

foreach ($envPairs as $k => $v) {
    putenv("{$k}={$v}");
}

$router = $root.'/tests/e2e/setup/router.php';
$docRoot = $root.'/public';
$cmd = sprintf('%s -S %s:%s -t %s %s', escapeshellarg(PHP_BINARY), $host, $port, escapeshellarg($docRoot), escapeshellarg($router));

passthru($cmd, $exitCode);
exit($exitCode);
