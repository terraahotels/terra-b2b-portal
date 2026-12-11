<?php
declare(strict_types=1);

$headerMode = 'home';
$footerMode = 'home';
require __DIR__ . '/../partials/portal_header.php';

$heroHeadline  = setting('hero_headline', 'Our hotels, <em>for our partners.</em>');
// Allow only <em> and <br> in hero_headline for safe editorial italics
$heroHeadlineSafe = strip_tags($heroHeadline, '<em><br>');
$heroText      = setting('hero_text', 'Eight stays across five Himachal destinations. Browse fact sheets, room types and group policies, then send us your enquiry for partner rates.');
$heroImg       = setting('hero_image', '/assets/img/hero.jpg');
$salesEmail    = setting('sales_email', '');
$salesWhatsapp = setting('sales_whatsapp', '');
$defaultExtBtn = setting('external_button_text', 'View on main website ↗');

$totalHotels = count($hotels);
$visibleCount = 0;
foreach ($hotels as $h) {
    if ($activeDest === '' || $h['destination_slug'] === $activeDest) {
        $visibleCount++;
    }
}
?>

<section class="hero">
  <?php if ($heroImg !== ''): ?>
    <img class="hero__img" src="<?= e($heroImg) ?>" alt="<?= e(setting('portal_name', 'Terraa Hotels')) ?>" width="1440" height="460" loading="eager" fetchpriority="high">
  <?php endif; ?>
  <div class="hero__scrim" aria-hidden="true"></div>
  <div class="container hero__content">
    <p class="eyebrow eyebrow--dark">FOR TRAVEL AGENTS · TOUR OPERATORS · CORPORATES</p>
    <h1 class="serif hero__title"><?= $heroHeadlineSafe ?></h1>
    <p class="hero__text"><?= e($heroText) ?></p>
  </div>
</section>

