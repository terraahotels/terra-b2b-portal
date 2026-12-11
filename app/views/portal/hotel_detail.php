<?php
declare(strict_types=1);

$headerMode = 'detail';
$footerMode = 'detail';
require __DIR__ . '/../partials/portal_header.php';

$hasLocation = !empty($hotel['airport']) || !empty($hotel['rail']) || !empty($hotel['road_from_delhi']) || !empty($hotel['map_url']);
$hasOverview = !empty($hotel['headline']) || !empty($hotel['description']);
$visibleTiles = array_slice($gallery, 0, 5);
$totalPhotos  = count($gallery);
$photosForJs  = array_map(static fn(array $p): array => [
    'src'   => $p['file'],
    'thumb' => $p['thumb'],
    'alt'   => $p['alt'],
], $gallery);
?>

<?php if (!empty($isAdminPreview)): ?>
  <div style="background:#E6BE55;color:#14232E;padding:10px 20px;text-align:center;font-size:12px;font-weight:700;">
    DRAFT PREVIEW — This hotel is not yet published on the public portal.
    <a href="/admin/hotels/<?= (int)$hotel['id'] ?>/edit" style="color:#14232E;text-decoration:underline;margin-left:8px;">Return to editor</a>
  </div>
<?php endif; ?>

<div class="container" style="padding-top:28px;">
  <p class="breadcrumb">
    <a href="/">Hotels</a> /
    <a href="/?d=<?= e($hotel['destination_slug']) ?>"><?= e($hotel['destination_name']) ?></a> /
    <?= e($hotel['name']) ?>
  </p>

  <div class="detail-head">
    <div>
      <p class="eyebrow"><?= e(strtoupper($hotel['destination_name'])) ?> · HIMACHAL PRADESH</p>
      <h1 class="serif detail-title"><?= e($hotel['name']) ?></h1>
    </div>
    <div class="detail-actions">
      <?php if ($downloads !== []): ?>
        <a class="btn btn--outline" href="#downloads">Download fact sheet</a>
      <?php endif; ?>
      <a class="btn btn--ink" href="#enquire">Enquire</a>
    </div>
  </div>

  <?php if ($visibleTiles !== []): ?>
    <div class="gallery-grid">
      <?php foreach ($visibleTiles as $idx => $tile): ?>
        <button type="button"
                class="gallery-tile<?= $idx === 0 ? ' gallery-tile--lead' : '' ?>"
                data-lb-open="<?= $idx ?>"
                aria-label="Open photo <?= $idx + 1 ?>">
          <img src="<?= e($idx === 0 ? $tile['file'] : $tile['thumb']) ?>"
               alt="<?= e($tile['alt']) ?>"
               width="<?= $idx === 0 ? 800 : 400 ?>"
               height="<?= $idx === 0 ? 470 : 230 ?>"
               loading="<?= $idx === 0 ? 'eager' : 'lazy' ?>">
        </button>
      <?php endforeach; ?>
      <?php if ($totalPhotos > 1): ?>
        <button type="button" class="gallery-all-btn" data-lb-open="0">View all <?= $totalPhotos ?> photos</button>
      <?php endif; ?>
    </div>
    <script type="application/json" id="hotel-photos-json"><?= json_encode($photosForJs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <?php endif; ?>
</div>

<div class="container detail-body">
  <div class="detail-layout">
    <div>
      <?php if ($hasOverview): ?>
        <section class="detail-block">
          <p class="eyebrow">OVERVIEW</p>
          <?php if (!empty($hotel['headline'])): ?>
            <p class="serif detail-headline"><?= e($hotel['headline']) ?></p>
          <?php endif; ?>
          <?php if (!empty($hotel['description'])): ?>
            <div class="detail-prose">
              <?php
                $paras = preg_split('/\R{2,}/', trim((string)$hotel['description'])) ?: [];
                foreach ($paras as $para):
              ?>
                <p><?= nl2br(e(trim($para))) ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($rooms !== []): ?>
        <section class="detail-block">
          <p class="eyebrow">ROOM TYPES</p>
          <div class="table-wrap">
            <table class="rooms-table">
              <thead>
                <tr>
                  <th>Room</th>
                  <th>Size</th>
                  <th>Occupancy</th>
                  <th>Beds</th>
                  <th>Count</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rooms as $r): ?>
                  <tr>
                    <td><?= e($r['name']) ?></td>
                    <td><?= e($r['size'] ?: '—') ?></td>
                    <td><?= e($r['occupancy'] ?: '—') ?></td>
                    <td><?= e($r['beds'] ?: '—') ?></td>
                    <td><?= e($r['room_count'] ?: '—') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
      <?php endif; ?>

      <?php if ($amenities !== []): ?>
        <section class="detail-block">
          <p class="eyebrow">AMENITIES</p>
          <div class="amenities-grid">
            <?php foreach ($amenities as $a): ?>
              <span class="amenity-item">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="#7A6334" stroke-width="1.6"><path d="M3 8.5l3 3 7-7"/></svg>
                <?= e($a['label']) ?><?= !empty($a['value']) ? ' — ' . e($a['value']) : '' ?>
              </span>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <?php if ($policies !== []): ?>
        <section class="detail-block">
          <p class="eyebrow">GROUP &amp; PARTNER POLICIES</p>
          <div class="policies-grid">
            <?php foreach ($policies as $p): ?>
              <div class="policy-cell">
                <p class="policy-cell__k"><?= e($p['label']) ?></p>
                <p class="policy-cell__v"><?= e($p['value'] ?: '—') ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <?php if ($hasLocation): ?>
        <section class="detail-block">
          <p class="eyebrow">LOCATION</p>
          <div class="location-grid">
            <?php if (!empty($hotel['map_url'])): ?>
              <div class="location-map">
                <div>
                  <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#7A6334" stroke-width="1.7" style="margin:0 auto 10px"><path d="M12 21s7-6.2 7-11.5a7 7 0 1 0-14 0C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                  <p style="margin:0 0 10px;font-size:13px;color:#4A4B44;"><?= e($hotel['name']) ?>, <?= e($hotel['destination_name']) ?></p>
                  <a class="btn btn--outline" href="<?= e($hotel['map_url']) ?>" target="_blank" rel="noopener">Open in Google Maps ↗</a>
                </div>
              </div>
            <?php endif; ?>
            <div class="location-facts">
              <?php if (!empty($hotel['airport'])): ?>
                <p><strong>Nearest airport</strong><br><?= e($hotel['airport']) ?></p>
              <?php endif; ?>
              <?php if (!empty($hotel['rail'])): ?>
                <p><strong>Nearest rail</strong><br><?= e($hotel['rail']) ?></p>
              <?php endif; ?>
              <?php if (!empty($hotel['road_from_delhi'])): ?>
                <p><strong>From Delhi by road</strong><br><?= e($hotel['road_from_delhi']) ?></p>
              <?php endif; ?>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <?php if ($downloads !== []): ?>
        <section class="detail-block" id="downloads">
          <p class="eyebrow">DOWNLOADS</p>
          <div class="download-list">
            <?php foreach ($downloads as $dl): ?>
              <?php $extLabel = strtoupper(pathinfo((string)$dl['file'], PATHINFO_EXTENSION) ?: 'FILE'); ?>
              <a class="download-row" href="/download/<?= (int)$dl['id'] ?>">
                <span class="download-row__left">
                  <svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="#A8262C" stroke-width="1.6"><path d="M10 3v10M6 9l4 4 4-4M4 16h12"/></svg>
                  <span><?= e($dl['title']) ?></span>
                </span>
                <span class="download-row__meta"><?= e($extLabel) ?> · <?= e(format_bytes((int)$dl['size_bytes'])) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>

    <aside id="enquire">
      <div class="sticky-enquiry">
        <p class="eyebrow" style="margin-bottom:8px;">PARTNER RATES</p>
        <h2 class="serif sticky-enquiry__title">Enquire for <?= e($hotel['name']) ?></h2>

        <?php if (!empty($enquiryErrors['_form'])): ?>
          <div class="alert alert--error" role="alert"><?= e($enquiryErrors['_form']) ?></div>
        <?php endif; ?>

        <form method="post" action="/enquiry" style="display:flex;flex-direction:column;gap:14px;" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="hotel_id" value="<?= (int)$hotel['id'] ?>">
          <input type="hidden" name="return_to" value="/hotel/<?= e($hotel['slug']) ?>#enquire">
          <div class="hp-field" aria-hidden="true">
            <label>Website<input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
          </div>

          <label class="field">
            Agency / company *
            <input class="input" type="text" name="company" required maxlength="160" placeholder="Company name" value="<?= e($enquiryOld['company'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['company'])): ?><span class="field-error"><?= e($enquiryErrors['company']) ?></span><?php endif; ?>
          </label>

          <label class="field">
            Your name *
            <input class="input" type="text" name="name" required maxlength="120" placeholder="Full name" value="<?= e($enquiryOld['name'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['name'])): ?><span class="field-error"><?= e($enquiryErrors['name']) ?></span><?php endif; ?>
          </label>

          <label class="field">
            Work email *
            <input class="input" type="email" name="email" required maxlength="190" placeholder="name@company.com" value="<?= e($enquiryOld['email'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['email'])): ?><span class="field-error"><?= e($enquiryErrors['email']) ?></span><?php endif; ?>
          </label>

          <label class="field">
            Phone / WhatsApp *
            <input class="input" type="tel" name="phone" required maxlength="15" placeholder="+91 98000 00000" value="<?= e($enquiryOld['phone'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['phone'])): ?><span class="field-error"><?= e($enquiryErrors['phone']) ?></span><?php endif; ?>
          </label>

          <label class="field">
            Partner type *
            <select class="select" name="partner_type" required>
              <?php foreach (partner_type_options() as $val => $label): ?>
                <option value="<?= e($val) ?>" <?= (($enquiryOld['partner_type'] ?? 'travel_agent') === $val) ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

          <div class="date-pair">
            <label class="field">
              Check-in
              <input class="input" type="date" name="check_in" value="<?= e($enquiryOld['check_in'] ?? '') ?>">
              <?php if (!empty($enquiryErrors['check_in'])): ?><span class="field-error"><?= e($enquiryErrors['check_in']) ?></span><?php endif; ?>
            </label>
            <label class="field">
              Check-out
              <input class="input" type="date" name="check_out" value="<?= e($enquiryOld['check_out'] ?? '') ?>">
              <?php if (!empty($enquiryErrors['check_out'])): ?><span class="field-error"><?= e($enquiryErrors['check_out']) ?></span><?php endif; ?>
            </label>
          </div>

          <label class="field">
            Rooms / guests
            <input class="input" type="text" name="rooms_guests" maxlength="120" placeholder="e.g. 6 rooms, 14 guests" value="<?= e($enquiryOld['rooms_guests'] ?? '') ?>">
          </label>

          <label class="field">
            Notes (optional)
            <textarea class="textarea" name="message" rows="3" maxlength="3000" placeholder="Meal plan, group notes…"><?= e($enquiryOld['message'] ?? '') ?></textarea>
          </label>

          <button type="submit" class="btn btn--primary btn--full">Send enquiry</button>
          <p class="form-note">This is a rate request, not a confirmed booking.</p>
        </form>
      </div>
    </aside>
  </div>
</div>

<?php if ($totalPhotos > 0): ?>
  <div id="photo-lightbox" class="lightbox" role="dialog" aria-modal="true" aria-label="Photo gallery" tabindex="-1" hidden>
    <div class="lightbox__top">
      <span data-lb-caption>1 / <?= $totalPhotos ?></span>
      <button type="button" class="lightbox__close" data-lb-close aria-label="Close gallery">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4l10 10M14 4L4 14"/></svg>
      </button>
    </div>
    <div class="lightbox__stage">
      <button type="button" class="lightbox__nav" data-lb-prev aria-label="Previous photo">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 4L6 9l5 5"/></svg>
      </button>
      <img class="lightbox__img" data-lb-img src="" alt="">
      <button type="button" class="lightbox__nav" data-lb-next aria-label="Next photo">
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 4l5 5-5 5"/></svg>
      </button>
    </div>
    <div class="lightbox__thumbs" data-lb-thumbs></div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../partials/portal_footer.php'; ?>
