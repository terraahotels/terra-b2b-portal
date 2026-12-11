<?php
declare(strict_types=1);

function handle_admin_users_list(): void
{
    $user  = require_role(['owner']);
    $users = db()->query('SELECT id, name, email, role, is_active, last_login_at, created_at FROM admin_users ORDER BY id ASC')->fetchAll();

    render_view('admin/users', [
        'user'  => $user,
        'users' => $users,
    ]);
}

function handle_admin_users_save(): void
{
    $current = require_role(['owner']);
    require_csrf();
    $pdo = db();

    $action = (string)($_POST['action'] ?? 'invite');

    if ($action === 'invite') {
        $name  = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $role  = (string)($_POST['role'] ?? 'editor');
        if (!in_array($role, ['owner', 'editor', 'sales'], true)) {
            $role = 'editor';
        }
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Please enter a valid name and email address.');
            redirect('/admin/users');
        }

        $exists = $pdo->prepare('SELECT id FROM admin_users WHERE email = :e LIMIT 1');
        $exists->execute([':e' => $email]);
        if ($exists->fetch()) {
            flash('error', 'An admin user with that email already exists.');
            redirect('/admin/users');
        }

        // Random unusable password until user completes emailed set-password link
        $tempHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
        $pdo->prepare(
            'INSERT INTO admin_users (name, email, password_hash, role, is_active, must_change_password)
             VALUES (:name, :email, :hash, :role, 1, 0)'
        )->execute([
            ':name'  => mb_substr($name, 0, 120),
            ':email' => $email,
            ':hash'  => $tempHash,
            ':role'  => $role,
        ]);
        $newId = (int)$pdo->lastInsertId();

        $token    = create_password_reset_token($newId, 3600);
        $resetUrl = base_url('/admin/reset-password?token=' . urlencode($token));
        $mailRes  = send_password_reset_email($email, $name, $resetUrl, true);

        if ($mailRes['ok']) {
            flash('success', "Invited {$name} ({$email}). A set-password link has been emailed.");
        } else {
            flash('warning', "User created, but invite email could not be sent ({$mailRes['error']}). Share this 1-hour setup link manually: {$resetUrl}");
        }
        redirect('/admin/users');
    }

    if ($action === 'update') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $role     = (string)($_POST['role'] ?? 'editor');
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        if (!in_array($role, ['owner', 'editor', 'sales'], true)) {
            $role = 'editor';
        }
        if ($targetId === (int)$current['id'] && ($role !== 'owner' || $isActive === 0)) {
            flash('error', 'You cannot demote or disable your own owner account.');
            redirect('/admin/users');
        }

        $pdo->prepare('UPDATE admin_users SET role = :r, is_active = :a WHERE id = :id')
            ->execute([':r' => $role, ':a' => $isActive, ':id' => $targetId]);

        flash('success', 'Admin user updated.');
        redirect('/admin/users');
    }

    redirect('/admin/users');
}
