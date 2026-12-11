<?php
declare(strict_types=1);

function handle_download(int $id): void
{
    $stmt = db()->prepare(
        'SELECT d.*, h.status AS hotel_status, h.slug AS hotel_slug
         FROM hotel_downloads d
         JOIN hotels h ON h.id = d.hotel_id
         WHERE d.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $dl = $stmt->fetch();

    if (!$dl || ($dl['hotel_status'] !== 'published' && current_user() === null)) {
        http_response_code(404);
        render_view('portal/404');
        return;
    }

    $safeFile = basename((string)$dl['file']);
    $fullPath = rtrim((string)app_config('storage_path'), '/\\') . '/downloads/' . $safeFile;
    if (!is_file($fullPath)) {
        http_response_code(404);
        render_view('portal/404');
        return;
    }

    $ext = pathinfo($safeFile, PATHINFO_EXTENSION);
    $downloadName = slugify((string)$dl['hotel_slug'] . '-' . (string)$dl['title']) . ($ext ? '.' . $ext : '');

    header('Content-Type: ' . $dl['mime']);
    header('Content-Length: ' . (string)filesize($fullPath));
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');
    readfile($fullPath);
    exit;
}
