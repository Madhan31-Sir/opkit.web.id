<?php
// Router untuk PHP Built-in Server: php -S 127.0.0.1:8080 router.php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$fullPath = __DIR__ . $path;

// Blokir akses langsung ke direktori sensitif
if (preg_match('#^/(storage|config|src|views)(/|$)#', $path)) {
    http_response_code(403);
    exit('Forbidden');
}

if ($path !== '/' && is_file($fullPath)) {
    return false;
}

require __DIR__ . '/index.php';
