<?php
declare(strict_types=1);

/**
 * Core helpers: escaping, CSRF, settings, encryption, uploads, SSRF-safe link checker, logging.
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function log_error(string $message, array $context = []): void
{
    $logDir = app_config('storage_path') . '/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    if ($context !== []) {
        $line .= ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    @file_put_contents($logDir . '/app.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function base_url(string $path = ''): string
{
    $base = rtrim((string)app_config('base_url', ''), '/');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base   = $scheme . '://' . $host;
    }
    if ($path === '') {
        return $base;
    }
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $location, int $code = 302): never
{
    header('Location: ' . $location, true, $code);
    exit;
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = str_replace(["'", '’', '`'], '', $text);
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'hotel';
}

function host_from_url(?string $url): string
{
    if (!$url) {
        return '';
    }
    $host = (string)(parse_url($url, PHP_URL_HOST) ?? '');
    return preg_replace('/^www\./i', '', $host) ?? $host;
}

// ---------------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $sessionToken = (string)($_SESSION['_csrf_token'] ?? '');
    if ($sessionToken === '') {
        return false;
    }
    $posted = (string)($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($posted === '') {
        return false;
    }
    return hash_equals($sessionToken, $posted);
}

function require_csrf(bool $json = false): void
{
    if (!csrf_check()) {
        http_response_code(403);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token. Please refresh and try again.']);
            exit;
        }
        echo '<!DOCTYPE html><meta charset="utf-8"><title>403 Forbidden</title><p style="font-family:sans-serif;padding:40px">Session expired or invalid security token. Please go back, refresh the page, and try again.</p>';
        exit;
    }
}

// ---------------------------------------------------------------------------
// Flash messages
// ---------------------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

// ---------------------------------------------------------------------------
// Settings (cached per request)
// ---------------------------------------------------------------------------
function all_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    try {
        $rows = db()->query('SELECT skey, svalue FROM settings')->fetchAll();
        $cache = [];
        foreach ($rows as $row) {
            $cache[$row['skey']] = $row['svalue'];
        }
    } catch (Throwable $e) {
        log_error('Failed loading settings', ['error' => $e->getMessage()]);
        $cache = [];
    }
    return $cache;
}

function setting(string $key, ?string $default = ''): string
{
    $all = all_settings();
    if (!array_key_exists($key, $all) || $all[$key] === null) {
        return (string)$default;
    }
    return (string)$all[$key];
}

function save_setting(string $key, ?string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (skey, svalue) VALUES (:k, :v) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)'
    );
    $stmt->execute([':k' => $key, ':v' => $value]);
    all_settings(true);
}

// ---------------------------------------------------------------------------
// AES-256-GCM encryption for secrets (SMTP password)
// ---------------------------------------------------------------------------
function app_binary_key(): string
{
    $raw = (string)app_config('app_key', '');
    if (ctype_xdigit($raw) && strlen($raw) === 64) {
        return hex2bin($raw);
    }
    return hash('sha256', $raw, true);
}

function encrypt_secret(string $plaintext): string
{
    if ($plaintext === '') {
        return '';
    }
    $key = app_binary_key();
    $iv  = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($ciphertext === false) {
        throw new RuntimeException('Failed to encrypt secret.');
    }
    return base64_encode($iv . $tag . $ciphertext);
}

function decrypt_secret(?string $encoded): string
{
    if ($encoded === null || $encoded === '') {
        return '';
    }
    $bin = base64_decode($encoded, true);
    if ($bin === false || strlen($bin) < 28) {
        return '';
    }
    $iv         = substr($bin, 0, 12);
    $tag        = substr($bin, 12, 16);
    $ciphertext = substr($bin, 28);
    $plaintext  = openssl_decrypt($ciphertext, 'aes-256-gcm', app_binary_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plaintext === false ? '' : $plaintext;
}

// ---------------------------------------------------------------------------
// Formatting & Labels
// ---------------------------------------------------------------------------
function format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / 1048576, 1) . ' MB';
}

function partner_type_options(): array
{
    return [
        'travel_agent'    => 'Travel agent',
        'tour_operator'   => 'Tour operator / DMC',
        'corporate'       => 'Corporate',
        'wedding_planner' => 'Wedding / event planner',
    ];
}

function partner_type_label(string $type): string
{
    return partner_type_options()[$type] ?? ucfirst(str_replace('_', ' ', $type));
}

function enquiry_status_options(): array
{
    return [
        'new'        => 'New',
        'rates_sent' => 'Rates sent',
        'confirmed'  => 'Confirmed',
        'closed'     => 'Closed',
    ];
}

function enquiry_status_label(string $status): string
{
    return enquiry_status_options()[$status] ?? ucfirst($status);
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return substr((string)$ip, 0, 45);
}

function whatsapp_url(string $phone, string $message): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

// ---------------------------------------------------------------------------
// View renderer
// ---------------------------------------------------------------------------
function render_view(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $file = __DIR__ . '/views/' . ltrim($view, '/') . '.php';
    if (!is_file($file)) {
        http_response_code(500);
        echo 'View not found: ' . e($view);
        exit;
    }
    require $file;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------------------------------------------------------------------------
// Image & Download Upload Processors
// ---------------------------------------------------------------------------

/**
 * Validates and re-encodes an uploaded image with GD (max 5 MB, JPG/PNG/WebP).
 * Creates main image (max 1600px wide) and thumbnail (max 400px wide).
 * Returns relative web path like '/uploads/hotels/2/abc123.webp' or throws RuntimeException.
 */
