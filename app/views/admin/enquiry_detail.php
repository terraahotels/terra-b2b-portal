<?php
declare(strict_types=1);

$activeNav = 'enquiries';
$pageTitle = 'Enquiry #' . (int)$enquiry['id'];
require __DIR__ . '/../partials/admin_layout_start.php';

$hotelLabel = $enquiry['hotel_name'] ?: 'Any / several hotels';
$mailtoHref = 'mailto:' . rawurlencode((string)$enquiry['email'])
    . '?subject=' . rawurlencode('Re: Partner rate enquiry — ' . $hotelLabel);
$waHref = whatsapp_url(
    (string)$enquiry['phone'],
    'Hello ' . $enquiry['name'] . ', thank you for your partner enquiry for ' . $hotelLabel . '.'
);
?>

<div class="page-head">
  <div>
    <p class="eyebrow"><a href="/admin/enquiries" style="color:inherit;">← ALL ENQUIRIES</a></p>
    <h1 class="serif page-title"><?= e($enquiry['company']) ?> <span style="font-size:22px;color:#6B6B63;">#<?= (int)$enquiry['id'] ?></span></h1>
  </div>
  <div class="page-actions">
    <a class="btn btn--outline" href="<?= e($mailtoHref) ?>">Reply by email</a>
    <a class="btn btn--ink" href="<?= e($waHref) ?>" target="_blank" rel="noopener">WhatsApp</a>
    <?php if ((int)$enquiry['email_sent'] === 0): ?>
      <form method="post" action="/admin/enquiries/<?= (int)$enquiry['id'] ?>/resend" style="margin:0;">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--primary">Resend notification</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php if ((int)$enquiry['email_sent'] === 0): ?>
  <div class="flash flash--warning">The team notification email did not send when this enquiry was submitted. Check SMTP settings or click “Resend notification”.</div>
<?php endif; ?>

<div class="editor-layout">
  <div class="card">
    <p class="eyebrow">ENQUIRY DETAILS</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:22px;">
      <div>
        <div class="stat-card__label">Partner name</div>
        <div style="font-weight:600;margin-top:4px;"><?= e($enquiry['name']) ?></div>
      </div>
      <div>
        <div class="stat-card__label">Agency / company</div>
        <div style="font-weight:600;margin-top:4px;"><?= e($enquiry['company']) ?></div>
      </div>
      <div>
        <div class="stat-card__label">Partner type</div>
        <div style="margin-top:4px;"><?= e(partner_type_label($enquiry['partner_type'])) ?></div>
      </div>
      <div>
        <div class="stat-card__label">Work email</div>
        <div style="margin-top:4px;"><a href="mailto:<?= e($enquiry['email']) ?>"><?= e($enquiry['email']) ?></a></div>
      </div>
      <div>
        <div class="stat-card__label">Phone / WhatsApp</div>
        <div style="margin-top:4px;"><?= e($enquiry['phone']) ?></div>
      </div>
      <div>
        <div class="stat-card__label">Hotel</div>
        <div style="font-weight:600;margin-top:4px;"><?= e($hotelLabel) ?></div>
      </div>
      <div>
        <div class="stat-card__label">Check-in / Check-out</div>
        <div style="margin-top:4px;">
          <?= e($enquiry['check_in'] ?: '—') ?> → <?= e($enquiry['check_out'] ?: '—') ?>
        </div>
      </div>
      <div>
        <div class="stat-card__label">Rooms / guests</div>
        <div style="margin-top:4px;"><?= e($enquiry['rooms_guests'] ?: '—') ?></div>
      </div>
      <div>
        <div class="stat-card__label">Received</div>
        <div style="margin-top:4px;"><?= e(date('d M Y, H:i', strtotime((string)$enquiry['created_at']))) ?></div>
      </div>
    </div>

    <div class="stat-card__label" style="margin-bottom:6px;">Message / details</div>
    <div style="padding:14px 16px;background:#FAF8F4;border:1px solid #E6E0D4;border-radius:4px;white-space:pre-wrap;color:#24251F;">
      <?= e($enquiry['message'] ?: 'No additional message provided.') ?>
    </div>
  </div>

  <div class="card">
    <p class="eyebrow">STATUS &amp; NOTES</p>
    <form method="post" action="/admin/enquiries/<?= (int)$enquiry['id'] ?>/status" style="display:flex;flex-direction:column;gap:14px;">
      <?= csrf_field() ?>
      <label class="field">
        Status
        <select class="select" name="status">
          <?php foreach (enquiry_status_options() as $val => $label): ?>
            <option value="<?= e($val) ?>" <?= $enquiry['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label class="field">
        Internal note
        <textarea class="textarea" name="internal_note" rows="5" placeholder="Quoted seasonal tariff, follow-up reminder…"><?= e((string)$enquiry['internal_note']) ?></textarea>
      </label>

      <button type="submit" class="btn btn--primary">Save changes</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../partials/admin_layout_end.php'; ?>
