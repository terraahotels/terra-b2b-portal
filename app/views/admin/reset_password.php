<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Set Password — <?= e(setting('portal_name', 'Terraa Hotels')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="auth-page">
  <div class="auth-card">
    <p class="eyebrow">PORTAL ADMIN</p>
    <h1 class="serif" style="margin:0 0 12px;font-size:32px;">Set your password</h1>

    <?php if (!empty($error)): ?>
      <div class="flash flash--error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (empty($valid)): ?>
      <div class="flash flash--error">This password link is invalid or has expired. Please request a new one.</div>
      <p style="margin:14px 0 0;font-size:13px;"><a href="/admin/forgot-password">Request new reset link</a></p>
    <?php else: ?>
      <p style="margin:0 0 16px;font-size:13px;color:#4A4B44;">Account: <strong><?= e($email) ?></strong></p>
      <form method="post" action="/admin/reset-password" style="display:flex;flex-direction:column;gap:14px;">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label class="field">
          New password (min 10 characters)
          <input class="input" type="password" name="password" required minlength="10">
        </label>
        <label class="field">
          Confirm new password
          <input class="input" type="password" name="password_confirm" required minlength="10">
        </label>
        <button type="submit" class="btn btn--primary" style="width:100%;">Save password</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
