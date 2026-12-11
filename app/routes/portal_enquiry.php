<?php
declare(strict_types=1);

function handle_enquiry_submit(): void
{
    require_csrf();

    $returnTo = trim((string)($_POST['return_to'] ?? '/#enquiry'));
    // Prevent open redirect: allow only local relative paths
    if (!str_starts_with($returnTo, '/') || str_starts_with($returnTo, '//')) {
        $returnTo = '/#enquiry';
    }

    // Honeypot check
    if (trim((string)($_POST['website_url'] ?? '')) !== '') {
        redirect('/');
    }

    $pdo = db();
    $ip  = client_ip();

    // Rate limit: 5 enquiries per IP every 10 minutes
    $rlStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM enquiries WHERE ip = :ip AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)'
    );
    $rlStmt->execute([':ip' => $ip]);
    if ((int)$rlStmt->fetchColumn() >= 5) {
        $_SESSION['_enquiry_errors'] = ['_form' => 'Too many enquiries submitted recently. Please wait a few minutes and try again.'];
        $_SESSION['_enquiry_old']    = $_POST;
        redirect($returnTo);
    }

    $hotelIdRaw  = trim((string)($_POST['hotel_id'] ?? ''));
    $hotelId     = ($hotelIdRaw !== '' && ctype_digit($hotelIdRaw) && (int)$hotelIdRaw > 0) ? (int)$hotelIdRaw : null;
    $name        = trim((string)($_POST['name'] ?? ''));
    $company     = trim((string)($_POST['company'] ?? ''));
    $email       = trim((string)($_POST['email'] ?? ''));
    $phone       = trim((string)($_POST['phone'] ?? ''));
    $partnerType = trim((string)($_POST['partner_type'] ?? 'travel_agent'));
    $checkIn     = trim((string)($_POST['check_in'] ?? ''));
    $checkOut    = trim((string)($_POST['check_out'] ?? ''));
    $roomsGuests = trim((string)($_POST['rooms_guests'] ?? ''));
    $message     = trim((string)($_POST['message'] ?? ''));

    $errors = [];

    if ($name === '' || mb_strlen($name) > 120) {
        $errors['name'] = 'Please enter your name (up to 120 characters).';
    }
    if ($company === '' || mb_strlen($company) > 160) {
        $errors['company'] = 'Please enter your agency or company name (up to 160 characters).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors['email'] = 'Please enter a valid work email address.';
    }
    if (!preg_match('/^[0-9+ ]{8,15}$/', $phone)) {
        $errors['phone'] = 'Phone must be 8–15 characters using digits, + and spaces only.';
    }
    if (!array_key_exists($partnerType, partner_type_options())) {
        $errors['partner_type'] = 'Please select a valid partner type.';
    }

    $checkInVal  = null;
    $checkOutVal = null;
    if ($checkIn !== '') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn) || strtotime($checkIn) === false) {
            $errors['check_in'] = 'Enter a valid check-in date.';
        } else {
            $checkInVal = $checkIn;
        }
    }
    if ($checkOut !== '') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut) || strtotime($checkOut) === false) {
            $errors['check_out'] = 'Enter a valid check-out date.';
        } else {
            $checkOutVal = $checkOut;
        }
    }
    if ($checkInVal !== null && $checkOutVal !== null && strtotime($checkOutVal) <= strtotime($checkInVal)) {
        $errors['check_out'] = 'Check-out date must be after check-in date.';
    }

    if (mb_strlen($roomsGuests) > 120) {
        $errors['rooms_guests'] = 'Please keep rooms / guests under 120 characters.';
    }
    if (mb_strlen($message) > 3000) {
        $errors['message'] = 'Details must be under 3000 characters.';
    }

    $hotelName = null;
    if ($hotelId !== null) {
        $hStmt = $pdo->prepare('SELECT id, name FROM hotels WHERE id = :id LIMIT 1');
        $hStmt->execute([':id' => $hotelId]);
        $hRow = $hStmt->fetch();
        if (!$hRow) {
            $hotelId = null;
        } else {
            $hotelName = (string)$hRow['name'];
        }
    }

    if ($errors !== []) {
        $_SESSION['_enquiry_errors'] = $errors;
        $_SESSION['_enquiry_old']    = [
            'hotel_id'     => $hotelIdRaw,
            'name'         => $name,
            'company'      => $company,
            'email'        => $email,
            'phone'        => $phone,
            'partner_type' => $partnerType,
            'check_in'     => $checkIn,
            'check_out'    => $checkOut,
            'rooms_guests' => $roomsGuests,
            'message'      => $message,
        ];
        redirect($returnTo);
    }

    $ins = $pdo->prepare(
        'INSERT INTO enquiries (hotel_id, name, company, email, phone, partner_type, check_in, check_out, rooms_guests, message, status, email_sent, ip, user_agent)
         VALUES (:hotel_id, :name, :company, :email, :phone, :partner_type, :check_in, :check_out, :rooms_guests, :message, :status, 0, :ip, :ua)'
    );
    $ins->execute([
        ':hotel_id'     => $hotelId,
        ':name'         => $name,
        ':company'      => $company,
        ':email'        => $email,
        ':phone'        => $phone,
        ':partner_type' => $partnerType,
        ':check_in'     => $checkInVal,
        ':check_out'    => $checkOutVal,
        ':rooms_guests' => $roomsGuests !== '' ? $roomsGuests : null,
        ':message'      => $message !== '' ? $message : null,
        ':status'       => 'new',
        ':ip'           => $ip,
        ':ua'           => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    ]);

    $enquiryId = (int)$pdo->lastInsertId();
    $enquiry = [
        'id'           => $enquiryId,
        'hotel_id'     => $hotelId,
        'name'         => $name,
        'company'      => $company,
        'email'        => $email,
        'phone'        => $phone,
        'partner_type' => $partnerType,
        'check_in'     => $checkInVal,
        'check_out'    => $checkOutVal,
        'rooms_guests' => $roomsGuests,
        'message'      => $message,
    ];

    // Send team notification email
    $teamResult = send_enquiry_notification($enquiry, $hotelName);
    if ($teamResult['ok']) {
        $pdo->prepare('UPDATE enquiries SET email_sent = 1 WHERE id = :id')->execute([':id' => $enquiryId]);
    } else {
        log_error('Enquiry team notification failed', ['enquiry_id' => $enquiryId, 'error' => $teamResult['error']]);
    }

    // Send partner copy if enabled
    if (setting('send_partner_copy', '1') === '1') {
        $copyResult = send_partner_confirmation($enquiry, $hotelName);
        if (!$copyResult['ok']) {
            log_error('Enquiry partner confirmation failed', ['enquiry_id' => $enquiryId, 'error' => $copyResult['error']]);
        }
    }

    $_SESSION['_thanks_enquiry_id'] = $enquiryId;
    redirect('/enquiry/thanks/' . $enquiryId, 303);
}

