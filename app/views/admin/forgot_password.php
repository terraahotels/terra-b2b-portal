<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Forgot Password — <?= e(setting('portal_name', 'Terraa Hotels')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="auth-page">
  <div class="auth-card">
    <p class="eyebrow">PORTAL ADMIN</p>
    <h1 class="serif" style="margin:0 0 12px;font-size:32px;">Reset password</h1>

    <?php if (!empty($sent)): ?>
      <div class="flash flash--success">If an active admin account matches that email, a reset link (valid for 1 hour) has been sent.</div>
    <?php else: ?>
      <p style="margin:0 0 18px;color:#4A4B44;font-size:13px;">Enter your admin email address and we will email you a password reset link.</p>
      <form method="post" action="/admin/forgot-password" style="display:flex;flex-direction:column;gap:14px;">
        <?= csrf_field() ?>
        <label class="field">
          Admin email
          <input class="input" type="email" name="email" required autofocus>
        </label>
        <button type="submit" class="btn btn--primary" style="width:100%;">Send reset link</button>
      </form>
    <?php endif; ?>

    <p style="margin:18px 0 0;font-size:12px;"><a href="/admin/login">← Back to login</a></p>
  </div>
</body>
</html>
