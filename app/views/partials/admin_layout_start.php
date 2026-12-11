<?php
declare(strict_types=1);

$user       = $user ?? current_user();
$role       = $user['role'] ?? '';
$activeNav  = $activeNav ?? '';
$pageTitle  = ($pageTitle ?? 'Admin') . ' — ' . setting('portal_name', 'Terraa Hotels') . ' Admin';
$logoSrc    = setting('logo', '/assets/img/logo.png');
$flashes    = get_flashes();
$loadSortable = !empty($loadSortable);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<div class="admin-shell">
  <aside class="admin-sidebar">
    <a class="sidebar-brand" href="/admin">
      <?php if ($logoSrc !== ''): ?>
        <img src="<?= e($logoSrc) ?>" alt="<?= e(setting('portal_name', 'Terraa Hotels')) ?>" width="36" height="36">
      <?php endif; ?>
      <span>
        <span class="serif sidebar-brand__name"><?= e(setting('portal_name', 'Terraa Hotels')) ?></span>
        <span class="sidebar-brand__sub">PORTAL ADMIN</span>
      </span>
    </a>

    <nav class="sidebar-nav" aria-label="Admin navigation">
      <a class="sidebar-link<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>" href="/admin">
        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
        Dashboard
      </a>

      <?php if (user_can($role, ['owner', 'editor'])): ?>
        <a class="sidebar-link<?= $activeNav === 'hotels' ? ' is-active' : '' ?>" href="/admin/hotels">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
          Hotels
        </a>
      <?php endif; ?>

      <?php if (user_can($role, ['owner', 'sales'])): ?>
        <a class="sidebar-link<?= $activeNav === 'enquiries' ? ' is-active' : '' ?>" href="/admin/enquiries">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h16v16H4z"/><path d="M4 7l8 6 8-6"/></svg>
          Partner enquiries
        </a>
      <?php endif; ?>

      <?php if (user_can($role, ['owner', 'editor'])): ?>
        <a class="sidebar-link<?= $activeNav === 'settings' ? ' is-active' : '' ?>" href="/admin/settings">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          Settings
        </a>
      <?php endif; ?>

      <a class="sidebar-link" href="/" target="_blank" rel="noopener">
        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        View portal ↗
      </a>
    </nav>

    <div class="sidebar-footer">
      <?php if ($user): ?>
        <div class="sidebar-user"><?= e($user['name']) ?> · <?= e(ucfirst($user['role'])) ?></div>
      <?php endif; ?>
      <form method="post" action="/admin/logout" style="width:100%;margin:0;">
        <?= csrf_field() ?>
        <button type="submit" class="sidebar-link" style="width:100%;">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Log out
        </button>
      </form>
    </div>
  </aside>

  <main class="admin-main">
    <div class="admin-container">
      <?php foreach ($flashes as $f): ?>
        <div class="flash flash--<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
