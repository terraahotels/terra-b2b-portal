<?php
declare(strict_types=1);

function build_enquiries_query(): array
{
    $status = trim((string)($_GET['status'] ?? 'all'));
    if (!in_array($status, ['all', 'new', 'rates_sent', 'confirmed', 'closed'], true)) {
        $status = 'all';
    }
    $q    = trim((string)($_GET['q'] ?? ''));
    $from = trim((string)($_GET['from'] ?? ''));
    $to   = trim((string)($_GET['to'] ?? ''));

    $where  = [];
    $params = [];

    if ($status !== 'all') {
        $where[]           = 'e.status = :status';
        $params[':status'] = $status;
    }
    if ($q !== '') {
        $where[]       = '(e.company LIKE :q1 OR e.email LIKE :q2 OR e.name LIKE :q3)';
        $like          = '%' . $q . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }
    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[]         = 'DATE(e.created_at) >= :from';
        $params[':from'] = $from;
    } else {
        $from = '';
    }
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[]       = 'DATE(e.created_at) <= :to';
        $params[':to'] = $to;
    } else {
        $to = '';
    }

    $sql = 'SELECT e.*, h.name AS hotel_name
            FROM enquiries e
            LEFT JOIN hotels h ON h.id = e.hotel_id';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY e.created_at DESC';

    return [$sql, $params, ['status' => $status, 'q' => $q, 'from' => $from, 'to' => $to]];
}

function handle_admin_enquiries_list(): void
{
    $user = require_role(['owner', 'sales']);
    [$sql, $params, $filters] = build_enquiries_query();

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $enquiries = $stmt->fetchAll();

    render_view('admin/enquiries_list', [
        'user'      => $user,
        'enquiries' => $enquiries,
        'filters'   => $filters,
    ]);
}

function handle_admin_enquiries_detail_fetch(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT e.*, h.name AS hotel_name, h.slug AS hotel_slug
         FROM enquiries e
         LEFT JOIN hotels h ON h.id = e.hotel_id
         WHERE e.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

function handle_admin_enquiry_detail(int $id): void
{
    $user    = require_role(['owner', 'sales']);
    $enquiry = handle_admin_enquiries_detail_fetch($id);
    if (!$enquiry) {
        flash('error', 'Enquiry not found.');
        redirect('/admin/enquiries');
    }

    render_view('admin/enquiry_detail', [
        'user'    => $user,
        'enquiry' => $enquiry,
    ]);
}

function handle_admin_enquiry_status(int $id): void
{
    require_role(['owner', 'sales']);
    require_csrf();

    $status = trim((string)($_POST['status'] ?? 'new'));
    if (!array_key_exists($status, enquiry_status_options())) {
        $status = 'new';
    }
    $note = trim((string)($_POST['internal_note'] ?? ''));

    db()->prepare('UPDATE enquiries SET status = :st, internal_note = :note WHERE id = :id')
        ->execute([
            ':st'   => $status,
            ':note' => $note !== '' ? $note : null,
            ':id'   => $id,
        ]);

    flash('success', 'Enquiry updated.');
    redirect('/admin/enquiries/' . $id);
}

function handle_admin_enquiry_resend(int $id): void
{
    require_role(['owner', 'sales']);
    require_csrf();

    $enquiry = handle_admin_enquiries_detail_fetch($id);
    if (!$enquiry) {
        flash('error', 'Enquiry not found.');
        redirect('/admin/enquiries');
    }

    $res = send_enquiry_notification($enquiry, $enquiry['hotel_name'] ?: null);
    if ($res['ok']) {
        db()->prepare('UPDATE enquiries SET email_sent = 1 WHERE id = :id')->execute([':id' => $id]);
        flash('success', 'Team notification email sent successfully.');
    } else {
        flash('error', 'Could not send notification: ' . $res['error']);
    }

    redirect('/admin/enquiries/' . $id);
}

function handle_admin_enquiries_export(): void
{
    require_role(['owner', 'sales']);
    [$sql, $params] = build_enquiries_query();

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $safeCell = static function (?string $v): string {
        $s = (string)$v;
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $s;
        }
        return $s;
    };

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="terraa-partner-enquiries-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM for Excel
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID', 'Received', 'Status', 'Company', 'Name', 'Email', 'Phone', 'Partner Type', 'Hotel', 'Check-in', 'Check-out', 'Rooms / Guests', 'Message', 'Internal Note']);

    foreach ($rows as $r) {
        fputcsv($out, [
            (int)$r['id'],
            (string)$r['created_at'],
            enquiry_status_label((string)$r['status']),
            $safeCell($r['company']),
            $safeCell($r['name']),
            $safeCell($r['email']),
            $safeCell($r['phone']),
            partner_type_label((string)$r['partner_type']),
            $safeCell($r['hotel_name'] ?: 'Any / several hotels'),
            (string)$r['check_in'],
            (string)$r['check_out'],
            $safeCell($r['rooms_guests']),
            $safeCell($r['message']),
            $safeCell($r['internal_note']),
        ]);
    }
    fclose($out);
    exit;
}
