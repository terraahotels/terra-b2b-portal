<?php
declare(strict_types=1);

$portalName  = setting('portal_name', 'Terraa Hotels');
$mainSiteUrl = setting('main_site_url', 'https://terraahotels.com');
$mainHost    = host_from_url($mainSiteUrl) ?: 'terraahotels.com';
$footerMode  = $footerMode ?? 'home';
?>
</main>
<footer class="site-footer">
  <div class="container site-footer__inner">
    <?php if ($footerMode === 'detail'): ?>
      <a href="/">← All hotels</a>
      <span>© <?= date('Y') ?> <?= e($portalName) ?> · Partner Portal</span>
    <?php else: ?>
      <span>© <?= date('Y') ?> <?= e($portalName) ?> · Partner Portal</span>
      <div class="site-footer__links">
        <?php if ($mainSiteUrl !== ''): ?>
          <a href="<?= e($mainSiteUrl) ?>" target="_blank" rel="noopener"><?= e($mainHost) ?> ↗</a>
        <?php endif; ?>
        <a href="/#enquiry">Contact sales</a>
      </div>
    <?php endif; ?>
  </div>
</footer>
<script src="/assets/js/portal.js" defer></script>
</body>
</html>