function process_image_upload(array $file, string $subDir, bool $makeThumb = true): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed (code ' . (int)($file['error'] ?? -1) . ').');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Image exceeds the 5 MB size limit.');
    }

    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Invalid uploaded file.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string)$finfo->file($tmp);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG and WebP images are allowed.');
    }

    if (!extension_loaded('gd')) {
        throw new RuntimeException('PHP GD extension is required for image uploads.');
    }

    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmp),
        'image/png'  => @imagecreatefrompng($tmp),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        default      => false,
    };
    if (!$src) {
        throw new RuntimeException('Could not decode image file.');
    }

    $origW = imagesx($src);
    $origH = imagesy($src);
    if ($origW < 1 || $origH < 1) {
        imagedestroy($src);
        throw new RuntimeException('Invalid image dimensions.');
    }

    $targetDir = rtrim((string)app_config('uploads_path'), '/\\') . '/' . trim($subDir, '/\\');
    if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
        imagedestroy($src);
        throw new RuntimeException('Could not create upload directory.');
    }

    $useWebp = function_exists('imagewebp') && $mime !== 'image/png';
    $ext     = $useWebp ? 'webp' : ($mime === 'image/png' ? 'png' : 'jpg');
    $base    = bin2hex(random_bytes(12));
    $mainName  = $base . '.' . $ext;
    $thumbName = $base . '_thumb.' . $ext;

    $saveResized = static function ($srcImg, int $sw, int $sh, int $maxW, string $destPath, string $outExt, bool $preserveAlpha): array {
        $nw = $sw > $maxW ? $maxW : $sw;
        $nh = (int)max(1, round($sh * ($nw / $sw)));
        $dst = imagecreatetruecolor($nw, $nh);
        if ($preserveAlpha) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $trans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, $trans);
        }
        imagecopyresampled($dst, $srcImg, 0, 0, 0, 0, $nw, $nh, $sw, $sh);
        $ok = match ($outExt) {
            'webp' => imagewebp($dst, $destPath, 84),
            'png'  => imagepng($dst, $destPath, 6),
            default => imagejpeg($dst, $destPath, 85),
        };
        imagedestroy($dst);
        if (!$ok) {
            throw new RuntimeException('Failed to write resized image.');
        }
        return [$nw, $nh];
    };

    $preserveAlpha = ($ext === 'png' || $ext === 'webp');
    [$w, $h] = $saveResized($src, $origW, $origH, 1600, $targetDir . '/' . $mainName, $ext, $preserveAlpha);
    if ($makeThumb) {
        $saveResized($src, $origW, $origH, 400, $targetDir . '/' . $thumbName, $ext, $preserveAlpha);
    }
    imagedestroy($src);

    $webPrefix = '/uploads/' . trim($subDir, '/');
    return [
        'file'   => $webPrefix . '/' . $mainName,
        'thumb'  => $makeThumb ? ($webPrefix . '/' . $thumbName) : ($webPrefix . '/' . $mainName),
        'width'  => $w,
        'height' => $h,
    ];
}

function thumb_path_for(string $webPath): string
{
    $dot = strrpos($webPath, '.');
    if ($dot === false) {
        return $webPath;
    }
    $candidate = substr($webPath, 0, $dot) . '_thumb' . substr($webPath, $dot);
    $disk = rtrim((string)app_config('public_path'), '/\\') . $candidate;
    return is_file($disk) ? $candidate : $webPath;
}

/**
 * Validates and stores a PDF or ZIP download (max 20 MB) outside the web root.
 */
function process_download_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed (code ' . (int)($file['error'] ?? -1) . ').');
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 20 * 1024 * 1024) {
        throw new RuntimeException('File must be under 20 MB.');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Invalid uploaded file.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string)$finfo->file($tmp);
    $allowed = [
        'application/pdf'              => 'pdf',
        'application/zip'              => 'zip',
        'application/x-zip-compressed' => 'zip',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only PDF and ZIP files are allowed.');
    }

    $ext = $allowed[$mime];
    $dir = rtrim((string)app_config('storage_path'), '/\\') . '/downloads';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new RuntimeException('Could not create downloads storage directory.');
    }

    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($tmp, $dir . '/' . $stored)) {
        throw new RuntimeException('Failed to store uploaded file.');
    }

    return [
        'file'       => $stored,
        'mime'       => $ext === 'pdf' ? 'application/pdf' : 'application/zip',
        'size_bytes' => $size,
    ];
}

