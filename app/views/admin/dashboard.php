<?php
declare(strict_types=1);

$activeNav = 'dashboard';
$pageTitle = 'Dashboard';
require __DIR__ . '/../partials/admin_layout_start.php';

$role = $user['role'] ?? '';
$canEditHotels = user_can($role, ['owner', 'editor']);
$canViewEnquiries = user_can($role, ['owner', 'sales']);

$maxHotelCnt = max(1, ...array_map(static fn($r) => (int)$r['cnt'], $byHotel ?: [['cnt' => 1]]));
$maxTypeCnt  = max(1, ...array_map(static fn($r) => (int)$r['cnt'], $byType ?: [['cnt' => 1]]));
?>

<div class="page-head">
  <div>
    <p class="eyebrow">OVERVIEW</p>
    <h1 class="serif page-title">Dashboard</h1>
  </div>
  <div class="page-actions">
    <?php if ($canEditHotels): ?>
      <a class="btn btn--primary" href="/admin/hotels/new">+ Add hotel</a>
    <?php endif; ?>
    <?php if ($canViewEnquiries): ?>
      <a class="btn btn--outline" href="/admin/enquiries">View enquiries</a>
    <?php endif; ?>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card__label">New enquiries</div>
    <div class="stat-card__value"><?= $newEnquiries ?></div>
    <div class="stat-card__sub">Awaiting rate response</div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">Enquiries this month</div>
    <div class="stat-card__value"><?= $monthEnquiries ?></div>
    <div class="stat-card__sub"><?= date('F Y') ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">Hotels published</div>
    <div class="stat-card__value"><?= $pubHotels ?> <span style="font-size:20px;color:#6B6B63;">of <?= $totalHotels ?></span></div>
    <div class="stat-card__sub"><?= $totalHotels - $pubHotels ?> draft(s)</div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">External links</div>
    <div class="stat-card__value"><?= $extHotels ?></div>
    <div class="stat-card__sub">
      <?php if ($brokenExt > 0): ?>
        <span style="color:#A8262C;font-weight:700;"><?= $brokenExt ?> broken</span>
      <?php else: ?>
        <span style="color:#1E6B45;font-weight:600;">All working</span>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="dash-grid">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
      <h2 class="serif card__title" style="margin:0;">Latest enquiries</h2>
      <?php if ($canViewEnquiries): ?>
        <a href="/admin/enquiries" style="font-size:12px;font-weight:700;">All enquiries →</a>
      <?php endif; ?>
    </div>

    <?php if ($latestEnquiries === []): ?>
      <p style="color:#6B6B63;margin:0;">No partner enquiries yet.</p>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($latestEnquiries as $eq): ?>
          <div class="attention-item">
            <div>
              <strong><?= e($eq['company']) ?></strong> · <?= e($eq['name']) ?><br>
              <span style="font-size:12px;color:#6B6B63;">
                <?= e($eq['hotel_name'] ?: 'Any / several hotels') ?> · <?= e(date('d M, H:i', strtotime((string)$eq['created_at']))) ?>
              </span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
              <span class="badge badge--<?= e($eq['status']) ?>"><?= e(enquiry_status_label($eq['status'])) ?></span>
              <?php if ($canViewEnquiries): ?>
                <a class="btn btn--outline btn--sm" href="/admin/enquiries/<?= (int)$eq['id'] ?>">Open</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2 class="serif card__title">Needs attention</h2>
    <?php if ($attention === []): ?>
      <p style="color:#1E6B45;font-weight:600;margin:0;">Everything looks healthy across all hotels.</p>
    <?php else: ?>
      <ul class="attention-list">
        <?php foreach (array_slice($attention, 0, 8) as $item): ?>
          <li class="attention-item">
            <div>
              <strong><?= e($item['hotel']) ?></strong><br>
              <span style="font-size:12px;color:#4A4B44;"><?= e($item['issue']) ?></span>
            </div>
            <?php if ($canEditHotels): ?>
              <a class="btn btn--outline btn--sm" href="/admin/hotels/<?= (int)$item['hotel_id'] ?>/edit">Edit</a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2 class="serif card__title">Enquiries by hotel</h2>
    <?php if ($byHotel === []): ?>
      <p style="color:#6B6B63;margin:0;">No enquiry data yet.</p>
    <?php else: ?>
      <?php foreach ($byHotel as $row): ?>
        <?php $pct = round(((int)$row['cnt'] / $maxHotelCnt) * 100); ?>
        <div class="bar-row">
          <div class="bar-row__meta">
            <span><?= e($row['label']) ?></span>
            <strong><?= (int)$row['cnt'] ?></strong>
          </div>
          <div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%;"></div></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2 class="serif card__title">Enquiries by partner type</h2>
    <?php if ($byType === []): ?>
      <p style="color:#6B6B63;margin:0;">No enquiry data yet.</p>
    <?php else: ?>
      <?php foreach ($byType as $row): ?>
        <?php $pct = round(((int)$row['cnt'] / $maxTypeCnt) * 100); ?>
        <div class="bar-row">
          <div class="bar-row__meta">
            <span><?= e(partner_type_label($row['partner_type'])) ?></span>
            <strong><?= (int)$row['cnt'] ?></strong>
          </div>
          <div class="bar-track"><div class="bar-fill bar-fill--red" style="width:<?= $pct ?>%;"></div></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../partials/admin_layout_end.php'; ?>
