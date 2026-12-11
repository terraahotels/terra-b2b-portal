<?php
declare(strict_types=1);

$user = require_role(['owner', 'editor', 'sales']);
$pdo  = db();

$newEnquiries   = (int)$pdo->query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn();
$monthEnquiries = (int)$pdo->query("SELECT COUNT(*) FROM enquiries WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())")->fetchColumn();
$totalHotels    = (int)$pdo->query('SELECT COUNT(*) FROM hotels')->fetchColumn();
$pubHotels      = (int)$pdo->query("SELECT COUNT(*) FROM hotels WHERE status = 'published'")->fetchColumn();
$extHotels      = (int)$pdo->query("SELECT COUNT(*) FROM hotels WHERE link_mode = 'external'")->fetchColumn();
$brokenExt      = (int)$pdo->query("SELECT COUNT(*) FROM hotels WHERE link_mode = 'external' AND link_status = 'broken'")->fetchColumn();

$latestEnquiries = $pdo->query(
    'SELECT e.id, e.company, e.name, e.partner_type, e.status, e.created_at, h.name AS hotel_name
     FROM enquiries e
     LEFT JOIN hotels h ON h.id = e.hotel_id
     ORDER BY e.created_at DESC
     LIMIT 5'
)->fetchAll();

// Needs attention items
$attention = [];
$hotelStats = $pdo->query(
    "SELECT h.id, h.name, h.status, h.link_mode, h.link_status,
            (SELECT COUNT(*) FROM hotel_photos p WHERE p.hotel_id = h.id) AS photo_count,
            (SELECT COUNT(*) FROM hotel_rooms r WHERE r.hotel_id = h.id) AS room_count,
            (SELECT COUNT(*) FROM hotel_downloads d WHERE d.hotel_id = h.id) AS dl_count
     FROM hotels h
     ORDER BY h.sort_order ASC"
)->fetchAll();

foreach ($hotelStats as $hs) {
    if ($hs['link_mode'] === 'external' && $hs['link_status'] === 'broken') {
        $attention[] = [
            'hotel_id' => (int)$hs['id'],
            'hotel'    => $hs['name'],
            'issue'    => 'External link is broken',
            'badge'    => 'broken',
        ];
    }
    if ($hs['status'] === 'draft' && ((int)$hs['room_count'] === 0 || (int)$hs['dl_count'] === 0)) {
        $missing = [];
        if ((int)$hs['room_count'] === 0) $missing[] = 'rooms';
        if ((int)$hs['dl_count'] === 0) $missing[] = 'downloads';
        $attention[] = [
            'hotel_id' => (int)$hs['id'],
            'hotel'    => $hs['name'],
            'issue'    => 'Draft missing: ' . implode(', ', $missing),
            'badge'    => 'draft',
        ];
    }
    if ($hs['link_mode'] === 'internal' && (int)$hs['photo_count'] < 6) {
        $attention[] = [
            'hotel_id' => (int)$hs['id'],
            'hotel'    => $hs['name'],
            'issue'    => 'Internal page has ' . (int)$hs['photo_count'] . ' photo(s) (recommend 6+)',
            'badge'    => 'internal',
        ];
    }
}

$byHotel = $pdo->query(
    "SELECT COALESCE(h.name, 'Any / several hotels') AS label, COUNT(*) AS cnt
     FROM enquiries e
     LEFT JOIN hotels h ON h.id = e.hotel_id
     GROUP BY label
     ORDER BY cnt DESC
     LIMIT 8"
)->fetchAll();

$byType = $pdo->query(
    'SELECT partner_type, COUNT(*) AS cnt
     FROM enquiries
     GROUP BY partner_type
     ORDER BY cnt DESC'
)->fetchAll();

render_view('admin/dashboard', [
    'user'            => $user,
    'newEnquiries'    => $newEnquiries,
    'monthEnquiries'  => $monthEnquiries,
    'totalHotels'     => $totalHotels,
    'pubHotels'       => $pubHotels,
    'extHotels'       => $extHotels,
    'brokenExt'       => $brokenExt,
    'latestEnquiries' => $latestEnquiries,
    'attention'       => $attention,
    'byHotel'         => $byHotel,
    'byType'          => $byType,
]);
