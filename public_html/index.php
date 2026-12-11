<?php
declare(strict_types=1);

/**
 * Terraa Hotels B2B Partner Portal — Front Controller & Router
 */

$appDir = dirname(__DIR__) . '/app';
require_once $appDir . '/db.php';
require_once $appDir . '/helpers.php';
require_once $appDir . '/auth.php';
require_once $appDir . '/mailer.php';

// Error handling (production: display_errors Off, log to /storage/logs/app.log)
$isProd = app_config('env', 'production') === 'production';
ini_set('display_errors', $isProd ? '0' : '1');
ini_set('log_errors', '1');
$logDir = app_config('storage_path') . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
ini_set('error_log', $logDir . '/app.log');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $e) use ($isProd): void {
    log_error('Uncaught exception: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);
    http_response_code(500);
    if ($isProd) {
        echo '<!DOCTYPE html><meta charset="utf-8"><title>Something went wrong</title><body style="font-family:sans-serif;background:#F4F0E8;color:#24251F;padding:60px 24px;text-align:center"><h1>Something went wrong</h1><p>Please try again in a moment.</p></body>';
    } else {
        echo '<pre>' . e((string)$e) . '</pre>';
    }
    exit;
});

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

init_session();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$rawPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$path = '/' . trim($rawPath, '/');
if ($path === '') {
    $path = '/';
}

// ---------------------------------------------------------------------------
// Public & SEO routes
// ---------------------------------------------------------------------------
if ($method === 'GET' && $path === '/robots.txt') {
    require $appDir . '/routes/portal_seo.php';
    handle_robots_txt();
    exit;
}
if ($method === 'GET' && $path === '/sitemap.xml') {
    require $appDir . '/routes/portal_seo.php';
    handle_sitemap_xml();
    exit;
}
if ($method === 'GET' && $path === '/') {
    require $appDir . '/routes/portal_home.php';
    exit;
}
if ($method === 'GET' && preg_match('#^/hotel/([a-z0-9-]+)$#', $path, $m)) {
    require $appDir . '/routes/portal_hotel.php';
    handle_portal_hotel($m[1]);
    exit;
}
if ($method === 'POST' && $path === '/enquiry') {
    require $appDir . '/routes/portal_enquiry.php';
    handle_enquiry_submit();
    exit;
}
if ($method === 'GET' && preg_match('#^/enquiry/thanks/(\d+)$#', $path, $m)) {
    require $appDir . '/routes/portal_enquiry.php';
    handle_enquiry_thanks((int)$m[1]);
    exit;
}
if ($method === 'GET' && preg_match('#^/download/(\d+)$#', $path, $m)) {
    require $appDir . '/routes/portal_download.php';
    handle_download((int)$m[1]);
    exit;
}

// ---------------------------------------------------------------------------
// Admin Auth routes
// ---------------------------------------------------------------------------
if ($path === '/admin/login' && ($method === 'GET' || $method === 'POST')) {
    require $appDir . '/routes/admin_auth.php';
    $method === 'POST' ? handle_admin_login_post() : handle_admin_login_get();
    exit;
}
if ($path === '/admin/logout' && $method === 'POST') {
    require $appDir . '/routes/admin_auth.php';
    handle_admin_logout();
    exit;
}
if ($path === '/admin/forgot-password' && ($method === 'GET' || $method === 'POST')) {
    require $appDir . '/routes/admin_auth.php';
    $method === 'POST' ? handle_forgot_password_post() : handle_forgot_password_get();
    exit;
}
if ($path === '/admin/reset-password' && ($method === 'GET' || $method === 'POST')) {
    require $appDir . '/routes/admin_auth.php';
    $method === 'POST' ? handle_reset_password_post() : handle_reset_password_get();
    exit;
}
if ($path === '/admin/change-password' && ($method === 'GET' || $method === 'POST')) {
    require $appDir . '/routes/admin_auth.php';
    $method === 'POST' ? handle_change_password_post() : handle_change_password_get();
    exit;
}

