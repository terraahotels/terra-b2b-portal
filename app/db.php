<?php
declare(strict_types=1);

/**
 * PDO singleton connection (utf8mb4, ERRMODE_EXCEPTION, emulate prepares off).
 */
function app_config(?string $key = null, mixed $default = null): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $configFile = __DIR__ . '/config.php';
        if (!is_file($configFile)) {
            http_response_code(503);
            exit('Configuration missing: copy app/config.example.php to app/config.php and set your database credentials.');
        }
        $cfg = require $configFile;
    }
    if ($key === null) {
        return $cfg;
    }
    return $cfg[$key] ?? $default;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = app_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $cfg['db_host'],
        (int)($cfg['db_port'] ?? 3306),
        $cfg['db_name']
    );

    $pdo = new PDO($dsn, (string)$cfg['db_user'], (string)$cfg['db_pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}