<section id="hotels" class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <p class="eyebrow">THE PORTFOLIO</p>
        <h2 class="serif section-title">Properties</h2>
      </div>
      <div class="filter-pills" role="group" aria-label="Filter by destination" data-dest-filters>
        <a href="/" class="pill<?= $activeDest === '' ? ' is-active' : '' ?>" data-dest-slug="all" aria-pressed="<?= $activeDest === '' ? 'true' : 'false' ?>">All</a>
        <?php foreach ($destinations as $dest): ?>
          <?php $isOn = ($activeDest === $dest['slug']); ?>
          <a href="/?d=<?= e($dest['slug']) ?>" class="pill<?= $isOn ? ' is-active' : '' ?>" data-dest-slug="<?= e($dest['slug']) ?>" aria-pressed="<?= $isOn ? 'true' : 'false' ?>"><?= e($dest['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <p class="portfolio-meta">
      Showing <span data-hotel-count><?= $visibleCount ?></span> of <?= $totalHotels ?> hotels ·
      <strong>↗</strong> marks hotels whose details open on our main website
    </p>

    <div class="hotel-grid" data-hotel-grid>
      <?php foreach ($hotels as $h): ?>
        <?php
          $isExternal = ($h['link_mode'] === 'external');
          $isBroken   = $isExternal && ($h['link_status'] === 'broken');
          $useExtHref = $isExternal && !$isBroken && !empty($h['external_url']);
          $href       = $useExtHref ? (string)$h['external_url'] : ('/hotel/' . $h['slug']);
          $openNew    = $useExtHref && ((int)$h['open_new_tab'] === 1);
          $extHost    = $useExtHref ? host_from_url((string)$h['external_url']) : '';
          $ctaText    = $useExtHref
            ? (trim((string)$h['external_button_text']) !== '' ? (string)$h['external_button_text'] : $defaultExtBtn)
            : ($isBroken ? 'Enquire for details →' : 'View hotel details →');
          $noteText   = $useExtHref
            ? ($openNew ? 'Opens in new tab' : 'Main website')
            : ($isBroken ? 'Details coming soon' : 'Fact sheet · Rooms');
          $coverSrc   = !empty($h['cover_photo']) ? thumb_path_for((string)$h['cover_photo']) : '/assets/img/placeholder.svg';
          $tags       = array_filter(array_map('trim', explode(',', (string)$h['tags'])));
          $isHidden   = ($activeDest !== '' && $h['destination_slug'] !== $activeDest);
        ?>
        <a class="hotel-card"
           href="<?= e($href) ?>"
           data-hotel-dest="<?= e($h['destination_slug']) ?>"
           <?= $openNew ? 'target="_blank" rel="noopener"' : '' ?>
           <?= $isHidden ? 'hidden' : '' ?>>
          <div class="hotel-card__media">
            <img src="<?= e($coverSrc) ?>" alt="<?= e($h['name']) ?>" width="400" height="250" loading="lazy">
            <span class="badge-place"><?= e($h['destination_name']) ?></span>
            <?php if ($useExtHref && $extHost !== ''): ?>
              <span class="badge-external">↗ <?= e($extHost) ?></span>
            <?php endif; ?>
          </div>
          <div class="hotel-card__body">
            <h3 class="serif hotel-card__name"><?= e($h['name']) ?></h3>
            <p class="hotel-card__desc"><?= e($h['short_desc']) ?></p>
            <?php if ($tags !== []): ?>
              <div class="tag-list">
                <?php foreach ($tags as $t): ?>
                  <span class="tag"><?= e($t) ?></span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <div class="hotel-card__foot">
              <span class="hotel-card__cta"><?= e($ctaText) ?></span>
              <span class="hotel-card__note"><?= e($noteText) ?></span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>

      <?php foreach ($comingSoonHotels as $cs): ?>
        <?php $csHidden = ($activeDest !== '' && $cs['destination_slug'] !== $activeDest); ?>
        <div class="soon-card" data-coming-soon="1" data-coming-soon-dest="<?= e($cs['destination_slug']) ?>" <?= $csHidden ? 'hidden' : '' ?>>
          <p class="eyebrow" style="margin:0">COMING SOON · <?= e($cs['destination_name']) ?></p>
          <h3 class="serif soon-card__title"><?= e($cs['name']) ?></h3>
          <p class="soon-card__text"><?= e($cs['short_desc'] ?: 'Want first access to partner allocations when it opens? Leave your details below.') ?></p>
          <a class="soon-card__link" href="#enquiry">Register interest →</a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="why" class="why-section">
  <div class="container">
    <p class="eyebrow eyebrow--dark">WHY PARTNER WITH TERRAA</p>
    <h2 class="serif why-section__title">One team for every Himachal booking.</h2>
    <div class="why-grid">
      <div class="why-item">
        <h3>Partner rates</h3>
        <p>Net and commissionable B2B rates shared by email upon enquiry, tailored by season and volume.</p>
      </div>
      <div class="why-item">
        <h3>Groups &amp; FIT</h3>
        <p>From couples to group blocks across more than one property on a single Himachal itinerary.</p>
      </div>
      <div class="why-item">
        <h3>A named contact</h3>
        <p>One reservations manager for quotes, holds and changes, reachable on WhatsApp and email.</p>
      </div>
      <div class="why-item">
        <h3>Ready-to-share material</h3>
        <p>Fact sheets, high-resolution photo packs and room details you can share straight with your clients.</p>
      </div>
    </div>
  </div>
</section>

<section id="enquiry" class="enquiry-section">
  <div class="container">
    <div class="enquiry-layout">
      <div class="enquiry-intro">
        <p class="eyebrow">PARTNER ENQUIRY</p>
        <h2 class="serif">Ask for partner rates.</h2>
        <p class="enquiry-intro__lead">Tell us about your agency and the stay you are planning. Our sales team replies by email, and you can continue on WhatsApp.</p>
        <?php if ($salesEmail !== '' || $salesWhatsapp !== ''): ?>
          <p class="sales-contact-label">Sales &amp; partnerships</p>
          <?php if ($salesEmail !== ''): ?>
            <p class="sales-contact-val"><a href="mailto:<?= e($salesEmail) ?>"><?= e($salesEmail) ?></a></p>
          <?php endif; ?>
          <?php if ($salesWhatsapp !== ''): ?>
            <p class="sales-contact-val"><?= e($salesWhatsapp) ?></p>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="form-card">
        <?php if (!empty($enquiryErrors['_form'])): ?>
          <div class="alert alert--error" role="alert"><?= e($enquiryErrors['_form']) ?></div>
        <?php endif; ?>

        <form method="post" action="/enquiry" class="form-grid" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="return_to" value="/#enquiry">
          <div class="hp-field" aria-hidden="true">
            <label>Website<input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
          </div>

          <label class="field">
            Your name *
            <input class="input" type="text" name="name" required maxlength="120" placeholder="Full name" value="<?= e($enquiryOld['name'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['name'])): ?><span class="field-error"><?= e($enquiryErrors['name']) ?></span><?php endif; ?>
          </label>

          <label class="field">
            Agency / company *
            <input class="input" type="text" name="company" required maxlength="160" placeholder="Company name" value="<?= e($enquiryOld['company'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['company'])): ?><span class="field-error"><?= e($enquiryErrors['company']) ?></span><?php endif; ?>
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
            Hotel
            <select class="select" name="hotel_id">
              <option value="">Any / several hotels</option>
              <?php foreach ($hotelOptions as $opt): ?>
                <option value="<?= (int)$opt['id'] ?>" <?= ((string)($enquiryOld['hotel_id'] ?? '') === (string)$opt['id']) ? 'selected' : '' ?>>
                  <?= e($opt['name']) ?> (<?= e($opt['destination_name']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <label class="field">
            Partner type *
            <select class="select" name="partner_type" required>
              <?php foreach (partner_type_options() as $val => $label): ?>
                <option value="<?= e($val) ?>" <?= (($enquiryOld['partner_type'] ?? 'travel_agent') === $val) ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (!empty($enquiryErrors['partner_type'])): ?><span class="field-error"><?= e($enquiryErrors['partner_type']) ?></span><?php endif; ?>
          </label>

          <label class="field">
            Check-in (optional)
            <input class="input" type="date" name="check_in" value="<?= e($enquiryOld['check_in'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['check_in'])): ?><span class="field-error"><?= e($enquiryErrors['check_in']) ?></span><?php endif; ?>
          </label>

          <label class="field">
            Check-out (optional)
            <input class="input" type="date" name="check_out" value="<?= e($enquiryOld['check_out'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['check_out'])): ?><span class="field-error"><?= e($enquiryErrors['check_out']) ?></span><?php endif; ?>
          </label>

          <label class="field field--full">
            Dates, rooms and details
            <textarea class="textarea" name="message" rows="4" maxlength="3000" placeholder="Travel dates, number of rooms or guests, meal plan…"><?= e($enquiryOld['message'] ?? '') ?></textarea>
            <?php if (!empty($enquiryErrors['message'])): ?><span class="field-error"><?= e($enquiryErrors['message']) ?></span><?php endif; ?>
          </label>

          <button type="submit" class="btn btn--primary btn--full field--full">Send enquiry</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../partials/portal_footer.php'; ?>
