<?php
declare(strict_types=1);

$headerMode = 'detail';
$footerMode = 'detail';
require __DIR__ . '/../partials/portal_header.php';
?>

<div class="container" style="padding-top:32px;padding-bottom:72px;">
  <p class="breadcrumb"><a href="/">Hotels</a> / <?= e($hotel['destination_name']) ?> / <?= e($hotel['name']) ?></p>

  <div class="detail-layout" style="margin-top:24px;">
    <div>
      <p class="eyebrow"><?= e(strtoupper($hotel['destination_name'])) ?> · HIMACHAL PRADESH</p>
      <h1 class="serif detail-title" style="margin-bottom:18px;"><?= e($hotel['name']) ?></h1>
      <p class="serif" style="font-size:26px;line-height:1.3;margin:0 0 16px;">Details coming soon — enquire for this hotel.</p>
      <p style="color:#4A4B44;max-width:560px;margin:0 0 24px;"><?= e($hotel['short_desc']) ?></p>
      <p style="color:#6B6B63;font-size:14px;max-width:560px;">Our team will share the latest fact sheet, room breakdown and B2B partner rates directly by email or WhatsApp.</p>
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
            <input class="input" type="text" name="company" required maxlength="160" value="<?= e($enquiryOld['company'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['company'])): ?><span class="field-error"><?= e($enquiryErrors['company']) ?></span><?php endif; ?>
          </label>
          <label class="field">
            Your name *
            <input class="input" type="text" name="name" required maxlength="120" value="<?= e($enquiryOld['name'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['name'])): ?><span class="field-error"><?= e($enquiryErrors['name']) ?></span><?php endif; ?>
          </label>
          <label class="field">
            Work email *
            <input class="input" type="email" name="email" required maxlength="190" value="<?= e($enquiryOld['email'] ?? '') ?>">
            <?php if (!empty($enquiryErrors['email'])): ?><span class="field-error"><?= e($enquiryErrors['email']) ?></span><?php endif; ?>
          </label>
          <label class="field">
            Phone / WhatsApp *
            <input class="input" type="tel" name="phone" required maxlength="15" value="<?= e($enquiryOld['phone'] ?? '') ?>">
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
          <label class="field">
            Dates, rooms and details
            <textarea class="textarea" name="message" rows="3" maxlength="3000"><?= e($enquiryOld['message'] ?? '') ?></textarea>
          </label>
          <button type="submit" class="btn btn--primary btn--full">Send enquiry</button>
          <p class="form-note">This is a rate request, not a confirmed booking.</p>
        </form>
      </div>
    </aside>
  </div>
</div>

<?php require __DIR__ . '/../partials/portal_footer.php'; ?>
