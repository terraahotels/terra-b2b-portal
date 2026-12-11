<?php
declare(strict_types=1);

$headerMode   = '404';
$footerMode   = 'detail';
$pageTitle    = 'Page not found — ' . setting('portal_name', 'Terraa Hotels');
$forceNoindex = true;
require __DIR__ . '/../partials/portal_header.php';
?>

<div class="center-card-wrap">
  <div class="center-card" style="text-align:center;">
    <p class="eyebrow">404</p>
    <h1 class="serif">Page not found.</h1>
    <p style="margin:0 0 24px;color:#4A4B44;">The hotel or page you are looking for is not available on the partner portal.</p>
    <a class="btn btn--ink" href="/">← View all hotels</a>
  </div>
</div>

<?php require __DIR__ . '/../partials/portal_footer.php'; ?>
