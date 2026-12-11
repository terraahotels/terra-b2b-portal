<?php
declare(strict_types=1);

/**
 * PHPMailer SMTP wrapper (with lightweight native SMTP fallback if vendor/phpmailer is not yet installed).
 */

function load_phpmailer(): bool
{
    static $loaded = null;
    if ($loaded !== null) {
        return $loaded;
    }

    $root = rtrim((string)app_config('root_path'), '/\\');
    $autoload = $root . '/vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
        $loaded = class_exists(\PHPMailer\PHPMailer\PHPMailer::class);
        return $loaded;
    }

    $manualBase = $root . '/vendor/phpmailer/phpmailer/src';
    if (is_file($manualBase . '/PHPMailer.php')) {
        require_once $manualBase . '/Exception.php';
        require_once $manualBase . '/PHPMailer.php';
        require_once $manualBase . '/SMTP.php';
        $loaded = class_exists(\PHPMailer\PHPMailer\PHPMailer::class);
        return $loaded;
    }

    $loaded = false;
    return false;
}

/**
 * Send an email via configured SMTP settings.
 * Returns ['ok' => bool, 'error' => string].
 */
function send_portal_mail(array $toEmails, string $subject, string $htmlBody, string $textBody = '', ?string $replyTo = null, ?string $replyToName = null): array
{
    $recipients = [];
    foreach ($toEmails as $addr) {
        $addr = trim((string)$addr);
        if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
            $recipients[] = $addr;
        }
    }
    if ($recipients === []) {
        return ['ok' => false, 'error' => 'No valid recipient email addresses configured.'];
    }

    $host      = trim(setting('smtp_host', ''));
    $port      = (int)setting('smtp_port', '587');
    $secure    = strtolower(trim(setting('smtp_secure', 'tls')));
    $user      = trim(setting('smtp_user', ''));
    $pass      = decrypt_secret(setting('smtp_pass', ''));
    $fromEmail = trim(setting('mail_from_email', setting('sales_email', 'sales@terraahotels.com')));
    $fromName  = trim(setting('mail_from_name', setting('portal_name', 'Terraa Hotels')));

    if ($textBody === '') {
        $textBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</tr>'], "\n", $htmlBody)));
    }

    if ($host === '') {
        log_error('SMTP host not configured; email not sent', ['subject' => $subject, 'to' => $recipients]);
        return ['ok' => false, 'error' => 'SMTP host is not configured in Admin → Settings → Email & enquiries.'];
    }

    if (load_phpmailer()) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->CharSet  = 'UTF-8';
            $mail->isSMTP();
            $mail->Host     = $host;
            $mail->Port     = $port > 0 ? $port : 587;
            $mail->SMTPAuth = ($user !== '' || $pass !== '');
            $mail->Username = $user;
            $mail->Password = $pass;
            $mail->Timeout  = 12;

            if ($secure === 'ssl' || $port === 465) {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($secure === 'tls') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure  = '';
                $mail->SMTPAutoTLS = false;
            }

            $mail->setFrom($fromEmail, $fromName);
            foreach ($recipients as $rcpt) {
                $mail->addAddress($rcpt);
            }
            if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyTo, (string)($replyToName ?? ''));
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody;
            $mail->send();

            return ['ok' => true, 'error' => ''];
        } catch (Throwable $e) {
            log_error('PHPMailer send failed', ['error' => $e->getMessage(), 'subject' => $subject]);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    // Fallback: native PHP SMTP socket client (so the portal still sends SMTP mail even before `composer install`)
    return send_smtp_fallback($host, $port > 0 ? $port : 587, $secure, $user, $pass, $fromEmail, $fromName, $recipients, $subject, $htmlBody, $textBody, $replyTo);
}

function send_smtp_fallback(
    string $host,
    int $port,
    string $secure,
    string $user,
    string $pass,
    string $fromEmail,
    string $fromName,
    array $recipients,
    string $subject,
    string $htmlBody,
    string $textBody,
    ?string $replyTo
): array {
    $transport = ($secure === 'ssl' || $port === 465) ? 'ssl://' : 'tcp://';
    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, 10);
    if (!$fp) {
        $msg = "SMTP connection failed: {$errstr} ({$errno})";
        log_error($msg, ['host' => $host, 'port' => $port]);
        return ['ok' => false, 'error' => $msg];
    }
    stream_set_timeout($fp, 10);

    $read = static function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = static function (string $command, array $expect) use ($fp, $read): void {
        fwrite($fp, $command . "\r\n");
        $resp = $read();
        $code = (int)substr($resp, 0, 3);
        if (!in_array($code, $expect, true)) {
            throw new RuntimeException('SMTP error after ' . strtok($command, ' ') . ': ' . trim($resp));
        }
    };

    try {
        $greeting = $read();
        if ((int)substr($greeting, 0, 3) !== 220) {
            throw new RuntimeException('Unexpected SMTP greeting: ' . trim($greeting));
        }
        $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $cmd('EHLO ' . $ehloHost, [250]);

        if ($secure === 'tls' && $port !== 465) {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('STARTTLS negotiation failed.');
            }
            $cmd('EHLO ' . $ehloHost, [250]);
        }

        if ($user !== '' || $pass !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($user), [334]);
            $cmd(base64_encode($pass), [235]);
        }

        $cmd('MAIL FROM:<' . $fromEmail . '>', [250]);
        foreach ($recipients as $rcpt) {
            $cmd('RCPT TO:<' . $rcpt . '>', [250, 251]);
        }
        $cmd('DATA', [354]);

        $boundary = 'b_' . bin2hex(random_bytes(12));
        $headers  = [
            'Date: ' . date('r'),
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromEmail . '>',
            'To: ' . implode(', ', $recipients),
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }

        $message = implode("\r\n", $headers) . "\r\n\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($textBody)) . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($htmlBody)) . "\r\n"
            . "--{$boundary}--\r\n.";

        $cmd($message, [250]);
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        fclose($fp);
        log_error('SMTP fallback failed', ['error' => $e->getMessage()]);
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

