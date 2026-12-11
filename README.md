# Terraa Hotels — B2B Partner Portal

Plain PHP 8.1+ and MySQL/MariaDB (PDO) B2B Partner Portal built for Hostinger shared hosting — no framework, no Node build step.

## Features

- **Public Partner Portal (`/`)**:
  - Destination-filtered hotel portfolio (`?d=manali`, progressively enhanced with vanilla JS).
  - Dual **link modes** per hotel:
    - `internal`: Full detail page (`/hotel/{slug}`) with 5-photo gallery + accessible lightbox (keyboard, Escape, swipe), overview, room types, amenities, group & partner policies, location, downloadable fact sheets/ZIPs, and sticky enquiry form.
    - `external`: Direct link to the main website with gold `↗ domain` badge, optional new tab, 301 redirect from `/hotel/{slug}`, and automatic fallback enquiry page if the external link is marked broken.
  - Partner enquiry form with CSRF, honeypot, IP rate limiting (5/10 min), SMTP notification + partner copy, and optional "Continue on WhatsApp" button.
  - SEO: per-hotel meta tags, canonical URLs, Open Graph, `Hotel` JSON-LD, dynamic `/sitemap.xml` and `/robots.txt`.
- **Admin Panel (`/admin`)**:
  - Role-based access control (`owner`, `editor`, `sales`), 15-minute lockout after 5 failed attempts, 30-day "Keep me logged in", forgot-password reset links (1-hour SHA-256 hashed tokens).
  - Dashboard with stats, latest enquiries, "Needs attention" checklist, and CSS bar charts.
  - Drag-and-drop hotel ordering, rich Hotel Editor with live card preview, GD image re-encoding (1600px + 400px thumb, WebP/JPEG/PNG), SSRF-safe external link checker, and private downloads stored outside `public_html`.
  - Enquiry management with status workflow, internal notes, WhatsApp/email quick replies, resend notification, and CSV export.
  - Settings with AES-256-GCM encrypted SMTP password and test email sender.

---

## Hostinger Deployment Guide

### 1. Subdomain & SSL
1. In Hostinger hPanel, create the subdomain (e.g. `partners.terraahotels.com`) and enable free SSL.
2. Point the subdomain document root to `/public_html` (keep `/app`, `/storage`, `/vendor`, and `/cron` one level above `public_html`).

### 2. Database Setup
1. In hPanel → **Databases**, create a MySQL database and user.
2. Open **phpMyAdmin** and import [`database.sql`](database.sql).
   - Seeds the 5 Himachal destinations, 8 Terraa properties (7 published, Raja's Palace draft), starter details for The Mangalam, and default settings.

### 3. Install PHPMailer (Recommended)
Run Composer locally or via Hostinger SSH:
```bash
composer install --no-dev --optimize-autoloader
```
*(Alternatively, download PHPMailer 6.9 and place its `src/` folder at `vendor/phpmailer/phpmailer/src/`. A lightweight native SMTP fallback is also built into `app/mailer.php`.)*

### 4. Configure `app/config.php`
Edit `app/config.php` (never commit production secrets):
1. Set `base_url` to `https://partners.terraahotels.com`.
2. Enter your Hostinger `db_host`, `db_name`, `db_user`, and `db_pass`.
3. Generate a random 32-byte `app_key`:
   ```bash
   php -r "echo bin2hex(random_bytes(32));"
   ```
4. Set `initial_owner_email` and a temporary `initial_owner_password`.

### 5. Permissions
Ensure these directories are writable (`755` or `775`):
- `public_html/uploads/`
- `storage/downloads/`
- `storage/logs/`

### 6. Nightly External-Link Cron Job
In Hostinger hPanel → **Advanced → Cron Jobs**, schedule a daily job (e.g. `0 3 * * *`):
```bash
php /home/YOUR_HOSTINGER_USER/domains/partners.terraahotels.com/cron/check-links.php
```
This checks all `external` hotels nightly, updates `link_status`, and emails the portal owner if any link becomes broken.

### 7. First Login & SMTP Setup
1. Visit `https://partners.terraahotels.com/admin/login`.
2. Log in with the `initial_owner_email` and `initial_owner_password` from `app/config.php`.
3. You will immediately be prompted to set a permanent password (afterwards, you may clear `initial_owner_password` in `app/config.php`).
4. Go to **Settings → Email & enquiries**, enter your SMTP credentials (e.g. `smtp.hostinger.com`, port `465` SSL or `587` TLS), save, and click **Send test email**.

---

## Adding & Managing Admin Users

1. Log in as an **Owner** and open **Settings → Admin users** (`/admin/users`).
2. Enter the teammate's **Name**, **Email**, and **Role**:
   - **Owner**: Full access, including SMTP settings and admin user management.
   - **Editor**: Manage hotels and General / External links / SEO settings.
   - **Sales**: View dashboard and manage partner enquiries.
3. Click **Send invite** — the portal emails a 1-hour set-password link (and displays a fallback link if SMTP is not yet configured).
4. You can change roles or disable/re-enable accounts at any time from the same screen.
