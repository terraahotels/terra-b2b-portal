#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Nightly external-link health checker (CLI / Hostinger cron).
 * Usage: php /home/USER/domains/partners.terraahotels.com/cron/check-links.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$appDir = dirname(__DIR__) . '/app';
require_once $appDir . '/db.php';
require_once $appDir . '/helpers.php';
require_once $appDir . '/mailer.php';

if (setting('nightly_link_check', '1') !== '1') {
    echo '[' . date('Y-m-d H:i:s') . "] Nightly link check is disabled in settings.\n";
    exit(0);
}

$pdo = db();
$hotels = $pdo->query(
    "SELECT id, name, external_url, link_status
     FROM hotels
     WHERE link_mode = 'external' AND external_url IS NOT NULL AND external_url != ''
     ORDER BY id ASC"
)->fetchAll();

$newlyBroken = [];
$upd = $pdo->prepare('UPDATE hotels SET link_status = :st, link_checked_at = NOW() WHERE id = :id');

foreach ($hotels as $h) {
    $res    = check_external_link((string)$h['external_url']);
    $status = $res['ok'] ? 'ok' : 'broken';
    $upd->execute([':st' => $status, ':id' => (int)$h['id']]);

    echo sprintf(
        "[%s] #%d %s (%s) => %s (HTTP %d)%s\n",
        date('Y-m-d H:i:s'),
        (int)$h['id'],
        $h['name'],
        $h['external_url'],
        strtoupper($status),
        (int)$res['status'],
        $res['error'] ? ' - ' . $res['error'] : ''
    );

    if ($status === 'broken' && $h['link_status'] !== 'broken') {
        $newlyBroken[] = [
            'id'           => (int)$h['id'],
            'name'         => $h['name'],
            'external_url' => $h['external_url'],
            'error'        => $res['error'] ?: ('HTTP ' . $res['status']),
        ];
    }
}

if ($newlyBroken !== []) {
    $mailRes = send_broken_links_alert($newlyBroken);
    echo '[' . date('Y-m-d H:i:s') . '] Alert email: ' . ($mailRes['ok'] ? 'SENT' : 'FAILED (' . $mailRes['error'] . ')') . "\n";
}

exit(0);