// ---------------------------------------------------------------------------
// High-level portal email builders
// ---------------------------------------------------------------------------
function email_shell(string $eyebrow, string $title, string $bodyHtml): string
{
    $portalName = e(setting('portal_name', 'Terraa Hotels'));
    return '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#F4F0E8;font-family:Arial,Helvetica,sans-serif;color:#24251F;">'
        . '<div style="max-width:600px;margin:0 auto;background:#FFFFFF;border:1px solid #E6E0D4;border-radius:6px;overflow:hidden;">'
        . '<div style="background:#14232E;color:#FFFFFF;padding:20px 28px;">'
        . '<div style="font-size:10px;font-weight:700;letter-spacing:2px;color:#E6BE55;text-transform:uppercase;">' . e($eyebrow) . '</div>'
        . '<div style="font-size:22px;font-family:Georgia,serif;margin-top:6px;">' . e($title) . '</div>'
        . '</div>'
        . '<div style="padding:28px;font-size:14px;line-height:1.65;color:#4A4B44;">' . $bodyHtml . '</div>'
        . '<div style="background:#F4F0E8;padding:14px 28px;font-size:12px;color:#6B6B63;">' . $portalName . ' · B2B Partner Portal</div>'
        . '</div></body></html>';
}

function send_enquiry_notification(array $enquiry, ?string $hotelName): array
{
    $notifyRaw = setting('notify_emails', setting('sales_email', ''));
    $emails = array_filter(array_map('trim', preg_split('/[,;\s]+/', $notifyRaw) ?: []));

    $hotelLabel = $hotelName ?: 'Any / several hotels';
    $adminUrl   = base_url('/admin/enquiries/' . (int)$enquiry['id']);
    $dates      = trim(($enquiry['check_in'] ?? '') . (($enquiry['check_out'] ?? '') ? ' to ' . $enquiry['check_out'] : ''));

    $rows = [
        'Enquiry ID'    => '#' . (int)$enquiry['id'],
        'Hotel'         => $hotelLabel,
        'Partner name'  => (string)$enquiry['name'],
        'Company'       => (string)$enquiry['company'],
        'Partner type'  => partner_type_label((string)$enquiry['partner_type']),
        'Work email'    => (string)$enquiry['email'],
        'Phone / WA'    => (string)$enquiry['phone'],
        'Dates'         => $dates !== '' ? $dates : 'Not specified',
        'Rooms / guests'=> (string)($enquiry['rooms_guests'] ?: 'Not specified'),
        'Details'       => (string)($enquiry['message'] ?: '—'),
    ];

    $table = '<table style="width:100%;border-collapse:collapse;margin-bottom:20px;">';
    foreach ($rows as $k => $v) {
        $table .= '<tr><td style="padding:8px 10px;border-bottom:1px solid #E6E0D4;font-weight:700;color:#24251F;width:140px;vertical-align:top;">' . e($k) . '</td>'
            . '<td style="padding:8px 10px;border-bottom:1px solid #E6E0D4;color:#4A4B44;">' . nl2br(e($v)) . '</td></tr>';
    }
    $table .= '</table>';
    $table .= '<p style="margin:20px 0 0;"><a href="' . e($adminUrl) . '" style="display:inline-block;padding:12px 20px;background:#A8262C;color:#FFFFFF;text-decoration:none;border-radius:4px;font-weight:700;font-size:13px;">Open in Admin Panel</a></p>';

    $subject = 'New B2B enquiry: ' . $enquiry['company'] . ' — ' . $hotelLabel;
    $html    = email_shell('NEW PARTNER ENQUIRY', $enquiry['company'] . ' (' . $hotelLabel . ')', $table);

    return send_portal_mail($emails, $subject, $html, '', (string)$enquiry['email'], (string)$enquiry['name']);
}

