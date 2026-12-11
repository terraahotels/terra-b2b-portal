<?php
declare(strict_types=1);

function handle_admin_hotels_list(): void
{
    $user = require_role(['owner', 'editor']);
    $pdo  = db();

    $modeFilter = trim((string)($_GET['mode'] ?? 'all'));
    if (!in_array($modeFilter, ['all', 'internal', 'external'], true)) {
        $modeFilter = 'all';
    }
    $q = trim((string)($_GET['q'] ?? ''));

    $stats = [
        'published' => (int)$pdo->query("SELECT COUNT(*) FROM hotels WHERE status = 'published'")->fetchColumn(),
        'internal'  => (int)$pdo->query("SELECT COUNT(*) FROM hotels WHERE link_mode = 'internal'")->fetchColumn(),
        'external'  => (int)$pdo->query("SELECT COUNT(*) FROM hotels WHERE link_mode = 'external'")->fetchColumn(),
        'drafts'    => (int)$pdo->query("SELECT COUNT(*) FROM hotels WHERE status = 'draft'")->fetchColumn(),
    ];

    $where  = [];
    $params = [];
    if ($modeFilter === 'internal' || $modeFilter === 'external') {
        $where[]         = 'h.link_mode = :mode';
        $params[':mode'] = $modeFilter;
    }
    if ($q !== '') {
        $where[]      = '(h.name LIKE :q OR d.name LIKE :q2 OR h.slug LIKE :q3)';
        $like         = '%' . $q . '%';
        $params[':q'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }

    $sql = 'SELECT h.*, d.name AS destination_name,
                   (SELECT COUNT(*) FROM hotel_photos p WHERE p.hotel_id = h.id) AS photo_count,
                   (SELECT COUNT(*) FROM hotel_rooms r WHERE r.hotel_id = h.id) AS room_count,
                   (SELECT COUNT(*) FROM hotel_downloads dl WHERE dl.hotel_id = h.id) AS dl_count
            FROM hotels h
            JOIN destinations d ON d.id = h.destination_id';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY h.sort_order ASC, h.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $hotels = $stmt->fetchAll();

    render_view('admin/hotels_list', [
        'user'       => $user,
        'stats'      => $stats,
        'hotels'     => $hotels,
        'modeFilter' => $modeFilter,
        'q'          => $q,
    ]);
}

function handle_admin_hotel_editor(?int $id): void
{
    $user = require_role(['owner', 'editor']);
    $pdo  = db();

    $destinations = $pdo->query('SELECT id, name, slug FROM destinations ORDER BY sort_order ASC, name ASC')->fetchAll();

    $hotel = [
        'id'                   => 0,
        'name'                 => '',
        'slug'                 => '',
        'destination_id'       => $destinations[0]['id'] ?? 1,
        'short_desc'           => '',
        'tags'                 => '',
        'cover_photo'          => '',
        'sort_order'           => (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM hotels')->fetchColumn(),
        'status'               => 'draft',
        'coming_soon'          => 0,
        'link_mode'            => 'internal',
        'external_url'         => '',
        'open_new_tab'         => (int)(setting('external_new_tab', '1') === '1'),
        'external_button_text' => '',
        'link_status'          => 'unchecked',
        'link_checked_at'      => null,
        'headline'             => '',
        'description'          => '',
        'airport'              => '',
        'rail'                 => '',
        'road_from_delhi'      => '',
        'map_url'              => '',
        'seo_title'            => '',
        'seo_description'      => '',
    ];

    $photos    = [];
    $rooms     = [];
    $amenities = [];
    $policies  = [];
    $downloads = [];

    if ($id !== null && $id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM hotels WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $found = $stmt->fetch();
        if (!$found) {
            flash('error', 'Hotel not found.');
            redirect('/admin/hotels');
        }
        $hotel = $found;

        $pStmt = $pdo->prepare('SELECT * FROM hotel_photos WHERE hotel_id = :id ORDER BY sort_order ASC, id ASC');
        $pStmt->execute([':id' => $id]);
        $photos = $pStmt->fetchAll();

        $rStmt = $pdo->prepare('SELECT * FROM hotel_rooms WHERE hotel_id = :id ORDER BY sort_order ASC, id ASC');
        $rStmt->execute([':id' => $id]);
        $rooms = $rStmt->fetchAll();

        $iStmt = $pdo->prepare('SELECT * FROM hotel_items WHERE hotel_id = :id ORDER BY sort_order ASC, id ASC');
        $iStmt->execute([':id' => $id]);
        foreach ($iStmt->fetchAll() as $it) {
            if ($it['type'] === 'amenity') {
                $amenities[] = $it;
            } else {
                $policies[] = $it;
            }
        }

        $dStmt = $pdo->prepare('SELECT * FROM hotel_downloads WHERE hotel_id = :id ORDER BY sort_order ASC, id ASC');
        $dStmt->execute([':id' => $id]);
        $downloads = $dStmt->fetchAll();
    }

    render_view('admin/hotel_editor', [
        'user'         => $user,
        'destinations' => $destinations,
        'hotel'        => $hotel,
        'photos'       => $photos,
        'rooms'        => $rooms,
        'amenities'    => $amenities,
        'policies'     => $policies,
        'downloads'    => $downloads,
    ]);
}

function handle_admin_hotel_save(): void
{
    require_role(['owner', 'editor']);
    require_csrf();
    $pdo = db();

    $id            = (int)($_POST['id'] ?? 0);
    $name          = trim((string)($_POST['name'] ?? ''));
    $slugInput     = trim((string)($_POST['slug'] ?? ''));
    $slug          = slugify($slugInput !== '' ? $slugInput : $name);
    $destinationId = (int)($_POST['destination_id'] ?? 0);
    $shortDesc     = mb_substr(trim((string)($_POST['short_desc'] ?? '')), 0, 160);
    $tags          = mb_substr(trim((string)($_POST['tags'] ?? '')), 0, 255);
    $sortOrder     = (int)($_POST['sort_order'] ?? 0);
    $comingSoon    = !empty($_POST['coming_soon']) ? 1 : 0;
    $linkMode      = ($_POST['link_mode'] ?? 'internal') === 'external' ? 'external' : 'internal';
    $externalUrl   = trim((string)($_POST['external_url'] ?? ''));
    $openNewTab    = !empty($_POST['open_new_tab']) ? 1 : 0;
    $extBtnText    = mb_substr(trim((string)($_POST['external_button_text'] ?? '')), 0, 60);

    $headline      = mb_substr(trim((string)($_POST['headline'] ?? '')), 0, 255);
    $description   = trim((string)($_POST['description'] ?? ''));
    $airport       = mb_substr(trim((string)($_POST['airport'] ?? '')), 0, 160);
    $rail          = mb_substr(trim((string)($_POST['rail'] ?? '')), 0, 160);
    $roadFromDelhi = mb_substr(trim((string)($_POST['road_from_delhi'] ?? '')), 0, 160);
    $mapUrl        = mb_substr(trim((string)($_POST['map_url'] ?? '')), 0, 500);
    $seoTitle      = mb_substr(trim((string)($_POST['seo_title'] ?? '')), 0, 160);
    $seoDesc       = mb_substr(trim((string)($_POST['seo_description'] ?? '')), 0, 170);

    // Determine target status from submit button or visibility toggle
    $action = (string)($_POST['save_action'] ?? 'save');
    if ($action === 'publish') {
        $status = 'published';
    } elseif ($action === 'draft') {
        $status = 'draft';
    } else {
        $status = !empty($_POST['is_published']) ? 'published' : 'draft';
    }

    if ($name === '' || $shortDesc === '' || $destinationId <= 0) {
        flash('error', 'Hotel name, destination and short description are required.');
        redirect($id > 0 ? "/admin/hotels/{$id}/edit" : '/admin/hotels/new');
    }

    // Ensure unique slug
    $slugStmt = $pdo->prepare('SELECT id FROM hotels WHERE slug = :slug AND id != :id LIMIT 1');
    $slugStmt->execute([':slug' => $slug, ':id' => $id]);
    if ($slugStmt->fetch()) {
        $slug .= '-' . ($id > 0 ? $id : random_int(10, 99));
    }

    $existing = null;
    if ($id > 0) {
        $exStmt = $pdo->prepare('SELECT * FROM hotels WHERE id = :id LIMIT 1');
        $exStmt->execute([':id' => $id]);
        $existing = $exStmt->fetch() ?: null;
    }

    // Validate publishing rules
    $warnings = [];
    if ($status === 'published') {
        if ($linkMode === 'external') {
            $isHttpsUrl = filter_var($externalUrl, FILTER_VALIDATE_URL) !== false
                && strtolower((string)parse_url($externalUrl, PHP_URL_SCHEME)) === 'https';
            if (!$isHttpsUrl) {
                flash('error', 'To publish in External mode, please enter a valid https:// URL.');
                $status = 'draft';
            }
        } else {
            $hasCoverUpload = !empty($_FILES['cover_photo']['name']) && ($_FILES['cover_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
            $existingCover  = $existing['cover_photo'] ?? '';
            $photoCount = 0;
            if ($id > 0) {
                $pcStmt = $pdo->prepare('SELECT COUNT(*) FROM hotel_photos WHERE hotel_id = :id');
                $pcStmt->execute([':id' => $id]);
                $photoCount = (int)$pcStmt->fetchColumn();
            }
            $totalPhotos = $photoCount + (($hasCoverUpload || $existingCover !== '') ? 1 : 0);

            if ($description === '' || $totalPhotos < 1) {
                flash('error', 'To publish in Internal mode, add a hotel description and at least 1 photo (cover or gallery). Saved as draft.');
                $status = 'draft';
            } else {
                if ($photoCount < 6) {
                    $warnings[] = 'Published, but this hotel has fewer than 6 gallery photos (' . $photoCount . ').';
                }
                $roomNames = array_filter(array_map('trim', (array)($_POST['room_name'] ?? [])));
                if ($roomNames === []) {
                    $warnings[] = 'Published, but no room types have been added yet.';
                }
            }
        }
    }

    // Insert or update main hotel record (switching modes NEVER deletes internal content)
    $linkStatus    = $existing['link_status'] ?? 'unchecked';
    $linkCheckedAt = $existing['link_checked_at'] ?? null;
    if ($existing && (string)$existing['external_url'] !== $externalUrl) {
        $linkStatus    = 'unchecked';
        $linkCheckedAt = null;
    }

    if ($id > 0 && $existing) {
        $upd = $pdo->prepare(
            'UPDATE hotels SET
                name = :name, slug = :slug, destination_id = :dest, short_desc = :sdesc, tags = :tags,
                sort_order = :ord, status = :status, coming_soon = :soon,
                link_mode = :lmode, external_url = :eurl, open_new_tab = :ntab, external_button_text = :ebtn,
                link_status = :lstat, link_checked_at = :lchk,
                headline = :head, description = :descr, airport = :air, rail = :rail, road_from_delhi = :road,
                map_url = :map, seo_title = :stitle, seo_description = :smetadesc
             WHERE id = :id'
        );
        $upd->execute([
            ':name'      => $name,
            ':slug'      => $slug,
            ':dest'      => $destinationId,
            ':sdesc'     => $shortDesc,
            ':tags'      => $tags !== '' ? $tags : null,
            ':ord'       => $sortOrder,
            ':status'    => $status,
            ':soon'      => $comingSoon,
            ':lmode'     => $linkMode,
            ':eurl'      => $externalUrl !== '' ? $externalUrl : null,
            ':ntab'      => $openNewTab,
            ':ebtn'      => $extBtnText !== '' ? $extBtnText : null,
            ':lstat'     => $linkStatus,
            ':lchk'      => $linkCheckedAt,
            ':head'      => $headline !== '' ? $headline : null,
            ':descr'     => $description !== '' ? $description : null,
            ':air'       => $airport !== '' ? $airport : null,
            ':rail'      => $rail !== '' ? $rail : null,
            ':road'      => $roadFromDelhi !== '' ? $roadFromDelhi : null,
            ':map'       => $mapUrl !== '' ? $mapUrl : null,
            ':stitle'    => $seoTitle !== '' ? $seoTitle : null,
            ':smetadesc' => $seoDesc !== '' ? $seoDesc : null,
            ':id'        => $id,
        ]);
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO hotels (
                name, slug, destination_id, short_desc, tags, sort_order, status, coming_soon,
                link_mode, external_url, open_new_tab, external_button_text,
                headline, description, airport, rail, road_from_delhi, map_url, seo_title, seo_description
             ) VALUES (
                :name, :slug, :dest, :sdesc, :tags, :ord, :status, :soon,
                :lmode, :eurl, :ntab, :ebtn,
                :head, :descr, :air, :rail, :road, :map, :stitle, :smetadesc
             )'
        );
        $ins->execute([
            ':name'      => $name,
            ':slug'      => $slug,
            ':dest'      => $destinationId,
            ':sdesc'     => $shortDesc,
            ':tags'      => $tags !== '' ? $tags : null,
            ':ord'       => $sortOrder,
            ':status'    => $status,
            ':soon'      => $comingSoon,
            ':lmode'     => $linkMode,
            ':eurl'      => $externalUrl !== '' ? $externalUrl : null,
            ':ntab'      => $openNewTab,
            ':ebtn'      => $extBtnText !== '' ? $extBtnText : null,
            ':head'      => $headline !== '' ? $headline : null,
            ':descr'     => $description !== '' ? $description : null,
            ':air'       => $airport !== '' ? $airport : null,
            ':rail'      => $rail !== '' ? $rail : null,
            ':road'      => $roadFromDelhi !== '' ? $roadFromDelhi : null,
            ':map'       => $mapUrl !== '' ? $mapUrl : null,
            ':stitle'    => $seoTitle !== '' ? $seoTitle : null,
            ':smetadesc' => $seoDesc !== '' ? $seoDesc : null,
        ]);
        $id = (int)$pdo->lastInsertId();
    }

    // Handle cover photo upload if provided
    if (!empty($_FILES['cover_photo']['name']) && ($_FILES['cover_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $img = process_image_upload($_FILES['cover_photo'], 'hotels/' . $id, true);
            $pdo->prepare('UPDATE hotels SET cover_photo = :cp WHERE id = :id')
                ->execute([':cp' => $img['file'], ':id' => $id]);
        } catch (Throwable $e) {
            flash('error', 'Cover photo error: ' . $e->getMessage());
        }
    }

    // Update existing photo alt/category metadata if submitted
    if (!empty($_POST['photo_alt']) && is_array($_POST['photo_alt'])) {
        $cats = $_POST['photo_cat'] ?? [];
        $allowedCats = ['cover', 'rooms', 'dining', 'grounds', 'nearby'];
        $pUpd = $pdo->prepare('UPDATE hotel_photos SET alt = :alt, category = :cat WHERE id = :pid AND hotel_id = :hid');
        foreach ($_POST['photo_alt'] as $pid => $altVal) {
            $cat = (string)($cats[$pid] ?? 'rooms');
            if (!in_array($cat, $allowedCats, true)) {
                $cat = 'rooms';
            }
            $pUpd->execute([
                ':alt' => mb_substr(trim((string)$altVal), 0, 160),
                ':cat' => $cat,
                ':pid' => (int)$pid,
                ':hid' => $id,
            ]);
        }
    }

    // Save repeatable rooms (only if rooms section was rendered in form)
    if (isset($_POST['rooms_submitted'])) {
        $pdo->prepare('DELETE FROM hotel_rooms WHERE hotel_id = :id')->execute([':id' => $id]);
        $rNames = (array)($_POST['room_name'] ?? []);
        $rSizes = (array)($_POST['room_size'] ?? []);
        $rOccs  = (array)($_POST['room_occ'] ?? []);
        $rBeds  = (array)($_POST['room_beds'] ?? []);
        $rCnts  = (array)($_POST['room_count'] ?? []);
        $rIns   = $pdo->prepare(
            'INSERT INTO hotel_rooms (hotel_id, name, size, occupancy, beds, room_count, sort_order)
             VALUES (:hid, :name, :size, :occ, :beds, :cnt, :ord)'
        );
        $ord = 1;
        foreach ($rNames as $idx => $rn) {
            $rn = trim((string)$rn);
            if ($rn === '') continue;
            $rIns->execute([
                ':hid'  => $id,
                ':name' => mb_substr($rn, 0, 120),
                ':size' => mb_substr(trim((string)($rSizes[$idx] ?? '')), 0, 40) ?: null,
                ':occ'  => mb_substr(trim((string)($rOccs[$idx] ?? '')), 0, 80) ?: null,
                ':beds' => mb_substr(trim((string)($rBeds[$idx] ?? '')), 0, 80) ?: null,
                ':cnt'  => mb_substr(trim((string)($rCnts[$idx] ?? '')), 0, 20) ?: null,
                ':ord'  => $ord++,
            ]);
        }
    }

    // Save repeatable amenities & policies
    if (isset($_POST['items_submitted'])) {
        $pdo->prepare('DELETE FROM hotel_items WHERE hotel_id = :id')->execute([':id' => $id]);
        $iIns = $pdo->prepare(
            'INSERT INTO hotel_items (hotel_id, type, label, value, sort_order) VALUES (:hid, :type, :lbl, :val, :ord)'
        );

        $amLabels = (array)($_POST['amenity_label'] ?? []);
        $amVals   = (array)($_POST['amenity_value'] ?? []);
        $ord = 1;
        foreach ($amLabels as $idx => $lbl) {
            $lbl = trim((string)$lbl);
            if ($lbl === '') continue;
            $val = trim((string)($amVals[$idx] ?? ''));
            $iIns->execute([
                ':hid'  => $id,
                ':type' => 'amenity',
                ':lbl'  => mb_substr($lbl, 0, 120),
                ':val'  => $val !== '' ? mb_substr($val, 0, 255) : null,
                ':ord'  => $ord++,
            ]);
        }

        $poLabels = (array)($_POST['policy_label'] ?? []);
        $poVals   = (array)($_POST['policy_value'] ?? []);
        $ord = 1;
        foreach ($poLabels as $idx => $lbl) {
            $lbl = trim((string)$lbl);
            if ($lbl === '') continue;
            $val = trim((string)($poVals[$idx] ?? ''));
            $iIns->execute([
                ':hid'  => $id,
                ':type' => 'policy',
                ':lbl'  => mb_substr($lbl, 0, 120),
                ':val'  => $val !== '' ? mb_substr($val, 0, 255) : null,
                ':ord'  => $ord++,
            ]);
        }
    }

    foreach ($warnings as $w) {
        flash('warning', $w);
    }
    flash('success', 'Hotel saved (' . $status . ').');
    redirect('/admin/hotels/' . $id . '/edit');
}

function handle_admin_hotel_delete(int $id): void
{
    require_role(['owner', 'editor']);
    require_csrf();
    db()->prepare('DELETE FROM hotels WHERE id = :id')->execute([':id' => $id]);
    flash('success', 'Hotel deleted.');
    redirect('/admin/hotels');
}

function handle_admin_hotels_reorder(): void
{
    require_role(['owner', 'editor']);
    require_csrf(true);

    $body = json_decode((string)file_get_contents('php://input'), true);
    $order = $body['order'] ?? [];
    if (!is_array($order)) {
        json_response(['ok' => false, 'error' => 'Invalid order payload.'], 400);
    }

    $stmt = db()->prepare('UPDATE hotels SET sort_order = :ord WHERE id = :id');
    foreach (array_values($order) as $idx => $hotelId) {
        $stmt->execute([':ord' => $idx + 1, ':id' => (int)$hotelId]);
    }
    json_response(['ok' => true]);
}

function handle_admin_hotel_check_link(): void
{
    require_role(['owner', 'editor']);
    require_csrf(true);

    $body    = json_decode((string)file_get_contents('php://input'), true);
    $url     = trim((string)($body['url'] ?? $_POST['url'] ?? ''));
    $hotelId = (int)($body['hotel_id'] ?? $_POST['hotel_id'] ?? 0);

    $result = check_external_link($url);

    if ($hotelId > 0) {
        db()->prepare('UPDATE hotels SET link_status = :st, link_checked_at = NOW() WHERE id = :id')
            ->execute([':st' => $result['ok'] ? 'ok' : 'broken', ':id' => $hotelId]);
    }

    json_response($result);
}

function handle_admin_photos_upload(): void
{
    require_role(['owner', 'editor']);
    require_csrf();

    $hotelId = (int)($_POST['hotel_id'] ?? 0);
    if ($hotelId <= 0) {
        flash('error', 'Save the hotel first before uploading gallery photos.');
        redirect('/admin/hotels');
    }

    $category = (string)($_POST['category'] ?? 'rooms');
    if (!in_array($category, ['cover', 'rooms', 'dining', 'grounds', 'nearby'], true)) {
        $category = 'rooms';
    }

    if (empty($_FILES['photos']['name'])) {
        flash('error', 'Please choose one or more image files.');
        redirect("/admin/hotels/{$hotelId}/edit#photos");
    }

    $pdo   = db();
    $maxOrd = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM hotel_photos WHERE hotel_id = {$hotelId}")->fetchColumn();
    $ins   = $pdo->prepare('INSERT INTO hotel_photos (hotel_id, file, alt, category, sort_order) VALUES (:hid, :file, :alt, :cat, :ord)');

    $names = (array)$_FILES['photos']['name'];
    $uploaded = 0;
    $errs = [];

    foreach ($names as $i => $origName) {
        if ($origName === '') continue;
        $single = [
            'name'     => $_FILES['photos']['name'][$i],
            'type'     => $_FILES['photos']['type'][$i],
            'tmp_name' => $_FILES['photos']['tmp_name'][$i],
            'error'    => $_FILES['photos']['error'][$i],
            'size'     => $_FILES['photos']['size'][$i],
        ];
        try {
            $res = process_image_upload($single, 'hotels/' . $hotelId, true);
            $alt = pathinfo((string)$origName, PATHINFO_FILENAME);
            $alt = ucfirst(trim(str_replace(['-', '_'], ' ', $alt)));
            $ins->execute([
                ':hid'  => $hotelId,
                ':file' => $res['file'],
                ':alt'  => mb_substr($alt, 0, 160),
                ':cat'  => $category,
                ':ord'  => ++$maxOrd,
            ]);
            $uploaded++;
        } catch (Throwable $e) {
            $errs[] = $origName . ': ' . $e->getMessage();
        }
    }

    if ($uploaded > 0) {
        flash('success', "Uploaded {$uploaded} photo(s).");
    }
    foreach ($errs as $err) {
        flash('error', $err);
    }
    redirect("/admin/hotels/{$hotelId}/edit#photos");
}

function handle_admin_photo_delete(int $photoId): void
{
    require_role(['owner', 'editor']);
    require_csrf();

    $pdo  = db();
    $stmt = $pdo->prepare('SELECT * FROM hotel_photos WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $photoId]);
    $photo = $stmt->fetch();
    if (!$photo) {
        redirect('/admin/hotels');
    }

    $hotelId = (int)$photo['hotel_id'];
    $pdo->prepare('DELETE FROM hotel_photos WHERE id = :id')->execute([':id' => $photoId]);

    $pub = rtrim((string)app_config('public_path'), '/\\');
    $mainDisk  = $pub . $photo['file'];
    $thumbDisk = $pub . thumb_path_for((string)$photo['file']);
    if (is_file($mainDisk)) @unlink($mainDisk);
    if ($thumbDisk !== $mainDisk && is_file($thumbDisk)) @unlink($thumbDisk);

    flash('success', 'Photo removed.');
    redirect("/admin/hotels/{$hotelId}/edit#photos");
}

function handle_admin_photos_sort(): void
{
    require_role(['owner', 'editor']);
    require_csrf(true);

    $body  = json_decode((string)file_get_contents('php://input'), true);
    $order = $body['order'] ?? [];
    if (!is_array($order)) {
        json_response(['ok' => false], 400);
    }

    $stmt = db()->prepare('UPDATE hotel_photos SET sort_order = :ord WHERE id = :id');
    foreach (array_values($order) as $idx => $pid) {
        $stmt->execute([':ord' => $idx + 1, ':id' => (int)$pid]);
    }
    json_response(['ok' => true]);
}

function handle_admin_download_upload(): void
{
    require_role(['owner', 'editor']);
    require_csrf();

    $hotelId = (int)($_POST['hotel_id'] ?? 0);
    $title   = trim((string)($_POST['download_title'] ?? ''));
    if ($hotelId <= 0) {
        flash('error', 'Save the hotel first before uploading downloads.');
        redirect('/admin/hotels');
    }
    if ($title === '') {
        flash('error', 'Please enter a title for the download file.');
        redirect("/admin/hotels/{$hotelId}/edit#downloads");
    }

    try {
        $res = process_download_upload($_FILES['download_file'] ?? []);
        $maxOrd = (int)db()->query("SELECT COALESCE(MAX(sort_order), 0) FROM hotel_downloads WHERE hotel_id = {$hotelId}")->fetchColumn();
        db()->prepare(
            'INSERT INTO hotel_downloads (hotel_id, title, file, mime, size_bytes, sort_order)
             VALUES (:hid, :title, :file, :mime, :sz, :ord)'
        )->execute([
            ':hid'   => $hotelId,
            ':title' => mb_substr($title, 0, 120),
            ':file'  => $res['file'],
            ':mime'  => $res['mime'],
            ':sz'    => $res['size_bytes'],
            ':ord'   => $maxOrd + 1,
        ]);
        flash('success', 'Download file uploaded.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }

    redirect("/admin/hotels/{$hotelId}/edit#downloads");
}

function handle_admin_download_delete(int $downloadId): void
{
    require_role(['owner', 'editor']);
    require_csrf();

    $pdo  = db();
    $stmt = $pdo->prepare('SELECT * FROM hotel_downloads WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $downloadId]);
    $dl = $stmt->fetch();
    if (!$dl) {
        redirect('/admin/hotels');
    }

    $hotelId = (int)$dl['hotel_id'];
    $pdo->prepare('DELETE FROM hotel_downloads WHERE id = :id')->execute([':id' => $downloadId]);

    $path = rtrim((string)app_config('storage_path'), '/\\') . '/downloads/' . basename((string)$dl['file']);
    if (is_file($path)) {
        @unlink($path);
    }

    flash('success', 'Download deleted.');
    redirect("/admin/hotels/{$hotelId}/edit#downloads");
}