// ---------------------------------------------------------------------------
// Admin Dashboard
// ---------------------------------------------------------------------------
if ($method === 'GET' && $path === '/admin') {
    require $appDir . '/routes/admin_dashboard.php';
    exit;
}

// ---------------------------------------------------------------------------
// Admin Hotels, Photos & Downloads
// ---------------------------------------------------------------------------
if ($method === 'GET' && $path === '/admin/hotels') {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_hotels_list();
    exit;
}
if ($method === 'GET' && $path === '/admin/hotels/new') {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_hotel_editor(null);
    exit;
}
if ($method === 'GET' && preg_match('#^/admin/hotels/(\d+)/edit$#', $path, $m)) {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_hotel_editor((int)$m[1]);
    exit;
}
if ($method === 'POST' && $path === '/admin/hotels/save') {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_hotel_save();
    exit;
}
if ($method === 'POST' && preg_match('#^/admin/hotels/(\d+)/delete$#', $path, $m)) {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_hotel_delete((int)$m[1]);
    exit;
}
if ($method === 'POST' && $path === '/admin/hotels/reorder') {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_hotels_reorder();
    exit;
}
if ($method === 'POST' && $path === '/admin/hotels/check-link') {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_hotel_check_link();
    exit;
}
if ($method === 'POST' && $path === '/admin/photos/upload') {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_photos_upload();
    exit;
}
if ($method === 'POST' && preg_match('#^/admin/photos/(\d+)/delete$#', $path, $m)) {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_photo_delete((int)$m[1]);
    exit;
}
if ($method === 'POST' && $path === '/admin/photos/sort') {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_photos_sort();
    exit;
}
if ($method === 'POST' && $path === '/admin/downloads/upload') {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_download_upload();
    exit;
}
if ($method === 'POST' && preg_match('#^/admin/downloads/(\d+)/delete$#', $path, $m)) {
    require $appDir . '/routes/admin_hotels.php';
    handle_admin_download_delete((int)$m[1]);
    exit;
}

// ---------------------------------------------------------------------------
// Admin Enquiries
// ---------------------------------------------------------------------------
if ($method === 'GET' && $path === '/admin/enquiries') {
    require $appDir . '/routes/admin_enquiries.php';
    handle_admin_enquiries_list();
    exit;
}
if ($method === 'GET' && $path === '/admin/enquiries/export.csv') {
    require $appDir . '/routes/admin_enquiries.php';
    handle_admin_enquiries_export();
    exit;
}
if ($method === 'GET' && preg_match('#^/admin/enquiries/(\d+)$#', $path, $m)) {
    require $appDir . '/routes/admin_enquiries.php';
    handle_admin_enquiry_detail((int)$m[1]);
    exit;
}
if ($method === 'POST' && preg_match('#^/admin/enquiries/(\d+)/status$#', $path, $m)) {
    require $appDir . '/routes/admin_enquiries.php';
    handle_admin_enquiry_status((int)$m[1]);
    exit;
}
if ($method === 'POST' && preg_match('#^/admin/enquiries/(\d+)/resend$#', $path, $m)) {
    require $appDir . '/routes/admin_enquiries.php';
    handle_admin_enquiry_resend((int)$m[1]);
    exit;
}

// ---------------------------------------------------------------------------
// Admin Settings & Users
// ---------------------------------------------------------------------------
if ($path === '/admin/settings' && ($method === 'GET' || $method === 'POST')) {
    require $appDir . '/routes/admin_settings.php';
    $method === 'POST' ? handle_admin_settings_post() : handle_admin_settings_get();
    exit;
}
if ($method === 'POST' && $path === '/admin/settings/test-email') {
    require $appDir . '/routes/admin_settings.php';
    handle_admin_test_email();
    exit;
}
if ($method === 'GET' && $path === '/admin/users') {
    require $appDir . '/routes/admin_users.php';
    handle_admin_users_list();
    exit;
}
if ($method === 'POST' && $path === '/admin/users/save') {
    require $appDir . '/routes/admin_users.php';
    handle_admin_users_save();
    exit;
}

// ---------------------------------------------------------------------------
// 404 Not Found
// ---------------------------------------------------------------------------
http_response_code(404);
render_view('portal/404');
