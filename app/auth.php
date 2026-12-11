<?php
declare(strict_types=1);

/**
 * Admin authentication, RBAC, lockout, remember-me, first-run owner bootstrap, and password resets.
 */

function init_session(int $lifetimeSeconds = 0): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    if ($lifetimeSeconds > 0) {
        ini_set('session.gc_maxlifetime', (string)$lifetimeSeconds);
    }

    session_set_cookie_params([
        'lifetime' => $lifetimeSeconds,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('terraa_portal_sid');
    session_start();
}

/**
 * On very first run (when admin_users has 0 rows), seed one owner account from config.php
 * and force a password change on first login.
 */
function ensure_initial_owner(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $count = (int)db()->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
        if ($count > 0) {
            return;
        }
        $email = trim((string)app_config('initial_owner_email', ''));
        $pass  = (string)app_config('initial_owner_password', '');
        $name  = trim((string)app_config('initial_owner_name', 'Terraa Admin'));
        if ($email === '' || $pass === '') {
            return;
        }
        $stmt = db()->prepare(
            'INSERT INTO admin_users (name, email, password_hash, role, is_active, must_change_password)
             VALUES (:name, :email, :hash, :role, 1, 1)'
        );
        $stmt->execute([
            ':name'  => $name,
            ':email' => strtolower($email),
            ':hash'  => password_hash($pass, PASSWORD_DEFAULT),
            ':role'  => 'owner',
        ]);
    } catch (Throwable $e) {
        log_error('Initial owner bootstrap failed', ['error' => $e->getMessage()]);
    }
}

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }

    $id = (int)($_SESSION['admin_user_id'] ?? 0);
    if ($id <= 0) {
        $user = null;
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email, role, is_active, must_change_password, last_login_at FROM admin_users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if (!$row || (int)$row['is_active'] !== 1) {
        unset($_SESSION['admin_user_id']);
        $user = null;
        return null;
    }

    $user = $row;
    return $user;
}

function attempt_login(string $email, string $password, bool $remember = false): array
{
    ensure_initial_owner();

    $email = strtolower(trim($email));
    $stmt  = db()->prepare('SELECT * FROM admin_users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }

    if ((int)$user['is_active'] !== 1) {
        return ['ok' => false, 'error' => 'This account has been disabled. Please contact the portal owner.'];
    }

    if (!empty($user['locked_until'])) {
        $lockedUntil = strtotime((string)$user['locked_until']);
        if ($lockedUntil !== false && $lockedUntil > time()) {
            $mins = (int)ceil(($lockedUntil - time()) / 60);
            return ['ok' => false, 'error' => "Account temporarily locked due to failed attempts. Try again in {$mins} minute(s)."];
        }
    }

    if (!password_verify($password, (string)$user['password_hash'])) {
        $failed = (int)$user['failed_logins'] + 1;
        if ($failed >= 5) {
            $lockUntil = date('Y-m-d H:i:s', time() + 15 * 60);
            db()->prepare('UPDATE admin_users SET failed_logins = :f, locked_until = :lu WHERE id = :id')
                ->execute([':f' => $failed, ':lu' => $lockUntil, ':id' => $user['id']]);
            return ['ok' => false, 'error' => 'Too many failed attempts. Account locked for 15 minutes.'];
        }
        db()->prepare('UPDATE admin_users SET failed_logins = :f WHERE id = :id')
            ->execute([':f' => $failed, ':id' => $user['id']]);
        $left = 5 - $failed;
        return ['ok' => false, 'error' => "Invalid email or password. {$left} attempt(s) remaining before 15-minute lockout."];
    }

    // Success
    if (password_needs_rehash((string)$user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE admin_users SET password_hash = :h WHERE id = :id')
            ->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
    }

    db()->prepare('UPDATE admin_users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = :id')
        ->execute([':id' => $user['id']]);

    if ($remember) {
        $ttl = 30 * 24 * 60 * 60;
        $params = session_get_cookie_params();
        ini_set('session.gc_maxlifetime', (string)$ttl);
        session_regenerate_id(true);
        setcookie(session_name(), session_id(), [
            'expires'  => time() + $ttl,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_regenerate_id(true);
    }

    $_SESSION['admin_user_id'] = (int)$user['id'];
    $_SESSION['_csrf_token']   = bin2hex(random_bytes(32));

    return ['ok' => true, 'user' => $user];
}

function logout_admin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

function require_role(array $roles, bool $allowChangePassword = false): array
{
    $user = current_user();
    if (!$user) {
        redirect('/admin/login');
    }
    if ((int)$user['must_change_password'] === 1 && !$allowChangePassword) {
        redirect('/admin/change-password');
    }
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        render_view('admin/forbidden', ['user' => $user]);
        exit;
    }
    return $user;
}

function user_can(string $role, array $allowed): bool
{
    return in_array($role, $allowed, true);
}

// ---------------------------------------------------------------------------
// Password reset / invite tokens (1 hour validity, stored as SHA-256 hash)
// ---------------------------------------------------------------------------
function create_password_reset_token(int $userId, int $ttlSeconds = 3600): string
{
    $plain = bin2hex(random_bytes(32));
    $hash  = hash('sha256', $plain);
    $exp   = date('Y-m-d H:i:s', time() + $ttlSeconds);

    db()->prepare('INSERT INTO password_resets (admin_user_id, token_hash, expires_at) VALUES (:uid, :th, :exp)')
        ->execute([':uid' => $userId, ':th' => $hash, ':exp' => $exp]);

    return $plain;
}

function find_valid_reset_token(string $plainToken): ?array
{
    if ($plainToken === '' || !ctype_xdigit($plainToken)) {
        return null;
    }
    $hash = hash('sha256', $plainToken);
    $stmt = db()->prepare(
        'SELECT pr.id AS reset_id, pr.admin_user_id, pr.expires_at, u.name, u.email, u.is_active
         FROM password_resets pr
         JOIN admin_users u ON u.id = pr.admin_user_id
         WHERE pr.token_hash = :th AND pr.used_at IS NULL AND pr.expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([':th' => $hash]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['is_active'] !== 1) {
        return null;
    }
    return $row;
}

function consume_reset_token(int $resetId): void
{
    db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id')
        ->execute([':id' => $resetId]);
}