function handle_enquiry_thanks(int $id): void
{
    $allowedId = (int)($_SESSION['_thanks_enquiry_id'] ?? 0);
    $enquiry = null;
    $hotelName = 'our Himachal properties';

    if ($allowedId === $id) {
        $stmt = db()->prepare(
            'SELECT e.*, h.name AS hotel_name, h.slug AS hotel_slug
             FROM enquiries e
             LEFT JOIN hotels h ON h.id = e.hotel_id
             WHERE e.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $enquiry = $stmt->fetch() ?: null;
        if ($enquiry && !empty($enquiry['hotel_name'])) {
            $hotelName = (string)$enquiry['hotel_name'];
        }
    }

    $showWhatsapp = setting('show_whatsapp', '1') === '1';
    $salesWa      = trim(setting('sales_whatsapp', ''));
    $waHref       = '';

    if ($showWhatsapp && $salesWa !== '') {
        $tpl = setting(
            'whatsapp_template',
            'Hello Terraa Hotels team, I am {name} from {company}. I just submitted a partner enquiry for {hotel} ({dates}).'
        );
        $dates = 'flexible dates';
        if ($enquiry && (!empty($enquiry['check_in']) || !empty($enquiry['check_out']))) {
            $dates = trim(($enquiry['check_in'] ?? '') . (!empty($enquiry['check_out']) ? ' to ' . $enquiry['check_out'] : ''));
        }
        $filled = strtr($tpl, [
            '{name}'    => $enquiry ? (string)$enquiry['name'] : 'a B2B partner',
            '{company}' => $enquiry ? (string)$enquiry['company'] : 'our agency',
            '{hotel}'   => $hotelName,
            '{dates}'   => $dates,
        ]);
        $waHref = whatsapp_url($salesWa, $filled);
    }

    render_view('portal/enquiry_thanks', [
        'enquiry'         => $enquiry,
        'hotelName'       => $hotelName,
        'showWhatsapp'    => $showWhatsapp && $waHref !== '',
        'waHref'          => $waHref,
        'pageTitle'       => 'Enquiry received — ' . setting('portal_name', 'Terraa Hotels'),
        'metaDescription' => 'Thank you for your B2B partner enquiry.',
        'canonicalUrl'    => base_url('/'),
        'forceNoindex'    => true,
    ]);
}
