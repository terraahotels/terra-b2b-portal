<?php
declare(strict_types=1);
$flashes = get_flashes();
$logoSrc = setting('logo', '/assets/img/logo.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Login — <?= e(setting('portal_name', 'Terraa Hotels')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="auth-page">
  <div class="auth-card">
    <div class="auth-brand">
      <?php if ($logoSrc !== ''): ?>
        <img src="<?= e($logoSrc) ?>" alt="<?= e(setting('portal_name', 'Terraa Hotels')) ?>">
      <?php endif; ?>
      <div>
        <div class="serif" style="font-size:24px;line-height:1;"><?= e(setting('portal_name', 'Terraa Hotels')) ?></div>
        <div class="eyebrow" style="margin:4px 0 0;">PORTAL ADMIN</div>
      </div>
    </div>

    <?php foreach ($flashes as $f): ?>
      <div class="flash flash--<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?php if (!empty($error)): ?>
      <div class="flash flash--error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/admin/login" style="display:flex;flex-direction:column;gap:14px;">
      <?= csrf_field() ?>
      <label class="field">
        Email
        <input class="input" type="email" name="email" required autofocus value="<?= e($email ?? '') ?>">
      </label>
      <label class="field">
        Password
        <input class="input" type="password" name="password" required>
      </label>
      <label class="check-row" style="min-height:36px;">
        <input type="checkbox" name="remember" value="1">
        Keep me logged in for 30 days
      </label>
      <button type="submit" class="btn btn--primary" style="width:100%;">Log in</button>
    </form>

    <div style="margin-top:18px;display:flex;justify-content:space-between;font-size:12px;">
      <a href="/admin/forgot-password">Forgot password?</a>
      <a href="/" style="color:#6B6B63;">← View portal</a>
    </div>
  </div>
</body>
</html>
