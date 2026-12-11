<?php
declare(strict_types=1);

$activeNav    = 'hotels';
$isNew        = (int)$hotel['id'] === 0;
$pageTitle    = $isNew ? 'Add Hotel' : ('Edit ' . $hotel['name']);
$loadSortable = true;
require __DIR__ . '/../partials/admin_layout_start.php';

$defaultExtBtn = setting('external_button_text', 'View on main website ↗');
$urlPattern    = setting('external_url_pattern', 'https://terraahotels.com/hotels/{slug}');
$coverPreview  = !empty($hotel['cover_photo']) ? thumb_path_for((string)$hotel['cover_photo']) : '/assets/img/placeholder.svg';
$previewHref   = !$isNew
    ? ($hotel['link_mode'] === 'external' && !empty($hotel['external_url'])
        ? (string)$hotel['external_url']
        : '/hotel/' . $hotel['slug'] . ($hotel['status'] !== 'published' ? '?preview=1' : ''))
    : '';
?>

<div class="page-head">
  <div>
    <p class="eyebrow"><a href="/admin/hotels" style="color:inherit;">← ALL HOTELS</a></p>
    <h1 class="serif page-title"><?= $isNew ? 'New hotel' : e($hotel['name']) ?></h1>
  </div>
  <div class="page-actions">
    <?php if (!$isNew): ?>
      <a class="btn btn--outline" href="<?= e($previewHref) ?>" target="_blank" rel="noopener">Preview ↗</a>
    <?php endif; ?>
    <button type="submit" form="hotel-editor-form" name="save_action" value="draft" class="btn btn--outline">Save draft</button>
    <button type="submit" form="hotel-editor-form" name="save_action" value="publish" class="btn btn--primary">Publish</button>
  </div>
</div>

<!-- Standalone upload & delete forms (referenced via HTML5 form="..." to avoid nested forms) -->
<?php if (!$isNew): ?>
  <form id="photo-upload-form" method="post" action="/admin/photos/upload" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="hotel_id" value="<?= (int)$hotel['id'] ?>">
  </form>
  <form id="download-upload-form" method="post" action="/admin/downloads/upload" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="hotel_id" value="<?= (int)$hotel['id'] ?>">
  </form>
  <form id="hotel-delete-form" method="post" action="/admin/hotels/<?= (int)$hotel['id'] ?>/delete" onsubmit="return confirm('Delete this hotel permanently?');">
    <?= csrf_field() ?>
  </form>
  <?php foreach ($photos as $p): ?>
    <form id="del-photo-<?= (int)$p['id'] ?>" method="post" action="/admin/photos/<?= (int)$p['id'] ?>/delete" onsubmit="return confirm('Delete this photo?');">
      <?= csrf_field() ?>
    </form>
  <?php endforeach; ?>
  <?php foreach ($downloads as $dl): ?>
    <form id="del-dl-<?= (int)$dl['id'] ?>" method="post" action="/admin/downloads/<?= (int)$dl['id'] ?>/delete" onsubmit="return confirm('Delete this file?');">
      <?= csrf_field() ?>
    </form>
  <?php endforeach; ?>
<?php endif; ?>