function send_partner_confirmation(array $enquiry, ?string $hotelName): array
{
    $hotelLabel = $hotelName ?: 'our Himachal properties';
    $dates      = trim(($enquiry['check_in'] ?? '') . (($enquiry['check_out'] ?? '') ? ' to ' . $enquiry['check_out'] : ''));

    $body = '<p>Dear ' . e((string)$enquiry['name']) . ',</p>'
        . '<p>Thank you for contacting ' . e(setting('portal_name', 'Terraa Hotels')) . '. We have received your partner rate request and our sales team will reply shortly.</p>'
        . '<div style="background:#F4F0E8;padding:16px 20px;border-radius:4px;margin:18px 0;">'
        . '<strong>Summary of your enquiry (#' . (int)$enquiry['id'] . ')</strong><br>'
        . 'Property: ' . e($hotelLabel) . '<br>'
        . 'Company: ' . e((string)$enquiry['company']) . '<br>'
        . ($dates !== '' ? 'Dates: ' . e($dates) . '<br>' : '')
        . (!empty($enquiry['rooms_guests']) ? 'Rooms / guests: ' . e((string)$enquiry['rooms_guests']) . '<br>' : '')
        . '</div>'
        . '<p style="font-size:12px;color:#6B6B63;">Please note: this is a rate request, not a confirmed booking.</p>';

    $subject = 'We received your partner enquiry — ' . setting('portal_name', 'Terraa Hotels');
    $html    = email_shell('ENQUIRY RECEIVED', 'Thank you — we will be in touch.', $body);

    return send_portal_mail([(string)$enquiry['email']], $subject, $html, '', setting('sales_email', ''));
}

function send_test_email(string $toEmail): array
{
    $body = '<p>This is a test email from the <strong>' . e(setting('portal_name', 'Terraa Hotels')) . '</strong> B2B Partner Portal.</p>'
        . '<p>If you are reading this, your SMTP configuration is working correctly.</p>';
    $html = email_shell('SMTP TEST', 'Email configuration verified', $body);
    return send_portal_mail([$toEmail], 'Test email — Terraa Hotels Partner Portal', $html);
}

function send_broken_links_alert(array $brokenHotels): array
{
    $owners = db()->query("SELECT email FROM admin_users WHERE role = 'owner' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
    if (!$owners) {
        $fallback = setting('sales_email', '');
        if ($fallback !== '') {
            $owners = [$fallback];
        }
    }
    $items = '<ul>';
    foreach ($brokenHotels as $h) {
        $items .= '<li><strong>' . e($h['name']) . '</strong> — ' . e((string)$h['external_url']) . ' (' . e((string)$h['error']) . ')</li>';
    }
    $items .= '</ul>';
    $body = '<p>The nightly external-link check found broken hotel links on the partner portal:</p>'
        . $items
        . '<p><a href="' . e(base_url('/admin/hotels')) . '" style="display:inline-block;padding:10px 18px;background:#A8262C;color:#FFFFFF;text-decoration:none;border-radius:4px;font-weight:700;">Review in Admin</a></p>';
    $html = email_shell('LINK CHECK ALERT', count($brokenHotels) . ' external hotel link(s) broken', $body);
    return send_portal_mail($owners, 'Alert: Broken external hotel links — Terraa Partner Portal', $html);
}

function send_password_reset_email(string $toEmail, string $name, string $resetUrl, bool $isInvite = false): array
{
    if ($isInvite) {
        $body = '<p>Hello ' . e($name) . ',</p>'
            . '<p>You have been invited to the <strong>' . e(setting('portal_name', 'Terraa Hotels')) . '</strong> Partner Portal Admin.</p>'
            . '<p>Click the button below to set your password (this link expires in 1 hour):</p>'
            . '<p style="margin:22px 0;"><a href="' . e($resetUrl) . '" style="display:inline-block;padding:12px 22px;background:#A8262C;color:#FFFFFF;text-decoration:none;border-radius:4px;font-weight:700;">Set your password</a></p>';
        $html = email_shell('PORTAL ADMIN INVITE', 'Set up your admin account', $body);
        return send_portal_mail([$toEmail], 'You are invited to Terraa Hotels Portal Admin', $html);
    }

    $body = '<p>Hello ' . e($name) . ',</p>'
        . '<p>We received a request to reset your admin password. Click the button below within 1 hour:</p>'
        . '<p style="margin:22px 0;"><a href="' . e($resetUrl) . '" style="display:inline-block;padding:12px 22px;background:#A8262C;color:#FFFFFF;text-decoration:none;border-radius:4px;font-weight:700;">Reset password</a></p>'
        . '<p style="font-size:12px;color:#6B6B63;">If you did not request this, you can safely ignore this email.</p>';
    $html = email_shell('PASSWORD RESET', 'Reset your admin password', $body);
    return send_portal_mail([$toEmail], 'Password reset — Terraa Hotels Portal Admin', $html);
}
