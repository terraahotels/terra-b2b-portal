<?php
declare(strict_types=1);

$activeNav = 'settings';
$pageTitle = 'Settings';
require __DIR__ . '/../partials/admin_layout_start.php';
?>

<div class="page-head">
  <div>
    <p class="eyebrow">CONFIGURATION</p>
    <h1 class="serif page-title">Settings</h1>
  </div>
</div>

<div class="tabs">
  <a class="tab-btn<?= $tab === 'general' ? ' is-active' : '' ?>" href="/admin/settings?tab=general" style="display:inline-flex;align-items:center;">General</a>
  <?php if ($isOwner): ?>
    <a class="tab-btn<?= $tab === 'email' ? ' is-active' : '' ?>" href="/admin/settings?tab=email" style="display:inline-flex;align-items:center;">Email &amp; enquiries</a>
  <?php endif; ?>
  <a class="tab-btn<?= $tab === 'external' ? ' is-active' : '' ?>" href="/admin/settings?tab=external" style="display:inline-flex;align-items:center;">External links</a>
  <?php if ($isOwner): ?>
    <a class="tab-btn" href="/admin/users" style="display:inline-flex;align-items:center;">Admin users</a>
  <?php endif; ?>
  <a class="tab-btn<?= $tab === 'seo' ? ' is-active' : '' ?>" href="/admin/settings?tab=seo" style="display:inline-flex;align-items:center;">SEO</a>
</div>

<?php if ($tab === 'general'): ?>
  <form method="post" action="/admin/settings" enctype="multipart/form-data" class="card" style="max-width:760px;">
    <?= csrf_field() ?>
    <input type="hidden" name="tab" value="general">
    <h2 class="serif card__title">General portal settings</h2>

    <div class="form-grid form-grid--2">
      <label class="field">
        Portal name
        <input class="input" type="text" name="portal_name" value="<?= e($settings['portal_name'] ?? 'Terraa Hotels') ?>">
      </label>
      <label class="field">
        Main website URL
        <input class="input" type="url" name="main_site_url" value="<?= e($settings['main_site_url'] ?? 'https://terraahotels.com') ?>">
      </label>
      <label class="field">
        Sales email
        <input class="input" type="email" name="sales_email" value="<?= e($settings['sales_email'] ?? '') ?>">
      </label>
      <label class="field">
        Sales WhatsApp number (with country code)
        <input class="input" type="text" name="sales_whatsapp" value="<?= e($settings['sales_whatsapp'] ?? '') ?>" placeholder="+919800000000">
      </label>
    </div>

    <div style="display:flex;flex-direction:column;gap:14px;margin-top:16px;">
      <label class="field">
        Hero headline (supports &lt;em&gt; for italic accent)
        <input class="input" type="text" name="hero_headline" value="<?= e($settings['hero_headline'] ?? '') ?>">
      </label>
      <label class="field">
        Hero subtext
        <textarea class="textarea" name="hero_text" rows="3"><?= e($settings['hero_text'] ?? '') ?></textarea>
      </label>
      <div class="form-grid form-grid--2">
        <label class="field">
          Logo image (JPG, PNG, WebP)
          <input class="input" type="file" name="logo_upload" accept="image/jpeg,image/png,image/webp" style="padding-top:9px;">
          <span class="field-hint">Current: <?= e($settings['logo'] ?? '/assets/img/logo.png') ?></span>
        </label>
        <label class="field">
          Hero background image (JPG, PNG, WebP)
          <input class="input" type="file" name="hero_upload" accept="image/jpeg,image/png,image/webp" style="padding-top:9px;">
          <span class="field-hint">Current: <?= e($settings['hero_image'] ?? '/assets/img/hero.jpg') ?></span>
        </label>
      </div>
    </div>

    <div style="margin-top:20px;">
      <button type="submit" class="btn btn--primary">Save general settings</button>
    </div>
  </form>