<form id="hotel-editor-form"
      method="post"
      action="/admin/hotels/save"
      enctype="multipart/form-data"
      data-default-ext-btn="<?= e($defaultExtBtn) ?>"
      data-url-pattern="<?= e($urlPattern) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int)$hotel['id'] ?>">
  <input type="hidden" name="rooms_submitted" value="1">
  <input type="hidden" name="items_submitted" value="1">

  <div class="editor-layout">
    <div>
      <!-- Section 1: Hotel Card (always shown) -->
      <div class="card">
        <p class="eyebrow">SECTION 1 · HOTEL CARD</p>
        <h2 class="serif card__title">Card details (shown on portal listing)</h2>

        <div class="form-grid form-grid--2">
          <label class="field">
            Hotel name *
            <input class="input" type="text" name="name" required maxlength="150" value="<?= e($hotel['name']) ?>">
          </label>
          <label class="field">
            URL slug *
            <input class="input" type="text" name="slug" maxlength="150" value="<?= e($hotel['slug']) ?>" placeholder="auto-generated-from-name">
          </label>
          <label class="field">
            Destination *
            <select class="select" name="destination_id" required>
              <?php foreach ($destinations as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= ((int)$hotel['destination_id'] === (int)$d['id']) ? 'selected' : '' ?>>
                  <?= e($d['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="field">
            Order on portal
            <input class="input" type="number" name="sort_order" value="<?= (int)$hotel['sort_order'] ?>">
          </label>
        </div>

        <label class="field" style="margin-top:16px;">
          <span style="display:flex;justify-content:space-between;">
            <span>Short description * (recommended max 120 chars)</span>
            <span id="short-desc-counter" class="field-hint">0 / 120</span>
          </span>
          <input class="input" type="text" name="short_desc" required maxlength="160" value="<?= e($hotel['short_desc']) ?>" placeholder="One concise line shown on the hotel card">
        </label>

        <div class="form-grid form-grid--2" style="margin-top:16px;">
          <label class="field">
            Tags (comma separated)
            <input class="input" type="text" name="tags" maxlength="255" value="<?= e((string)$hotel['tags']) ?>" placeholder="Riverside, Trekking, Groups">
          </label>
          <label class="field">
            Cover photo (JPG, PNG, WebP · max 5 MB)
            <input class="input" type="file" name="cover_photo" accept="image/jpeg,image/png,image/webp" style="padding-top:9px;">
          </label>
        </div>
      </div>

      <!-- Section 2: Link mode -->
      <div class="card">
        <p class="eyebrow">SECTION 2 · LINK BEHAVIOUR</p>
        <h2 class="serif card__title">When a partner clicks this hotel</h2>

        <div class="mode-cards">
          <label class="mode-card<?= $hotel['link_mode'] === 'internal' ? ' is-selected' : '' ?>">
            <input type="radio" name="link_mode" value="internal" <?= $hotel['link_mode'] === 'internal' ? 'checked' : '' ?>>
            <div>
              <div class="mode-card__title">Build detail page here</div>
              <div class="mode-card__desc">Opens /hotel/{slug} with photos, room types, amenities, policies and downloadable fact sheets.</div>
            </div>
          </label>

          <label class="mode-card<?= $hotel['link_mode'] === 'external' ? ' is-selected' : '' ?>">
            <input type="radio" name="link_mode" value="external" <?= $hotel['link_mode'] === 'external' ? 'checked' : '' ?>>
            <div>
              <div class="mode-card__title">Link to an external page ↗</div>
              <div class="mode-card__desc">Sends partners directly to the hotel page on your main website. Internal content is preserved if you switch back.</div>
            </div>
          </label>
        </div>

        <!-- External mode panel -->
        <div id="mode-external-panel" <?= $hotel['link_mode'] !== 'external' ? 'hidden' : '' ?>>
          <label class="field">
            External URL (https:// required to publish)
            <input class="input" type="url" name="external_url" maxlength="500" value="<?= e((string)$hotel['external_url']) ?>" placeholder="https://terraahotels.com/hotels/...">
          </label>

          <div style="display:flex;flex-wrap:wrap;gap:10px;margin:12px 0 16px;align-items:center;">
            <button type="button" id="btn-use-main-site" class="btn btn--outline btn--sm">Use main website page</button>
            <button type="button" id="btn-check-link" class="btn btn--ink btn--sm">Check link</button>
            <span id="check-link-result" style="font-size:13px;font-weight:600;">
              <?php if ($hotel['link_status'] === 'ok'): ?>
                <span style="color:#1E6B45;">Last check: OK<?= $hotel['link_checked_at'] ? ' (' . e(date('d M H:i', strtotime((string)$hotel['link_checked_at']))) . ')' : '' ?></span>
              <?php elseif ($hotel['link_status'] === 'broken'): ?>
                <span style="color:#A8262C;">Last check: Broken<?= $hotel['link_checked_at'] ? ' (' . e(date('d M H:i', strtotime((string)$hotel['link_checked_at']))) . ')' : '' ?></span>
              <?php endif; ?>
            </span>
          </div>

          <div class="form-grid form-grid--2">
            <label class="field">
              Card button text (optional)
              <input class="input" type="text" name="external_button_text" maxlength="60" value="<?= e((string)$hotel['external_button_text']) ?>" placeholder="<?= e($defaultExtBtn) ?>">
            </label>
            <label class="check-row" style="margin-top:20px;">
              <input type="checkbox" name="open_new_tab" value="1" <?= (int)$hotel['open_new_tab'] === 1 ? 'checked' : '' ?>>
              Open in a new tab
            </label>
          </div>

          <p class="field-hint" style="margin:14px 0 0;padding:12px 14px;background:#F4F0E8;border-radius:4px;">
            The hotel card will display a gold <strong>↗ domain</strong> badge. External links are automatically checked every night; if a link breaks, the card gracefully falls back to an enquiry page.
          </p>
        </div>

        <!-- Internal mode panel (tabs) -->
        <div id="mode-internal-panel" <?= $hotel['link_mode'] !== 'internal' ? 'hidden' : '' ?>>
          <div class="tabs" role="tablist">
            <button type="button" class="tab-btn is-active" data-tab-target="overview">Overview</button>
            <button type="button" class="tab-btn" data-tab-target="photos">Photos (<?= count($photos) ?>)</button>
            <button type="button" class="tab-btn" data-tab-target="rooms">Rooms (<?= count($rooms) ?>)</button>
            <button type="button" class="tab-btn" data-tab-target="amenities">Amenities &amp; Policies</button>
            <button type="button" class="tab-btn" data-tab-target="downloads">Downloads (<?= count($downloads) ?>)</button>
            <button type="button" class="tab-btn" data-tab-target="seo">SEO</button>
          </div>

          <!-- Tab: Overview -->
          <div class="tab-panel" data-tab-panel="overview">
            <div style="display:flex;flex-direction:column;gap:14px;">
              <label class="field">
                Headline
                <input class="input" type="text" name="headline" maxlength="255" value="<?= e((string)$hotel['headline']) ?>" placeholder="Editorial lead sentence above the description">
              </label>
              <label class="field">
                Description
                <textarea class="textarea" name="description" rows="6" placeholder="Two or three short paragraphs covering setting, rooms, food and guest experience…"><?= e((string)$hotel['description']) ?></textarea>
              </label>
              <div class="form-grid form-grid--2">
                <label class="field">
                  Nearest airport
                  <input class="input" type="text" name="airport" maxlength="160" value="<?= e((string)$hotel['airport']) ?>" placeholder="Bhuntar (KUU) — 50 km / 1.5 hrs">
                </label>
                <label class="field">
                  Nearest rail
                  <input class="input" type="text" name="rail" maxlength="160" value="<?= e((string)$hotel['rail']) ?>" placeholder="Chandigarh / Pathankot">
                </label>
                <label class="field">
                  From Delhi by road
                  <input class="input" type="text" name="road_from_delhi" maxlength="160" value="<?= e((string)$hotel['road_from_delhi']) ?>" placeholder="Approx. 10–11 hrs via NH 154">
                </label>
                <label class="field">
                  Google Maps link
                  <input class="input" type="url" name="map_url" maxlength="500" value="<?= e((string)$hotel['map_url']) ?>" placeholder="https://maps.google.com/...">
                </label>
              </div>
            </div>
          </div>

          <!-- Tab: Photos -->
          <div class="tab-panel" data-tab-panel="photos" hidden>
            <?php if ($isNew): ?>
              <p class="field-hint">Save this hotel as a draft first, then upload gallery photos here.</p>
            <?php else: ?>
              <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;padding:14px;background:#FAF8F4;border:1px solid #E6E0D4;border-radius:4px;">
                <label class="field" style="flex:1;min-width:200px;">
                  Select photos (JPG, PNG, WebP · max 5 MB each)
                  <input class="input" type="file" name="photos[]" form="photo-upload-form" multiple accept="image/jpeg,image/png,image/webp" style="padding-top:9px;">
                </label>
                <label class="field" style="width:150px;">
                  Category
                  <select class="select" name="category" form="photo-upload-form">
                    <option value="rooms">Rooms</option>
                    <option value="cover">Cover</option>
                    <option value="dining">Dining</option>
                    <option value="grounds">Grounds</option>
                    <option value="nearby">Nearby</option>
                  </select>
                </label>
                <button type="submit" form="photo-upload-form" class="btn btn--ink">Upload photos</button>
              </div>

              <?php if ($photos !== []): ?>
                <p class="field-hint" style="margin:12px 0 0;">Drag photos to reorder. Alt text and categories save when you click Save draft or Publish.</p>
                <div class="photo-grid" data-sortable-photos>
                  <?php foreach ($photos as $p): ?>
                    <div class="photo-card" data-photo-id="<?= (int)$p['id'] ?>">
                      <img src="<?= e(thumb_path_for((string)$p['file'])) ?>" alt="<?= e((string)$p['alt']) ?>" loading="lazy">
                      <div class="photo-card__body">
                        <input class="input" style="min-height:36px;font-size:12px;" type="text" name="photo_alt[<?= (int)$p['id'] ?>]" value="<?= e((string)$p['alt']) ?>" placeholder="Alt text">
                        <select class="select" style="min-height:36px;font-size:12px;" name="photo_cat[<?= (int)$p['id'] ?>]">
                          <?php foreach (['cover','rooms','dining','grounds','nearby'] as $cat): ?>
                            <option value="<?= $cat ?>" <?= $p['category'] === $cat ? 'selected' : '' ?>><?= ucfirst($cat) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" form="del-photo-<?= (int)$p['id'] ?>" class="btn btn--danger btn--sm" style="width:100%;">Remove</button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>

          <!-- Tab: Rooms -->
          <div class="tab-panel" data-tab-panel="rooms" hidden>
            <div id="rooms-list">
              <?php foreach ($rooms as $r): ?>
                <div class="repeat-row repeat-row--room">
                  <input class="input" type="text" name="room_name[]" value="<?= e($r['name']) ?>" placeholder="Room name">
                  <input class="input" type="text" name="room_size[]" value="<?= e((string)$r['size']) ?>" placeholder="Size (sq ft)">
                  <input class="input" type="text" name="room_occ[]" value="<?= e((string)$r['occupancy']) ?>" placeholder="Occupancy">
                  <input class="input" type="text" name="room_beds[]" value="<?= e((string)$r['beds']) ?>" placeholder="Beds">
                  <input class="input" type="text" name="room_count[]" value="<?= e((string)$r['room_count']) ?>" placeholder="Count">
                  <button type="button" class="repeat-row__remove" data-remove-row aria-label="Remove room">✕</button>
                </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn--outline btn--sm" data-add-row="tpl-room-row" data-row-list="rooms-list">+ Add room type</button>
          </div>

          <!-- Tab: Amenities & Policies -->
          <div class="tab-panel" data-tab-panel="amenities" hidden>
            <h3 style="margin:0 0 10px;font-size:14px;">Amenities</h3>
            <div id="amenities-list">
              <?php foreach ($amenities as $a): ?>
                <div class="repeat-row repeat-row--kv">
                  <input class="input" type="text" name="amenity_label[]" value="<?= e($a['label']) ?>" placeholder="Amenity (e.g. Restaurant)">
                  <input class="input" type="text" name="amenity_value[]" value="<?= e((string)$a['value']) ?>" placeholder="Optional detail">
                  <button type="button" class="repeat-row__remove" data-remove-row aria-label="Remove amenity">✕</button>
                </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn--outline btn--sm" data-add-row="tpl-amenity-row" data-row-list="amenities-list">+ Add amenity</button>

            <h3 style="margin:24px 0 10px;font-size:14px;">Group &amp; partner policies</h3>
            <div id="policies-list">
              <?php foreach ($policies as $p): ?>
                <div class="repeat-row repeat-row--kv">
                  <input class="input" type="text" name="policy_label[]" value="<?= e($p['label']) ?>" placeholder="Label (e.g. CHECK-IN / OUT)">
                  <input class="input" type="text" name="policy_value[]" value="<?= e((string)$p['value']) ?>" placeholder="Policy value">
                  <button type="button" class="repeat-row__remove" data-remove-row aria-label="Remove policy">✕</button>
                </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn--outline btn--sm" data-add-row="tpl-policy-row" data-row-list="policies-list">+ Add policy</button>
          </div>

          <!-- Tab: Downloads -->
          <div class="tab-panel" data-tab-panel="downloads" hidden>
            <?php if ($isNew): ?>
              <p class="field-hint">Save this hotel as a draft first, then upload fact sheets or photo packs (PDF/ZIP up to 20 MB).</p>
            <?php else: ?>
              <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;padding:14px;background:#FAF8F4;border:1px solid #E6E0D4;border-radius:4px;margin-bottom:16px;">
                <label class="field" style="flex:1;min-width:180px;">
                  Title
                  <input class="input" type="text" name="download_title" form="download-upload-form" maxlength="120" placeholder="e.g. Hotel fact sheet">
                </label>
                <label class="field" style="flex:1;min-width:200px;">
                  File (PDF or ZIP · max 20 MB)
                  <input class="input" type="file" name="download_file" form="download-upload-form" accept=".pdf,.zip,application/pdf,application/zip" style="padding-top:9px;">
                </label>
                <button type="submit" form="download-upload-form" class="btn btn--ink">Upload file</button>
              </div>

              <?php if ($downloads !== []): ?>
                <div style="display:flex;flex-direction:column;gap:8px;">
                  <?php foreach ($downloads as $dl): ?>
                    <div class="attention-item">
                      <div>
                        <strong><?= e($dl['title']) ?></strong>
                        <span style="font-size:12px;color:#6B6B63;margin-left:8px;"><?= e(format_bytes((int)$dl['size_bytes'])) ?></span>
                      </div>
                      <div style="display:flex;gap:8px;">
                        <a class="btn btn--outline btn--sm" href="/download/<?= (int)$dl['id'] ?>">Download</a>
                        <button type="submit" form="del-dl-<?= (int)$dl['id'] ?>" class="btn btn--danger btn--sm">Delete</button>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>

          <!-- Tab: SEO -->
          <div class="tab-panel" data-tab-panel="seo" hidden>
            <div style="display:flex;flex-direction:column;gap:14px;">
              <label class="field">
                SEO page title (max 160 chars)
                <input class="input" type="text" name="seo_title" maxlength="160" value="<?= e((string)$hotel['seo_title']) ?>" placeholder="Leave blank to use Hotel Name — Terraa Hotels">
              </label>
              <label class="field">
                Meta description (max 170 chars)
                <textarea class="textarea" name="seo_description" rows="3" maxlength="170" placeholder="Leave blank to use the short description"><?= e((string)$hotel['seo_description']) ?></textarea>
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right sidebar: Live preview, Where it goes, Visibility -->
    <div>
      <div class="card">
        <p class="eyebrow">LIVE CARD PREVIEW</p>
        <div class="preview-card">
          <div class="preview-card__media">
            <img src="<?= e($coverPreview) ?>" alt="">
            <span class="preview-card__place" id="pv-place">DESTINATION</span>
            <span class="preview-card__ext" id="pv-ext-badge" hidden>↗ terraahotels.com</span>
          </div>
          <div class="preview-card__body">
            <h3 class="serif preview-card__name" id="pv-name"><?= e($hotel['name'] ?: 'Hotel Name') ?></h3>
            <p class="preview-card__desc" id="pv-desc"><?= e($hotel['short_desc'] ?: 'Short description appears here.') ?></p>
            <div class="preview-card__foot">
              <span style="color:#A8262C;" id="pv-cta">View hotel details →</span>
              <span style="color:#6B6B63;font-weight:500;" id="pv-note">Fact sheet · Rooms</span>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <p class="eyebrow">WHERE IT GOES</p>
        <div id="pv-dest-url" style="font-size:13px;font-weight:700;word-break:break-all;margin-bottom:4px;">/hotel/<?= e($hotel['slug']) ?></div>
        <div id="pv-dest-tab" style="font-size:12px;color:#6B6B63;">Opens in the same tab</div>
      </div>

      <div class="card">
        <p class="eyebrow">VISIBILITY</p>
        <label class="check-row">
          <input type="checkbox" name="is_published" value="1" <?= $hotel['status'] === 'published' ? 'checked' : '' ?>>
          Show on portal (Published)
        </label>
        <label class="check-row">
          <input type="checkbox" name="coming_soon" value="1" <?= (int)$hotel['coming_soon'] === 1 ? 'checked' : '' ?>>
          Mark as “Coming soon”
        </label>

        <?php if (!$isNew): ?>
          <hr style="border:0;border-top:1px solid #E6E0D4;margin:16px 0;">
          <button type="submit" form="hotel-delete-form" class="btn btn--danger btn--sm" style="width:100%;">Delete hotel</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</form>

<template id="tpl-room-row">
  <div class="repeat-row repeat-row--room">
    <input class="input" type="text" name="room_name[]" placeholder="Room name">
    <input class="input" type="text" name="room_size[]" placeholder="Size (sq ft)">
    <input class="input" type="text" name="room_occ[]" placeholder="Occupancy">
    <input class="input" type="text" name="room_beds[]" placeholder="Beds">
    <input class="input" type="text" name="room_count[]" placeholder="Count">
    <button type="button" class="repeat-row__remove" data-remove-row aria-label="Remove room">✕</button>
  </div>
</template>

<template id="tpl-amenity-row">
  <div class="repeat-row repeat-row--kv">
    <input class="input" type="text" name="amenity_label[]" placeholder="Amenity (e.g. Restaurant)">
    <input class="input" type="text" name="amenity_value[]" placeholder="Optional detail">
    <button type="button" class="repeat-row__remove" data-remove-row aria-label="Remove amenity">✕</button>
  </div>
</template>

<template id="tpl-policy-row">
  <div class="repeat-row repeat-row--kv">
    <input class="input" type="text" name="policy_label[]" placeholder="Label (e.g. CHECK-IN / OUT)">
    <input class="input" type="text" name="policy_value[]" placeholder="Policy value">
    <button type="button" class="repeat-row__remove" data-remove-row aria-label="Remove policy">✕</button>
  </div>
</template>

<?php require __DIR__ . '/../partials/admin_layout_end.php'; ?>
