<?php
declare(strict_types=1);

$portalName   = setting('portal_name', 'Terraa Hotels');
$mainSiteUrl  = setting('main_site_url', 'https://terraahotels.com');
$logoSrc      = setting('logo', '/assets/img/logo.png');
$isNoindex    = (setting('noindex', '0') === '1') || !empty($forceNoindex);
$headerMode   = $headerMode ?? 'home';
$pageTitle    = $pageTitle ?? ($portalName . ' — B2B Partner Portal');
$metaDesc     = $metaDescription ?? '';
$canonicalUrl = $canonicalUrl ?? base_url('/');
$ogImage      = $ogImage ?? base_url(setting('hero_image', '/assets/img/hero.jpg'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <?php if ($metaDesc !== ''): ?>
    <meta name="description" content="<?= e($metaDesc) ?>">
  <?php endif; ?>
  <?php if ($isNoindex): ?>
    <meta name="robots" content="noindex, nofollow">
  <?php endif; ?>
  <link rel="canonical" href="<?= e($canonicalUrl) ?>">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <?php if ($metaDesc !== ''): ?>
    <meta property="og:description" content="<?= e($metaDesc) ?>">
  <?php endif; ?>
  <meta property="og:url" content="<?= e($canonicalUrl) ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;1,400&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/portal.css">
  <?php if (!empty($jsonLd)): ?>
    <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <?php endif; ?>
</head>
<body>
<header class="site-header">
  <div class="container site-header__inner">
    <a class="brand" href="/">
      <?php if ($logoSrc !== ''): ?>
        <img class="brand__logo" src="<?= e($logoSrc) ?>" alt="<?= e($portalName) ?>" width="40" height="40">
      <?php endif; ?>
      <span class="brand__text">
        <span class="serif brand__name"><?= e($portalName) ?></span>
        <span class="brand__sub">PARTNER PORTAL</span>
      </span>
    </a>

    <?php if ($headerMode === 'home'): ?>
      <nav class="site-nav" aria-label="Main">
        <a href="#hotels" class="is-active">Hotels</a>
        <a href="#why">Why partner</a>
        <a href="#enquiry">Partner enquiry</a>
        <?php if ($mainSiteUrl !== ''): ?>
          <a href="<?= e($mainSiteUrl) ?>" target="_blank" rel="noopener">Main website ↗</a>
        <?php endif; ?>
      </nav>
      <a class="btn btn--primary" href="#enquiry">Become a partner</a>
    <?php else: ?>
      <a class="btn btn--primary" href="<?= $headerMode === 'detail' ? '#enquire' : '/#enquiry' ?>">Request partner rates</a>
    <?php endif; ?>
  </div>
</header>
<main>
