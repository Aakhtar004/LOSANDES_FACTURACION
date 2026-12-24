<?php

declare(strict_types=1);

$root = dirname(__DIR__, 3);
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$publicFile = $root.'/public'.$uri;

if ($uri !== '/' && is_file($publicFile)) {
    return false;
}

$dbName = getenv('DB_DATABASE') ?: 'losandes_e2e_test';
if (getenv('APP_ENV') === 'production' || !preg_match('/^losandes_e2e_[a-z0-9_]+$/i', $dbName)) {
    http_response_code(500);
    echo 'E2E server safety guard triggered: invalid APP_ENV or DB_DATABASE.';
    exit(1);
}

require $root.'/public/index.php';
