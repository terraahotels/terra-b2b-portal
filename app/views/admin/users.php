<?php
declare(strict_types=1);

$activeNav = 'settings';
$pageTitle = 'Admin Users';
require __DIR__ . '/../partials/admin_layout_start.php';
?>

<div class="page-head">
  <div>
    <p class="eyebrow">CONFIGURATION</p>
    <h1 class="serif page-title">Admin users</h1>
  </div>
</div>

<div class="tabs">
  <a class="tab-btn" href="/admin/settings?tab=general" style="display:inline-flex;align-items:center;">General</a>
  <a class="tab-btn" href="/admin/settings?tab=email" style="display:inline-flex;align-items:center;">Email &amp; enquiries</a>
  <a class="tab-btn" href="/admin/settings?tab=external" style="display:inline-flex;align-items:center;">External links</a>
  <a class="tab-btn is-active" href="/admin/users" style="display:inline-flex;align-items:center;">Admin users</a>
  <a class="tab-btn" href="/admin/settings?tab=seo" style="display:inline-flex;align-items:center;">SEO</a>
</div>

<div class="card" style="max-width:860px;">
  <h2 class="serif card__title">Invite a team member</h2>
  <form method="post" action="/admin/users/save" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="invite">
    <label class="field" style="flex:1;min-width:170px;">
      Full name
      <input class="input" type="text" name="name" required maxlength="120" placeholder="Name">
    </label>
    <label class="field" style="flex:1;min-width:200px;">
      Email
      <input class="input" type="email" name="email" required maxlength="190" placeholder="teammate@terraahotels.com">
    </label>
    <label class="field" style="width:140px;">
      Role
      <select class="select" name="role">
        <option value="editor">Editor</option>
        <option value="sales">Sales</option>
        <option value="owner">Owner</option>
      </select>
    </label>
    <button type="submit" class="btn btn--primary">Send invite</button>
  </form>
  <p class="field-hint" style="margin:10px 0 0;">
    <strong>Owner:</strong> full access (including SMTP &amp; users) ·
    <strong>Editor:</strong> hotels &amp; General/External/SEO settings ·
    <strong>Sales:</strong> dashboard &amp; enquiries only.
  </p>
</div>

<div class="table-wrap" style="max-width:860px;">
  <table class="data-table">
    <thead>
      <tr>
        <th>Name &amp; email</th>
        <th>Role</th>
        <th>Status</th>
        <th>Last login</th>
        <th style="text-align:right;">Save</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <?php $isSelf = ((int)$u['id'] === (int)$user['id']); ?>
        <tr>
          <td>
            <strong><?= e($u['name']) ?></strong><?= $isSelf ? ' <span class="badge badge--internal">You</span>' : '' ?><br>
            <span style="font-size:12px;color:#6B6B63;"><?= e($u['email']) ?></span>
          </td>
          <td colspan="4">
            <form method="post" action="/admin/users/save" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">

              <select class="select" name="role" style="width:120px;min-height:38px;" <?= $isSelf ? 'disabled' : '' ?>>
                <option value="owner" <?= $u['role'] === 'owner' ? 'selected' : '' ?>>Owner</option>
                <option value="editor" <?= $u['role'] === 'editor' ? 'selected' : '' ?>>Editor</option>
                <option value="sales" <?= $u['role'] === 'sales' ? 'selected' : '' ?>>Sales</option>
              </select>
              <?php if ($isSelf): ?>
                <input type="hidden" name="role" value="owner">
                <input type="hidden" name="is_active" value="1">
              <?php endif; ?>

              <label class="check-row" style="min-height:36px;">
                <input type="checkbox" name="is_active" value="1" <?= (int)$u['is_active'] === 1 ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
                Active
              </label>

              <span style="font-size:12px;color:#6B6B63;">
                <?= $u['last_login_at'] ? e(date('d M Y, H:i', strtotime((string)$u['last_login_at']))) : 'Never' ?>
              </span>

              <button type="submit" class="btn btn--outline btn--sm" <?= $isSelf ? 'disabled' : '' ?>>Update</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../partials/admin_layout_end.php'; ?>
