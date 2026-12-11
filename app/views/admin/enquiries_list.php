<?php
declare(strict_types=1);

$activeNav = 'enquiries';
$pageTitle = 'Partner Enquiries';
require __DIR__ . '/../partials/admin_layout_start.php';

$qs = http_build_query(array_filter($filters, static fn($v) => $v !== '' && $v !== 'all'));
$exportUrl = '/admin/enquiries/export.csv' . ($qs !== '' ? '?' . $qs : '');
?>

<div class="page-head">
  <div>
    <p class="eyebrow">SALES DESK</p>
    <h1 class="serif page-title">Partner enquiries</h1>
  </div>
  <div class="page-actions">
    <a class="btn btn--outline" href="<?= e($exportUrl) ?>">Export CSV</a>
  </div>
</div>

<div class="toolbar">
  <div class="chips">
    <?php
      $tabs = ['all' => 'All', 'new' => 'New', 'rates_sent' => 'Rates sent', 'confirmed' => 'Confirmed', 'closed' => 'Closed'];
      foreach ($tabs as $key => $label):
        $params = array_merge($filters, ['status' => $key]);
        if ($key === 'all') unset($params['status']);
        $href = '/admin/enquiries' . ($params ? '?' . http_build_query(array_filter($params)) : '');
    ?>
      <a class="chip<?= $filters['status'] === $key ? ' is-active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<form method="get" action="/admin/enquiries" class="card" style="padding:14px 16px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">
  <?php if ($filters['status'] !== 'all'): ?>
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
  <?php endif; ?>
  <label class="field" style="flex:1;min-width:190px;">
    Search company or email
    <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Agency name or email…">
  </label>
  <label class="field" style="width:155px;">
    From date
    <input class="input" type="date" name="from" value="<?= e($filters['from']) ?>">
  </label>
  <label class="field" style="width:155px;">
    To date
    <input class="input" type="date" name="to" value="<?= e($filters['to']) ?>">
  </label>
  <button type="submit" class="btn btn--ink">Filter</button>
  <?php if ($filters['q'] !== '' || $filters['from'] !== '' || $filters['to'] !== ''): ?>
    <a class="btn btn--outline" href="/admin/enquiries">Reset</a>
  <?php endif; ?>
</form>

<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr>
        <th>Received</th>
        <th>Partner</th>
        <th>Type</th>
        <th>Hotel</th>
        <th>Stay</th>
        <th>Status</th>
        <th style="text-align:right;">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($enquiries === []): ?>
        <tr><td colspan="7" style="text-align:center;color:#6B6B63;padding:28px;">No enquiries match your current filter.</td></tr>
      <?php else: ?>
        <?php foreach ($enquiries as $eq): ?>
          <?php
            $waLink = whatsapp_url((string)$eq['phone'], 'Hello ' . $eq['name'] . ', regarding your partner enquiry for ' . ($eq['hotel_name'] ?: 'Terraa Hotels') . '.');
            $stay   = trim(($eq['check_in'] ?? '') . (!empty($eq['check_out']) ? ' → ' . $eq['check_out'] : ''));
          ?>
          <tr>
            <td style="font-size:12px;color:#6B6B63;white-space:nowrap;">
              <?= e(date('d M Y', strtotime((string)$eq['created_at']))) ?><br>
              <?= e(date('H:i', strtotime((string)$eq['created_at']))) ?>
            </td>
            <td>
              <strong><?= e($eq['company']) ?></strong><br>
              <span style="font-size:12px;color:#4A4B44;"><?= e($eq['name']) ?> · <?= e($eq['email']) ?></span>
            </td>
            <td style="font-size:12px;"><?= e(partner_type_label($eq['partner_type'])) ?></td>
            <td><?= e($eq['hotel_name'] ?: 'Any / several') ?></td>
            <td style="font-size:12px;color:#4A4B44;">
              <?= e($stay ?: '—') ?>
              <?php if (!empty($eq['rooms_guests'])): ?>
                <br><span style="color:#6B6B63;"><?= e($eq['rooms_guests']) ?></span>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge badge--<?= e($eq['status']) ?>"><?= e(enquiry_status_label($eq['status'])) ?></span>
              <?php if ((int)$eq['email_sent'] === 0): ?>
                <div style="font-size:11px;color:#A8262C;margin-top:3px;">Email failed</div>
              <?php endif; ?>
            </td>
            <td style="text-align:right;white-space:nowrap;">
              <a class="btn btn--outline btn--sm" href="/admin/enquiries/<?= (int)$eq['id'] ?>">Open</a>
              <a class="btn btn--ink btn--sm" href="<?= e($waLink) ?>" target="_blank" rel="noopener">WhatsApp</a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../partials/admin_layout_end.php'; ?>