// ---------------------------------------------------------------------------
// SSRF-safe external link checker
// ---------------------------------------------------------------------------
function is_public_url(string $url): array
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return [false, 'Invalid URL format.'];
    }
    $parts  = parse_url($url);
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return [false, 'Only HTTP and HTTPS URLs are allowed.'];
    }
    $host = (string)($parts['host'] ?? '');
    if ($host === '') {
        return [false, 'URL is missing a host.'];
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ips = [$host];
    } else {
        $ips = [];
        $recordsA = @dns_get_record($host, DNS_A);
        if (is_array($recordsA)) {
            foreach ($recordsA as $r) {
                if (!empty($r['ip'])) {
                    $ips[] = $r['ip'];
                }
            }
        }
        $recordsAAAA = @dns_get_record($host, DNS_AAAA);
        if (is_array($recordsAAAA)) {
            foreach ($recordsAAAA as $r) {
                if (!empty($r['ipv6'])) {
                    $ips[] = $r['ipv6'];
                }
            }
        }
        if ($ips === []) {
            $fallback = @gethostbynamel($host);
            if (is_array($fallback)) {
                $ips = $fallback;
            }
        }
    }

    if ($ips === []) {
        return [false, 'Could not resolve host DNS.'];
    }

    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return [false, 'Blocked: target resolves to a private or reserved IP address.'];
        }
    }

    return [true, ''];
}

function check_external_link(string $url): array
{
    [$safe, $reason] = is_public_url($url);
    if (!$safe) {
        return ['ok' => false, 'status' => 0, 'title' => '', 'error' => $reason];
    }

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'title' => '', 'error' => 'cURL extension is not available.'];
    }

    $runRequest = static function (string $targetUrl, bool $headOnly): array {
        $body = '';
        $ch   = curl_init($targetUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT      => 'TerraaHotelsPartnerPortalBot/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_NOBODY         => $headOnly,
            CURLOPT_HEADER         => false,
            CURLOPT_WRITEFUNCTION  => static function ($ch, string $chunk) use (&$body): int {
                $remaining = 65536 - strlen($body);
                if ($remaining > 0) {
                    $body .= substr($chunk, 0, $remaining);
                }
                // Stop reading after 64 KB
                return strlen($body) >= 65536 ? 0 : strlen($chunk);
            },
        ]);

        $redirectUrl = '';
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($ch, string $headerLine) use (&$redirectUrl): int {
            if (stripos($headerLine, 'Location:') === 0) {
                $redirectUrl = trim(substr($headerLine, 9));
            }
            return strlen($headerLine);
        });

        curl_exec($ch);
        $errno  = curl_errno($ch);
        $err    = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        // CURLE_WRITE_ERROR (23) is expected when we intentionally stop at 64 KB
        if ($errno !== 0 && $errno !== 23) {
            return ['status' => 0, 'body' => '', 'redirect' => '', 'error' => $err];
        }
        return ['status' => $status, 'body' => $body, 'redirect' => $redirectUrl, 'error' => ''];
    };

    // Follow up to 5 redirects manually so EVERY redirect hop is SSRF-checked
    $resolveChain = static function (string $startUrl, bool $headOnly) use ($runRequest): array {
        $current = $startUrl;
        for ($hop = 0; $hop <= 5; $hop++) {
            [$hopSafe, $hopReason] = is_public_url($current);
            if (!$hopSafe) {
                return ['status' => 0, 'body' => '', 'error' => $hopReason];
            }
            $res = $runRequest($current, $headOnly);
            if ($res['error'] !== '') {
                return $res;
            }
            if ($res['status'] >= 300 && $res['status'] < 400 && $res['redirect'] !== '') {
                $next = $res['redirect'];
                if (!preg_match('#^https?://#i', $next)) {
                    $p = parse_url($current);
                    $origin = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '');
                    $next = str_starts_with($next, '/') ? ($origin . $next) : ($origin . '/' . $next);
                }
                $current = $next;
                continue;
            }
            return $res;
        }
        return ['status' => 0, 'body' => '', 'error' => 'Too many redirects (max 5).'];
    };

    // Try HEAD first; fall back to GET to retrieve <title> or if HEAD is rejected
    $res = $resolveChain($url, true);
    if ($res['status'] === 0 || $res['status'] >= 400 || $res['status'] === 405) {
        $res = $resolveChain($url, false);
    } elseif ($res['status'] >= 200 && $res['status'] < 400) {
        // HEAD succeeded; fetch first 64 KB with GET to read <title>
        $getRes = $resolveChain($url, false);
        if ($getRes['status'] >= 200 && $getRes['status'] < 400) {
            $res = $getRes;
        }
    }

    if ($res['error'] !== '') {
        return ['ok' => false, 'status' => 0, 'title' => '', 'error' => $res['error']];
    }

    $ok = ($res['status'] >= 200 && $res['status'] < 400);
    $title = '';
    if ($res['body'] !== '' && preg_match('/<title[^>]*>(.*?)<\/title>/is', $res['body'], $m)) {
        $title = trim(html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($m[1])) ?? '', ENT_QUOTES, 'UTF-8'));
        $title = mb_substr($title, 0, 120);
    }

    return [
        'ok'     => $ok,
        'status' => $res['status'],
        'title'  => $title,
        'error'  => $ok ? '' : ('HTTP ' . $res['status']),
    ];
}
