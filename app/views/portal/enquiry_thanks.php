<?php
declare(strict_types=1);

$headerMode = 'thanks';
$footerMode = 'detail';
require __DIR__ . '/../partials/portal_header.php';
?>

<div class="center-card-wrap">
  <div class="center-card">
    <p class="eyebrow">ENQUIRY RECEIVED</p>
    <h1 class="serif">Thank you — we’ll be in touch.</h1>
    <p style="margin:0 0 20px;color:#4A4B44;">
      Our sales team has received your partner rate request<?= $enquiry ? ' for <strong>' . e($hotelName) . '</strong>' : '' ?> and will reply by email shortly.
      <?php if (setting('send_partner_copy', '1') === '1'): ?>
        A confirmation copy has also been sent to your work email.
      <?php endif; ?>
    </p>

    <?php if ($enquiry): ?>
      <div style="background:#F4F0E8;border-radius:4px;padding:16px 18px;margin-bottom:24px;font-size:13px;color:#4A4B44;">
        <div style="font-weight:700;color:#24251F;margin-bottom:6px;">Reference #<?= (int)$enquiry['id'] ?></div>
        <div><strong>Agency:</strong> <?= e($enquiry['company']) ?> (<?= e($enquiry['name']) ?>)</div>
        <div><strong>Property:</strong> <?= e($hotelName) ?></div>
        <?php if (!empty($enquiry['check_in']) || !empty($enquiry['check_out'])): ?>
          <div><strong>Stay:</strong> <?= e((string)$enquiry['check_in']) ?><?= !empty($enquiry['check_out']) ? ' → ' . e((string)$enquiry['check_out']) : '' ?></div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
      <?php if ($showWhatsapp && $waHref !== ''): ?>
        <a class="btn btn--ink" href="<?= e($waHref) ?>" target="_blank" rel="noopener">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.4 8.4 0 0 1-12.5 7.3L3 20l1.3-5.2A8.4 8.4 0 1 1 21 11.5z"/></svg>
          Continue on WhatsApp
        </a>
      <?php endif; ?>
      <a class="btn btn--outline" href="/">← Back to all hotels</a>
    </div>

    <p class="form-note" style="margin-top:20px;">This is a rate request, not a confirmed booking.</p>
  </div>
</div>

<?php require __DIR__ . '/../partials/portal_footer.php'; ?>
