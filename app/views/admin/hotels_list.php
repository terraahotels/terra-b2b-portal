<?php
declare(strict_types=1);

$activeNav    = 'hotels';
$pageTitle    = 'Hotels';
$loadSortable = true;
require __DIR__ . '/../partials/admin_layout_start.php';
?>

<div class="page-head">
  <div>
    <p class="eyebrow">PORTFOLIO</p>
    <h1 class="serif page-title">Hotels</h1>
  </div>
  <div class="page-actions">
    <a class="btn btn--primary" href="/admin/hotels/new">+ Add hotel</a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card__label">Published</div>
    <div class="stat-card__value"><?= (int)$stats['published'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">Built here</div>
    <div class="stat-card__value"><?= (int)$stats['internal'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">External link</div>
    <div class="stat-card__value"><?= (int)$stats['external'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-card__label">Drafts</div>
    <div class="stat-card__value"><?= (int)$stats['drafts'] ?></div>
  </div>
</div>

<div class="toolbar">
  <div class="chips">
    <a class="chip<?= $modeFilter === 'all' ? ' is-active' : '' ?>" href="/admin/hotels<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>">All</a>
    <a class="chip<?= $modeFilter === 'internal' ? ' is-active' : '' ?>" href="/admin/hotels?mode=internal<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">Built here</a>
    <a class="chip<?= $modeFilter === 'external' ? ' is-active' : '' ?>" href="/admin/hotels?mode=external<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">External link</a>
  </div>
  <form method="get" action="/admin/hotels" style="display:flex;gap:8px;align-items:center;">
    <?php if ($modeFilter !== 'all'): ?>
      <input type="hidden" name="mode" value="<?= e($modeFilter) ?>">
    <?php endif; ?>
    <input class="input" type="search" name="q" placeholder="Search hotels…" value="<?= e($q) ?>" style="width:220px;">
    <button type="submit" class="btn btn--outline">Search</button>
  </form>
</div>

<div class="table-wrap">
  <table class="data-table">
    <thead>
      <tr>
        <th style="width:105px;">Order</th>
        <th>Hotel</th>
        <th>Destination</th>
        <th>Detail page</th>
        <th>Status</th>
        <th>Updated</th>
        <th style="text-align:right;">Actions</th>
      </tr>
    </thead>
    <tbody data-sortable-hotels>
      <?php if ($hotels === []): ?>
        <tr><td colspan="7" style="text-align:center;color:#6B6B63;padding:28px;">No hotels match your filter.</td></tr>
      <?php else: ?>
        <?php foreach ($hotels as $h): ?>
          <?php
            $thumb = !empty($h['cover_photo']) ? thumb_path_for((string)$h['cover_photo']) : '/assets/img/placeholder.svg';
            $isExt = ($h['link_mode'] === 'external');
          ?>
          <tr data-hotel-id="<?= (int)$h['id'] ?>">
            <td>
              <div style="display:flex;align-items:center;gap:4px;">
                <span class="drag-handle" title="Drag to reorder" aria-label="Drag handle">
                  <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/></svg>
                </span>
                <button type="button" class="btn btn--outline btn--sm" data-move-dir="up" aria-label="Move up" style="padding:0 8px;">↑</button>
                <button type="button" class="btn btn--outline btn--sm" data-move-dir="down" aria-label="Move down" style="padding:0 8px;">↓</button>
              </div>
            </td>
            <td>
              <div class="hotel-cell">
                <img class="hotel-thumb" src="<?= e($thumb) ?>" alt="" width="56" height="40" loading="lazy">
                <div>
                  <a href="/admin/hotels/<?= (int)$h['id'] ?>/edit" style="font-weight:700;color:#24251F;"><?= e($h['name']) ?></a>
                  <?php if ((int)$h['coming_soon'] === 1): ?>
                    <span class="badge badge--draft" style="margin-left:6px;">Coming soon</span>
                  <?php endif; ?>
                  <div style="font-size:12px;color:#6B6B63;">/hotel/<?= e($h['slug']) ?></div>
                </div>
              </div>
            </td>
            <td><?= e($h['destination_name']) ?></td>
            <td>
              <?php if ($isExt): ?>
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-bottom:4px;">
                  <span class="badge badge--external">↗ External link</span>
                  <?php if ($h['link_status'] === 'broken'): ?>
                    <span class="badge badge--broken">Broken</span>
                  <?php elseif ($h['link_status'] === 'ok'): ?>
                    <span class="badge badge--ok">OK</span>
                  <?php endif; ?>
                </div>
                <div style="font-size:12px;color:#6B6B63;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                  <?= e((string)($h['external_url'] ?: 'No URL set')) ?>
                </div>
              <?php else: ?>
                <div style="margin-bottom:4px;"><span class="badge badge--internal">Built here</span></div>
                <?php
                  $pc = (int)$h['photo_count'];
                  $rc = (int)$h['room_count'];
                  $dc = (int)$h['dl_count'];
                  $missing = [];
                  if ($rc === 0) $missing[] = 'rooms';
                  if ($dc === 0) $missing[] = 'downloads';
                ?>
                <div style="font-size:12px;color:#6B6B63;">
                  <?= $pc ?> photo<?= $pc === 1 ? '' : 's' ?> · <?= $rc ?> room<?= $rc === 1 ? '' : 's' ?> · <?= $dc ?> file<?= $dc === 1 ? '' : 's' ?>
                  <?php if ($missing !== []): ?>
                    <span style="color:#8A5A00;"> · Missing: <?= e(implode(', ', $missing)) ?></span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge badge--<?= e($h['status']) ?>"><?= e(ucfirst($h['status'])) ?></span>
            </td>
            <td style="font-size:12px;color:#6B6B63;white-space:nowrap;">
              <?= e(date('d M Y', strtotime((string)$h['updated_at']))) ?>
            </td>
            <td style="text-align:right;white-space:nowrap;">
              <a class="btn btn--outline btn--sm" href="/admin/hotels/<?= (int)$h['id'] ?>/edit">Edit</a>
              <?php
                $previewHref = $isExt && !empty($h['external_url'])
                    ? (string)$h['external_url']
                    : ('/hotel/' . $h['slug'] . ($h['status'] !== 'published' ? '?preview=1' : ''));
              ?>
              <a class="btn btn--outline btn--sm" href="<?= e($previewHref) ?>" target="_blank" rel="noopener">Preview</a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../partials/admin_layout_end.php'; ?>
