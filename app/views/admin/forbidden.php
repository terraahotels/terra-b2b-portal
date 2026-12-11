<?php
declare(strict_types=1);
$activeNav = '';
$pageTitle = 'Access Denied';
require __DIR__ . '/../partials/admin_layout_start.php';
?>
<div class="card" style="max-width:520px;">
  <p class="eyebrow">403 FORBIDDEN</p>
  <h1 class="serif card__title" style="font-size:32px;">You don’t have access to this page.</h1>
  <p style="color:#4A4B44;margin:0 0 18px;">Your current role (<strong><?= e(ucfirst($user['role'] ?? '')) ?></strong>) does not permit accessing this section.</p>
  <a class="btn btn--ink" href="/admin">← Return to dashboard</a>
</div>
<?php require __DIR__ . '/../partials/admin_layout_end.php'; ?>
