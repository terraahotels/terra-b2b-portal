<?php
declare(strict_types=1);
$activeNav = '';
$pageTitle = 'Change Password';
require __DIR__ . '/../partials/admin_layout_start.php';
?>

<div class="card" style="max-width:480px;">
  <p class="eyebrow">SECURITY</p>
  <h1 class="serif card__title" style="font-size:32px;">Set a new password</h1>
  <p style="color:#4A4B44;margin:0 0 18px;">You must set a personal password before using the admin panel.</p>

  <?php if (!empty($error)): ?>
    <div class="flash flash--error"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="/admin/change-password" style="display:flex;flex-direction:column;gap:14px;">
    <?= csrf_field() ?>
    <label class="field">
      New password (min 10 characters)
      <input class="input" type="password" name="password" required minlength="10">
    </label>
    <label class="field">
      Confirm new password
      <input class="input" type="password" name="password_confirm" required minlength="10">
    </label>
    <button type="submit" class="btn btn--primary">Update password &amp; continue</button>
  </form>
</div>

<?php require __DIR__ . '/../partials/admin_layout_end.php'; ?>
