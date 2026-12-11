<?php
declare(strict_types=1);

function handle_portal_hotel(string $slug): void
{
    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT h.*, d.name AS destination_name, d.slug AS destination_slug
         FROM hotels h
         JOIN destinations d ON d.id = h.destination_id
         WHERE h.slug = :slug
         LIMIT 1'
    );
    $stmt->execute([':slug' => $slug]);
    $hotel = $stmt->fetch();

    $isAdminPreview = isset($_GET['preview']) && current_user() !== null;
    if (!$hotel || ($hotel['status'] !== 'published' && !$isAdminPreview)) {
        http_response_code(404);
        render_view('portal/404');
        return;
    }

    // External mode behaviour
    if ($hotel['link_mode'] === 'external') {
        if ($hotel['link_status'] === 'broken') {
            $enquiryErrors = $_SESSION['_enquiry_errors'] ?? [];
            $enquiryOld    = $_SESSION['_enquiry_old'] ?? [];
            unset($_SESSION['_enquiry_errors'], $_SESSION['_enquiry_old']);

            render_view('portal/hotel_broken', [
                'hotel'           => $hotel,
                'enquiryErrors'   => $enquiryErrors,
                'enquiryOld'      => $enquiryOld,
                'pageTitle'       => $hotel['name'] . ' — ' . setting('portal_name', 'Terraa Hotels'),
                'metaDescription' => (string)$hotel['short_desc'],
                'canonicalUrl'    => base_url('/hotel/' . $hotel['slug']),
                'ogImage'         => $hotel['cover_photo'] ? base_url($hotel['cover_photo']) : base_url(setting('hero_image', '/assets/img/hero.jpg')),
            ]);
            return;
        }

        if (!empty($hotel['external_url']) && filter_var($hotel['external_url'], FILTER_VALIDATE_URL)) {
            redirect((string)$hotel['external_url'], 301);
        }

        http_response_code(404);
        render_view('portal/404');
        return;
    }

    $hotelId = (int)$hotel['id'];

    $photosStmt = $pdo->prepare('SELECT * FROM hotel_photos WHERE hotel_id = :id ORDER BY sort_order ASC, id ASC');
    $photosStmt->execute([':id' => $hotelId]);
    $photos = $photosStmt->fetchAll();

    // If cover_photo is set and not already in gallery, prepend it so gallery always starts cleanly
    $gallery = [];
    if (!empty($hotel['cover_photo'])) {
        $foundCover = false;
        foreach ($photos as $p) {
            if ($p['file'] === $hotel['cover_photo']) {
                $foundCover = true;
                break;
            }
        }
        if (!$foundCover) {
            $gallery[] = [
                'file'     => $hotel['cover_photo'],
                'thumb'    => thumb_path_for($hotel['cover_photo']),
                'alt'      => $hotel['name'],
                'category' => 'cover',
            ];
        }
    }
    foreach ($photos as $p) {
        $gallery[] = [
            'file'     => $p['file'],
            'thumb'    => thumb_path_for($p['file']),
            'alt'      => $p['alt'] ?: $hotel['name'],
            'category' => $p['category'],
        ];
    }

    $roomsStmt = $pdo->prepare('SELECT * FROM hotel_rooms WHERE hotel_id = :id ORDER BY sort_order ASC, id ASC');
    $roomsStmt->execute([':id' => $hotelId]);
    $rooms = $roomsStmt->fetchAll();

    $itemsStmt = $pdo->prepare('SELECT * FROM hotel_items WHERE hotel_id = :id ORDER BY sort_order ASC, id ASC');
    $itemsStmt->execute([':id' => $hotelId]);
    $amenities = [];
    $policies  = [];
    foreach ($itemsStmt->fetchAll() as $item) {
        if ($item['type'] === 'amenity') {
            $amenities[] = $item;
        } else {
            $policies[] = $item;
        }
    }

    $dlStmt = $pdo->prepare('SELECT * FROM hotel_downloads WHERE hotel_id = :id ORDER BY sort_order ASC, id ASC');
    $dlStmt->execute([':id' => $hotelId]);
    $downloads = $dlStmt->fetchAll();

    $enquiryErrors = $_SESSION['_enquiry_errors'] ?? [];
    $enquiryOld    = $_SESSION['_enquiry_old'] ?? [];
    unset($_SESSION['_enquiry_errors'], $_SESSION['_enquiry_old']);

    $ogImage = $hotel['cover_photo']
        ? base_url($hotel['cover_photo'])
        : (!empty($gallery[0]['file']) ? base_url($gallery[0]['file']) : base_url(setting('hero_image', '/assets/img/hero.jpg')));

    $schema = [
        '@context' => 'https://schema.org',
        '@type'    => 'Hotel',
        'name'     => $hotel['name'],
        'description' => $hotel['seo_description'] ?: $hotel['short_desc'],
        'url'      => base_url('/hotel/' . $hotel['slug']),
        'image'    => $ogImage,
        'address'  => [
            '@type'           => 'PostalAddress',
            'addressLocality' => $hotel['destination_name'],
            'addressRegion'   => 'Himachal Pradesh',
            'addressCountry'  => 'IN',
        ],
    ];

    render_view('portal/hotel_detail', [
        'hotel'           => $hotel,
        'gallery'         => $gallery,
        'rooms'           => $rooms,
        'amenities'       => $amenities,
        'policies'        => $policies,
        'downloads'       => $downloads,
        'enquiryErrors'   => $enquiryErrors,
        'enquiryOld'      => $enquiryOld,
        'isAdminPreview'  => $isAdminPreview && $hotel['status'] !== 'published',
        'pageTitle'       => $hotel['seo_title'] ?: ($hotel['name'] . ' — ' . setting('portal_name', 'Terraa Hotels')),
        'metaDescription' => $hotel['seo_description'] ?: (string)$hotel['short_desc'],
        'canonicalUrl'    => base_url('/hotel/' . $hotel['slug']),
        'ogImage'         => $ogImage,
        'jsonLd'          => $schema,
    ]);
}
