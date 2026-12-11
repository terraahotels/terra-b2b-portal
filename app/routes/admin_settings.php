<?php
declare(strict_types=1);

function handle_admin_settings_get(): void
{
    $user = require_role(['owner', 'editor']);
    $isOwner = ($user['role'] === 'owner');

    $tab = trim((string)($_GET['tab'] ?? 'general'));
    $allowedTabs = $isOwner
        ? ['general', 'email', 'external', 'users', 'seo']
        : ['general', 'external', 'seo'];
    if (!in_array($tab, $allowedTabs, true)) {
        $tab = 'general';
    }

    if ($tab === 'users' && $isOwner) {
        redirect('/admin/users');
    }

    render_view('admin/settings', [
        'user'        => $user,
        'isOwner'     => $isOwner,
        'tab'         => $tab,
        'settings'    => all_settings(),
        'hasSmtpPass' => setting('smtp_pass', '') !== '',
    ]);
}

function handle_admin_settings_post(): void
{
    $user = require_role(['owner', 'editor']);
    require_csrf();
    $isOwner = ($user['role'] === 'owner');

    $tab = trim((string)($_POST['tab'] ?? 'general'));
    $allowedTabs = $isOwner
        ? ['general', 'email', 'external', 'seo']
        : ['general', 'external', 'seo'];
    if (!in_array($tab, $allowedTabs, true)) {
        http_response_code(403);
        render_view('admin/forbidden', ['user' => $user]);
        return;
    }

    if ($tab === 'general') {
        $fields = ['portal_name', 'main_site_url', 'sales_email', 'sales_whatsapp', 'hero_headline', 'hero_text'];
        foreach ($fields as $k) {
            save_setting($k, trim((string)($_POST[$k] ?? '')));
        }
        // Optional logo upload
        if (!empty($_FILES['logo_upload']['name']) && ($_FILES['logo_upload']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $res = process_image_upload($_FILES['logo_upload'], 'brand', false);
                save_setting('logo', $res['file']);
            } catch (Throwable $e) {
                flash('error', 'Logo upload failed: ' . $e->getMessage());
            }
        }
        // Optional hero image upload
        if (!empty($_FILES['hero_upload']['name']) && ($_FILES['hero_upload']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $res = process_image_upload($_FILES['hero_upload'], 'brand', false);
                save_setting('hero_image', $res['file']);
            } catch (Throwable $e) {
                flash('error', 'Hero image upload failed: ' . $e->getMessage());
            }
        }
    } elseif ($tab === 'email' && $isOwner) {
        $textKeys = [
            'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user',
            'mail_from_name', 'mail_from_email', 'notify_emails', 'whatsapp_template',
        ];
        foreach ($textKeys as $k) {
            save_setting($k, trim((string)($_POST[$k] ?? '')));
        }
        // Encrypt SMTP password only if a new value was entered (empty = unchanged)
        $newPass = (string)($_POST['smtp_pass'] ?? '');
        if ($newPass !== '') {
            save_setting('smtp_pass', encrypt_secret($newPass));
        }
        save_setting('send_partner_copy', !empty($_POST['send_partner_copy']) ? '1' : '0');
        save_setting('show_whatsapp', !empty($_POST['show_whatsapp']) ? '1' : '0');
    } elseif ($tab === 'external') {
        save_setting('external_url_pattern', trim((string)($_POST['external_url_pattern'] ?? 'https://terraahotels.com/hotels/{slug}')));
        save_setting('external_button_text', trim((string)($_POST['external_button_text'] ?? 'View on main website ↗')));
        save_setting('external_new_tab', !empty($_POST['external_new_tab']) ? '1' : '0');
        save_setting('nightly_link_check', !empty($_POST['nightly_link_check']) ? '1' : '0');
    } elseif ($tab === 'seo') {
        save_setting('seo_home_title', trim((string)($_POST['seo_home_title'] ?? '')));
        save_setting('seo_home_description', trim((string)($_POST['seo_home_description'] ?? '')));
        save_setting('noindex', !empty($_POST['noindex']) ? '1' : '0');
    }

    flash('success', 'Settings saved.');
    redirect('/admin/settings?tab=' . urlencode($tab));
}

function handle_admin_test_email(): void
{
    $user = require_role(['owner']);
    require_csrf();

    $to = trim((string)($_POST['test_to'] ?? $user['email']));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Enter a valid recipient email for the test.');
        redirect('/admin/settings?tab=email');
    }

    $res = send_test_email($to);
    if ($res['ok']) {
        flash('success', 'Test email sent to ' . $to . '.');
    } else {
        flash('error', 'Test email failed: ' . $res['error']);
    }
    redirect('/admin/settings?tab=email');
}
