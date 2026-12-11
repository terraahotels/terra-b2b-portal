<?php
declare(strict_types=1);

function handle_admin_login_get(): void
{
    ensure_initial_owner();
    if (current_user() !== null) {
        redirect('/admin');
    }
    render_view('admin/login', ['error' => '', 'email' => '']);
}

function handle_admin_login_post(): void
{
    require_csrf();
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    $res = attempt_login($email, $password, $remember);
    if (!$res['ok']) {
        render_view('admin/login', ['error' => $res['error'], 'email' => $email]);
        return;
    }

    if ((int)$res['user']['must_change_password'] === 1) {
        flash('warning', 'Please set a new password before continuing.');
        redirect('/admin/change-password');
    }

    redirect('/admin');
}

function handle_admin_logout(): void
{
    require_csrf();
    logout_admin();
    redirect('/admin/login');
}

function handle_forgot_password_get(): void
{
    render_view('admin/forgot_password', ['sent' => false, 'error' => '']);
}

function handle_forgot_password_post(): void
{
    require_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = db()->prepare('SELECT id, name, email, is_active FROM admin_users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        if ($user && (int)$user['is_active'] === 1) {
            $token = create_password_reset_token((int)$user['id'], 3600);
            $url   = base_url('/admin/reset-password?token=' . urlencode($token));
            send_password_reset_email((string)$user['email'], (string)$user['name'], $url, false);
        }
    }

    // Always show same confirmation message to avoid email enumeration
    render_view('admin/forgot_password', ['sent' => true, 'error' => '']);
}

function handle_reset_password_get(): void
{
    $token = trim((string)($_GET['token'] ?? ''));
    $row   = find_valid_reset_token($token);
    render_view('admin/reset_password', [
        'token' => $token,
        'valid' => $row !== null,
        'email' => $row['email'] ?? '',
        'error' => '',
    ]);
}

function handle_reset_password_post(): void
{
    require_csrf();
    $token = trim((string)($_POST['token'] ?? ''));
    $pass1 = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password_confirm'] ?? '');

    $row = find_valid_reset_token($token);
    if (!$row) {
        render_view('admin/reset_password', ['token' => '', 'valid' => false, 'email' => '', 'error' => 'This reset link is invalid or has expired.']);
        return;
    }

    if (strlen($pass1) < 10) {
        render_view('admin/reset_password', ['token' => $token, 'valid' => true, 'email' => $row['email'], 'error' => 'Password must be at least 10 characters.']);
        return;
    }
    if ($pass1 !== $pass2) {
        render_view('admin/reset_password', ['token' => $token, 'valid' => true, 'email' => $row['email'], 'error' => 'Passwords do not match.']);
        return;
    }

    db()->prepare('UPDATE admin_users SET password_hash = :h, must_change_password = 0, failed_logins = 0, locked_until = NULL WHERE id = :id')
        ->execute([':h' => password_hash($pass1, PASSWORD_DEFAULT), ':id' => (int)$row['admin_user_id']]);
    consume_reset_token((int)$row['reset_id']);

    flash('success', 'Your password has been updated. Please log in.');
    redirect('/admin/login');
}

function handle_change_password_get(): void
{
    $user = require_role(['owner', 'editor', 'sales'], true);
    render_view('admin/change_password', ['user' => $user, 'error' => '']);
}

function handle_change_password_post(): void
{
    $user = require_role(['owner', 'editor', 'sales'], true);
    require_csrf();

    $pass1 = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password_confirm'] ?? '');

    if (strlen($pass1) < 10) {
        render_view('admin/change_password', ['user' => $user, 'error' => 'New password must be at least 10 characters.']);
        return;
    }
    if ($pass1 !== $pass2) {
        render_view('admin/change_password', ['user' => $user, 'error' => 'Passwords do not match.']);
        return;
    }

    db()->prepare('UPDATE admin_users SET password_hash = :h, must_change_password = 0 WHERE id = :id')
        ->execute([':h' => password_hash($pass1, PASSWORD_DEFAULT), ':id' => (int)$user['id']]);

    flash('success', 'Password changed successfully.');
    redirect('/admin');
}