<?php elseif ($tab === 'email' && $isOwner): ?>
  <form method="post" action="/admin/settings" class="card" style="max-width:760px;">
    <?= csrf_field() ?>
    <input type="hidden" name="tab" value="email">
    <h2 class="serif card__title">SMTP &amp; enquiry notifications</h2>

    <div class="form-grid form-grid--2">
      <label class="field">
        SMTP host
        <input class="input" type="text" name="smtp_host" value="<?= e($settings['smtp_host'] ?? '') ?>" placeholder="smtp.hostinger.com">
      </label>
      <label class="field">
        SMTP port
        <input class="input" type="number" name="smtp_port" value="<?= e($settings['smtp_port'] ?? '587') ?>">
      </label>
      <label class="field">
        Security
        <select class="select" name="smtp_secure">
          <option value="tls" <?= ($settings['smtp_secure'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>STARTTLS (Port 587)</option>
          <option value="ssl" <?= ($settings['smtp_secure'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL / SMTPS (Port 465)</option>
          <option value="none" <?= ($settings['smtp_secure'] ?? '') === 'none' ? 'selected' : '' ?>>None</option>
        </select>
      </label>
      <label class="field">
        SMTP username
        <input class="input" type="text" name="smtp_user" value="<?= e($settings['smtp_user'] ?? '') ?>">
      </label>
      <label class="field">
        SMTP password (stored encrypted with AES-256-GCM)
        <input class="input" type="password" name="smtp_pass" autocomplete="new-password" placeholder="<?= $hasSmtpPass ? 'Saved — leave blank to keep unchanged' : 'Enter SMTP password' ?>">
      </label>
      <label class="field">
        From name
        <input class="input" type="text" name="mail_from_name" value="<?= e($settings['mail_from_name'] ?? 'Terraa Hotels Partner Desk') ?>">
      </label>
      <label class="field">
        From email
        <input class="input" type="email" name="mail_from_email" value="<?= e($settings['mail_from_email'] ?? '') ?>">
      </label>
      <label class="field">
        Notification recipients (comma separated)
        <input class="input" type="text" name="notify_emails" value="<?= e($settings['notify_emails'] ?? '') ?>" placeholder="sales@terraahotels.com, gm@terraahotels.com">
      </label>
    </div>

    <div style="margin-top:16px;display:flex;flex-direction:column;gap:8px;">
      <label class="check-row">
        <input type="checkbox" name="send_partner_copy" value="1" <?= ($settings['send_partner_copy'] ?? '1') === '1' ? 'checked' : '' ?>>
        Email partner a confirmation copy after enquiry
      </label>
      <label class="check-row">
        <input type="checkbox" name="show_whatsapp" value="1" <?= ($settings['show_whatsapp'] ?? '1') === '1' ? 'checked' : '' ?>>
        Show “Continue on WhatsApp” button on the thank-you page
      </label>
      <label class="field">
        WhatsApp message template
        <textarea class="textarea" name="whatsapp_template" rows="3"><?= e($settings['whatsapp_template'] ?? '') ?></textarea>
        <span class="field-hint">Placeholders: {name}, {company}, {hotel}, {dates}</span>
      </label>
    </div>

    <div style="margin-top:20px;">
      <button type="submit" class="btn btn--primary">Save email settings</button>
    </div>
  </form>

  <form method="post" action="/admin/settings/test-email" class="card" style="max-width:760px;">
    <?= csrf_field() ?>
    <h2 class="serif card__title">Send a test email</h2>
    <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">
      <label class="field" style="flex:1;min-width:220px;">
        Send test to
        <input class="input" type="email" name="test_to" required value="<?= e($user['email']) ?>">
      </label>
      <button type="submit" class="btn btn--ink">Send test email</button>
    </div>
  </form>

<?php elseif ($tab === 'external'): ?>
  <form method="post" action="/admin/settings" class="card" style="max-width:760px;">
    <?= csrf_field() ?>
    <input type="hidden" name="tab" value="external">
    <h2 class="serif card__title">External link defaults</h2>

    <div style="display:flex;flex-direction:column;gap:14px;">
      <label class="field">
        Default URL pattern (use {slug})
        <input class="input" type="text" name="external_url_pattern" value="<?= e($settings['external_url_pattern'] ?? 'https://terraahotels.com/hotels/{slug}') ?>">
      </label>
      <label class="field">
        Default card button text
        <input class="input" type="text" name="external_button_text" value="<?= e($settings['external_button_text'] ?? 'View on main website ↗') ?>">
      </label>
      <label class="check-row">
        <input type="checkbox" name="external_new_tab" value="1" <?= ($settings['external_new_tab'] ?? '1') === '1' ? 'checked' : '' ?>>
        Open external hotel links in a new tab by default
      </label>
      <label class="check-row">
        <input type="checkbox" name="nightly_link_check" value="1" <?= ($settings['nightly_link_check'] ?? '1') === '1' ? 'checked' : '' ?>>
        Run nightly external link health check (via cron)
      </label>
    </div>

    <div style="margin-top:20px;">
      <button type="submit" class="btn btn--primary">Save external link settings</button>
    </div>
  </form>

<?php elseif ($tab === 'seo'): ?>
  <form method="post" action="/admin/settings" class="card" style="max-width:760px;">
    <?= csrf_field() ?>
    <input type="hidden" name="tab" value="seo">
    <h2 class="serif card__title">SEO &amp; search indexing</h2>

    <div style="display:flex;flex-direction:column;gap:14px;">
      <label class="field">
        Portal home title
        <input class="input" type="text" name="seo_home_title" maxlength="160" value="<?= e($settings['seo_home_title'] ?? '') ?>">
      </label>
      <label class="field">
        Portal home meta description
        <textarea class="textarea" name="seo_home_description" rows="3" maxlength="170"><?= e($settings['seo_home_description'] ?? '') ?></textarea>
      </label>
      <label class="check-row">
        <input type="checkbox" name="noindex" value="1" <?= ($settings['noindex'] ?? '0') === '1' ? 'checked' : '' ?>>
        Discourage search engines (outputs &lt;meta name="robots" content="noindex"&gt; and Disallow: / in robots.txt)
      </label>
    </div>

    <div style="margin-top:20px;">
      <button type="submit" class="btn btn--primary">Save SEO settings</button>
    </div>
  </form>
<?php endif; ?>

<?php require __DIR__ . '/../partials/admin_layout_end.php'; ?>
