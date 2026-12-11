<?php
declare(strict_types=1);

$pdo = db();

$destinations = $pdo->query('SELECT id, name, slug FROM destinations ORDER BY sort_order ASC, name ASC')->fetchAll();

$activeDest = trim((string)($_GET['d'] ?? ''));
$validSlugs = array_column($destinations, 'slug');
if ($activeDest !== '' && !in_array($activeDest, $validSlugs, true)) {
    $activeDest = '';
}

$hotels = $pdo->query(
    "SELECT h.*, d.name AS destination_name, d.slug AS destination_slug
     FROM hotels h
     JOIN destinations d ON d.id = h.destination_id
     WHERE h.status = 'published'
     ORDER BY h.sort_order ASC, h.id ASC"
)->fetchAll();

$regularHotels = [];
$comingSoonHotels = [];
foreach ($hotels as $h) {
    if ((int)$h['coming_soon'] === 1) {
        $comingSoonHotels[] = $h;
    } else {
        $regularHotels[] = $h;
    }
}

$allPublishedForSelect = $regularHotels;

$enquiryErrors = $_SESSION['_enquiry_errors'] ?? [];
$enquiryOld    = $_SESSION['_enquiry_old'] ?? [];
unset($_SESSION['_enquiry_errors'], $_SESSION['_enquiry_old']);

render_view('portal/home', [
    'destinations'     => $destinations,
    'activeDest'       => $activeDest,
    'hotels'           => $regularHotels,
    'comingSoonHotels' => $comingSoonHotels,
    'hotelOptions'     => $allPublishedForSelect,
    'enquiryErrors'    => $enquiryErrors,
    'enquiryOld'       => $enquiryOld,
    'pageTitle'        => setting('seo_home_title', setting('portal_name', 'Terraa Hotels') . ' — B2B Partner Portal'),
    'metaDescription'  => setting('seo_home_description', ''),
    'canonicalUrl'     => base_url('/'),
    'ogImage'          => base_url(setting('hero_image', '/assets/img/hero.jpg')),
]);
