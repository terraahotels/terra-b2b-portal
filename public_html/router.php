<?php
declare(strict_types=1);

/**
 * Local development router for PHP's built-in web server:
 *   php -S 127.0.0.1:8000 -t public_html public_html/router.php
 */
$uri  = urldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$file = __DIR__ . $uri;

if ($uri !== '/' && is_file($file)) {
    return false; // Let PHP built-in server serve existing static assets
}

require __DIR__ . '/index.php';
